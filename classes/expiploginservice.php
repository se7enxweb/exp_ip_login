<?php
/**
 * Institution sign-in: decides whether a request belongs to an institution and signs it in as the
 * institution's account.
 *
 * Three ways in, all through the kernel's own sign-in (eZUser):
 *
 *   address  an anonymous GET on an enabled siteaccess, from an address in an institution's ranges. Runs in
 *            the kernel's single sign-on hook (site.ini [UserSettings] SingleSignOnHandlerArray[]=IpLogin,
 *            class eZIpLoginSSOHandler), which asks every handler when it finds an anonymous visitor, and in
 *            the login handler eZIpLoginUser on a siteaccess with RequireUserLogin=true.
 *   link     /expiplogin/enter with a signed link from the institution's portal (expIpLoginToken).
 *   referer  optional and off by default: the Referer header names an institution's portal host. Anyone
 *            can forge a Referer; see doc/SECURITY.md.
 *
 * Personal accounts are untouched: someone signed in with their own account is never switched to the
 * institution, and signing in personally replaces the institution session in the usual way. Signing out
 * sets a cookie that keeps the visitor anonymous for [AddressSignIn] OptOutSeconds, so "Sign out" works on a
 * campus network too.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_ip_login
 */

class expIpLoginService
{
    /** The session variable of an institution session: array( id, user_id, name, method ) */
    const SESSION_KEY = 'expIpLoginInstitution';
    /** Set before the first sign-in by address, to tell a browser from a client that keeps no cookies */
    const PROBE_COOKIE = 'expiplogin_probe';
    /** Set on sign-out: no automatic sign-in while it lasts */
    const OPTOUT_COOKIE = 'expiplogin_optout';
    /** The query parameter of the probe round trip */
    const MARKER = 'expiplogin_probe';
    /** Seconds before an automatic sign-in that did not result in a session is tried again for the same browser */
    const RETRY_SECONDS = 60;

    /**
     * The single sign-on hook: called by the kernel for an anonymous visitor.
     *
     * @return eZUser|false the institution account to sign in, false to stay anonymous
     */
    public static function handleSso()
    {
        // the checks below (the account's policies, the audit trail) ask eZUser::currentUser() themselves, which
        // is still anonymous at this point and would call this hook again: answer that inner call with "no"
        if ( !self::isWebRequest() || self::$inside )
            return false;
        self::$inside = true;
        try
        {
            return self::decideSso( false );
        }
        finally
        {
            self::$inside = false;
        }
    }

    /** @var bool whether handleSso() is running (a reentrancy guard; reset before it returns) */
    protected static $inside = false;

    /**
     * @param bool $login true: sign in here (the request/input listener); false: the kernel's hook signs in
     * @return eZUser|false
     */
    protected static function decideSso( $login )
    {
        $method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( (string)$_SERVER['REQUEST_METHOD'] ) : '';
        // the kernel answers a sign-in with a redirect to the same URL: only safe for GET and HEAD
        if ( $method !== 'GET' && $method !== 'HEAD' )
            return false;
        if ( expIpLoginGuard::siteAccessRefusal() !== '' || self::optedOut() )
            return false;
        // the views of this extension decide for themselves (/expiplogin/enter signs in with its own landing path)
        $uri = isset( $GLOBALS['eZRequestedURI'] ) ? $GLOBALS['eZRequestedURI'] : null;
        if ( $uri instanceof eZURI && $uri->element( 0 ) === 'expiplogin' )
            return false;
        $match = self::matchRequest();
        if ( !$match )
            return false;

        if ( expIpLoginConfig::on( 'AddressSignIn', 'CookieProbe', 'enabled' ) && !isset( $_COOKIE[self::PROBE_COOKIE] ) )
        {
            // back from the probe without the cookie: a client that keeps none (a crawler, a script). Signing it
            // in would only make a new session on every request; it stays anonymous.
            if ( isset( $_GET[self::MARKER] ) )
                return false;
            self::setCookie( self::PROBE_COOKIE, '1', 0 );
            // this answer belongs to one visitor: a shared cache in front must not hand it to the next one
            self::noStore();
            eZHTTPTool::redirect( self::currentUrl( true ), array(), 302 );
            eZExecution::cleanExit();
        }
        // a sign-in that did not stick (the session cookie never came back, or another server without this
        // extension answered the redirect) is not tried again for a minute: never a redirect loop
        $last = isset( $_COOKIE[self::PROBE_COOKIE] ) ? (int)$_COOKIE[self::PROBE_COOKIE] : 0;
        if ( $last > 1 && time() - $last < self::RETRY_SECONDS )
            return false;
        $user = self::signIn( $match['institution'], $match['method'], $match['detail'], $login );
        if ( $user )
            self::setCookie( self::PROBE_COOKIE, (string)time(), 0 );
        return $user;
    }

    /**
     * The login handler hook (eZIpLoginUser::checkUser()) on a siteaccess with RequireUserLogin=true: signs the
     * request in when it matches. No probe round trip here: without it the visitor would only see the sign-in
     * form.
     *
     * @return bool whether the request is now signed in
     */
    public static function handleRequiredLogin()
    {
        if ( !self::isWebRequest() || self::$inside || expIpLoginGuard::siteAccessRefusal() !== '' || self::optedOut() )
            return false;
        $match = self::matchRequest();
        if ( !$match )
            return false;
        self::$inside = true;
        try
        {
            return self::signIn( $match['institution'], $match['method'], $match['detail'], true ) instanceof eZUser;
        }
        finally
        {
            self::$inside = false;
        }
    }

    /**
     * The institution this request belongs to, by address, else (weak mode only) by Referer.
     *
     * @return array|null array( 'institution' => registry entry, 'method' => address|referer, 'detail' => range or host )
     */
    public static function matchRequest()
    {
        $registry = expIpLoginRegistry::entries();
        if ( !$registry )
            return null;
        if ( expIpLoginConfig::on( 'AddressSignIn', 'Enabled', 'enabled' ) )
        {
            $address = expIpLoginClientAddress::current();
            if ( $address !== '' )
            {
                $hit = expIpLoginMatcher::byAddress( $address, $registry );
                if ( $hit )
                    return array( 'institution' => $hit['institution'], 'method' => 'address', 'detail' => $hit['range']['text'] );
            }
        }
        if ( expIpLoginConfig::on( 'Referral', 'RefererSignIn', 'disabled' ) && isset( $_SERVER['HTTP_REFERER'] ) )
        {
            $allowHttp = expIpLoginConfig::on( 'Referral', 'RefererAllowHttp', 'disabled' );
            $entry = expIpLoginMatcher::byReferer( (string)$_SERVER['HTTP_REFERER'], $registry, $allowHttp );
            if ( $entry )
                return array( 'institution' => $entry, 'method' => 'referer',
                              'detail' => expIpLoginMatcher::refererHost( (string)$_SERVER['HTTP_REFERER'], $allowHttp ) );
        }
        return null;
    }

    /**
     * Signs the request in as an institution's account, after the rate limit and the account checks.
     *
     * @param array $entry a registry entry
     * @param string $method address, link or referer
     * @param string $detail the range, host or nonce, for the log
     * @param bool $login true: sign in here (eZUser::loginCurrent()); false: the kernel's single sign-on hook does it
     * @return eZUser|false
     */
    public static function signIn( array $entry, $method, $detail, $login )
    {
        $address = expIpLoginClientAddress::current();
        $limit = expIpLoginConfig::int( 'RateLimit', 'SignInLimit', 600 );
        $window = max( 60, expIpLoginConfig::int( 'RateLimit', 'SignInWindow', 3600 ) );
        if ( $limit > 0 && expIpLoginRateLimit::hit( 'signin:' . $address, $window ) > $limit )
        {
            self::refuseOnce( 'rate_limited', $method, $entry, $window );
            return false;
        }
        $user = eZUser::fetch( (int)$entry['user_id'] );
        if ( !$user instanceof eZUser )
        {
            self::refuseOnce( 'no_account', $method, $entry, $window );
            return false;
        }
        if ( expIpLoginGuard::accountRefusal( $user ) !== '' )
        {
            self::refuseOnce( 'account_refused', $method, $entry, $window );
            return false;
        }
        if ( isset( $GLOBALS['eZCurrentAccess'] ) && !$user->canLoginToSiteAccess( $GLOBALS['eZCurrentAccess'] ) )
        {
            self::refuseOnce( 'no_siteaccess_access', $method, $entry, $window );
            return false;
        }

        if ( $login )
            $user->loginCurrent();
        eZSession::set( self::SESSION_KEY, array(
            'id' => (int)$entry['id'],
            'user_id' => (int)$entry['user_id'],
            'name' => (string)$entry['name'],
            'method' => (string)$method,
        ) );
        expIpLoginInstitution::noteMatch( $entry['id'], $method, $method === 'address' ? $detail : '' );
        expIpLoginLog::record( expIpLoginLog::SIGNED_IN, $method, $method === 'link' ? '' : (string)$detail,
                               $entry['id'], $entry['user_id'] );
        return $user;
    }

    /**
     * The landing view /expiplogin/enter: a signed link, or (no link values) a sign-in by address with a
     * landing path, for sites whose anonymous pages are served from a cache that never reaches PHP.
     *
     * @param array $query the GET values
     * @return array array( 'status' => redirect|refused|no_match|limited|unavailable, 'url' => landing URL, 'reason' => string )
     */
    public static function enter( array $query )
    {
        // no automatic sign-in by the single sign-on hook while this view decides itself
        $outer = self::$inside;
        self::$inside = true;
        try
        {
            return self::decideEnter( $query );
        }
        finally
        {
            self::$inside = $outer;
        }
    }

    /** @return array see enter() */
    protected static function decideEnter( array $query )
    {
        if ( expIpLoginGuard::siteAccessRefusal() !== '' )
            return array( 'status' => 'unavailable', 'url' => '', 'reason' => 'siteaccess' );
        $address = expIpLoginClientAddress::current();
        $maxFailures = max( 1, expIpLoginConfig::int( 'RateLimit', 'FailureLimit', 10 ) );
        $failureWindow = max( 60, expIpLoginConfig::int( 'RateLimit', 'FailureWindow', 900 ) );
        if ( expIpLoginRateLimit::count( 'fail:' . $address, $failureWindow ) >= $maxFailures )
            return array( 'status' => 'limited', 'url' => '', 'reason' => 'rate_limited', 'retry' => $failureWindow );

        $current = eZUser::currentUser();
        $session = self::sessionInstitution();
        $personal = $current->isRegistered() && !$session;

        if ( isset( $query['i'] ) || isset( $query['s'] ) )
        {
            $link = expIpLoginToken::read( $query );
            if ( $link['reason'] !== expIpLoginToken::OK )
                return self::linkFailure( $link['reason'], null );
            $institution = expIpLoginInstitution::fetchByIdentifier( $link['identifier'] );
            if ( !$institution || !(int)$institution->attribute( 'enabled' ) || !(int)$institution->attribute( 'token_enabled' ) )
                return self::linkFailure( 'unknown_institution', null );
            $verdict = expIpLoginToken::verify( $link, (string)$institution->attribute( 'secret' ),
                                                expIpLoginConfig::int( 'Referral', 'MaxLifetime', 300 ),
                                                expIpLoginConfig::int( 'Referral', 'ClockSkew', 30 ) );
            if ( $verdict !== expIpLoginToken::OK )
                return self::linkFailure( $verdict, $institution );
            if ( expIpLoginConfig::on( 'Referral', 'SingleUse', 'enabled' )
                 && !self::useNonce( (int)$institution->attribute( 'id' ), $link['nonce'], $link['expires'] ) )
                return self::linkFailure( 'replayed', $institution );
            $url = self::landingUrl( $link['path'] );
            // someone signed in with a personal account keeps it; the link only takes them to the page
            if ( $personal )
                return array( 'status' => 'redirect', 'url' => $url, 'reason' => 'personal' );
            $entry = self::entryOf( $institution );
            if ( !self::signIn( $entry, 'link', $link['nonce'], true ) )
                return array( 'status' => 'refused', 'url' => '', 'reason' => 'account' );
            self::clearOptOut();
            return array( 'status' => 'redirect', 'url' => $url, 'reason' => 'signed_in' );
        }

        $path = expIpLoginToken::cleanPath( isset( $query['r'] ) && is_string( $query['r'] ) ? $query['r'] : '/' );
        $url = self::landingUrl( $path === null ? '/' : $path );
        if ( $current->isRegistered() )
            return array( 'status' => 'redirect', 'url' => $url, 'reason' => $personal ? 'personal' : 'already' );
        $match = self::matchRequest();
        if ( !$match )
            return array( 'status' => 'no_match', 'url' => $url, 'reason' => 'no_match' );
        if ( !self::signIn( $match['institution'], $match['method'], $match['detail'], true ) )
            return array( 'status' => 'refused', 'url' => '', 'reason' => 'account' );
        // an explicit visit to the entry page ends an earlier sign-out's opt-out
        self::clearOptOut();
        return array( 'status' => 'redirect', 'url' => $url, 'reason' => 'signed_in' );
    }

    /**
     * The institution of the current session, when the session was signed in by exp_ip_login and is still
     * the institution's account (signing in personally afterwards ends it).
     *
     * @return array|null array( id, user_id, name, method )
     */
    public static function sessionInstitution()
    {
        if ( !eZSession::hasStarted() || !eZSession::issetkey( self::SESSION_KEY, false ) )
            return null;
        $value = eZSession::get( self::SESSION_KEY );
        $userID = eZSession::issetkey( 'eZUserLoggedInID', false ) ? (int)eZSession::get( 'eZUserLoggedInID' ) : 0;
        if ( !is_array( $value ) || !isset( $value['user_id'] ) || (int)$value['user_id'] !== $userID )
            return null;
        return $value;
    }

    /**
     * The request/input listener: signing out sets the opt-out cookie; in an institution session the probe
     * marker is taken out of the address and the views of [Session] BlockedViews[] lead to expiplogin/shared.
     *
     * @param eZURI $uri
     */
    public static function requestInput( $uri )
    {
        if ( !self::isWebRequest() || !$uri instanceof eZURI )
            return;
        $module = (string)$uri->element( 0 );
        $view = (string)$uri->element( 1 );
        if ( $module === 'user' && $view === 'logout' )
        {
            $seconds = expIpLoginConfig::int( 'AddressSignIn', 'OptOutSeconds', 28800 );
            if ( $seconds > 0 && expIpLoginGuard::siteAccessRefusal() === '' )
                self::setCookie( self::OPTOUT_COOKIE, '1', time() + $seconds );
            return;
        }
        if ( isset( $_GET[self::MARKER] ) && self::sessionInstitution() )
        {
            self::noStore();
            eZHTTPTool::redirect( self::currentUrl( false ), array(), 302 );
            eZExecution::cleanExit();
        }
        // the same decision as the single sign-on hook, made here as well: a persistent PHP server (Velocity) or a
        // kernel that never asks the hook for this request still signs the visitor in
        if ( $module !== 'expiplogin' && !self::$inside && self::sessionIsAnonymous() )
        {
            self::$inside = true;
            try
            {
                $user = self::decideSso( true );
            }
            finally
            {
                self::$inside = false;
            }
            if ( $user )
            {
                self::noStore();
                eZHTTPTool::redirect( self::currentUrl( false ), array(), 302 );
                eZExecution::cleanExit();
            }
        }
        if ( $module === '' || $module === 'expiplogin' )
            return;
        foreach ( expIpLoginConfig::listOf( 'Session', 'BlockedViews' ) as $blocked )
        {
            $parts = explode( '/', $blocked, 2 );
            if ( $parts[0] === $module && ( !isset( $parts[1] ) || $parts[1] === '*' || $parts[1] === $view ) )
            {
                if ( !self::sessionInstitution() )
                    return;
                $target = 'expiplogin/shared';
                eZURI::transformURI( $target );
                self::noStore();
                eZHTTPTool::redirect( $target, array(), 302 );
                eZExecution::cleanExit();
            }
        }
    }

    /** @return bool whether the session (if any) belongs to the anonymous user */
    protected static function sessionIsAnonymous()
    {
        $userID = eZSession::hasStarted() && eZSession::issetkey( 'eZUserLoggedInID', false ) ? (int)eZSession::get( 'eZUserLoggedInID' ) : 0;
        return $userID === 0 || $userID === (int)eZUser::anonymousId();
    }

    /** @return bool whether the visitor signed out and asked to stay anonymous */
    public static function optedOut()
    {
        return isset( $_COOKIE[self::OPTOUT_COOKIE] );
    }

    /** Ends the opt-out of an earlier sign-out. */
    protected static function clearOptOut()
    {
        if ( isset( $_COOKIE[self::OPTOUT_COOKIE] ) )
        {
            self::setCookie( self::OPTOUT_COOKIE, '', time() - 86400 );
            unset( $_COOKIE[self::OPTOUT_COOKIE] );
        }
    }

    /**
     * Marks a nonce used. False when it was used before.
     *
     * @return bool
     */
    protected static function useNonce( $institutionID, $nonce, $expires )
    {
        $db = eZDB::instance();
        $escaped = $db->escapeString( (string)$nonce );
        // the common replay, answered without a failing statement in the log
        $rows = $db->arrayQuery( 'SELECT nonce FROM expiplogin_nonce WHERE institution_id = ' . (int)$institutionID
                               . " AND nonce = '$escaped'" );
        if ( $rows )
            return false;

        // The primary key ( institution_id, nonce ) decides: when two requests carry the same link at the same
        // moment, both pass the SELECT above, but only one INSERT can add the row. The one whose INSERT fails
        // used a nonce that is already spent and is refused. Run outside a transaction and with exceptions, so
        // the duplicate key is an answer, not a fatal error that rolls back the request's other work.
        $sql = 'INSERT INTO expiplogin_nonce ( institution_id, nonce, expires ) VALUES ( ' . (int)$institutionID
             . ", '$escaped', " . ( (int)$expires + expIpLoginConfig::int( 'Referral', 'ClockSkew', 30 ) ) . ' )';
        $previous = self::errorHandlingOf( $db );
        $db->setErrorHandling( eZDB::ERROR_HANDLING_EXCEPTIONS );
        try
        {
            // a driver that reports a failed statement by its result (SQLite) returns false
            $inserted = $db->query( $sql ) !== false;
        }
        catch ( Exception $e )
        {
            $inserted = false;
        }
        finally
        {
            $db->setErrorHandling( $previous );
        }
        return $inserted;
    }

    /**
     * The error handling mode of a database connection, to restore it after a statement run with exceptions.
     *
     * @param object $db eZDBInterface
     * @return int eZDB::ERROR_HANDLING_*
     */
    protected static function errorHandlingOf( $db )
    {
        try
        {
            $property = new ReflectionProperty( $db, 'errorHandling' );
            if ( PHP_VERSION_ID < 80100 )
                $property->setAccessible( true );
            $mode = (int)$property->getValue( $db );
            if ( $mode === eZDB::ERROR_HANDLING_EXCEPTIONS || $mode === eZDB::ERROR_HANDLING_STANDARD )
                return $mode;
        }
        catch ( ReflectionException $e )
        {
        }
        return eZDB::ERROR_HANDLING_STANDARD;
    }

    /** A refused signed link: counted against the address and logged. @return array */
    protected static function linkFailure( $reason, $institution )
    {
        $address = expIpLoginClientAddress::current();
        $window = max( 60, expIpLoginConfig::int( 'RateLimit', 'FailureWindow', 900 ) );
        $hits = expIpLoginRateLimit::hit( 'fail:' . $address, $window );
        $max = max( 1, expIpLoginConfig::int( 'RateLimit', 'FailureLimit', 10 ) );
        if ( $hits <= $max )
            expIpLoginLog::record( expIpLoginLog::REFUSED, 'link', $hits === $max ? $reason . ',rate_limited' : $reason,
                                   $institution ? (int)$institution->attribute( 'id' ) : 0,
                                   $institution ? (int)$institution->attribute( 'user_id' ) : 0 );
        return array( 'status' => 'refused', 'url' => '', 'reason' => $reason );
    }

    /** Logs a refusal once per window and address, so a misconfigured institution does not flood the log. */
    protected static function refuseOnce( $reason, $method, array $entry, $window )
    {
        $address = expIpLoginClientAddress::current();
        if ( expIpLoginRateLimit::hit( 'refuse:' . $reason . ':' . $entry['id'] . ':' . $address, $window ) === 1 )
            expIpLoginLog::record( expIpLoginLog::REFUSED, $method, $reason, $entry['id'], $entry['user_id'] );
    }

    /** @return array the registry entry of an institution row */
    public static function entryOf( expIpLoginInstitution $institution )
    {
        return array(
            'id' => (int)$institution->attribute( 'id' ),
            'identifier' => (string)$institution->attribute( 'identifier' ),
            'name' => (string)$institution->attribute( 'name' ),
            'user_id' => (int)$institution->attribute( 'user_id' ),
            'ranges' => $institution->rangeList(),
            'referer_enabled' => (bool)(int)$institution->attribute( 'referer_enabled' ),
            'referer_hosts' => $institution->hostList(),
        );
    }

    /**
     * The landing path as eZModule::redirectTo() takes it: inside the current siteaccess (the kernel adds the
     * siteaccess part and translates URL aliases).
     *
     * @return string
     */
    protected static function landingUrl( $path )
    {
        $path = (string)$path;
        return $path === '' ? '/' : $path;
    }

    /**
     * The URL of this request, with the probe marker added or taken out.
     *
     * @param bool $withMarker
     * @return string
     */
    protected static function currentUrl( $withMarker )
    {
        $uri = isset( $_SERVER['REQUEST_URI'] ) ? (string)$_SERVER['REQUEST_URI'] : '/';
        $path = $uri;
        $query = '';
        $q = strpos( $uri, '?' );
        if ( $q !== false )
        {
            $path = substr( $uri, 0, $q );
            $query = substr( $uri, $q + 1 );
        }
        $pairs = array();
        foreach ( $query === '' ? array() : explode( '&', $query ) as $pair )
        {
            if ( $pair === '' || strpos( $pair, self::MARKER . '=' ) === 0 || $pair === self::MARKER )
                continue;
            $pairs[] = $pair;
        }
        if ( $withMarker )
            $pairs[] = self::MARKER . '=1';
        // a path that starts with "//" would be read as another host
        $path = '/' . ltrim( $path, '/' );
        return $path . ( $pairs ? '?' . implode( '&', $pairs ) : '' );
    }

    /**
     * Whether this is a web request. Not PHP_SAPI: a persistent PHP server (Velocity) serves web requests from the
     * command line SAPI; a script run from the shell has no request method.
     *
     * @return bool
     */
    protected static function isWebRequest()
    {
        return isset( $_SERVER['REQUEST_METHOD'] ) && $_SERVER['REQUEST_METHOD'] !== '';
    }

    /** Marks the answer as one visitor's own: never stored by a shared cache. */
    protected static function noStore()
    {
        header( 'Cache-Control: no-store, private' );
    }

    /** Sets a cookie for the whole site: HttpOnly, SameSite=Lax, Secure on HTTPS. */
    protected static function setCookie( $name, $value, $expires )
    {
        setcookie( $name, $value, array(
            'expires' => (int)$expires,
            'path' => '/',
            'secure' => eZSys::isSSLNow(),
            'httponly' => true,
            'samesite' => 'Lax',
        ) );
        $_COOKIE[$name] = $value;
    }
}

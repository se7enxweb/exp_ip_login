<?php
/**
 * expiplogin/enter: where an institution's portal sends its members.
 *
 *   /expiplogin/enter?i=<institution>&e=<expires>&n=<nonce>&r=<path>&s=<signature>   a signed link
 *   /expiplogin/enter?r=<path>                                                       a sign-in by address
 *
 * Success redirects to the path on this siteaccess. A refused link shows a page that says it did not work and
 * offers the normal sign-in; it never says why (the reason is in the log), so it teaches a forger nothing.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_ip_login
 */

/** @var eZModule $Module */
$Module = $Params['Module'];

// nothing here may be stored by a shared cache: the answer depends on the visitor
header( 'Cache-Control: no-store, private' );
header( 'Referrer-Policy: no-referrer' );

if ( expIpLoginSchema::missingTables() )
    return $Module->handleError( eZError::KERNEL_NOT_AVAILABLE, 'kernel' );

$query = array();
foreach ( array( 'i', 'e', 'n', 'r', 's' ) as $key )
{
    if ( isset( $_GET[$key] ) && is_string( $_GET[$key] ) )
        $query[$key] = $_GET[$key];
}

$outcome = expIpLoginService::enter( $query );

if ( $outcome['status'] === 'redirect' )
{
    // not $Module->redirectTo(): the kernel adds the request's query to a module redirect, and the query here is
    // the signed link, which must not follow the visitor to the landing page (history, logs, Referer)
    $target = ltrim( $outcome['url'], '/' );
    eZURI::transformURI( $target );
    eZHTTPTool::redirect( $target, array(), 302 );
    eZExecution::cleanExit();
}

if ( $outcome['status'] === 'unavailable' )
    return $Module->handleError( eZError::KERNEL_NOT_AVAILABLE, 'kernel' );

if ( $outcome['status'] === 'limited' )
{
    header( $_SERVER['SERVER_PROTOCOL'] . ' 429 Too Many Requests' );
    header( 'Retry-After: ' . (int)$outcome['retry'] );
}
else if ( $outcome['status'] === 'refused' )
{
    header( $_SERVER['SERVER_PROTOCOL'] . ' 403 Forbidden' );
}

$tpl = eZTemplate::factory();
$tpl->setVariable( 'status', $outcome['status'] );
$tpl->setVariable( 'landing_url', $outcome['url'] );

$Result = array();
$Result['content'] = $tpl->fetch( 'design:expiplogin/enter.tpl' );
$Result['path'] = array( array( 'url' => false, 'text' => ezpI18n::tr( 'extension/exp_ip_login', 'Institution access' ) ) );

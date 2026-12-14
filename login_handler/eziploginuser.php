<?php
/**
 * The login handler of exp_ip_login, for siteaccesses with RequireUserLogin=true (an intranet, a members-only
 * archive). There the kernel sends every anonymous visitor to the sign-in form before any single sign-on
 * hook runs, so the check has to be a login handler:
 *
 *   [UserSettings]
 *   LoginHandler[]=IpLogin
 *   LoginHandler[]=standard
 *
 * (site.ini, in the override or the siteaccess; ExtensionDirectory[]=exp_ip_login comes with the extension.)
 * eZUserLoginHandler loads login_handler/eziploginuser.php and builds the class name as "eZ" . <entry> . "User";
 * the prefix is the kernel's.
 *
 * checkUser() signs a matching request in and lets it through; everything else goes on to the standard
 * handler. loginUser() never accepts a password: an institution account is not signed in with one.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_ip_login
 */

class eZIpLoginUser extends eZUser
{
    /**
     * @param array $siteBasics
     * @param eZURI|string $uri
     * @return array|null null when the request may go on, else the sign-in redirect of the standard check
     */
    function checkUser( &$siteBasics, $uri )
    {
        // the session, not eZUser::currentUser(): that would run the single sign-on hooks for an anonymous visitor
        $userID = eZSession::issetkey( 'eZUserLoggedInID', false ) ? (int)eZSession::get( 'eZUserLoggedInID' ) : 0;
        $anonymous = $userID === 0 || $userID === (int)eZUser::anonymousId();
        if ( $anonymous && expIpLoginService::handleRequiredLogin() )
            return null;
        return parent::checkUser( $siteBasics, $uri );
    }

    /**
     * Password sign-in is left to the other handlers.
     *
     * @return false
     */
    public static function loginUser( $login, $password, $authenticationMatch = false )
    {
        return false;
    }
}

<?php
/**
 * Where and as whom an automatic sign-in may happen at all.
 *
 * Where: only on a siteaccess named in [SiteAccess] AllowedList[], never on one in NeverList[], and never on a
 * siteaccess that draws any administration design ([SiteAccess] AdminDesignList[], checked against SiteDesign
 * and AdditionalSiteDesignList[] of site.ini). The last rule holds whatever the lists say: listing an admin
 * siteaccess by mistake does not open it.
 *
 * As whom: an enabled, unlocked user that holds none of the functions of [Account] RefusedFunctionList[]
 * (by default the administration and content editing). An institution account is shared by everyone on
 * a network; it must only read.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_ip_login
 */

class expIpLoginGuard
{
    /**
     * The decision for a siteaccess, from plain values (the tests call it directly).
     *
     * @param bool $enabled [General] Enabled
     * @param string $access the siteaccess name
     * @param string[] $allowed [SiteAccess] AllowedList
     * @param string[] $never [SiteAccess] NeverList
     * @param string[] $designs the siteaccess's SiteDesign and AdditionalSiteDesignList
     * @param string[] $adminDesigns [SiteAccess] AdminDesignList
     * @return string '' when allowed, else the reason: disabled, not_listed, never_listed, admin_design
     */
    public static function siteAccessDecision( $enabled, $access, array $allowed, array $never, array $designs, array $adminDesigns )
    {
        if ( !$enabled )
            return 'disabled';
        $access = (string)$access;
        if ( $access === '' || !in_array( $access, $allowed, true ) )
            return 'not_listed';
        if ( in_array( $access, $never, true ) )
            return 'never_listed';
        if ( array_intersect( array_map( 'strtolower', $designs ), array_map( 'strtolower', $adminDesigns ) ) )
            return 'admin_design';
        return '';
    }

    /**
     * The decision for the current siteaccess.
     *
     * @return string '' when allowed, else the reason
     */
    public static function siteAccessRefusal()
    {
        $access = isset( $GLOBALS['eZCurrentAccess']['name'] ) ? (string)$GLOBALS['eZCurrentAccess']['name'] : '';
        $site = eZINI::instance();
        $designs = array( (string)$site->variable( 'DesignSettings', 'SiteDesign' ) );
        if ( $site->hasVariable( 'DesignSettings', 'AdditionalSiteDesignList' ) )
            $designs = array_merge( $designs, (array)$site->variable( 'DesignSettings', 'AdditionalSiteDesignList' ) );
        return self::siteAccessDecision(
            expIpLoginConfig::on( 'General', 'Enabled' ),
            $access,
            expIpLoginConfig::listOf( 'SiteAccess', 'AllowedList' ),
            expIpLoginConfig::listOf( 'SiteAccess', 'NeverList' ),
            array_filter( $designs, 'strlen' ),
            expIpLoginConfig::listOf( 'SiteAccess', 'AdminDesignList' )
        );
    }

    /**
     * Whether a user may be the account of an institution.
     *
     * @param eZUser $user
     * @return string '' when it may, else why not (a sentence)
     */
    public static function accountRefusal( eZUser $user )
    {
        $id = (int)$user->attribute( 'contentobject_id' );
        if ( $id === (int)eZUser::anonymousId() )
            return 'it is the anonymous user.';
        if ( !$user->isEnabled() )
            return 'the account is disabled.';
        if ( method_exists( 'eZUser', 'isEnabledAfterFailedLogin' ) && !eZUser::isEnabledAfterFailedLogin( $id ) )
            return 'the account is locked after failed sign-ins.';
        foreach ( expIpLoginConfig::listOf( 'Account', 'RefusedFunctionList' ) as $entry )
        {
            $parts = explode( '/', $entry, 2 );
            if ( count( $parts ) !== 2 )
                continue;
            $access = $user->hasAccessTo( $parts[0], $parts[1] );
            if ( isset( $access['accessWord'] ) && $access['accessWord'] !== 'no' )
                return 'it holds ' . $entry . ', which [Account] RefusedFunctionList[] does not allow for a shared account.';
        }
        return '';
    }
}

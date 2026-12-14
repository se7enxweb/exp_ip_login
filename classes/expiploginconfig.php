<?php
/**
 * Reads exp_ip_login.ini, with a default for every setting so a missing line never breaks a request.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_ip_login
 */

class expIpLoginConfig
{
    const FILE = 'exp_ip_login.ini';

    /**
     * @param string $group
     * @param string $name
     * @param mixed $default
     * @return mixed
     */
    public static function get( $group, $name, $default = null )
    {
        $ini = eZINI::instance( self::FILE );
        if ( !$ini->hasVariable( $group, $name ) )
            return $default;
        return $ini->variable( $group, $name );
    }

    /** @return bool whether a setting is "enabled" (or "true") */
    public static function on( $group, $name, $default = 'disabled' )
    {
        $value = strtolower( trim( (string)self::get( $group, $name, $default ) ) );
        return $value === 'enabled' || $value === 'true';
    }

    /** @return int */
    public static function int( $group, $name, $default )
    {
        $value = self::get( $group, $name, $default );
        return is_numeric( $value ) ? (int)$value : (int)$default;
    }

    /** @return string[] a list setting, empty entries left out */
    public static function listOf( $group, $name )
    {
        $out = array();
        foreach ( (array)self::get( $group, $name, array() ) as $value )
        {
            $value = trim( (string)$value );
            if ( $value !== '' )
                $out[] = $value;
        }
        return $out;
    }
}

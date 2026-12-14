<?php
/**
 * Finds the institution a request belongs to, from the compiled registry (expIpLoginRegistry): by address,
 * and, only where the weak mode is switched on, by the host of the Referer header.
 *
 * Pure: it works on arrays, so the tests run it with plain PHP. A registry entry is
 *   array( 'id' => int, 'identifier' => string, 'name' => string, 'user_id' => int,
 *          'ranges' => parsed ranges (expIpLoginCidr::parse()), 'referer_enabled' => bool,
 *          'referer_hosts' => string[] )
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_ip_login
 */

class expIpLoginMatcher
{
    /**
     * The institution whose range holds the address. When ranges of two institutions overlap, the narrower
     * range wins (a department's /26 inside its university's /16 signs in as the department), and between
     * equal ranges the lower id, so the answer never depends on the order of the list.
     *
     * @param string $address
     * @param array $registry
     * @return array|null array( 'institution' => entry, 'range' => parsed range )
     */
    public static function byAddress( $address, array $registry )
    {
        $best = null;
        foreach ( $registry as $entry )
        {
            if ( empty( $entry['ranges'] ) )
                continue;
            foreach ( $entry['ranges'] as $range )
            {
                if ( !expIpLoginCidr::contains( $address, $range ) )
                    continue;
                if ( $best === null || $range['bits'] > $best['range']['bits']
                     || ( $range['bits'] === $best['range']['bits'] && $entry['id'] < $best['institution']['id'] ) )
                    $best = array( 'institution' => $entry, 'range' => $range );
            }
        }
        return $best;
    }

    /**
     * The institution whose portal host the Referer header names. Weak by nature: a Referer is written by
     * the browser, can be forged by any script or client, and is often stripped. Use it only for content
     * whose exposure does no harm; the signed link (expIpLoginToken) is the real proof.
     *
     * @param string $referer the Referer header
     * @param array $registry
     * @param bool $allowHttp whether a plain http:// referer counts (it can be altered on the way)
     * @return array|null the registry entry
     */
    public static function byReferer( $referer, array $registry, $allowHttp = false )
    {
        $host = self::refererHost( $referer, $allowHttp );
        if ( $host === '' )
            return null;
        foreach ( $registry as $entry )
        {
            if ( empty( $entry['referer_enabled'] ) || empty( $entry['referer_hosts'] ) )
                continue;
            foreach ( $entry['referer_hosts'] as $pattern )
            {
                if ( self::hostMatches( $host, $pattern ) )
                    return $entry;
            }
        }
        return null;
    }

    /**
     * The lower-case host of a Referer URL, '' when it has none or the scheme is not accepted.
     *
     * @return string
     */
    public static function refererHost( $referer, $allowHttp = false )
    {
        $referer = trim( (string)$referer );
        if ( $referer === '' || strlen( $referer ) > 2000 )
            return '';
        $parts = @parse_url( $referer );
        if ( !is_array( $parts ) || empty( $parts['host'] ) || empty( $parts['scheme'] ) )
            return '';
        $scheme = strtolower( $parts['scheme'] );
        if ( $scheme !== 'https' && !( $allowHttp && $scheme === 'http' ) )
            return '';
        // user:password@host is a trick to make a link look like it points elsewhere
        if ( isset( $parts['user'] ) || isset( $parts['pass'] ) )
            return '';
        return rtrim( strtolower( $parts['host'] ), '.' );
    }

    /**
     * "portal.example.edu" matches only itself; "*.example.edu" matches every host below example.edu but not
     * example.edu itself (list it on its own line when it is meant too).
     *
     * @return bool
     */
    public static function hostMatches( $host, $pattern )
    {
        $host = strtolower( (string)$host );
        $pattern = rtrim( strtolower( trim( (string)$pattern ) ), '.' );
        if ( $host === '' || $pattern === '' )
            return false;
        if ( strpos( $pattern, '*.' ) === 0 )
        {
            $suffix = substr( $pattern, 1 ); // ".example.edu"
            return strlen( $host ) > strlen( $suffix ) && substr( $host, -strlen( $suffix ) ) === $suffix;
        }
        return $host === $pattern;
    }

    /**
     * Splits the text of a host list (one per line or separated by commas or spaces) into valid patterns.
     *
     * @param string $text
     * @return string[]
     */
    public static function parseHosts( $text )
    {
        $out = array();
        foreach ( preg_split( '/[\s,;]+/', strtolower( (string)$text ), -1, PREG_SPLIT_NO_EMPTY ) as $host )
        {
            $host = rtrim( $host, '.' );
            if ( preg_match( '/^(\*\.)?([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)(\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)+$/', $host ) )
                $out[$host] = $host;
        }
        return array_values( $out );
    }
}

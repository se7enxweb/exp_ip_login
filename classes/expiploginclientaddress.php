<?php
/**
 * The address of the visitor, the one fact institution sign-in by address rests on.
 *
 * A forwarded header (X-Forwarded-For and friends) is an ordinary request header: anyone can send
 * "X-Forwarded-For: 192.0.2.10" and claim to be on a campus network. So it is believed only when the
 * connection itself (REMOTE_ADDR) comes from a proxy the site operator listed, and then it is read from
 * the right: entries written by listed proxies are skipped, and the first entry that is not a listed proxy
 * is the visitor. Whatever stands further left was sent by the visitor and is never used.
 *
 * Three sources ([ClientAddress] Source in exp_ip_login.ini):
 *   kernel  eZSys::clientIP(), which applies site.ini [HTTPHeaderSettings] TrustedProxies[] and
 *           ClientIpByCustomHTTPHeader in exactly this way (Exponential 6). The default where it exists.
 *   own     this class with [ClientAddress] TrustedProxies[] and HeaderName of exp_ip_login.ini, for older
 *           kernels whose clientIP() believed the header from anyone, or when the site wants a separate list.
 *   remote  REMOTE_ADDR only: the site has no proxy in front of it.
 *
 * resolve() is pure (no kernel class), so the tests run it with plain PHP.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_ip_login
 */

class expIpLoginClientAddress
{
    /**
     * The visitor's address behind a chain of trusted proxies.
     *
     * @param string $remoteAddr the peer of the connection (REMOTE_ADDR)
     * @param string|null $forwarded the forwarded header as received ("client, proxy1, proxy2"), or null
     * @param array $trusted trusted proxies: addresses and ranges, texts or parsed (expIpLoginCidr::parse())
     * @return string the visitor's address in canonical form, '' when it cannot be told
     */
    public static function resolve( $remoteAddr, $forwarded, array $trusted )
    {
        $remote = expIpLoginCidr::pack( $remoteAddr );
        if ( $remote === null )
            return '';
        $remoteText = inet_ntop( $remote );
        $parsedTrusted = array();
        foreach ( $trusted as $entry )
        {
            $parsed = is_array( $entry ) ? $entry : expIpLoginCidr::parse( $entry );
            if ( $parsed !== null )
                $parsedTrusted[] = $parsed;
        }
        // the connection is not from a listed proxy: its header is the visitor's own words
        if ( $forwarded === null || trim( (string)$forwarded ) === '' || !$parsedTrusted
             || expIpLoginCidr::firstMatch( $remoteText, $parsedTrusted ) === null )
            return $remoteText;

        $hops = array_values( array_filter( array_map( 'trim', explode( ',', (string)$forwarded ) ), 'strlen' ) );
        $leftmost = '';
        for ( $i = count( $hops ) - 1; $i >= 0; $i-- )
        {
            $hop = $hops[$i];
            // "192.0.2.1:51234" (IPv4 with a port) as some proxies write it; IPv6 with a port is bracketed
            if ( preg_match( '/^(\d{1,3}(?:\.\d{1,3}){3}):\d+$/', $hop, $m ) )
                $hop = $m[1];
            else if ( preg_match( '/^\[([^\]]+)\](?::\d+)?$/', $hop, $m ) )
                $hop = $m[1];
            $packed = expIpLoginCidr::pack( $hop );
            // a hop that is not an address: the chain is broken here, and nothing left of it can be believed
            if ( $packed === null )
                return '';
            $text = inet_ntop( $packed );
            if ( expIpLoginCidr::firstMatch( $text, $parsedTrusted ) === null )
                return $text;
            $leftmost = $text;
        }
        // every hop was a listed proxy: the request started inside the proxy layer itself
        return $leftmost;
    }

    /**
     * The address of the current request, by the configured source. Worked out on every call and never kept
     * in a static: a persistent worker serves many visitors, and a remembered address would be the last one's.
     *
     * @return string '' when unknown (command line, no REMOTE_ADDR)
     */
    public static function current()
    {
        $remote = isset( $_SERVER['REMOTE_ADDR'] ) ? (string)$_SERVER['REMOTE_ADDR'] : '';
        $source = self::source();
        if ( $source === 'kernel' )
        {
            $address = (string)eZSys::clientIP();
            $packed = expIpLoginCidr::pack( $address );
            return $packed === null ? '' : inet_ntop( $packed );
        }
        else if ( $source === 'own' )
        {
            $header = (string)expIpLoginConfig::get( 'ClientAddress', 'HeaderName', 'X-Forwarded-For' );
            $key = 'HTTP_' . str_replace( '-', '_', strtoupper( $header ) );
            $forwarded = isset( $_SERVER[$key] ) ? (string)$_SERVER[$key] : null;
            return self::resolve( $remote, $forwarded, (array)expIpLoginConfig::get( 'ClientAddress', 'TrustedProxies', array() ) );
        }
        else
        {
            return self::resolve( $remote, null, array() );
        }
    }

    /**
     * The source in effect: the setting, with "auto" meaning kernel where the kernel resolves proxies safely
     * (it has eZTrustedProxy) and own elsewhere.
     *
     * @return string kernel, own or remote
     */
    public static function source()
    {
        $source = strtolower( (string)expIpLoginConfig::get( 'ClientAddress', 'Source', 'auto' ) );
        if ( $source === 'auto' )
            return class_exists( 'eZTrustedProxy' ) ? 'kernel' : 'own';
        return in_array( $source, array( 'kernel', 'own', 'remote' ), true ) ? $source : 'remote';
    }
}

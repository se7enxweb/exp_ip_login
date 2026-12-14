<?php
/**
 * Address ranges for institution sign-in: single addresses and CIDR blocks, IPv4 and IPv6.
 *
 * Everything works on the packed binary form of inet_pton(), so "10.0.0.1", "::ffff:10.0.0.1" and
 * "2001:DB8::1" compare the way the network sees them, not the way they are spelled. An IPv4-mapped IPv6
 * address (::ffff:a.b.c.d, what a dual-stack socket reports for an IPv4 client) is matched as the IPv4
 * address it carries.
 *
 * No kernel class is needed: the tests run this file with plain PHP.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_ip_login
 */

class expIpLoginCidr
{
    /**
     * The packed form of an address, IPv4-mapped IPv6 folded to IPv4.
     *
     * @param string $address
     * @return string|null 4 or 16 bytes, null when it is not an address
     */
    public static function pack( $address )
    {
        $address = trim( (string)$address );
        // a zone index (fe80::1%eth0) names an interface of this host, never a client
        if ( $address === '' || strpos( $address, '%' ) !== false )
            return null;
        // [2001:db8::1] as some servers and headers write it
        if ( $address[0] === '[' && substr( $address, -1 ) === ']' )
            $address = substr( $address, 1, -1 );
        $packed = @inet_pton( $address );
        if ( $packed === false || ( strlen( $packed ) !== 4 && strlen( $packed ) !== 16 ) )
            return null;
        if ( strlen( $packed ) === 16 && substr( $packed, 0, 12 ) === str_repeat( "\0", 10 ) . "\xff\xff" )
            return substr( $packed, 12 );
        return $packed;
    }

    /**
     * Parses one range: "192.0.2.0/24", "2001:db8::/32", or a single address (a /32 or /128).
     * The host bits of the network are cleared ("192.0.2.77/24" is 192.0.2.0/24), so a range typed with an
     * address inside it still means the whole block.
     *
     * @param string $entry
     * @return array|null array( 'network' => packed, 'bits' => int, 'family' => 4|6, 'text' => canonical text )
     */
    public static function parse( $entry )
    {
        $entry = trim( (string)$entry );
        if ( $entry === '' )
            return null;
        $bits = null;
        $slash = strpos( $entry, '/' );
        if ( $slash !== false )
        {
            $prefix = substr( $entry, $slash + 1 );
            if ( $prefix === '' || !ctype_digit( $prefix ) || strlen( $prefix ) > 3 )
                return null;
            $bits = (int)$prefix;
            $entry = substr( $entry, 0, $slash );
        }
        $raw = @inet_pton( trim( $entry, '[] ' ) );
        if ( $raw === false )
            return null;
        $packed = self::pack( trim( $entry, '[] ' ) );
        if ( $packed === null )
            return null;
        $max = strlen( $packed ) * 8;
        if ( $bits === null )
            $bits = $max;
        else if ( strlen( $raw ) === 16 && strlen( $packed ) === 4 )
        {
            // ::ffff:192.0.2.0/120 is the IPv4 block 192.0.2.0/24
            if ( $bits < 96 )
                return null;
            $bits -= 96;
        }
        if ( $bits < 0 || $bits > $max )
            return null;
        $network = self::applyMask( $packed, $bits );
        return array(
            'network' => $network,
            'bits' => $bits,
            'family' => strlen( $network ) === 4 ? 4 : 6,
            'text' => inet_ntop( $network ) . '/' . $bits,
        );
    }

    /**
     * Whether an address is inside a range.
     *
     * @param string $address
     * @param string|array $range the text of a range or what parse() returned
     * @return bool
     */
    public static function contains( $address, $range )
    {
        $packed = self::pack( $address );
        if ( $packed === null )
            return false;
        $parsed = is_array( $range ) ? $range : self::parse( $range );
        if ( $parsed === null || strlen( $parsed['network'] ) !== strlen( $packed ) )
            return false;
        return self::applyMask( $packed, $parsed['bits'] ) === $parsed['network'];
    }

    /**
     * The first range of a list an address is in.
     *
     * @param string $address
     * @param array $ranges texts or parsed ranges
     * @return array|null the parsed range that matched
     */
    public static function firstMatch( $address, array $ranges )
    {
        $packed = self::pack( $address );
        if ( $packed === null )
            return null;
        foreach ( $ranges as $range )
        {
            $parsed = is_array( $range ) ? $range : self::parse( $range );
            if ( $parsed === null || strlen( $parsed['network'] ) !== strlen( $packed ) )
                continue;
            if ( self::applyMask( $packed, $parsed['bits'] ) === $parsed['network'] )
                return $parsed;
        }
        return null;
    }

    /**
     * Splits the text of a range list (one per line, or separated by commas, spaces or semicolons; "#" starts
     * a comment) into valid ranges and the entries that are not.
     *
     * @param string|array $text
     * @return array array( 'valid' => parsed ranges (canonical, no duplicates), 'invalid' => texts )
     */
    public static function parseList( $text )
    {
        $lines = is_array( $text ) ? $text : preg_split( '/\r\n|\r|\n/', (string)$text );
        $valid = array();
        $invalid = array();
        foreach ( $lines as $line )
        {
            $hash = strpos( $line, '#' );
            if ( $hash !== false )
                $line = substr( $line, 0, $hash );
            foreach ( preg_split( '/[\s,;]+/', trim( $line ), -1, PREG_SPLIT_NO_EMPTY ) as $entry )
            {
                $parsed = self::parse( $entry );
                if ( $parsed === null )
                    $invalid[] = $entry;
                else
                    $valid[$parsed['text']] = $parsed;
            }
        }
        return array( 'valid' => array_values( $valid ), 'invalid' => $invalid );
    }

    /**
     * How many addresses a range spans, as text (an IPv6 /0 has 2^128 of them).
     *
     * @param array $parsed
     * @return string
     */
    public static function size( array $parsed )
    {
        $hostBits = strlen( $parsed['network'] ) * 8 - $parsed['bits'];
        if ( $hostBits <= 53 )
            return number_format( pow( 2, $hostBits ), 0, '.', '' );
        return '2^' . $hostBits;
    }

    /**
     * Clears every bit after the first $bits.
     *
     * @param string $packed
     * @param int $bits
     * @return string
     */
    public static function applyMask( $packed, $bits )
    {
        $length = strlen( $packed );
        $out = '';
        for ( $i = 0; $i < $length; $i++ )
        {
            $keep = $bits - $i * 8;
            if ( $keep >= 8 )
                $out .= $packed[$i];
            else if ( $keep <= 0 )
                $out .= "\0";
            else
                $out .= chr( ord( $packed[$i] ) & ( ( 0xFF << ( 8 - $keep ) ) & 0xFF ) );
        }
        return $out;
    }

    /**
     * An address with its host part cleared, for a log that should not hold the full address: IPv4 to /24,
     * IPv6 to /48.
     *
     * @param string $address
     * @return string
     */
    public static function network( $address )
    {
        $packed = self::pack( $address );
        if ( $packed === null )
            return '';
        $bits = strlen( $packed ) === 4 ? 24 : 48;
        return inet_ntop( self::applyMask( $packed, $bits ) ) . '/' . $bits;
    }
}

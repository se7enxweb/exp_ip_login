<?php
/**
 * Signed referral links: an institution's own portal (library catalogue, intranet, learning platform) links
 * its signed-in members to this site, and the link itself proves where it came from.
 *
 * A link carries five values in its query string:
 *   i  the institution's identifier on this site (public)
 *   e  when the link stops working, unix seconds
 *   n  a random nonce, 16 to 64 characters of [A-Za-z0-9_-]
 *   r  the path on this site to land on ("/" when absent)
 *   s  HMAC-SHA256, lower-case hex, of the canonical string below, keyed with the institution's secret
 *
 * The canonical string is the five lines
 *   expiplogin-v1
 *   <i>
 *   <e>
 *   <n>
 *   <r>
 * joined with "\n" (no trailing newline). The portal and this site compute it the same way; doc/USAGE.md has
 * the portal side in PHP, Python and the shell.
 *
 * The secret never leaves the two servers. A link cannot be altered (any change breaks the signature), it
 * cannot be kept for later (it expires within [Referral] MaxLifetime seconds), and with
 * [Referral] SingleUse=enabled it cannot be replayed (the nonce is remembered until the link expires).
 *
 * Pure: no kernel class, so the tests run it with plain PHP.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_ip_login
 */

class expIpLoginToken
{
    const VERSION = 'expiplogin-v1';

    /** The reasons verify() gives; 'ok' is success. */
    const OK = 'ok';
    const MISSING = 'missing';
    const MALFORMED = 'malformed';
    const EXPIRED = 'expired';
    const TOO_LONG = 'too_long';
    const BAD_SIGNATURE = 'bad_signature';
    const BAD_PATH = 'bad_path';

    /**
     * The string that is signed.
     *
     * @return string
     */
    public static function canonical( $identifier, $expires, $nonce, $path )
    {
        return self::VERSION . "\n" . $identifier . "\n" . (int)$expires . "\n" . $nonce . "\n" . $path;
    }

    /**
     * The signature of a link.
     *
     * @param string $secret the institution's secret
     * @return string 64 hex characters
     */
    public static function sign( $secret, $identifier, $expires, $nonce, $path )
    {
        return hash_hmac( 'sha256', self::canonical( $identifier, $expires, $nonce, $path ), (string)$secret );
    }

    /**
     * The query values of a new link (what a portal does; used by the console command and the tests).
     *
     * @param string $secret
     * @param string $identifier
     * @param int $lifetime seconds from $now
     * @param string $path where to land on this site
     * @param int|null $now
     * @return array i, e, n, r, s
     */
    public static function issue( $secret, $identifier, $lifetime, $path = '/', $now = null )
    {
        $now = $now === null ? time() : (int)$now;
        $nonce = rtrim( strtr( base64_encode( random_bytes( 18 ) ), '+/', '-_' ), '=' );
        $expires = $now + max( 1, (int)$lifetime );
        $path = self::cleanPath( $path );
        if ( $path === null )
            $path = '/';
        return array(
            'i' => (string)$identifier,
            'e' => (string)$expires,
            'n' => $nonce,
            'r' => $path,
            's' => self::sign( $secret, $identifier, $expires, $nonce, $path ),
        );
    }

    /**
     * Checks the form of a link's values, without the secret: which institution it names, and whether it
     * is worth looking up at all.
     *
     * @param array $values the query values (i, e, n, r, s)
     * @return array array( 'reason' => OK|MISSING|MALFORMED|BAD_PATH, 'identifier', 'expires', 'nonce', 'path', 'signature' )
     */
    public static function read( array $values )
    {
        $out = array( 'reason' => self::OK, 'identifier' => '', 'expires' => 0, 'nonce' => '', 'path' => '/', 'signature' => '' );
        foreach ( array( 'i', 'e', 'n', 's' ) as $key )
        {
            if ( !isset( $values[$key] ) || !is_string( $values[$key] ) || $values[$key] === '' )
            {
                $out['reason'] = self::MISSING;
                return $out;
            }
        }
        if ( !preg_match( '/^[a-z0-9][a-z0-9_-]{0,63}$/', $values['i'] )
             || !preg_match( '/^\d{1,12}$/', $values['e'] )
             || !preg_match( '/^[A-Za-z0-9_-]{16,64}$/', $values['n'] )
             || !preg_match( '/^[0-9a-f]{64}$/', $values['s'] ) )
        {
            $out['reason'] = self::MALFORMED;
            return $out;
        }
        $path = self::cleanPath( isset( $values['r'] ) && is_string( $values['r'] ) && $values['r'] !== '' ? $values['r'] : '/' );
        if ( $path === null )
        {
            $out['reason'] = self::BAD_PATH;
            return $out;
        }
        $out['identifier'] = $values['i'];
        $out['expires'] = (int)$values['e'];
        $out['nonce'] = $values['n'];
        $out['path'] = $path;
        $out['signature'] = $values['s'];
        return $out;
    }

    /**
     * Verifies a link read by read() against the institution's secret and the clock.
     *
     * @param array $link what read() returned
     * @param string $secret
     * @param int $maxLifetime the longest validity a link may claim, seconds
     * @param int $skew clock difference allowed between the portal and this site, seconds
     * @param int|null $now
     * @return string OK, EXPIRED, TOO_LONG or BAD_SIGNATURE (or the reason read() gave)
     */
    public static function verify( array $link, $secret, $maxLifetime, $skew = 30, $now = null )
    {
        if ( $link['reason'] !== self::OK )
            return $link['reason'];
        if ( (string)$secret === '' )
            return self::BAD_SIGNATURE;
        $now = $now === null ? time() : (int)$now;
        // the signature first: an unsigned link learns nothing about the clock
        $expected = self::sign( $secret, $link['identifier'], $link['expires'], $link['nonce'], $link['path'] );
        if ( !hash_equals( $expected, $link['signature'] ) )
            return self::BAD_SIGNATURE;
        if ( $link['expires'] < $now - max( 0, (int)$skew ) )
            return self::EXPIRED;
        // a link valid for a year is a password written into a URL: refuse it, whatever its signature
        if ( $link['expires'] > $now + max( 1, (int)$maxLifetime ) + max( 0, (int)$skew ) )
            return self::TOO_LONG;
        return self::OK;
    }

    /**
     * A landing path that stays on this site: it starts with one "/", has no scheme or host, no backslash and
     * no control character. Anything else would turn the sign-in link into an open redirect.
     *
     * @param string $path
     * @return string|null
     */
    public static function cleanPath( $path )
    {
        $path = (string)$path;
        if ( $path === '' || $path[0] !== '/' || strlen( $path ) > 2000 )
            return null;
        if ( isset( $path[1] ) && ( $path[1] === '/' || $path[1] === '\\' ) )
            return null;
        if ( strpos( $path, '\\' ) !== false || preg_match( '/[\x00-\x1F\x7F]/', $path ) )
            return null;
        return $path;
    }

    /**
     * A new secret for an institution: 32 random bytes as 64 hex characters.
     *
     * @return string
     */
    public static function newSecret()
    {
        return bin2hex( random_bytes( 32 ) );
    }

    /**
     * A short fingerprint of a secret to show instead of the secret itself, so two sides can compare.
     *
     * @return string
     */
    public static function fingerprint( $secret )
    {
        return (string)$secret === '' ? '' : substr( hash( 'sha256', 'expiplogin-fingerprint:' . $secret ), 0, 12 );
    }
}

<?php
/**
 * Fixed-window counters in the table expiplogin_rate, for the limits of exp_ip_login:
 *   signin:<address>   automatic sign-ins of one address in [RateLimit] SignInWindow seconds
 *   fail:<address>     refused signed links of one address in [RateLimit] FailureWindow seconds
 *
 * The sign-in limit stops a client that drops its session cookie on every request from creating a new
 * session each time (crawlers inside a campus network, broken scripts). The failure limit makes guessing
 * at signed links pointless: after a few wrong ones the address gets 429 for the rest of the window,
 * signature or not.
 *
 * A database row per bucket is good enough for this: the counters change only when something is
 * signed in or refused, not on every page view. exp_request_shield, when installed, can put a budget on
 * /expiplogin/enter before the kernel even starts (rules/exp-ip-login.rules).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_ip_login
 */

class expIpLoginRateLimit
{
    /**
     * The decision of a fixed window, from plain values (the tests call it directly).
     *
     * @param array|null $row array( 'window_start' => int, 'hits' => int ) or null
     * @param int $now
     * @param int $window seconds
     * @return array array( 'window_start' => int, 'hits' => int ) after counting one more
     */
    public static function next( $row, $now, $window )
    {
        if ( !$row || (int)$row['window_start'] <= $now - $window )
            return array( 'window_start' => (int)$now, 'hits' => 1 );
        return array( 'window_start' => (int)$row['window_start'], 'hits' => (int)$row['hits'] + 1 );
    }

    /**
     * How many hits the bucket holds in the current window (without counting).
     *
     * @return int
     */
    public static function count( $bucket, $window )
    {
        $row = self::row( $bucket );
        if ( !$row || (int)$row['window_start'] <= time() - $window )
            return 0;
        return (int)$row['hits'];
    }

    /**
     * Counts one hit.
     *
     * @return int the hits in the window, this one included
     */
    public static function hit( $bucket, $window )
    {
        $db = eZDB::instance();
        $now = time();
        $db->begin();
        $row = self::row( $bucket );
        $next = self::next( $row, $now, $window );
        $escaped = $db->escapeString( self::key( $bucket ) );
        if ( $row )
            $db->query( 'UPDATE expiplogin_rate SET window_start = ' . (int)$next['window_start'] . ', hits = ' . (int)$next['hits']
                      . " WHERE bucket = '$escaped'" );
        else
            $db->query( "INSERT INTO expiplogin_rate ( bucket, window_start, hits ) VALUES ( '$escaped', "
                      . (int)$next['window_start'] . ', ' . (int)$next['hits'] . ' )' );
        $db->commit();
        return (int)$next['hits'];
    }

    /** Removes the counters whose window ended before $before. @return void */
    public static function purge( $before )
    {
        eZDB::instance()->query( 'DELETE FROM expiplogin_rate WHERE window_start < ' . (int)$before );
    }

    /** @return array|null */
    protected static function row( $bucket )
    {
        $db = eZDB::instance();
        $rows = $db->arrayQuery( "SELECT window_start, hits FROM expiplogin_rate WHERE bucket = '"
                               . $db->escapeString( self::key( $bucket ) ) . "'" );
        return $rows ? $rows[0] : null;
    }

    /** A bucket name that fits the column whatever the address. @return string */
    protected static function key( $bucket )
    {
        $bucket = (string)$bucket;
        return strlen( $bucket ) <= 128 ? $bucket : substr( $bucket, 0, 64 ) . hash( 'sha256', $bucket );
    }
}

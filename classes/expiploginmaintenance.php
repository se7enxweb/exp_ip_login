<?php
/**
 * The clean-up of the cron part "expiplogin" (cronjobs/expiplogin.php) and of ./console ext:exp_ip_login:cron:
 * log rows older than [Log] RetentionDays, nonces of expired links, rate counters of ended windows.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_ip_login
 */

class expIpLoginMaintenance
{
    /** @return string[] what was done */
    public static function run()
    {
        $now = time();
        $report = array();
        $days = expIpLoginConfig::int( 'Log', 'RetentionDays', 90 );
        if ( $days > 0 )
        {
            expIpLoginLog::purge( $now - $days * 86400 );
            $report[] = "log rows older than $days days removed";
        }
        eZDB::instance()->query( 'DELETE FROM expiplogin_nonce WHERE expires < ' . $now );
        $report[] = 'nonces of expired links removed';
        $longest = max( expIpLoginConfig::int( 'RateLimit', 'SignInWindow', 3600 ), expIpLoginConfig::int( 'RateLimit', 'FailureWindow', 900 ) );
        expIpLoginRateLimit::purge( $now - $longest );
        $report[] = 'rate counters of ended windows removed';
        return $report;
    }
}

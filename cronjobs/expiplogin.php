<?php
/**
 * The cron part "expiplogin" (settings/cronjob.ini.append.php): php runcronjobs.php -q expiplogin
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_ip_login
 */

/** @var eZCLI $cli */
if ( expIpLoginSchema::missingTables() )
{
    $cli->warning( 'exp_ip_login: the tables are missing; run ./console ext:exp_ip_login:schema --install' );
    return;
}
foreach ( expIpLoginMaintenance::run() as $line )
{
    if ( !$isQuiet )
        $cli->output( 'exp_ip_login: ' . $line );
}

#!/usr/bin/env php
<?php
/**
 * ./console ext:exp_ip_login:check — Which institution an address signs in as, and how a proxied request is resolved
 * The code is in classes/expiplogincommand.php; run with --help for the options.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_ip_login
 * @description Which institution an address signs in as, and how a proxied request is resolved
 */

// the installation: the current directory when it is one, else the folder four levels up (extension/exp_ip_login/bin/php)
$root = is_file( getcwd() . '/autoload.php' ) && is_dir( getcwd() . '/kernel' ) ? getcwd() : dirname( __DIR__, 4 );
chdir( $root );
require_once $root . '/autoload.php';
expIpLoginCommand::main( 'check' );

<?php
/**
 * Template fetch functions of expiplogin:
 *   fetch( 'expiplogin', 'current' )  the institution of the current session (id, user_id, name, method), or false
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_ip_login
 */

$FunctionList = array();
$FunctionList['current'] = array( 'name' => 'current',
                                  'operation_types' => array( 'read' ),
                                  'call_method' => array( 'class' => 'expIpLoginFetch', 'method' => 'current' ),
                                  'parameter_type' => 'standard',
                                  'parameters' => array() );

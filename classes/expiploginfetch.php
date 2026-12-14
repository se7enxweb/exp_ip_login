<?php
/**
 * The template fetch functions of the module expiplogin (modules/expiplogin/function_definition.php).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_ip_login
 */

class expIpLoginFetch
{
    /** @return array array( 'result' => institution of the session or false ) */
    public static function current()
    {
        $session = expIpLoginService::sessionInstitution();
        return array( 'result' => $session ? $session : false );
    }
}

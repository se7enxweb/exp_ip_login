<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_ip_login
 */

class exp_ip_loginInfo
{
    /** The release of exp_ip_login (also in extension.xml and composer.json) */
    const VERSION = '1.0.0';

    static function info()
    {
        return array(
            'Name' => '<a href="https://github.com/se7enxweb/exp_ip_login">Exponential Institution Sign-in</a>',
            'Version' => "1.0.0",
            'Official status' => "Supported",
            'Copyright' => 'Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.',
            'License' => 'GNU General Public License v2.0 (or any later version)',
            'Info_url' => 'https://github.com/se7enxweb/exp_ip_login',
        );
    }
}

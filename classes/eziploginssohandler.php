<?php
/**
 * The kernel's single sign-on hook for exp_ip_login. eZUser::instance() asks every handler of site.ini
 * [UserSettings] SingleSignOnHandlerArray[] for a user when it finds an anonymous visitor, building the class
 * name as "eZ" . <entry> . "SSOHandler": the entry IpLogin (settings/site.ini.append.php) names this class.
 * The prefix is the kernel's; the work is done by expIpLoginService.
 *
 * When this returns a user, the kernel signs it in and redirects to the same URL.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_ip_login
 */

class eZIpLoginSSOHandler
{
    /**
     * @return eZUser|false
     */
    public function handleSSOLogin()
    {
        return expIpLoginService::handleSso();
    }
}

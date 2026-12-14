<?php
/**
 * exp_ip_login's branch of the kernel's audit taxonomy, registered in settings/audit.ini.append.php
 * ([AuditEventSettings] Branches[exp_ip_login]).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_ip_login
 */

class expIpLoginAuditBranch implements expAuditTaxonomyBranch
{
    public function events()
    {
        return array(
            'access.expiplogin.signin' => array( 'label' => 'Signed in as an institution', 'severity' => 'info',
                                                 'channel' => 'access', 'default' => 'on' ),
            'access.expiplogin.refuse' => array( 'label' => 'Institution sign-in refused', 'severity' => 'notice',
                                                 'channel' => 'access', 'default' => 'on' ),
        );
    }
}

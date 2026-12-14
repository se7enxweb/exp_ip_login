<?php
/**
 * expiplogin/shared: shown instead of the views of [Session] BlockedViews[] (password, profile, sessions) in a
 * session signed in as an institution: the account is shared, so those are not this visitor's to change.
 * Offers the personal sign-in and the way back.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_ip_login
 */

header( 'Cache-Control: no-store, private' );

$tpl = eZTemplate::factory();
$session = expIpLoginService::sessionInstitution();
$tpl->setVariable( 'institution', $session ? $session : false );

$Result = array();
$Result['content'] = $tpl->fetch( 'design:expiplogin/shared.tpl' );
$Result['path'] = array( array( 'url' => false, 'text' => ezpI18n::tr( 'extension/exp_ip_login', 'Institution access' ) ) );

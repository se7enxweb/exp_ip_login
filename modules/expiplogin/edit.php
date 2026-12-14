<?php
/**
 * expiplogin/edit[/<id>]: add or change an institution, generate its referral secret, remove it.
 *
 * The secret is shown once, in the answer to "Generate a new secret"; afterwards only its fingerprint is.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_ip_login
 */

/** @var eZModule $Module */
$Module = $Params['Module'];
$http = eZHTTPTool::instance();
$tpl = eZTemplate::factory();

if ( expIpLoginSchema::missingTables() )
    return $Module->redirectToView( 'list' );

$id = isset( $Params['InstitutionID'] ) ? (int)$Params['InstitutionID'] : 0;
$institution = $id ? expIpLoginInstitution::fetch( $id ) : null;
if ( $id && !$institution )
    return $Module->handleError( eZError::KERNEL_NOT_AVAILABLE, 'kernel' );
if ( !$institution )
    $institution = expIpLoginInstitution::create();

$problems = array();
$notice = '';
$newSecret = '';
$account = '';
$user = $institution->user();
if ( $user )
    $account = (string)$user->attribute( 'login' );

if ( $http->hasPostVariable( 'CancelButton' ) )
    return $Module->redirectToView( 'list' );

if ( $http->hasPostVariable( 'RemoveButton' ) && $institution->attribute( 'id' ) )
{
    if ( $http->hasPostVariable( 'ConfirmRemove' ) )
    {
        $institution->removeAll();
        return $Module->redirectToView( 'list' );
    }
    $problems[] = ezpI18n::tr( 'extension/exp_ip_login', 'Tick "Remove this institution" to confirm the removal.' );
}

if ( $http->hasPostVariable( 'StoreButton' ) || $http->hasPostVariable( 'GenerateSecretButton' ) )
{
    $institution->setAttribute( 'name', trim( (string)$http->postVariable( 'Name', '' ) ) );
    $institution->setAttribute( 'identifier', strtolower( trim( (string)$http->postVariable( 'Identifier', '' ) ) ) );
    $institution->setAttribute( 'enabled', $http->hasPostVariable( 'Enabled' ) ? 1 : 0 );
    $institution->setAttribute( 'ranges', trim( (string)$http->postVariable( 'Ranges', '' ) ) );
    $institution->setAttribute( 'token_enabled', $http->hasPostVariable( 'TokenEnabled' ) ? 1 : 0 );
    $institution->setAttribute( 'referer_enabled', $http->hasPostVariable( 'RefererEnabled' ) ? 1 : 0 );
    $institution->setAttribute( 'referer_hosts', trim( (string)$http->postVariable( 'RefererHosts', '' ) ) );

    // the account: a login or a user object id
    $account = trim( (string)$http->postVariable( 'Account', '' ) );
    $user = null;
    if ( $account !== '' )
        $user = ctype_digit( $account ) ? eZUser::fetch( (int)$account ) : eZUser::fetchByName( $account );
    $institution->setAttribute( 'user_id', $user instanceof eZUser ? (int)$user->attribute( 'contentobject_id' ) : 0 );

    if ( $http->hasPostVariable( 'GenerateSecretButton' ) )
    {
        $newSecret = expIpLoginToken::newSecret();
        $institution->setAttribute( 'secret', $newSecret );
    }

    $problems = $institution->validate();
    if ( !$problems )
    {
        $institution->storeAndRefresh();
        if ( $newSecret === '' )
            return $Module->redirectToView( 'list' );
        $notice = ezpI18n::tr( 'extension/exp_ip_login', 'The new secret is stored. Copy it now into the portal\'s configuration: it is not shown again. Links signed with the previous secret no longer work.' );
    }
    else
    {
        $newSecret = '';
    }
}

$tpl->setVariable( 'institution', $institution );
$tpl->setVariable( 'account', $account );
$tpl->setVariable( 'problems', $problems );
$tpl->setVariable( 'notice', $notice );
$tpl->setVariable( 'new_secret', $newSecret );
$tpl->setVariable( 'max_lifetime', expIpLoginConfig::int( 'Referral', 'MaxLifetime', 300 ) );
$tpl->setVariable( 'referer_mode', expIpLoginConfig::on( 'Referral', 'RefererSignIn', 'disabled' ) );
// the portal links to a public siteaccess, never to this administration one
$tpl->setVariable( 'enter_url', '/expiplogin/enter' );
$tpl->setVariable( 'allowed_siteaccesses', expIpLoginConfig::listOf( 'SiteAccess', 'AllowedList' ) );

$Result = array();
$Result['content'] = $tpl->fetch( 'design:expiplogin/edit.tpl' );
$Result['path'] = array(
    array( 'url' => 'expiplogin/list', 'text' => ezpI18n::tr( 'extension/exp_ip_login', 'Institution sign-in' ) ),
    array( 'url' => false, 'text' => $institution->attribute( 'id' ) ? (string)$institution->attribute( 'name' ) : ezpI18n::tr( 'extension/exp_ip_login', 'New institution' ) ),
);

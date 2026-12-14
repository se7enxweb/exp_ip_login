<?php
/**
 * expiplogin/list: the institutions with their account, ranges, referral settings and last match; the address
 * this browser has as the site sees it; and a tester that tells which institution an address would sign in as.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_ip_login
 */

/** @var eZModule $Module */
$Module = $Params['Module'];
$http = eZHTTPTool::instance();
$tpl = eZTemplate::factory();

$missing = expIpLoginSchema::missingTables();
$institutions = array();
$registry = array();
if ( !$missing )
{
    foreach ( expIpLoginInstitution::fetchAll() as $institution )
    {
        $user = $institution->user();
        $object = $user ? $user->attribute( 'contentobject' ) : null;
        $refusal = $user ? expIpLoginGuard::accountRefusal( $user ) : 'the account does not exist.';
        $institutions[] = array(
            'id' => (int)$institution->attribute( 'id' ),
            'identifier' => (string)$institution->attribute( 'identifier' ),
            'name' => (string)$institution->attribute( 'name' ),
            'enabled' => (bool)(int)$institution->attribute( 'enabled' ),
            'user_id' => (int)$institution->attribute( 'user_id' ),
            'user_login' => $user ? (string)$user->attribute( 'login' ) : '',
            'user_name' => $object ? (string)$object->attribute( 'name' ) : '',
            'user_node_id' => $object && $object->attribute( 'main_node_id' ) ? (int)$object->attribute( 'main_node_id' ) : 0,
            'account_problem' => $refusal,
            'ranges' => array_map( function ( $r ) { return $r['text']; }, $institution->rangeList() ),
            'token_enabled' => (bool)(int)$institution->attribute( 'token_enabled' ),
            'fingerprint' => $institution->secretFingerprint(),
            'referer_enabled' => (bool)(int)$institution->attribute( 'referer_enabled' ),
            'hosts' => $institution->hostList(),
            'last_matched' => (int)$institution->attribute( 'last_matched' ),
            'last_method' => (string)$institution->attribute( 'last_method' ),
            'last_range' => (string)$institution->attribute( 'last_range' ),
            'match_count' => (int)$institution->attribute( 'match_count' ),
        );
        if ( (int)$institution->attribute( 'enabled' ) )
            $registry[] = expIpLoginService::entryOf( $institution );
    }
}

// the address of this browser, and what it would match
$yourAddress = expIpLoginClientAddress::current();
$yourMatch = $yourAddress !== '' ? expIpLoginMatcher::byAddress( $yourAddress, $registry ) : null;

$test = array( 'address' => '', 'valid' => false, 'match' => null );
if ( $http->hasPostVariable( 'TestAddressButton' ) )
{
    $test['address'] = trim( (string)$http->postVariable( 'TestAddress', '' ) );
    $test['valid'] = expIpLoginCidr::pack( $test['address'] ) !== null;
    if ( $test['valid'] )
    {
        $hit = expIpLoginMatcher::byAddress( $test['address'], $registry );
        $test['match'] = $hit ? array( 'name' => $hit['institution']['name'], 'id' => $hit['institution']['id'], 'range' => $hit['range']['text'] ) : null;
    }
}

$site = eZINI::instance();
$tpl->setVariable( 'missing_tables', $missing );
$tpl->setVariable( 'institutions', $institutions );
$tpl->setVariable( 'your_address', $yourAddress );
$tpl->setVariable( 'address_source', expIpLoginClientAddress::source() );
$tpl->setVariable( 'remote_addr', isset( $_SERVER['REMOTE_ADDR'] ) ? (string)$_SERVER['REMOTE_ADDR'] : '' );
$tpl->setVariable( 'your_match', $yourMatch ? array( 'name' => $yourMatch['institution']['name'], 'range' => $yourMatch['range']['text'] ) : false );
$tpl->setVariable( 'test', $test );
$tpl->setVariable( 'enabled', expIpLoginConfig::on( 'General', 'Enabled' ) );
$tpl->setVariable( 'allowed_siteaccesses', expIpLoginConfig::listOf( 'SiteAccess', 'AllowedList' ) );
$tpl->setVariable( 'referer_mode', expIpLoginConfig::on( 'Referral', 'RefererSignIn', 'disabled' ) );
$tpl->setVariable( 'trusted_proxies', $site->hasVariable( 'HTTPHeaderSettings', 'TrustedProxies' ) ? array_values( array_filter( (array)$site->variable( 'HTTPHeaderSettings', 'TrustedProxies' ), 'strlen' ) ) : array() );
$tpl->setVariable( 'client_ip_header', (string)$site->variable( 'HTTPHeaderSettings', 'ClientIpByCustomHTTPHeader' ) );

$Result = array();
$Result['content'] = $tpl->fetch( 'design:expiplogin/list.tpl' );
$Result['path'] = array( array( 'url' => false, 'text' => ezpI18n::tr( 'extension/exp_ip_login', 'Institution sign-in' ) ) );

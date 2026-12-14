<?php
/**
 * expiplogin/log: the audit log of automatic sign-ins and refusals, newest first, 50 a page.
 * View parameters: (institution)/<id> to show one institution, (offset)/<n> for the pages.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_ip_login
 */

/** @var eZModule $Module */
$Module = $Params['Module'];
$tpl = eZTemplate::factory();

if ( expIpLoginSchema::missingTables() )
    return $Module->redirectToView( 'list' );

$institutionID = isset( $Params['InstitutionID'] ) ? max( 0, (int)$Params['InstitutionID'] ) : 0;
$offset = isset( $Params['Offset'] ) ? max( 0, (int)$Params['Offset'] ) : 0;
$limit = 50;

$names = array();
foreach ( expIpLoginInstitution::fetchAll() as $institution )
    $names[(int)$institution->attribute( 'id' )] = (string)$institution->attribute( 'name' );

$rows = array();
foreach ( expIpLoginLog::fetchPage( $institutionID, $offset, $limit ) as $entry )
{
    $iid = (int)$entry->attribute( 'institution_id' );
    $rows[] = array(
        'created' => (int)$entry->attribute( 'created' ),
        'institution_id' => $iid,
        'institution' => isset( $names[$iid] ) ? $names[$iid] : '',
        'user_id' => (int)$entry->attribute( 'user_id' ),
        'method' => (string)$entry->attribute( 'method' ),
        'result' => (string)$entry->attribute( 'result' ),
        'reason' => (string)$entry->attribute( 'reason' ),
        'address' => (string)$entry->attribute( 'address' ),
        'siteaccess' => (string)$entry->attribute( 'siteaccess' ),
        'uri' => (string)$entry->attribute( 'uri' ),
    );
}

$tpl->setVariable( 'rows', $rows );
$tpl->setVariable( 'names', $names );
$tpl->setVariable( 'institution_id', $institutionID );
$tpl->setVariable( 'offset', $offset );
$tpl->setVariable( 'limit', $limit );
$tpl->setVariable( 'total', expIpLoginLog::countFor( $institutionID ) );
$tpl->setVariable( 'view_parameters', array( 'offset' => $offset, 'institution' => $institutionID ) );
$tpl->setVariable( 'retention_days', expIpLoginConfig::int( 'Log', 'RetentionDays', 90 ) );
$tpl->setVariable( 'address_mode', (string)expIpLoginConfig::get( 'Log', 'Address', 'full' ) );

$Result = array();
$Result['content'] = $tpl->fetch( 'design:expiplogin/log.tpl' );
$Result['path'] = array(
    array( 'url' => 'expiplogin/list', 'text' => ezpI18n::tr( 'extension/exp_ip_login', 'Institution sign-in' ) ),
    array( 'url' => false, 'text' => ezpI18n::tr( 'extension/exp_ip_login', 'Sign-in log' ) ),
);

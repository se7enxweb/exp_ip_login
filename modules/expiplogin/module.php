<?php
/**
 * The module expiplogin: the administration of institution sign-in (list, edit, log) and the two public views
 * (enter: the landing of signed portal links; shared: what an institution session cannot do).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_ip_login
 */

$Module = array( 'name' => 'expiplogin', 'variable_params' => true );

$ViewList = array();

// the institutions, their ranges and last match, the address this browser has, and an address tester
$ViewList['list'] = array( 'script' => 'list.php', 'functions' => array( 'administrate' ), 'params' => array(),
                           'default_navigation_part' => 'ezsetupnavigationpart', 'ui_context' => 'administration' );

// add or change an institution, generate its secret, remove it
$ViewList['edit'] = array( 'script' => 'edit.php', 'functions' => array( 'administrate' ), 'params' => array( 'InstitutionID' ),
                           'default_navigation_part' => 'ezsetupnavigationpart', 'ui_context' => 'administration' );

// the audit log of automatic sign-ins: /expiplogin/log/(institution)/<id>/(offset)/<n>
$ViewList['log'] = array( 'script' => 'log.php', 'functions' => array( 'administrate' ), 'params' => array(),
                          'unordered_params' => array( 'institution' => 'InstitutionID', 'offset' => 'Offset' ),
                          'default_navigation_part' => 'ezsetupnavigationpart', 'ui_context' => 'administration' );

// public: the landing of a signed portal link, or a sign-in by address with a landing path
$ViewList['enter'] = array( 'script' => 'enter.php', 'params' => array(), 'ui_context' => 'authentication' );

// public: shown in an institution session for the views of [Session] BlockedViews[]
$ViewList['shared'] = array( 'script' => 'shared.php', 'params' => array() );

$FunctionList = array();
$FunctionList['administrate'] = array();

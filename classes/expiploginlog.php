<?php
/**
 * The audit log of automatic sign-ins: every sign-in, and every refusal worth knowing about (a signed link
 * that failed, an account that may not be used, a rate limit reached). Rows go to expiplogin_log, shown on
 * the admin page expiplogin/log, and, where the kernel has its audit trail (expAudit), to the access channel
 * as access.expiplogin.* as well.
 *
 * Ordinary page views that match nothing are never logged: the log names sign-ins, not visitors.
 *
 * [Log] Address decides how much of the visitor's address is kept: full, network (IPv4 /24, IPv6 /48) or
 * none. [Log] RetentionDays removes old rows (the cron part "expiplogin").
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_ip_login
 */

class expIpLoginLog extends eZPersistentObject
{
    const SIGNED_IN = 'signed_in';
    const REFUSED = 'refused';

    public static function definition()
    {
        return array(
            'fields' => array(
                'id' => array( 'name' => 'ID', 'datatype' => 'integer', 'default' => 0, 'required' => true ),
                'created' => array( 'name' => 'Created', 'datatype' => 'integer', 'default' => 0, 'required' => true ),
                'institution_id' => array( 'name' => 'InstitutionID', 'datatype' => 'integer', 'default' => 0, 'required' => true ),
                'user_id' => array( 'name' => 'UserID', 'datatype' => 'integer', 'default' => 0, 'required' => true ),
                'method' => array( 'name' => 'Method', 'datatype' => 'string', 'default' => '', 'required' => true ),
                'result' => array( 'name' => 'Result', 'datatype' => 'string', 'default' => '', 'required' => true ),
                'reason' => array( 'name' => 'Reason', 'datatype' => 'string', 'default' => '', 'required' => false ),
                'address' => array( 'name' => 'Address', 'datatype' => 'string', 'default' => '', 'required' => false ),
                'siteaccess' => array( 'name' => 'SiteAccess', 'datatype' => 'string', 'default' => '', 'required' => false ),
                'uri' => array( 'name' => 'URI', 'datatype' => 'string', 'default' => '', 'required' => false ),
            ),
            'keys' => array( 'id' ),
            'increment_key' => 'id',
            'function_attributes' => array( 'institution' => 'institution' ),
            'class_name' => 'expIpLoginLog',
            'sort' => array( 'id' => 'desc' ),
            'name' => 'expiplogin_log',
        );
    }

    /**
     * Records an event.
     *
     * @param string $result SIGNED_IN or REFUSED
     * @param string $method address, link or referer
     * @param string $reason why (a refusal), or the range that matched (a sign-in by address)
     * @param int $institutionID 0 when none could be named
     * @param int $userID
     */
    public static function record( $result, $method, $reason, $institutionID = 0, $userID = 0 )
    {
        $address = expIpLoginClientAddress::current();
        $mode = strtolower( (string)expIpLoginConfig::get( 'Log', 'Address', 'full' ) );
        if ( $mode === 'none' )
            $address = '';
        else if ( $mode === 'network' )
            $address = expIpLoginCidr::network( $address );
        $uri = isset( $_SERVER['REQUEST_URI'] ) ? (string)$_SERVER['REQUEST_URI'] : '';
        // a signed link's query is proof of nothing once used, but it is not kept either
        $uri = preg_replace( '/\?.*$/s', '', $uri );
        $row = new self( array(
            'created' => time(),
            'institution_id' => (int)$institutionID,
            'user_id' => (int)$userID,
            'method' => substr( (string)$method, 0, 16 ),
            'result' => substr( (string)$result, 0, 16 ),
            'reason' => substr( (string)$reason, 0, 64 ),
            'address' => substr( (string)$address, 0, 64 ),
            'siteaccess' => substr( isset( $GLOBALS['eZCurrentAccess']['name'] ) ? (string)$GLOBALS['eZCurrentAccess']['name'] : '', 0, 64 ),
            'uri' => substr( preg_replace( '/[\x00-\x1F\x7F]+/', ' ', $uri ), 0, 255 ),
        ) );
        $row->store();

        if ( class_exists( 'expAudit' ) )
        {
            $name = $result === self::SIGNED_IN ? 'access.expiplogin.signin' : 'access.expiplogin.refuse';
            $audit = array( 'result' => $result === self::SIGNED_IN ? 'success' : 'failure', 'reason' => (string)$reason,
                            'x' => array( 'method' => (string)$method, 'institution' => (string)(int)$institutionID ) );
            if ( $userID )
                $audit['object'] = array( 'type' => 'user', 'id' => (int)$userID );
            expAudit::event( $name, $audit );
        }
    }

    /**
     * @param int $institutionID 0 for all
     * @return expIpLoginLog[]
     */
    public static function fetchPage( $institutionID, $offset, $limit )
    {
        $conds = $institutionID ? array( 'institution_id' => (int)$institutionID ) : null;
        return (array)eZPersistentObject::fetchObjectList( self::definition(), null, $conds, array( 'id' => 'desc' ),
                                                          array( 'offset' => (int)$offset, 'length' => (int)$limit ), true );
    }

    /** @return int */
    public static function countFor( $institutionID )
    {
        $conds = $institutionID ? array( 'institution_id' => (int)$institutionID ) : null;
        return (int)eZPersistentObject::count( self::definition(), $conds );
    }

    /** Removes rows older than $before. */
    public static function purge( $before )
    {
        eZDB::instance()->query( 'DELETE FROM expiplogin_log WHERE created < ' . (int)$before );
    }

    /** @return expIpLoginInstitution|null */
    public function institution()
    {
        return $this->attribute( 'institution_id' ) ? expIpLoginInstitution::fetch( $this->attribute( 'institution_id' ) ) : null;
    }
}

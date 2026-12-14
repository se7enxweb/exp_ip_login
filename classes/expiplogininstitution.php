<?php
/**
 * An institution: a subscriber (library, school, company) whose members are signed in as one shared,
 * ordinary user account when they come from its address ranges or through its signed portal link.
 *
 * The account is a normal user object: give it a role (read access to the subscribed sections, nothing
 * that edits), put it in a user group such as "Institutions" so the role is assigned once, and give it a
 * long random password nobody knows. The row here holds what the account itself cannot: the ranges, the
 * referral secret and the referer hosts.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_ip_login
 */

class expIpLoginInstitution extends eZPersistentObject
{
    public static function definition()
    {
        return array(
            'fields' => array(
                'id' => array( 'name' => 'ID', 'datatype' => 'integer', 'default' => 0, 'required' => true ),
                'identifier' => array( 'name' => 'Identifier', 'datatype' => 'string', 'default' => '', 'required' => true ),
                'name' => array( 'name' => 'Name', 'datatype' => 'string', 'default' => '', 'required' => true ),
                'user_id' => array( 'name' => 'UserID', 'datatype' => 'integer', 'default' => 0, 'required' => true ),
                'enabled' => array( 'name' => 'Enabled', 'datatype' => 'integer', 'default' => 1, 'required' => true ),
                'ranges' => array( 'name' => 'Ranges', 'datatype' => 'text', 'default' => '', 'required' => false ),
                'token_enabled' => array( 'name' => 'TokenEnabled', 'datatype' => 'integer', 'default' => 0, 'required' => true ),
                'secret' => array( 'name' => 'Secret', 'datatype' => 'string', 'default' => '', 'required' => false ),
                'referer_enabled' => array( 'name' => 'RefererEnabled', 'datatype' => 'integer', 'default' => 0, 'required' => true ),
                'referer_hosts' => array( 'name' => 'RefererHosts', 'datatype' => 'text', 'default' => '', 'required' => false ),
                'created' => array( 'name' => 'Created', 'datatype' => 'integer', 'default' => 0, 'required' => true ),
                'modified' => array( 'name' => 'Modified', 'datatype' => 'integer', 'default' => 0, 'required' => true ),
                'last_matched' => array( 'name' => 'LastMatched', 'datatype' => 'integer', 'default' => 0, 'required' => true ),
                'last_method' => array( 'name' => 'LastMethod', 'datatype' => 'string', 'default' => '', 'required' => false ),
                'last_range' => array( 'name' => 'LastRange', 'datatype' => 'string', 'default' => '', 'required' => false ),
                'match_count' => array( 'name' => 'MatchCount', 'datatype' => 'integer', 'default' => 0, 'required' => true ),
            ),
            'keys' => array( 'id' ),
            'increment_key' => 'id',
            'function_attributes' => array(
                'user' => 'user',
                'range_list' => 'rangeList',
                'host_list' => 'hostList',
                'has_secret' => 'hasSecret',
                'secret_fingerprint' => 'secretFingerprint',
            ),
            'class_name' => 'expIpLoginInstitution',
            'sort' => array( 'name' => 'asc' ),
            'name' => 'expiplogin_institution',
        );
    }

    /** @return expIpLoginInstitution a new row with every field at its default (not stored) */
    public static function create( array $values = array() )
    {
        $row = array();
        foreach ( self::definition()['fields'] as $name => $field )
            $row[$name] = $field['default'];
        $row['id'] = null;
        return new self( array_merge( $row, $values ) );
    }

    /** @return expIpLoginInstitution[] */
    public static function fetchAll()
    {
        return (array)eZPersistentObject::fetchObjectList( self::definition(), null, null, array( 'name' => 'asc', 'id' => 'asc' ), null, true );
    }

    /** @return expIpLoginInstitution|null */
    public static function fetch( $id )
    {
        return eZPersistentObject::fetchObject( self::definition(), null, array( 'id' => (int)$id ), true );
    }

    /** @return expIpLoginInstitution|null */
    public static function fetchByIdentifier( $identifier )
    {
        return eZPersistentObject::fetchObject( self::definition(), null, array( 'identifier' => (string)$identifier ), true );
    }

    /** @return eZUser|null the account members are signed in as */
    public function user()
    {
        $user = eZUser::fetch( (int)$this->attribute( 'user_id' ) );
        return $user instanceof eZUser ? $user : null;
    }

    /** @return array parsed ranges (expIpLoginCidr::parse()), canonical */
    public function rangeList()
    {
        $list = expIpLoginCidr::parseList( (string)$this->attribute( 'ranges' ) );
        return $list['valid'];
    }

    /** @return string[] */
    public function hostList()
    {
        return expIpLoginMatcher::parseHosts( (string)$this->attribute( 'referer_hosts' ) );
    }

    /** @return bool */
    public function hasSecret()
    {
        return (string)$this->attribute( 'secret' ) !== '';
    }

    /** @return string */
    public function secretFingerprint()
    {
        return expIpLoginToken::fingerprint( (string)$this->attribute( 'secret' ) );
    }

    /**
     * Stores and drops the compiled registry, so every node sees the change on its next request.
     */
    public function storeAndRefresh()
    {
        $now = time();
        if ( !$this->attribute( 'created' ) )
            $this->setAttribute( 'created', $now );
        $this->setAttribute( 'modified', $now );
        $this->store();
        expIpLoginRegistry::expire();
    }

    /**
     * Records a sign-in on the row (last match, which range, how many), with one UPDATE: concurrent
     * sign-ins never lose a count.
     */
    public static function noteMatch( $id, $method, $range )
    {
        $db = eZDB::instance();
        $db->query( 'UPDATE expiplogin_institution SET last_matched = ' . time()
                  . ", last_method = '" . $db->escapeString( substr( (string)$method, 0, 16 ) ) . "'"
                  . ", last_range = '" . $db->escapeString( substr( (string)$range, 0, 64 ) ) . "'"
                  . ', match_count = match_count + 1 WHERE id = ' . (int)$id );
    }

    /** Removes the row and its nonces, and drops the compiled registry. The log rows stay. */
    public function removeAll()
    {
        $db = eZDB::instance();
        $db->begin();
        $db->query( 'DELETE FROM expiplogin_nonce WHERE institution_id = ' . (int)$this->attribute( 'id' ) );
        $this->remove();
        $db->commit();
        expIpLoginRegistry::expire();
    }

    /**
     * Checks the values of a row before it is stored.
     *
     * @return string[] problems, empty when it can be stored
     */
    public function validate()
    {
        $problems = array();
        $identifier = (string)$this->attribute( 'identifier' );
        if ( !preg_match( '/^[a-z0-9][a-z0-9_-]{0,63}$/', $identifier ) )
            $problems[] = 'The identifier is 1 to 64 characters: lower-case letters, digits, "-" and "_", starting with a letter or digit.';
        else
        {
            $other = self::fetchByIdentifier( $identifier );
            if ( $other && (int)$other->attribute( 'id' ) !== (int)$this->attribute( 'id' ) )
                $problems[] = 'Another institution has this identifier.';
        }
        if ( trim( (string)$this->attribute( 'name' ) ) === '' )
            $problems[] = 'The name is empty.';
        $user = $this->user();
        if ( !$user )
            $problems[] = 'The account is not a user.';
        else
        {
            $refusal = expIpLoginGuard::accountRefusal( $user );
            if ( $refusal !== '' )
                $problems[] = 'The account cannot be used for automatic sign-in: ' . $refusal;
        }
        $list = expIpLoginCidr::parseList( (string)$this->attribute( 'ranges' ) );
        foreach ( $list['invalid'] as $entry )
            $problems[] = 'Not an address or range: ' . $entry;
        $minimum = array( 4 => expIpLoginConfig::int( 'AddressSignIn', 'MinimumPrefixIPv4', 8 ),
                          6 => expIpLoginConfig::int( 'AddressSignIn', 'MinimumPrefixIPv6', 32 ) );
        foreach ( $list['valid'] as $range )
        {
            if ( $range['bits'] < $minimum[$range['family']] )
                $problems[] = 'The range ' . $range['text'] . ' is wider than [AddressSignIn] MinimumPrefixIPv' . $range['family'] . ' allows (/' . $minimum[$range['family']] . ').';
        }
        if ( (int)$this->attribute( 'token_enabled' ) && !$this->hasSecret() )
            $problems[] = 'Signed links are switched on but there is no secret yet: generate one.';
        if ( (int)$this->attribute( 'referer_enabled' ) && !$this->hostList() )
            $problems[] = 'Referer sign-in is switched on but there is no valid host.';
        return $problems;
    }
}

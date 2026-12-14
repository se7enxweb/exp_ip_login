<?php
/**
 * The tables of exp_ip_login in the kernel's generic schema format. share/db_schema.dba and
 * sql/<engine>/schema.sql are generated from definition() with the kernel's own schema handlers
 * (./console ext:exp_ip_login:schema --write-files), and ./console ext:exp_ip_login:schema --install
 * creates the missing tables in a running installation.
 *
 *   expiplogin_institution  one row per institution: its account, ranges, referral secret, last match
 *   expiplogin_log          the audit log of automatic sign-ins and refusals
 *   expiplogin_nonce        nonces of signed links already used (until the link expires)
 *   expiplogin_rate         counters of the rate limits
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_ip_login
 */

class expIpLoginSchema
{
    /** @return array generic schema (without _info) */
    public static function definition()
    {
        $int = array( 'length' => 11, 'type' => 'int', 'not_null' => '1', 'default' => 0 );
        // a point in time (unix seconds): 64 bits, so that it holds dates after 2038-01-19
        $time = array( 'length' => 20, 'type' => 'bigint', 'not_null' => '1', 'default' => 0 );
        $varchar = function ( $length )
        {
            return array( 'length' => $length, 'type' => 'varchar', 'not_null' => '1', 'default' => '' );
        };
        $text = array( 'type' => 'longtext', 'default' => false );
        $auto = array( 'type' => 'auto_increment', 'default' => false );
        return array(
            'expiplogin_institution' => array(
                'name' => 'expiplogin_institution',
                'fields' => array(
                    'id' => $auto,
                    'identifier' => $varchar( 64 ),
                    'name' => $varchar( 255 ),
                    'user_id' => $int,
                    'enabled' => $int,
                    'ranges' => $text,
                    'token_enabled' => $int,
                    'secret' => $varchar( 128 ),
                    'referer_enabled' => $int,
                    'referer_hosts' => $text,
                    'created' => $time,
                    'modified' => $time,
                    'last_matched' => $time,
                    'last_method' => $varchar( 16 ),
                    'last_range' => $varchar( 64 ),
                    'match_count' => $int,
                ),
                'indexes' => array(
                    'PRIMARY' => array( 'type' => 'primary', 'fields' => array( 'id' ) ),
                    'expiplogin_inst_ident' => array( 'type' => 'unique', 'fields' => array( 'identifier' ) ),
                    'expiplogin_inst_user' => array( 'type' => 'non-unique', 'fields' => array( 'user_id' ) ),
                ),
            ),
            'expiplogin_log' => array(
                'name' => 'expiplogin_log',
                'fields' => array(
                    'id' => $auto,
                    'created' => $time,
                    'institution_id' => $int,
                    'user_id' => $int,
                    'method' => $varchar( 16 ),
                    'result' => $varchar( 16 ),
                    'reason' => $varchar( 64 ),
                    'address' => $varchar( 64 ),
                    'siteaccess' => $varchar( 64 ),
                    'uri' => $varchar( 255 ),
                ),
                'indexes' => array(
                    'PRIMARY' => array( 'type' => 'primary', 'fields' => array( 'id' ) ),
                    'expiplogin_log_created' => array( 'type' => 'non-unique', 'fields' => array( 'created' ) ),
                    'expiplogin_log_inst' => array( 'type' => 'non-unique', 'fields' => array( 'institution_id', 'created' ) ),
                ),
            ),
            'expiplogin_nonce' => array(
                'name' => 'expiplogin_nonce',
                'fields' => array(
                    'institution_id' => $int,
                    'nonce' => $varchar( 64 ),
                    'expires' => $time,
                ),
                'indexes' => array(
                    'PRIMARY' => array( 'type' => 'primary', 'fields' => array( 'institution_id', 'nonce' ) ),
                    'expiplogin_nonce_expires' => array( 'type' => 'non-unique', 'fields' => array( 'expires' ) ),
                ),
            ),
            'expiplogin_rate' => array(
                'name' => 'expiplogin_rate',
                'fields' => array(
                    'bucket' => $varchar( 128 ),
                    'window_start' => $time,
                    'hits' => $int,
                ),
                'indexes' => array(
                    'PRIMARY' => array( 'type' => 'primary', 'fields' => array( 'bucket' ) ),
                    'expiplogin_rate_window' => array( 'type' => 'non-unique', 'fields' => array( 'window_start' ) ),
                ),
            ),
        );
    }

    /** @return string[] */
    public static function tables()
    {
        return array_keys( self::definition() );
    }

    /** @return string the share/db_schema.dba file content */
    public static function dbaText()
    {
        $schema = self::definition();
        ksort( $schema );
        $schema['_info'] = array( 'format' => 'generic' );
        return "<?php\n"
             . "// The database schema of exp_ip_login: generated from expIpLoginSchema::definition() by\n"
             . "// ./console ext:exp_ip_login:schema --write-files. Do not edit by hand.\n"
             . '$schema = ' . var_export( $schema, true ) . ";\n\n?>\n";
    }

    /** @return eZDBSchemaInterface|null the kernel's schema handler of an engine */
    public static function handler( $engine, array $schema, $db = null )
    {
        $classes = array( 'mysql' => 'eZMysqlSchema', 'postgresql' => 'eZPgsqlSchema', 'sqlite' => 'eZSQLiteSchema' );
        if ( !isset( $classes[$engine] ) || !class_exists( $classes[$engine] ) )
            return null;
        $class = $classes[$engine];
        return new $class( array( 'schema' => $schema, 'instance' => $db, 'type' => $engine ) );
    }

    /** @return string[] the SQL statements of an engine for the given tables (all when empty) */
    public static function sqlStatements( $engine, array $tables = array() )
    {
        $schema = self::definition();
        $handler = self::handler( $engine, $schema );
        if ( !$handler )
            return array();
        $local = $schema;
        $local['_info'] = array( 'format' => 'generic' );
        $handler->transformSchema( $local, true );
        unset( $local['_info'] );
        $out = array();
        foreach ( $local as $table => $def )
        {
            if ( $tables && !in_array( $table, $tables, true ) )
                continue;
            $options = array( 'format' => 'local', 'table_type' => $engine === 'mysql' ? 'innodb' : '' );
            foreach ( $handler->generateTableSQLList( $table, $def, $options, false ) as $statement )
            {
                $statement = rtrim( trim( $statement ), ';' );
                if ( $statement === '' )
                    continue;
                if ( $engine === 'sqlite' )
                    $statement = preg_replace( '/^(\s*(?:created|modified|last_matched|expires|window_start)) bigint\(20\)/m', '$1 INTEGER', $statement );
                $out[] = $statement;
            }
        }
        return $out;
    }

    /** @return string mysql, postgresql, sqlite or the driver's own name */
    public static function engineOf( eZDBInterface $db )
    {
        $name = strtolower( (string)$db->databaseName() );
        if ( $name === 'postgresql' || $name === 'pgsql' )
            return 'postgresql';
        if ( strpos( $name, 'sqlite' ) === 0 )
            return 'sqlite';
        return $name;
    }

    /** @return string[] the tables of exp_ip_login that exist */
    public static function existingTables( $db = null )
    {
        $db = $db ?: eZDB::instance();
        switch ( self::engineOf( $db ) )
        {
            case 'sqlite':
                $sql = "SELECT name FROM sqlite_master WHERE type='table' AND name LIKE 'expiplogin%'";
                break;
            case 'mysql':
                $sql = "SELECT table_name AS name FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name LIKE 'expiplogin%'";
                break;
            case 'postgresql':
                $sql = "SELECT relname AS name FROM pg_class WHERE relkind = 'r' AND relname LIKE 'expiplogin%'";
                break;
            default:
                return array_values( array_intersect( self::tables(), array_map( 'strtolower', array_keys( $db->eZTableList() ) ) ) );
        }
        $names = array();
        foreach ( (array)$db->arrayQuery( $sql ) as $row )
        {
            $row = array_change_key_case( $row, CASE_LOWER );
            $names[] = isset( $row['name'] ) ? $row['name'] : reset( $row );
        }
        return array_values( array_intersect( self::tables(), array_map( 'strtolower', $names ) ) );
    }

    /** @return string[] */
    public static function missingTables( $db = null )
    {
        return array_values( array_diff( self::tables(), self::existingTables( $db ) ) );
    }

    /**
     * Creates the missing tables.
     *
     * @return string[] the tables created
     */
    public static function install( $db = null )
    {
        $db = $db ?: eZDB::instance();
        $missing = self::missingTables( $db );
        if ( !$missing )
            return array();
        $statements = self::sqlStatements( self::engineOf( $db ), $missing );
        if ( !$statements )
            throw new RuntimeException( 'exp_ip_login has no schema for the database engine ' . self::engineOf( $db ) );
        $db->begin();
        foreach ( $statements as $statement )
            $db->query( $statement );
        $db->commit();
        return $missing;
    }
}

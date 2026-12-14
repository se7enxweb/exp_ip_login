<?php
/**
 * The enabled institutions in the compact form the matcher reads, kept in a cache file so that an anonymous
 * page view on an enabled siteaccess costs one small file read and no database query.
 *
 * The file goes through the cluster file handler (eZClusterFileHandler), so on a clustered installation
 * every node shares it, and it is dropped through the kernel's expiry handler (key "expiplogin-registry")
 * whenever an institution changes, from the admin page or the console. [Registry] TTL bounds its age
 * in any case. "php bin/php/ezcache.php --clear-id=expiplogin" drops it by hand.
 *
 * Secrets are never in the file: a signed link is checked against the database row.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_ip_login
 */

class expIpLoginRegistry
{
    const EXPIRY_KEY = 'expiplogin-registry';

    /**
     * The registry as built by this process, with the moment it was read. Kept only for [Registry] Memo
     * seconds: a persistent worker (Velocity) runs for days and must see changes.
     *
     * @var array|null array( 'read' => time, 'data' => array )
     */
    protected static $memo = null;

    /** @return array the registry entries (see expIpLoginMatcher) */
    public static function entries()
    {
        $now = time();
        $memo = max( 0, expIpLoginConfig::int( 'Registry', 'Memo', 5 ) );
        if ( self::$memo !== null && $now - self::$memo['read'] < $memo )
            return self::$memo['data'];

        $ttl = max( 10, expIpLoginConfig::int( 'Registry', 'TTL', 300 ) );
        $expiry = eZExpiryHandler::instance()->getTimestamp( self::EXPIRY_KEY, 0 );
        $file = eZClusterFileHandler::instance( self::cachePath() );
        $data = null;
        if ( $file->exists() )
        {
            $mtime = (int)$file->mtime();
            if ( $mtime > $expiry && $mtime > $now - $ttl )
            {
                $content = $file->fetchContents();
                $decoded = is_string( $content ) ? @unserialize( $content, array( 'allowed_classes' => false ) ) : false;
                if ( is_array( $decoded ) && isset( $decoded['entries'] ) )
                    $data = $decoded['entries'];
            }
        }
        if ( $data === null )
        {
            $data = self::build();
            $file->storeContents( serialize( array( 'built' => $now, 'entries' => $data ) ), 'expiplogin', 'php' );
        }
        self::$memo = array( 'read' => $now, 'data' => $data );
        return $data;
    }

    /** @return array the registry, built from the database */
    public static function build()
    {
        $out = array();
        foreach ( expIpLoginInstitution::fetchAll() as $institution )
        {
            if ( !(int)$institution->attribute( 'enabled' ) || !(int)$institution->attribute( 'user_id' ) )
                continue;
            $out[] = array(
                'id' => (int)$institution->attribute( 'id' ),
                'identifier' => (string)$institution->attribute( 'identifier' ),
                'name' => (string)$institution->attribute( 'name' ),
                'user_id' => (int)$institution->attribute( 'user_id' ),
                'ranges' => $institution->rangeList(),
                'referer_enabled' => (bool)(int)$institution->attribute( 'referer_enabled' ),
                'referer_hosts' => $institution->hostList(),
            );
        }
        return $out;
    }

    /** Drops the cache file on every node (through the expiry timestamp) and in this process. */
    public static function expire()
    {
        $handler = eZExpiryHandler::instance();
        // one second ahead: a file written in this same second must count as old
        $handler->setTimestamp( self::EXPIRY_KEY, time() + 1 );
        $handler->store();
        self::$memo = null;
        $file = eZClusterFileHandler::instance( self::cachePath() );
        if ( $file->exists() )
            $file->delete();
    }

    /** The cache item callback of [Cache_expiplogin] in site.ini (ezcache.php --clear-id=expiplogin). */
    public static function clearCache()
    {
        self::expire();
    }

    /** The purge callback of the same cache item. */
    public static function purgeCache()
    {
        self::expire();
    }

    /** @return string */
    public static function cachePath()
    {
        return eZSys::cacheDirectory() . '/expiplogin/registry.cache';
    }
}

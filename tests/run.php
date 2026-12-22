<?php
/**
 * exp_ip_login tests that need no kernel and no database: address ranges (IPv4 and IPv6, edge masks), the
 * visitor address behind proxies, signed links (signature, expiry, replay window, tampering, landing paths),
 * Referer hosts, the siteaccess guard and the rate window.
 *
 * Run: php tests/run.php   (exit 1 on a failure)
 *
 * @license GNU General Public License v2.0 (or any later version)
 */
error_reporting( E_ALL );
ini_set( 'display_errors', '1' );

// a minimal stand-in for the one kernel class the code under test reads
class eZINI
{
    public static $data = array();
    public static function instance( $file = 'site.ini' ) { return new self(); }
    public function hasVariable( $g, $n ) { return isset( self::$data[$g][$n] ); }
    public function variable( $g, $n ) { return self::$data[$g][$n]; }
}

$root = dirname( __DIR__ );
foreach ( array( 'expiplogincidr', 'expiploginclientaddress', 'expiplogintoken', 'expiploginmatcher', 'expiploginconfig',
                 'expiploginguard', 'expiploginratelimit' ) as $file )
    require $root . '/classes/' . $file . '.php';

$fail = 0;
$count = 0;
function check( $name, $ok )
{
    global $fail, $count;
    $count++;
    if ( !$ok )
    {
        $fail++;
        echo "FAIL: $name\n";
    }
}

// ---- address ranges ------------------------------------------------------------------------------------------
$c = 'expIpLoginCidr';
check( 'v4 inside /24', $c::contains( '192.0.2.77', '192.0.2.0/24' ) );
check( 'v4 first address of /24', $c::contains( '192.0.2.0', '192.0.2.0/24' ) );
check( 'v4 last address of /24', $c::contains( '192.0.2.255', '192.0.2.0/24' ) );
check( 'v4 just outside /24', !$c::contains( '192.0.3.0', '192.0.2.0/24' ) );
check( 'v4 just below /24', !$c::contains( '192.0.1.255', '192.0.2.0/24' ) );
check( 'v4 /32 exact', $c::contains( '198.51.100.7', '198.51.100.7/32' ) );
check( 'v4 /32 neighbour', !$c::contains( '198.51.100.8', '198.51.100.7/32' ) );
check( 'v4 single address without prefix', $c::contains( '198.51.100.7', '198.51.100.7' ) );
check( 'v4 /31 both addresses', $c::contains( '203.0.113.4', '203.0.113.4/31' ) && $c::contains( '203.0.113.5', '203.0.113.4/31' ) );
check( 'v4 /31 outside', !$c::contains( '203.0.113.6', '203.0.113.4/31' ) );
check( 'v4 /0 holds everything', $c::contains( '8.8.8.8', '0.0.0.0/0' ) && $c::contains( '255.255.255.255', '0.0.0.0/0' ) );
check( 'v4 /1 lower half', $c::contains( '127.255.255.255', '0.0.0.0/1' ) && !$c::contains( '128.0.0.0', '0.0.0.0/1' ) );
check( 'v4 /9 bit boundary', $c::contains( '10.127.0.1', '10.0.0.0/9' ) && !$c::contains( '10.128.0.1', '10.0.0.0/9' ) );
check( 'v4 /23 bit boundary', $c::contains( '192.0.3.255', '192.0.2.0/23' ) && !$c::contains( '192.0.4.0', '192.0.2.0/23' ) );
check( 'v4 /33 refused', $c::parse( '192.0.2.0/33' ) === null );
check( 'v4 negative prefix refused', $c::parse( '192.0.2.0/-1' ) === null );
check( 'empty prefix refused', $c::parse( '192.0.2.0/' ) === null );
check( 'prefix only refused', $c::parse( '/24' ) === null );
check( 'garbage refused', $c::parse( 'campus' ) === null && $c::parse( '300.1.1.1' ) === null && $c::parse( '1.2.3' ) === null );
check( 'host bits cleared', $c::parse( '192.0.2.77/24' )['text'] === '192.0.2.0/24' );
check( 'v6 inside /32', $c::contains( '2001:db8:abcd::1', '2001:db8::/32' ) );
check( 'v6 outside /32', !$c::contains( '2001:db9::1', '2001:db8::/32' ) );
check( 'v6 upper case and zeros', $c::contains( '2001:DB8:0:0::FF', '2001:0db8::/32' ) );
check( 'v6 /128 exact', $c::contains( '2001:db8::5', '2001:db8::5/128' ) && !$c::contains( '2001:db8::6', '2001:db8::5/128' ) );
check( 'v6 /127', $c::contains( '2001:db8::4', '2001:db8::4/127' ) && $c::contains( '2001:db8::5', '2001:db8::4/127' ) && !$c::contains( '2001:db8::6', '2001:db8::4/127' ) );
check( 'v6 /0', $c::contains( '::1', '::/0' ) && $c::contains( 'ffff::1', '::/0' ) );
check( 'v6 /129 refused', $c::parse( '2001:db8::/129' ) === null );
check( 'v6 /48 nibble edge', $c::contains( '2001:db8:12:ffff::1', '2001:db8:12::/48' ) && !$c::contains( '2001:db8:13::1', '2001:db8:12::/48' ) );
check( 'v6 /57 odd prefix', $c::contains( '2001:db8:0:7f::1', '2001:db8::/57' ) && !$c::contains( '2001:db8:0:80::1', '2001:db8::/57' ) );
check( 'v6 bracketed', $c::contains( '[2001:db8::1]', '2001:db8::/32' ) );
check( 'v6 zone index refused', $c::pack( 'fe80::1%eth0' ) === null );
check( 'v4 address never in a v6 range', !$c::contains( '192.0.2.1', '::/0' ) );
check( 'v6 address never in a v4 range', !$c::contains( '2001:db8::1', '0.0.0.0/0' ) );
check( 'mapped v6 client matches v4 range', $c::contains( '::ffff:192.0.2.9', '192.0.2.0/24' ) );
check( 'mapped v6 range is the v4 range', $c::parse( '::ffff:192.0.2.0/120' )['text'] === '192.0.2.0/24' );
check( 'mapped v6 range wider than v4 refused', $c::parse( '::ffff:0.0.0.0/95' ) === null );
$list = $c::parseList( "192.0.2.0/24  # campus\n2001:db8::/32, 198.51.100.1; nonsense\n\n192.0.2.9/24" );
check( 'list: valid entries, duplicates folded', count( $list['valid'] ) === 3 );
check( 'list: invalid entry reported', $list['invalid'] === array( 'nonsense' ) );
check( 'list: comment ignored', !in_array( 'campus', $list['invalid'], true ) );
check( 'first match', $c::firstMatch( '198.51.100.1', $list['valid'] )['text'] === '198.51.100.1/32' );
check( 'network of v4 for the log', $c::network( '192.0.2.77' ) === '192.0.2.0/24' );
check( 'network of v6 for the log', $c::network( '2001:db8:1:2:3::9' ) === '2001:db8:1::/48' );
check( 'size of /24', $c::size( $c::parse( '192.0.2.0/24' ) ) === '256' );

// ---- the visitor's address behind proxies ----------------------------------------------------------------------
$a = 'expIpLoginClientAddress';
$trusted = array( '10.0.0.0/8', '2001:db8:ffff::/48' );
check( 'no proxy: REMOTE_ADDR', $a::resolve( '192.0.2.10', null, $trusted ) === '192.0.2.10' );
check( 'header from an untrusted peer is ignored', $a::resolve( '198.51.100.20', '192.0.2.10', $trusted ) === '198.51.100.20' );
check( 'header ignored when no proxy is trusted', $a::resolve( '10.0.0.5', '192.0.2.10', array() ) === '10.0.0.5' );
check( 'one trusted proxy', $a::resolve( '10.0.0.5', '192.0.2.10', $trusted ) === '192.0.2.10' );
check( 'chain of trusted proxies read from the right', $a::resolve( '10.0.0.5', '192.0.2.10, 10.1.1.1, 10.2.2.2', $trusted ) === '192.0.2.10' );
check( 'spoofed entry on the left is not used', $a::resolve( '10.0.0.5', '203.0.113.99, 192.0.2.10', $trusted ) === '192.0.2.10' );
check( 'every hop trusted: leftmost', $a::resolve( '10.0.0.5', '10.9.9.9, 10.1.1.1', $trusted ) === '10.9.9.9' );
check( 'broken chain: unknown', $a::resolve( '10.0.0.5', '192.0.2.10, garbage', $trusted ) === '' );
check( 'port on a v4 hop', $a::resolve( '10.0.0.5', '192.0.2.10:51234', $trusted ) === '192.0.2.10' );
check( 'bracketed v6 hop with port', $a::resolve( '10.0.0.5', '[2001:db8:1::7]:443', $trusted ) === '2001:db8:1::7' );
check( 'v6 trusted proxy', $a::resolve( '2001:db8:ffff::1', '192.0.2.10', $trusted ) === '192.0.2.10' );
check( 'mapped v6 REMOTE_ADDR folded', $a::resolve( '::ffff:192.0.2.10', null, $trusted ) === '192.0.2.10' );
check( 'invalid REMOTE_ADDR: unknown', $a::resolve( 'nonsense', '192.0.2.10', $trusted ) === '' );

// ---- signed links ---------------------------------------------------------------------------------------------
$t = 'expIpLoginToken';
$secret = str_repeat( 'ab', 32 );
$now = 1900000000;
$values = $t::issue( $secret, 'city-library', 120, '/articles/42', $now );
$link = $t::read( $values );
check( 'issued link reads', $link['reason'] === $t::OK );
check( 'issued link verifies', $t::verify( $link, $secret, 300, 30, $now ) === $t::OK );
check( 'verifies until it expires', $t::verify( $link, $secret, 300, 0, $now + 120 ) === $t::OK );
check( 'expired after expiry', $t::verify( $link, $secret, 300, 0, $now + 121 ) === $t::EXPIRED );
check( 'clock skew allowed', $t::verify( $link, $secret, 300, 30, $now + 150 ) === $t::OK );
check( 'clock skew bounded', $t::verify( $link, $secret, 300, 30, $now + 151 ) === $t::EXPIRED );
check( 'wrong secret', $t::verify( $link, str_repeat( 'cd', 32 ), 300, 30, $now ) === $t::BAD_SIGNATURE );
check( 'empty secret never verifies', $t::verify( $link, '', 300, 30, $now ) === $t::BAD_SIGNATURE );
$long = $t::read( $t::issue( $secret, 'city-library', 86400, '/', $now ) );
check( 'too long a validity refused', $t::verify( $long, $secret, 300, 30, $now ) === $t::TOO_LONG );
foreach ( array( 'i' => 'other-library', 'e' => (string)( $now + 9999 ), 'r' => '/admin', 'n' => 'AAAAAAAAAAAAAAAAAAAAAAAA' ) as $key => $value )
{
    $tampered = $values;
    $tampered[$key] = $value;
    check( "tampered $key refused", $t::verify( $t::read( $tampered ), $secret, 99999, 30, $now ) === $t::BAD_SIGNATURE );
}
$noPath = $values;
unset( $noPath['r'] );
check( 'missing path means "/" and breaks a signature made for another path', $t::verify( $t::read( $noPath ), $secret, 300, 30, $now ) === $t::BAD_SIGNATURE );
$missing = $values;
unset( $missing['s'] );
check( 'missing signature', $t::read( $missing )['reason'] === $t::MISSING );
$upper = $values;
$upper['s'] = strtoupper( $values['s'] );
check( 'signature must be lower-case hex', $t::read( $upper )['reason'] === $t::MALFORMED );
$short = $values;
$short['n'] = 'abc';
check( 'short nonce malformed', $t::read( $short )['reason'] === $t::MALFORMED );
$arrayValue = $values;
$arrayValue['i'] = array( 'x' );
check( 'array value refused', $t::read( $arrayValue )['reason'] === $t::MISSING );
foreach ( array( '//evil.example/', '/\\evil.example', 'https://evil.example/', 'relative', "/a\nb", '' ) as $bad )
{
    $badPath = $values;
    $badPath['r'] = $bad;
    $reason = $t::read( $badPath )['reason'];
    check( 'landing path refused: ' . addcslashes( $bad, "\n" ), $bad === '' ? $reason === $t::OK : $reason === $t::BAD_PATH );
}
check( 'clean path kept', $t::cleanPath( '/articles/42?page=2' ) === '/articles/42?page=2' );
check( 'canonical string', $t::canonical( 'x', 5, 'nnnn', '/' ) === "expiplogin-v1\nx\n5\nnnnn\n/" );
check( 'known signature (portal implementations compare against this)',
       $t::sign( 'secret', 'demo', 1900000000, 'abcdefghijklmnop', '/' ) === hash_hmac( 'sha256', "expiplogin-v1\ndemo\n1900000000\nabcdefghijklmnop\n/", 'secret' ) );
check( 'new secret is 64 hex', preg_match( '/^[0-9a-f]{64}$/', $t::newSecret() ) === 1 );
check( 'two secrets differ', $t::newSecret() !== $t::newSecret() );
check( 'fingerprint is short and stable', strlen( $t::fingerprint( $secret ) ) === 12 && $t::fingerprint( $secret ) === $t::fingerprint( $secret ) );
check( 'two nonces differ', $t::issue( $secret, 'a', 60, '/', $now )['n'] !== $t::issue( $secret, 'a', 60, '/', $now )['n'] );

// ---- matching institutions --------------------------------------------------------------------------------------
$m = 'expIpLoginMatcher';
$registry = array(
    array( 'id' => 1, 'identifier' => 'university', 'name' => 'University', 'user_id' => 10,
           'ranges' => $c::parseList( '10.20.0.0/16 2001:db8:100::/40' )['valid'], 'referer_enabled' => false, 'referer_hosts' => array() ),
    array( 'id' => 2, 'identifier' => 'physics', 'name' => 'Physics department', 'user_id' => 11,
           'ranges' => $c::parseList( '10.20.30.0/26' )['valid'], 'referer_enabled' => true, 'referer_hosts' => array( 'portal.example.edu', '*.library.example.org' ) ),
    array( 'id' => 3, 'identifier' => 'twin', 'name' => 'Same range', 'user_id' => 12,
           'ranges' => $c::parseList( '10.20.0.0/16' )['valid'], 'referer_enabled' => false, 'referer_hosts' => array() ),
);
check( 'narrower range wins', $m::byAddress( '10.20.30.5', $registry )['institution']['id'] === 2 );
check( 'outside the narrow range: the wide one', $m::byAddress( '10.20.30.64', $registry )['institution']['id'] === 1 );
check( 'equal ranges: lower id, independent of order', $m::byAddress( '10.20.99.1', array_reverse( $registry ) )['institution']['id'] === 1 );
check( 'v6 match', $m::byAddress( '2001:db8:1ff::1', $registry )['institution']['id'] === 1 );
check( 'no match', $m::byAddress( '192.0.2.1', $registry ) === null );
check( 'unknown address no match', $m::byAddress( '', $registry ) === null );
check( 'referer exact host', $m::byReferer( 'https://portal.example.edu/start', $registry )['id'] === 2 );
check( 'referer wildcard subdomain', $m::byReferer( 'https://www.library.example.org/x', $registry )['id'] === 2 );
check( 'referer wildcard is not the apex', $m::byReferer( 'https://library.example.org/x', $registry ) === null );
check( 'referer look-alike host refused', $m::byReferer( 'https://portal.example.edu.evil.example/', $registry ) === null );
check( 'referer suffix trick refused', $m::byReferer( 'https://evilportal.example.edu/', $registry ) === null );
check( 'referer userinfo trick refused', $m::byReferer( 'https://portal.example.edu@evil.example/', $registry ) === null );
check( 'referer over http refused by default', $m::byReferer( 'http://portal.example.edu/', $registry ) === null );
check( 'referer over http when allowed', $m::byReferer( 'http://portal.example.edu/', $registry, true )['id'] === 2 );
check( 'referer of an institution that has it off', $m::byReferer( 'https://portal.example.edu/', array( $registry[0] ) ) === null );
check( 'host list parsing', $m::parseHosts( "Portal.Example.edu\n*.lib.example.org, bad_host, *.\n" ) === array( 'portal.example.edu', '*.lib.example.org' ) );

// ---- where a sign-in may happen -----------------------------------------------------------------------------------
$g = 'expIpLoginGuard';
$admin = array( 'admin', 'admin4', 'editor' );
check( 'guard: disabled', $g::siteAccessDecision( false, 'site', array( 'site' ), array(), array( 'media' ), $admin ) === 'disabled' );
check( 'guard: allowed', $g::siteAccessDecision( true, 'site', array( 'site' ), array(), array( 'media', 'standard' ), $admin ) === '' );
check( 'guard: not listed', $g::siteAccessDecision( true, 'other', array( 'site' ), array(), array( 'media' ), $admin ) === 'not_listed' );
check( 'guard: empty list means nowhere', $g::siteAccessDecision( true, 'site', array(), array(), array( 'media' ), $admin ) === 'not_listed' );
check( 'guard: never list wins', $g::siteAccessDecision( true, 'site', array( 'site' ), array( 'site' ), array( 'media' ), $admin ) === 'never_listed' );
check( 'guard: admin design refused even when listed', $g::siteAccessDecision( true, 'admin', array( 'admin' ), array(), array( 'admin4l', 'admin4' ), $admin ) === 'admin_design' );
check( 'guard: admin design among the additional designs', $g::siteAccessDecision( true, 'mixed', array( 'mixed' ), array(), array( 'media', 'Editor' ), $admin ) === 'admin_design' );

// ---- rate window ------------------------------------------------------------------------------------------------
$r = 'expIpLoginRateLimit';
check( 'rate: first hit opens a window', $r::next( null, 1000, 60 ) === array( 'window_start' => 1000, 'hits' => 1 ) );
check( 'rate: counted inside the window', $r::next( array( 'window_start' => 1000, 'hits' => 4 ), 1059, 60 ) === array( 'window_start' => 1000, 'hits' => 5 ) );
check( 'rate: new window after it ends', $r::next( array( 'window_start' => 1000, 'hits' => 99 ), 1060, 60 ) === array( 'window_start' => 1060, 'hits' => 1 ) );

// ---- settings ---------------------------------------------------------------------------------------------------
eZINI::$data = array( 'General' => array( 'Enabled' => 'enabled' ), 'SiteAccess' => array( 'AllowedList' => array( '', 'site', ' ' ) ) );
check( 'config: enabled', expIpLoginConfig::on( 'General', 'Enabled' ) );
check( 'config: list without empty entries', expIpLoginConfig::listOf( 'SiteAccess', 'AllowedList' ) === array( 'site' ) );
check( 'config: default', expIpLoginConfig::int( 'Registry', 'TTL', 300 ) === 300 );

// ---- single-use links: the primary key decides a race ----------------------------------------------------------
// A stand-in database with the primary key ( institution_id, nonce ). "race" makes the SELECT see nothing, as when
// two requests with the same link both read before either inserts.
class eZDBException extends Exception {}
class eZDB
{
    const ERROR_HANDLING_STANDARD = 1;
    const ERROR_HANDLING_EXCEPTIONS = 2;
    public static $db;
    public static function instance() { return self::$db; }
}
class testNonceDB
{
    public $rows = array();
    public $race = false;
    protected $errorHandling = eZDB::ERROR_HANDLING_STANDARD;
    public function setErrorHandling( $mode ) { $this->errorHandling = $mode; }
    public function mode() { return $this->errorHandling; }
    public function escapeString( $s ) { return addslashes( $s ); }
    public function begin() {}
    public function commit() {}
    public function arrayQuery( $sql )
    {
        preg_match( "/institution_id = (\d+) AND nonce = '([^']*)'/", $sql, $m );
        return !$this->race && isset( $this->rows[$m[1] . '|' . $m[2]] ) ? array( array( 'nonce' => $m[2] ) ) : array();
    }
    public function query( $sql )
    {
        preg_match( "/VALUES \( (\d+), '([^']*)'/", $sql, $m );
        $key = $m[1] . '|' . $m[2];
        if ( isset( $this->rows[$key] ) )
        {
            if ( $this->errorHandling === eZDB::ERROR_HANDLING_EXCEPTIONS )
                throw new eZDBException( 'Duplicate entry', 1062 );
            return false;
        }
        $this->rows[$key] = true;
        return true;
    }
}
require_once $root . '/classes/expiploginservice.php';
$useNonce = new ReflectionMethod( 'expIpLoginService', 'useNonce' );
if ( PHP_VERSION_ID < 80100 )
    $useNonce->setAccessible( true );
eZDB::$db = new testNonceDB();
check( 'nonce: first use', $useNonce->invoke( null, 7, 'abc', 1000 ) === true );
check( 'nonce: replay refused', $useNonce->invoke( null, 7, 'abc', 1000 ) === false );
check( 'nonce: same nonce, other institution', $useNonce->invoke( null, 8, 'abc', 1000 ) === true );
eZDB::$db->race = true;
check( 'nonce: parallel replay refused by the key', $useNonce->invoke( null, 7, 'abc', 1000 ) === false );
check( 'nonce: error handling restored', eZDB::$db->mode() === eZDB::ERROR_HANDLING_STANDARD );
check( 'nonce: new nonce during a race passes', $useNonce->invoke( null, 7, 'def', 1000 ) === true );

echo ( $fail ? "FAIL: $fail of $count checks failed\n" : "PASS: all $count checks\n" );
exit( $fail ? 1 : 0 );

# Using exp_ip_login

## The institution account

An institution signs in as an ordinary user. A good setup:

1. A user group **Institutions** under Users, with a role that reads the subscribed sections (content/read with
   a Section limitation) and may sign in on the public siteaccesses (user/login with a SiteAccess limitation).
2. One user per institution in that group, with a descriptive name ("City Library") and a long random password
   that nobody is told. No one ever types it: the account is only reached through exp_ip_login.

An account that holds a function of `[Account] RefusedFunctionList[]` (by default setup/administrate,
setup/setup, content/edit, content/remove), with or without limitations, is refused when the institution is saved
and at every sign-in. Members share the account; it must not administrate or change content. content/create is
not in the default list because the anonymous role of many sites holds it for comments and forms; add it when
institution sessions must not post either.

In an institution session the views of `[Session] BlockedViews[]` (password, profile, settings, sessions) lead to
a page that explains the account is shared and offers the personal sign-in.

## Adding an institution

Admin: **expiplogin/list**, "New institution".

| Field | Meaning |
|-------|---------|
| Name | Shown in the admin and in the banner ("Access provided by City Library") |
| Identifier | Lower-case, digits, `-`, `_`. The portal puts it into its links (`i=`) |
| Account | The login or user object ID of the institution account |
| Address ranges | One per line, IPv4 or IPv6, single address or CIDR (`192.0.2.0/24`, `2001:db8:1200::/40`); `#` starts a comment |
| Accept signed links | Members off the network come through the portal |
| Referer sign-in | The weak mode; only works when `[Referral] RefererSignIn=enabled` for the whole site |

The same from the console:

```bash
./console ext:exp_ip_login:institution add city-library --name="City Library" --account=city-library \
    --ranges="192.0.2.0/24 2001:db8:1200::/40"
./console ext:exp_ip_login:institution list
./console ext:exp_ip_login:check 192.0.2.44                  # MATCH 192.0.2.44 -> city-library (192.0.2.0/24)
```

Ranges wider than `[AddressSignIn] MinimumPrefixIPv4` (/8) or `MinimumPrefixIPv6` (/32) are refused: a typo such
as `/2` would sign in a quarter of the internet. When ranges of two institutions overlap, the narrower one wins.

## How a visit goes

**From the network.** The first anonymous page view on an allowed siteaccess makes one round trip with a test
cookie (`expiplogin_probe`); a browser comes back with it and is signed in, the kernel redirects to the same page,
and the visitor reads as the institution. A client that keeps no cookies stays anonymous, and a sign-in whose
session does not come back (a server without the extension answered, a cookie was dropped) is not tried again
for that browser for a minute, so there is never a redirect loop. The extension's own pages (`/expiplogin/...`)
are never signed in by the hook.

The decision is made in two places that give the same answer: the kernel's single sign-on hook, and the
extension's `request/input` listener, which signs the visitor in and redirects to the same address. The listener
covers persistent PHP servers (Velocity) and requests for which the kernel never asks the hook.

Behind a reverse proxy on the same machine (nginx in front of a persistent PHP server, for example) the
connection comes from `127.0.0.1`. Either set the kernel's `ClientIpByCustomHTTPHeader` and `TrustedProxies[]`,
or let the extension read the header from that proxy only:

```ini
[ClientAddress]
Source=own
HeaderName=X-Forwarded-For
TrustedProxies[]
TrustedProxies[]=127.0.0.1
TrustedProxies[]=::1
``` Members who sign in with
their own account replace the institution session as usual. "Sign out" keeps the visitor anonymous for
`[AddressSignIn] OptOutSeconds` (8 hours); visiting `/expiplogin/enter` ends that early.

**Through the portal.** The institution's portal (catalogue, intranet, learning platform) signs its own members
in, then builds a fresh link for each of them:

```
https://www.example.com/expiplogin/enter?i=city-library&e=1900000300&n=Zx81...&r=%2Farticles%2F42&s=4c1f...
```

| Value | Meaning |
|-------|---------|
| `i` | The institution's identifier on this site |
| `e` | Unix time when the link stops working; at most `[Referral] MaxLifetime` (300 s) ahead |
| `n` | A random nonce, 16 to 64 characters of `A-Z a-z 0-9 _ -`; with `SingleUse=enabled` each works once |
| `r` | The path to land on, inside the siteaccess the link points at (default `/`) |
| `s` | HMAC-SHA256, lower-case hex, of the five lines `expiplogin-v1`, `i`, `e`, `n`, `r` joined with `\n`, keyed with the institution's secret |

A refused link shows "This access link did not work" (403) and offers the normal sign-in; the reason is only in
the log. A successful one redirects to the landing path without the link's values, so they never reach the
landing page's address, history or Referer.

### Portal code

The secret comes from "Generate the secret" on the institution's edit page (shown once) or
`./console ext:exp_ip_login:institution secret city-library`. It stays on the portal's server; never put it in a
browser.

PHP:

```php
function exp_institution_link( $site, $identifier, $secret, $path = '/', $lifetime = 120 )
{
    $expires = time() + $lifetime;
    $nonce = rtrim( strtr( base64_encode( random_bytes( 18 ) ), '+/', '-_' ), '=' );
    $signature = hash_hmac( 'sha256', "expiplogin-v1\n$identifier\n$expires\n$nonce\n$path", $secret );
    return rtrim( $site, '/' ) . '/expiplogin/enter?' . http_build_query(
        array( 'i' => $identifier, 'e' => $expires, 'n' => $nonce, 'r' => $path, 's' => $signature ),
        '', '&', PHP_QUERY_RFC3986 );
}
```

Python:

```python
import hashlib, hmac, secrets, time, urllib.parse

def exp_institution_link(site, identifier, secret, path="/", lifetime=120):
    expires = int(time.time()) + lifetime
    nonce = secrets.token_urlsafe(18)
    message = f"expiplogin-v1\n{identifier}\n{expires}\n{nonce}\n{path}".encode()
    signature = hmac.new(secret.encode(), message, hashlib.sha256).hexdigest()
    query = urllib.parse.urlencode({"i": identifier, "e": expires, "n": nonce, "r": path, "s": signature})
    return site.rstrip("/") + "/expiplogin/enter?" + query
```

Shell (for a quick test):

```bash
i=city-library; e=$(( $(date +%s) + 120 )); n=$(head -c 18 /dev/urandom | base64 | tr '+/' '-_' | tr -d '='); r=/
s=$(printf 'expiplogin-v1\n%s\n%s\n%s\n%s' "$i" "$e" "$n" "$r" | openssl dgst -sha256 -hmac "$SECRET" -r | cut -d' ' -f1)
echo "https://www.example.com/expiplogin/enter?i=$i&e=$e&n=$n&r=%2F&s=$s"
```

On this site, `./console ext:exp_ip_login:link city-library --path=/articles --base=https://www.example.com`
prints a link made the same way, for testing.

### Sign-in by address with a landing path

`/expiplogin/enter?r=/articles` without the signed values signs a visitor in by address (when it matches) and
redirects to the path. Use it as the institution's "start here" link when the site's anonymous pages come from a
cache in front of PHP.

## The admin pages

- **expiplogin/list**: the institutions (account, ranges, portal link and key fingerprint, Referer hosts, last
  match with method and range, number of sign-ins), whether automatic sign-in is on and where, the address of
  your own browser as the site sees it, and an address tester.
- **expiplogin/edit/<id>**: the form; "Generate a new secret" shows the secret once; removing an institution keeps
  its user account and log.
- **expiplogin/log**: every automatic sign-in and every refusal (unknown institution, bad signature, expired,
  replayed, account refused, rate limited), filterable by institution. `[Log] Address` keeps the full address,
  only its network (/24, /48) or nothing; `[Log] RetentionDays` (90) ends it.

The policy **expiplogin/administrate** gives access to the three pages.

## Template fetch

```
{def $institution = fetch( 'expiplogin', 'current' )}
{if $institution}Access provided by {$institution.name|wash}{/if}
```

`false` for anonymous visitors and personal accounts. Do not use it inside a cache-block whose keys do not
include the user.

## Console

| Command | What it does |
|---------|--------------|
| `ext:exp_ip_login:schema --check / --install / --print=postgresql / --write-files` | The tables |
| `ext:exp_ip_login:institution list / add / ranges / secret / links / enable / disable / remove` | Institutions |
| `ext:exp_ip_login:check <address> [--remote= --forwarded= --trusted=]` | Which institution an address matches; how a proxied request resolves |
| `ext:exp_ip_login:link <identifier> [--path= --lifetime= --base=]` | A signed link for testing |
| `ext:exp_ip_login:cron` | The clean-up, once, with a report |

# Exponential Institution Sign-in (exp_ip_login)

Libraries, schools, universities and companies subscribe once; their members read the subscribed material
without creating accounts. exp_ip_login signs a visitor in as the **institution's account** when

- the visitor comes from one of the institution's **address ranges** (IPv4 and IPv6, single addresses or CIDR
  blocks), with forwarded headers believed only from **trusted proxies**, or
- the visitor follows a **signed link from the institution's own portal** (HMAC-SHA256, expires within minutes,
  works once), which covers members working from home, or
- optionally and off by default, the browser's **Referer** names the institution's portal host. This is a weak
  mode: any client can forge a Referer (see [SECURITY.md](SECURITY.md)).

The institution account is an ordinary user. Members who have a personal account still sign in with it as usual,
on top of the institution session. Automatic sign-in never happens on a siteaccess that uses an administration
design, and the account it signs in as may not hold editing or administration rights.

## What the kernel already gives you

Exponential 6 already does part of this, and exp_ip_login builds on it rather than replacing it:

| Need | Built in | exp_ip_login adds |
|------|----------|-------------------|
| The visitor's real address behind a proxy | `site.ini [HTTPHeaderSettings] TrustedProxies[]` and `ClientIpByCustomHTTPHeader`; `eZSys::clientIP()` reads the header only from listed proxies, right to left | Uses it (`[ClientAddress] Source=auto`), shows the result on the admin page, and has its own resolver for kernels without it |
| Allowing or refusing a request by address | Request rules (`ip` condition, `doc/eng-us/bc/6.0/view_full_security.md`) | Signing the request in as an account, instead of only allowing or refusing it |
| Signing someone in without a form | `[UserSettings] SingleSignOnHandlerArray[]` (called for every anonymous visitor) and `LoginHandler[]` (for `RequireUserLogin=true`) | A handler for both (`IpLogin`) |
| What an account may read | Roles and policies, user groups | Refuses institution accounts that hold editing or administration functions |

## Features

- IPv4 and IPv6 ranges with any prefix length; IPv4-mapped IPv6 addresses match their IPv4 range; overlapping
  ranges resolve to the narrowest (a department inside a university).
- Proxy handling: the kernel's trusted-proxy list, or exp_ip_login's own list for older kernels. A forwarded
  header from anyone else is ignored.
- Signed portal links: `/expiplogin/enter?i=&e=&n=&r=&s=`, HMAC-SHA256 with a per-institution secret, bounded
  lifetime, single use, landing path inside the site only (no open redirect). Portal code in PHP, Python and the
  shell in [doc/USAGE.md](doc/USAGE.md).
- Never on administration siteaccesses (explicit allow list, deny list, and a hard check of the design).
- Browsers only: a cookie round trip before the first sign-in by address, so crawlers and scripts on a campus
  network never create a session per request.
- "Sign out" works on a campus network (an opt-out cookie keeps the visitor anonymous for a while).
- Institution sessions cannot change the shared account's password or profile.
- Rate limits for automatic sign-ins per address and for refused links (429 after the limit).
- Admin pages: institutions with ranges, portal link, last match and counts; your own address as the site sees
  it; an address tester; the sign-in log. The kernel's audit trail receives the same events.
- Console commands for everything, a cron part for the clean-up, request-shield rules.

## Install

```bash
composer require se7enxweb/exp_ip_login
```

Activate it in `settings/override/site.ini.append.php`:

```ini
[ExtensionSettings]
ActiveExtensions[]=exp_ip_login
```

Then create the tables, regenerate the autoloads and clear the caches:

```bash
php bin/php/ezpgenerateautoloads.php -e
./console ext:exp_ip_login:schema --install
php bin/php/ezcache.php --clear-all
```

Nothing is signed in yet: see [doc/INSTALL.md](doc/INSTALL.md) for the settings (enable it, name the public
siteaccesses, check the proxy setup) and [doc/USAGE.md](doc/USAGE.md) for adding institutions and the portal side.

## Configuration in short

`settings/override/exp_ip_login.ini.append.php`:

```ini
[General]
Enabled=enabled

[SiteAccess]
AllowedList[]
AllowedList[]=site
```

Every setting is described in [settings/exp_ip_login.ini.append.php](settings/exp_ip_login.ini.append.php).

## Usage in short

1. Create a user for the institution (for example in a user group "Institutions" whose role reads the
   subscribed sections), with a long random password nobody knows.
2. Admin, `expiplogin/list`, "New institution": name, identifier, the account, the ranges.
3. For members off campus: switch on signed links, generate the secret, give it to the institution's portal
   administrator together with the portal code from [doc/USAGE.md](doc/USAGE.md).
4. Optionally show who a visitor reads as: `{include uri='design:expiplogin/banner.tpl'}` in the pagelayout.

## Compatibility

| Exponential | PHP | Status |
|-------------|-----|--------|
| 6.x | 7.4 - 8.6 | Supported, tested on 6.0.15 |

Older installs (4.7, 5.4 legacy): the single sign-on hook and login handlers exist there too, so the extension
works; set `[ClientAddress] Source=own` and list your proxies in exp_ip_login.ini, because the `clientIP()` of
those kernels believed a forwarded header from anyone. The kernel audit trail is not there; the extension's own
log is.

## Tests

```bash
php tests/run.php
```

Kernel-free tests of range matching (IPv4, IPv6, edge masks), proxy resolution, link signing and expiry,
Referer hosts, the siteaccess guard and the rate window.

## License

GNU General Public License v2.0 or later, see [LICENSE](LICENSE). Copyright (C) 1998 - 2026 Exponential
Foundation and 7x.

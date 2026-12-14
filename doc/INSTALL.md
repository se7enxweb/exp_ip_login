# Installing exp_ip_login

## 1. Get the code and activate it

```bash
composer require se7enxweb/exp_ip_login
```

`settings/override/site.ini.append.php`:

```ini
[ExtensionSettings]
ActiveExtensions[]=exp_ip_login
```

```bash
php bin/php/ezpgenerateautoloads.php -e
./console ext:exp_ip_login:schema --install     # creates expiplogin_institution, _log, _nonce, _rate
php bin/php/ezcache.php --clear-all
```

The SQL is also in `sql/<engine>/schema.sql` (MySQL/MariaDB, PostgreSQL, SQLite) and `share/db_schema.dba` for
those who install by hand. Reload PHP-FPM (or restart a persistent PHP server) so new classes are seen.

With the extension active, the kernel's single sign-on hook calls exp_ip_login for anonymous visitors, but it does
nothing until the next steps: `[General] Enabled` is `disabled` and no siteaccess is allowed.

## 2. Check what address the site sees

Open the admin page **expiplogin/list**. "Your address as this site sees it" must show your own public address,
not the one of a proxy, load balancer or CDN in front of the site. If it shows the proxy, every visitor looks the
same and a range would sign in everybody, so fix it first, in site.ini (the kernel's own setting):

```ini
[HTTPHeaderSettings]
ClientIpByCustomHTTPHeader=X-Forwarded-For
TrustedProxies[]
TrustedProxies[]=10.0.0.0/8          # your load balancers, addresses or CIDR ranges
TrustedProxies[]=2001:db8:ffff::/48
```

The header is then read only for a connection from a listed proxy, from the right; a visitor who sends their own
`X-Forwarded-For` gains nothing. See `doc/eng-us/bc/6.0/trusted-proxies.md` of the kernel. Behind a CDN, list the
CDN's published address ranges or let the web server restore the address (Apache `mod_remoteip`, nginx
`real_ip`), which also corrects `REMOTE_ADDR`.

On a kernel without trusted-proxy support (`eZTrustedProxy` missing), use exp_ip_login's own resolver:

```ini
# settings/override/exp_ip_login.ini.append.php
[ClientAddress]
Source=own
HeaderName=X-Forwarded-For
TrustedProxies[]
TrustedProxies[]=10.0.0.0/8
```

## 3. Switch it on for the public siteaccesses

`settings/override/exp_ip_login.ini.append.php`:

```ini
[General]
Enabled=enabled

[SiteAccess]
AllowedList[]
AllowedList[]=site
AllowedList[]=site_de
```

Administration siteaccesses are never signed in automatically, even when listed: any siteaccess whose
`SiteDesign` or `AdditionalSiteDesignList[]` contains a design of `[SiteAccess] AdminDesignList[]` is refused.
Add your own administration designs to that list if they have other names.

## 4. Siteaccesses with RequireUserLogin=true

On an intranet-style siteaccess the kernel sends every anonymous visitor to the sign-in form before any single
sign-on hook runs. Add the login handler there, before `standard`:

```ini
# settings/siteaccess/intranet/site.ini.append.php
[UserSettings]
LoginHandler[]
LoginHandler[]=IpLogin
LoginHandler[]=standard
```

Keep every handler you already use (two-factor handlers included) in the list. `IpLogin` never accepts a
password; it only signs in a request that matches an institution.

## 5. Cron part

```bash
php runcronjobs.php -q expiplogin     # hourly: log retention, used nonces, old rate counters
```

A systemd timer is the recommended way (`OnCalendar=hourly`).

## 6. Optional

- **request-shield**: include `rules/exp-ip-login.rules` (a per-visitor budget on `/expiplogin/enter` and the
  query values it takes); on a site whose rules allow POST only at listed paths, `rules/exp-ip-login-admin.rules`
  as well.
- **Banner**: `{include uri='design:expiplogin/banner.tpl'}` in the pagelayout shows "Access provided by ..."
  with a link to the personal sign-in, for institution sessions only.
- **Stylesheets**: the public pages use `expiplogin_front.css` (design.ini `[StylesheetSettings]
  CSSFileList[]`); if your pagelayout loads a different list, add the file there.

## 7. Full-page caches

An anonymous page served by a cache in front of PHP (Varnish, a CDN, a static cache) never reaches the sign-in
hook. Either keep the institution's visitors out of that cache (a cache rule on their ranges), or have the
institution link to `/expiplogin/enter?r=/` once: that address is never cached and signs the visitor in by
address before redirecting.

## Removing it

Remove the institutions (or leave them), take `ActiveExtensions[]=exp_ip_login` out, regenerate the autoloads,
clear the caches. The tables can then be dropped: `expiplogin_institution`, `expiplogin_log`,
`expiplogin_nonce`, `expiplogin_rate`.

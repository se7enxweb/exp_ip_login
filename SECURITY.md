# Security of exp_ip_login

## Reporting a problem

Please report security problems privately, not in a public issue:

- GitHub: <https://github.com/se7enxweb/exp_ip_login/security/advisories/new> (private vulnerability report), or
- email: info@se7enx.com, subject starting with `[exp_ip_login security]`.

Give the version, the setup (proxies, siteaccesses) and the steps. You get an acknowledgement within 3 working
days, and a fixed release before the details are made public.

## What the extension relies on, and what it does about it

**The visitor's address.** Sign-in by address is only as good as the address. Behind a proxy, load balancer or
CDN that is not listed as trusted, every visitor has the proxy's address, and a range that contains it signs in
everyone. Check "Your address as this site sees it" on expiplogin/list before adding a range. A forwarded header
is believed only for a connection from a listed proxy, and read from the right, so a visitor cannot claim an
address by sending `X-Forwarded-For` themselves. Ranges wider than /8 (IPv4) or /32 (IPv6) are refused.

**Signed links.** HMAC-SHA256 over the institution, expiry, nonce and landing path, with a 256-bit secret per
institution, compared in constant time. A link cannot be altered, is valid for at most `[Referral] MaxLifetime`
seconds, and with `SingleUse=enabled` works once. The landing path must stay on the site (no scheme, no host, no
`//`), so a link cannot be turned into an open redirect. A refused link does not tell the visitor why. Refused
links count against the visitor's address: after `[RateLimit] FailureLimit` the address gets 429 for the rest of
the window. The secret is shown once; the admin shows only a fingerprint afterwards. Anyone who has the secret
can sign in as the institution: keep it on the portal's server, never in a page or a script a browser loads.

**The Referer mode is weak by design.** A Referer header is written by the client. Any script, browser extension
or command line tool can send `Referer: https://portal.example.edu/`, browsers often strip it, and it says nothing
about who follows the link. It is off for the whole site by default (`[Referral] RefererSignIn=disabled`) and per
institution. Use it only for material whose exposure does no harm, and prefer signed links.

**The account.** The institution account is shared by everyone on a network. An account that holds any function
of `[Account] RefusedFunctionList[]` (administration and content editing by default) is refused, and an
institution session cannot open the views of `[Session] BlockedViews[]` (password, profile, sessions). Give the
account a long random password nobody knows.

**Administration.** Automatic sign-in only happens on the siteaccesses of `[SiteAccess] AllowedList[]`, never on
those of `NeverList[]`, and never on a siteaccess whose designs include one of `AdminDesignList[]`, whatever the
lists say.

**Sessions.** A sign-in goes through the kernel (`eZUser`), which starts a new session id. Only GET and HEAD
requests are signed in by address. Clients that keep no cookies are never signed in, and the number of automatic
sign-ins per address is limited, so the session table cannot be flooded from an institution's network.

**Logs.** The log names institutions, methods, results and (by `[Log] Address`) the address; never a secret or
a whole link. The query string of a link is not logged.

## Supported versions

| Version | Supported |
|---------|-----------|
| 1.0.x | Yes |

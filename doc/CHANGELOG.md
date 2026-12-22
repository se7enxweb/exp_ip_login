# Changelog of exp_ip_login

## 1.0.1

- Updated: a single-use signed link is decided by the nonce table's primary key, so the same link replayed in
  parallel signs in only once (security fix).

## 1.0.0

- Added: Institutions (a name, an identifier, an ordinary user account) whose members are signed in
  automatically as that account.
- Added: Sign-in by address: IPv4 and IPv6 ranges of any prefix, IPv4-mapped IPv6 matched as IPv4, the narrowest
  of overlapping ranges wins, ranges wider than /8 and /32 refused.
- Added: The visitor's address from the kernel's trusted-proxy setting, or from the extension's own list on
  kernels without it; a forwarded header from anyone else is ignored.
- Added: Signed portal links (`/expiplogin/enter`): HMAC-SHA256, bounded lifetime, single use, landing path on
  the site only; portal code in PHP, Python and the shell.
- Added: Optional Referer sign-in, off by default and documented as spoofable.
- Added: The kernel's single sign-on hook (`SingleSignOnHandlerArray[]=IpLogin`) and a login handler for
  siteaccesses with `RequireUserLogin=true` (`LoginHandler[]=IpLogin`).
- Added: Never on administration siteaccesses (allow list, deny list, design check); accounts with editing or
  administration functions refused; institution sessions kept out of the password and profile views.
- Added: A cookie round trip before the first sign-in by address, an opt-out after sign-out, rate limits for
  automatic sign-ins and refused links.
- Added: Admin pages for institutions (ranges, portal link, last match), the visitor's own address and an
  address tester, and the sign-in log; events in the kernel's audit trail.
- Added: Console commands (schema, institution, check, link, cron), the cron part `expiplogin`, request-shield
  rules, the banner include and the fetch function `fetch( 'expiplogin', 'current' )`.

<?php /* #?ini charset="utf-8"?

# exp_ip_login: institution sign-in by address range or signed portal link.
# Copy the lines you change to settings/override/exp_ip_login.ini.append.php or to a siteaccess folder;
# never edit this file in place. The institutions themselves are kept in the database (admin page
# expiplogin/list, or ./console ext:exp_ip_login:institution).

[General]
# enabled: automatic sign-in works on the siteaccesses of [SiteAccess] AllowedList[]. disabled: nothing
# happens anywhere; the admin pages still work, so institutions can be prepared first.
Enabled=disabled

[SiteAccess]
# The siteaccesses on which visitors are signed in automatically (by address, link or Referer). Name each
# public siteaccess explicitly; an empty list means nowhere.
AllowedList[]
# Never on these, whatever AllowedList[] says.
NeverList[]
# Never on a siteaccess whose SiteDesign or AdditionalSiteDesignList[] contains one of these designs: a shared
# account must not open an administration interface, even when a siteaccess is listed above by mistake.
AdminDesignList[]
AdminDesignList[]=admin
AdminDesignList[]=admin2
AdminDesignList[]=admin3
AdminDesignList[]=admin4
AdminDesignList[]=admin4l
AdminDesignList[]=adminui
AdminDesignList[]=editor

[ClientAddress]
# How the visitor's address is worked out:
#   auto    kernel where the kernel resolves forwarded headers only from trusted proxies (Exponential 6:
#           site.ini [HTTPHeaderSettings] TrustedProxies[] and ClientIpByCustomHTTPHeader), own elsewhere
#   kernel  eZSys::clientIP()
#   own     REMOTE_ADDR, or the header named by HeaderName when REMOTE_ADDR is one of TrustedProxies[] below
#   remote  REMOTE_ADDR only (no proxy in front of the site)
# Behind a proxy or load balancer that is not trusted, every visitor has the proxy's address: check the address
# shown on expiplogin/list before adding a range.
Source=auto
# own only: the forwarded header and the proxies allowed to set it (addresses or CIDR ranges, IPv4 and IPv6).
# The header is read from the right; entries of listed proxies are skipped and the first other one is the
# visitor. A header from anyone else is ignored.
HeaderName=X-Forwarded-For
TrustedProxies[]

[AddressSignIn]
# enabled: an address inside an institution's ranges signs in automatically.
Enabled=enabled
# enabled: before the first automatic sign-in the visitor makes one round trip with a test cookie. A client that
# keeps no cookies (a crawler on the campus network, a script) then stays anonymous instead of getting a new
# session on every request.
CookieProbe=enabled
# After "Sign out" the visitor stays anonymous for this many seconds (cookie expiplogin_optout); visiting
# /expiplogin/enter ends it early. 0: sign-out is followed by an automatic sign-in on the next page.
OptOutSeconds=28800
# The widest range an institution may hold. A typo such as 10.0.0.0/2 would sign in a quarter of the internet.
MinimumPrefixIPv4=8
MinimumPrefixIPv6=32

[Referral]
# Signed portal links (/expiplogin/enter?i=&e=&n=&r=&s=): the longest validity a link may claim, in seconds.
# The portal makes a fresh link for each member and page view; a few minutes is plenty.
MaxLifetime=300
# Clock difference accepted between the portal's server and this one, seconds.
ClockSkew=30
# enabled: each link works once (its nonce is kept until it expires). disabled: a link works until it expires.
SingleUse=enabled
# The weak mode: enabled signs in visitors whose Referer header names a host of an institution that switched
# it on. Any client can forge a Referer, browsers often strip it, and it proves nothing about who follows the
# link. Leave it disabled unless the material is meant to be reachable by anyone who knows the trick.
RefererSignIn=disabled
# enabled: a plain http:// Referer counts too (it can be altered on the way). Only with RefererSignIn=enabled.
RefererAllowHttp=disabled

[Account]
# An institution account holding any of these functions, with or without limitations, is refused (on save and
# at sign-in): it is shared by everyone on a network and must not administrate or change content.
# module/function as in role policies. content/create is not listed by default because the anonymous role of
# many sites holds it for comments and forms; add it when institution sessions must not post either.
RefusedFunctionList[]
RefusedFunctionList[]=setup/administrate
RefusedFunctionList[]=setup/setup
RefusedFunctionList[]=content/edit
RefusedFunctionList[]=content/remove

[Session]
# Views an institution session cannot use (module/view, or module/* for the whole module). They lead to
# /expiplogin/shared, which offers the personal sign-in.
BlockedViews[]
BlockedViews[]=user/password
BlockedViews[]=user/edit
BlockedViews[]=user/setting
BlockedViews[]=user/sessions

[RateLimit]
# Automatic sign-ins of one address per window. A campus behind one NAT address signs in many members, so keep
# it generous; it is there to stop a client that drops its session cookie on every request. 0: no limit.
SignInLimit=600
SignInWindow=3600
# Refused signed links of one address per window; after that the address gets 429 until the window ends.
FailureLimit=10
FailureWindow=900

[Log]
# How much of the visitor's address the sign-in log keeps: full, network (IPv4 /24, IPv6 /48) or none.
Address=full
# Log rows older than this are removed by the cron part "expiplogin".
RetentionDays=90

[Registry]
# The compiled list of institutions is rebuilt at least this often (seconds), and at once after any change.
TTL=300
# Seconds a running PHP process keeps the list in memory between requests (persistent workers).
Memo=5

*/ ?>

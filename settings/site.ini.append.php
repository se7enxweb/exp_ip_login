<?php /* #?ini charset="utf-8"?

# exp_ip_login: what the extension adds to site.ini. Nothing here signs anyone in: exp_ip_login.ini
# [General] Enabled and [SiteAccess] AllowedList[] decide that.

[UserSettings]
# The kernel's single sign-on hook: for an anonymous visitor eZUser asks class eZIpLoginSSOHandler, which signs
# in an institution's account when the address (or a signed link, or the optional Referer mode) matches.
SingleSignOnHandlerArray[]=IpLogin
# Where eZUserLoginHandler finds login_handler/eziploginuser.php. Add LoginHandler[]=IpLogin before
# LoginHandler[]=standard on a siteaccess with RequireUserLogin=true (see doc/INSTALL.md); it is not added here,
# because an override that lists LoginHandler[] replaces the whole list anyway.
ExtensionDirectory[]=exp_ip_login

[RoleSettings]
# The landing of portal links and the notice of a shared account decide for themselves who may use them.
PolicyOmitList[]=expiplogin/enter
PolicyOmitList[]=expiplogin/shared

[SiteAccessSettings]
# Reachable on a siteaccess with RequireUserLogin=true too: that is where an intranet's members arrive.
AnonymousAccessList[]=expiplogin/enter
AnonymousAccessList[]=expiplogin/shared

[Event]
# Signing out sets the opt-out cookie; an institution session is kept out of [Session] BlockedViews[].
Listeners[]=request/input@expIpLoginService::requestInput

[Cache]
CacheItems[]=expiplogin

# The compiled list of institutions (var/<site>/cache/expiplogin/registry.cache): ezcache.php --clear-id=expiplogin.
# It is dropped by itself whenever an institution changes.
[Cache_expiplogin]
name=Institution sign-in registry
id=expiplogin
tags[]=user
class=expIpLoginRegistry
purgeClass=expIpLoginRegistry

*/ ?>

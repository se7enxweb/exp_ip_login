{* A line for a pagelayout: who this visitor reads as, when the session belongs to an institution.
   {include uri='design:expiplogin/banner.tpl'}
   Not shown to personal accounts or anonymous visitors. Do not include it in a block that is cached for every
   visitor (cache-block without the user in its keys). *}
{def $expiplogin_current = fetch( 'expiplogin', 'current' )}
{if $expiplogin_current}
<div class="expiplogin-banner" role="note">
    <span>{'Access provided by %name'|i18n( 'extension/exp_ip_login', '', hash( '%name', $expiplogin_current.name|wash ) )}</span>
    <a href={'user/login'|ezurl}>{'Sign in with your own account'|i18n( 'extension/exp_ip_login' )}</a>
</div>
{/if}
{undef $expiplogin_current}

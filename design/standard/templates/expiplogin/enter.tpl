{* expiplogin/enter when it does not redirect. Variables: status (refused, no_match, limited), landing_url.
   The page never says why a link was refused: the reason is in the log. *}
<div class="expiplogin-notice" role="status">
{switch match=$status}
{case match='limited'}
    <h1 class="expiplogin-notice-title">{'Too many attempts'|i18n( 'extension/exp_ip_login' )}</h1>
    <p>{'Please wait a few minutes before you follow the link again.'|i18n( 'extension/exp_ip_login' )}</p>
{/case}
{case match='no_match'}
    <h1 class="expiplogin-notice-title">{'No institution access from here'|i18n( 'extension/exp_ip_login' )}</h1>
    <p>{'Your connection does not come from the network of a subscribing institution. Use the link on your institution\'s portal, or sign in with your own account.'|i18n( 'extension/exp_ip_login' )}</p>
{/case}
{case}
    <h1 class="expiplogin-notice-title">{'This access link did not work'|i18n( 'extension/exp_ip_login' )}</h1>
    <p>{'Links from your institution\'s portal work once and only for a short time. Go back to the portal and follow the link again, or sign in with your own account.'|i18n( 'extension/exp_ip_login' )}</p>
{/case}
{/switch}
    <p class="expiplogin-notice-actions">
        <a class="expiplogin-button" href={'user/login'|ezurl}>{'Sign in'|i18n( 'extension/exp_ip_login' )}</a>
        {if $landing_url}<a href={$landing_url|ezurl}>{'Continue without signing in'|i18n( 'extension/exp_ip_login' )}</a>{else}<a href={'/'|ezurl}>{'Front page'|i18n( 'extension/exp_ip_login' )}</a>{/if}
    </p>
</div>

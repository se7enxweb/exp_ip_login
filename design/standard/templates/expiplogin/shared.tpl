{* expiplogin/shared: an institution session tried a view of [Session] BlockedViews[].
   Variables: institution (id, name, method) or false. *}
<div class="expiplogin-notice" role="status">
    <h1 class="expiplogin-notice-title">{'This is a shared institution account'|i18n( 'extension/exp_ip_login' )}</h1>
    {if $institution}
    <p>{'You are reading with the access of %name. Its profile and password are not yours to change.'|i18n( 'extension/exp_ip_login', '', hash( '%name', $institution.name|wash ) )}</p>
    {else}
    <p>{'Its profile and password are not yours to change.'|i18n( 'extension/exp_ip_login' )}</p>
    {/if}
    <p>{'Sign in with your own account to manage your profile; your institution\'s access stays available on its network.'|i18n( 'extension/exp_ip_login' )}</p>
    <p class="expiplogin-notice-actions">
        <a class="expiplogin-button" href={'user/login'|ezurl}>{'Sign in with my own account'|i18n( 'extension/exp_ip_login' )}</a>
        <a href={'/'|ezurl}>{'Front page'|i18n( 'extension/exp_ip_login' )}</a>
    </p>
</div>

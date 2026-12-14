{* expiplogin/edit: one institution.
   Variables: institution (expIpLoginInstitution), account, problems, notice, new_secret, max_lifetime, referer_mode,
   enter_url, allowed_siteaccesses. *}
<div class="a4-page expiplogin-page" id="expiplogin-edit">

<div class="a4-pagehead">
    <div class="a4-pagehead-main">
        <p class="a4-pagehead-pre"><a href={'expiplogin/list'|ezurl}>{'Institution sign-in'|i18n( 'extension/exp_ip_login' )}</a></p>
        <h1 class="a4-pagehead-title context-title">{if $institution.id}{$institution.name|wash}{else}{'New institution'|i18n( 'extension/exp_ip_login' )}{/if}</h1>
    </div>
</div>

{if $problems|count}
<div class="a4-error-summary a4-notice is-bad" role="alert"><ul>{foreach $problems as $p}<li>{$p|wash}</li>{/foreach}</ul></div>
{/if}
{if $notice}
<div class="a4-notice is-ok" role="status">
    <p>{$notice|wash}</p>
    {if $new_secret}<p><code class="a4-code expiplogin-secret">{$new_secret|wash}</code></p>{/if}
</div>
{/if}

<form method="post" action={concat( 'expiplogin/edit', cond( $institution.id, concat( '/', $institution.id ), '' ) )|ezurl} class="a4-form">

<section class="a4-card a4-section" aria-labelledby="expiplogin-who">
    <div class="a4-card-head"><h2 class="a4-h3 a4-card-title" id="expiplogin-who">{'Institution and account'|i18n( 'extension/exp_ip_login' )}</h2></div>
    <div class="a4-card-body a4-grid">
        <div class="a4-field">
            <label class="a4-label" for="expiplogin-name">{'Name'|i18n( 'extension/exp_ip_login' )} <span class="a4-required-mark" aria-hidden="true">*</span></label>
            <input class="a4-input" id="expiplogin-name" name="Name" required="required" maxlength="255" value="{$institution.name|wash}" />
        </div>
        <div class="a4-field">
            <label class="a4-label" for="expiplogin-identifier">{'Identifier'|i18n( 'extension/exp_ip_login' )} <span class="a4-required-mark" aria-hidden="true">*</span></label>
            <input class="a4-input" id="expiplogin-identifier" name="Identifier" required="required" maxlength="64" pattern="[a-z0-9][a-z0-9_\-]*" value="{$institution.identifier|wash}" aria-describedby="expiplogin-identifier-help" />
            <p class="a4-help" id="expiplogin-identifier-help">{'Lower-case letters, digits, "-" and "_". The portal puts it into its links (i=...).'|i18n( 'extension/exp_ip_login' )}</p>
        </div>
        <div class="a4-field">
            <label class="a4-label" for="expiplogin-account">{'Account (login or user object ID)'|i18n( 'extension/exp_ip_login' )} <span class="a4-required-mark" aria-hidden="true">*</span></label>
            <input class="a4-input" id="expiplogin-account" name="Account" required="required" maxlength="150" value="{$account|wash}" aria-describedby="expiplogin-account-help" />
            <p class="a4-help" id="expiplogin-account-help">{'An ordinary user that only reads: members share it. Give it a long random password nobody knows.'|i18n( 'extension/exp_ip_login' )}</p>
        </div>
        <div class="a4-field">
            <label class="a4-check"><input type="checkbox" name="Enabled" value="1"{if $institution.enabled} checked="checked"{/if} /> {'Enabled'|i18n( 'extension/exp_ip_login' )}</label>
        </div>
    </div>
</section>

<section class="a4-card a4-section" aria-labelledby="expiplogin-ranges">
    <div class="a4-card-head"><h2 class="a4-h3 a4-card-title" id="expiplogin-ranges">{'Address ranges'|i18n( 'extension/exp_ip_login' )}</h2>
        <p>{'Visitors from these addresses are signed in automatically. One per line: a single address or a CIDR block, IPv4 or IPv6. "#" starts a comment.'|i18n( 'extension/exp_ip_login' )}</p></div>
    <div class="a4-card-body">
        <div class="a4-field a4-field-wide">
            <label class="a4-label" for="expiplogin-ranges-text">{'Ranges'|i18n( 'extension/exp_ip_login' )}</label>
            <textarea class="a4-input expiplogin-ranges-input" id="expiplogin-ranges-text" name="Ranges" rows="6" spellcheck="false" placeholder="192.0.2.0/24&#10;2001:db8:1200::/40">{$institution.ranges|wash}</textarea>
        </div>
        {if $institution.range_list|count}
        <p class="a4-help">{'Read as:'|i18n( 'extension/exp_ip_login' )} {foreach $institution.range_list as $r}<code class="a4-code">{$r.text|wash}</code> {/foreach}</p>
        {/if}
    </div>
</section>

<section class="a4-card a4-section" aria-labelledby="expiplogin-link">
    <div class="a4-card-head"><h2 class="a4-h3 a4-card-title" id="expiplogin-link">{'Signed portal link'|i18n( 'extension/exp_ip_login' )}</h2>
        <p>{'Members away from the network follow a link from the institution\'s own portal, signed with a secret the portal and this site share. A link is valid for at most %seconds seconds and only once.'|i18n( 'extension/exp_ip_login', '', hash( '%seconds', $max_lifetime ) )}</p></div>
    <div class="a4-card-body a4-stack">
        <label class="a4-check"><input type="checkbox" name="TokenEnabled" value="1"{if $institution.token_enabled} checked="checked"{/if} /> {'Accept signed links'|i18n( 'extension/exp_ip_login' )}</label>
        <table class="a4-table expiplogin-facts"><tbody>
            <tr><th scope="row">{'Landing address'|i18n( 'extension/exp_ip_login' )}</th><td><code class="a4-code">{$enter_url|wash}?i={if $institution.identifier}{$institution.identifier|wash}{else}&lt;identifier&gt;{/if}&amp;e=&hellip;&amp;n=&hellip;&amp;r=/&amp;s=&hellip;</code>
                <div class="a4-muted">{'On the public site, on a siteaccess of [SiteAccess] AllowedList[]:'|i18n( 'extension/exp_ip_login' )} {if $allowed_siteaccesses|count}{$allowed_siteaccesses|implode( ', ' )|wash}{else}{'none yet'|i18n( 'extension/exp_ip_login' )}{/if}</div></td></tr>
            <tr><th scope="row">{'Secret'|i18n( 'extension/exp_ip_login' )}</th><td>{if $institution.has_secret}{'set, fingerprint'|i18n( 'extension/exp_ip_login' )} <code class="a4-code">{$institution.secret_fingerprint|wash}</code>{else}<span class="a4-muted">{'none yet'|i18n( 'extension/exp_ip_login' )}</span>{/if}</td></tr>
        </tbody></table>
        <div><button class="a4-btn" type="submit" name="GenerateSecretButton" value="1">{if $institution.has_secret}{'Generate a new secret'|i18n( 'extension/exp_ip_login' )}{else}{'Generate the secret'|i18n( 'extension/exp_ip_login' )}{/if}</button></div>
    </div>
</section>

<section class="a4-card a4-section" aria-labelledby="expiplogin-referer">
    <div class="a4-card-head"><h2 class="a4-h3 a4-card-title" id="expiplogin-referer">{'Referer sign-in (weak)'|i18n( 'extension/exp_ip_login' )}</h2>
        <p>{'Signs in visitors whose browser says it came from one of these hosts. Anyone can send such a header: use it only for material whose exposure does no harm.'|i18n( 'extension/exp_ip_login' )}
        {if $referer_mode|not}<strong>{'Off for the whole site ([Referral] RefererSignIn=disabled): these values are kept but not used.'|i18n( 'extension/exp_ip_login' )}</strong>{/if}</p></div>
    <div class="a4-card-body a4-stack">
        <label class="a4-check"><input type="checkbox" name="RefererEnabled" value="1"{if $institution.referer_enabled} checked="checked"{/if} /> {'Accept the Referer of these hosts'|i18n( 'extension/exp_ip_login' )}</label>
        <div class="a4-field a4-field-wide">
            <label class="a4-label" for="expiplogin-hosts">{'Portal hosts'|i18n( 'extension/exp_ip_login' )}</label>
            <textarea class="a4-input" id="expiplogin-hosts" name="RefererHosts" rows="3" spellcheck="false" placeholder="portal.example.edu&#10;*.library.example.edu">{$institution.referer_hosts|wash}</textarea>
        </div>
    </div>
</section>

<div class="a4-toolbar">
    <button class="a4-btn a4-btn-primary" type="submit" name="StoreButton" value="1">{'Save'|i18n( 'extension/exp_ip_login' )}</button>
    <button class="a4-btn a4-btn-ghost" type="submit" name="CancelButton" value="1" formnovalidate="formnovalidate">{'Cancel'|i18n( 'extension/exp_ip_login' )}</button>
</div>

{if $institution.id}
<section class="a4-card a4-section" aria-labelledby="expiplogin-remove">
    <div class="a4-card-head"><h2 class="a4-h3 a4-card-title" id="expiplogin-remove">{'Remove'|i18n( 'extension/exp_ip_login' )}</h2>
        <p>{'Members are no longer signed in as this institution. The user account and the log stay.'|i18n( 'extension/exp_ip_login' )}</p></div>
    <div class="a4-card-body a4-stack">
        <label class="a4-check"><input type="checkbox" name="ConfirmRemove" value="1" /> {'Remove this institution'|i18n( 'extension/exp_ip_login' )}</label>
        <div><button class="a4-btn a4-btn-outline-danger" type="submit" name="RemoveButton" value="1" formnovalidate="formnovalidate">{'Remove'|i18n( 'extension/exp_ip_login' )}</button></div>
    </div>
</section>
{/if}

</form>
</div>

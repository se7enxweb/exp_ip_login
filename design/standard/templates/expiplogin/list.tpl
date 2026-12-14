{* expiplogin/list: the institutions, the address of this browser, an address tester.
   Variables: missing_tables, institutions, your_address, address_source, remote_addr, your_match, test, enabled,
   allowed_siteaccesses, referer_mode, trusted_proxies, client_ip_header. *}
<div class="a4-page expiplogin-page" id="expiplogin-list">

<div class="a4-pagehead">
    <div class="a4-pagehead-main">
        <h1 class="a4-pagehead-title context-title">{'Institution sign-in'|i18n( 'extension/exp_ip_login' )}</h1>
        <p class="a4-pagehead-sub">{'Subscribing institutions and the account their members are signed in as when they come from the institution\'s network or through its signed portal link. Personal accounts sign in as usual on top.'|i18n( 'extension/exp_ip_login' )}</p>
    </div>
    <div class="a4-pagehead-actions">
        <a class="a4-btn a4-btn-primary" href={'expiplogin/edit'|ezurl}>{'New institution'|i18n( 'extension/exp_ip_login' )}</a>
        <a class="a4-btn" href={'expiplogin/log'|ezurl}>{'Sign-in log'|i18n( 'extension/exp_ip_login' )}</a>
    </div>
</div>

{if $missing_tables|count}
<div class="a4-notice is-bad" role="alert">
    <p>{'The tables of exp_ip_login are missing in this database:'|i18n( 'extension/exp_ip_login' )} {$missing_tables|implode( ', ' )|wash}</p>
    <p>{'Create them with:'|i18n( 'extension/exp_ip_login' )} <code class="a4-code">php console ext:exp_ip_login:schema --install</code></p>
</div>
{/if}

<section class="a4-card a4-section" aria-labelledby="expiplogin-state">
    <div class="a4-card-head"><h2 class="a4-h3 a4-card-title" id="expiplogin-state">{'Where it works'|i18n( 'extension/exp_ip_login' )}</h2></div>
    <div class="a4-card-body">
        <table class="a4-table expiplogin-facts"><tbody>
            <tr><th scope="row">{'Automatic sign-in'|i18n( 'extension/exp_ip_login' )}</th><td>{if $enabled}<span class="a4-tag is-ok">{'enabled'|i18n( 'extension/exp_ip_login' )}</span>{else}<span class="a4-tag">{'disabled'|i18n( 'extension/exp_ip_login' )}</span> <span class="a4-muted">[General] Enabled</span>{/if}</td></tr>
            <tr><th scope="row">{'Siteaccesses'|i18n( 'extension/exp_ip_login' )}</th><td>{if $allowed_siteaccesses|count}{$allowed_siteaccesses|implode( ', ' )|wash}{else}<span class="a4-muted">{'none: [SiteAccess] AllowedList[] is empty'|i18n( 'extension/exp_ip_login' )}</span>{/if}
                <span class="a4-muted">{'Never on a siteaccess that uses an administration design.'|i18n( 'extension/exp_ip_login' )}</span></td></tr>
            <tr><th scope="row">{'Referer sign-in'|i18n( 'extension/exp_ip_login' )}</th><td>{if $referer_mode}<span class="a4-tag is-warn">{'on (weak, spoofable)'|i18n( 'extension/exp_ip_login' )}</span>{else}<span class="a4-tag">{'off'|i18n( 'extension/exp_ip_login' )}</span>{/if}</td></tr>
        </tbody></table>
    </div>
</section>

<section class="a4-card a4-section" aria-labelledby="expiplogin-you">
    <div class="a4-card-head"><h2 class="a4-h3 a4-card-title" id="expiplogin-you">{'Your address as this site sees it'|i18n( 'extension/exp_ip_login' )}</h2></div>
    <div class="a4-card-body a4-stack">
        <table class="a4-table expiplogin-facts"><tbody>
            <tr><th scope="row">{'Address'|i18n( 'extension/exp_ip_login' )}</th><td><code class="a4-code">{if $your_address}{$your_address|wash}{else}{'unknown'|i18n( 'extension/exp_ip_login' )}{/if}</code>
                {if $your_match}<span class="a4-tag is-ok">{'matches'|i18n( 'extension/exp_ip_login' )} {$your_match.name|wash} ({$your_match.range|wash})</span>{else}<span class="a4-tag">{'no institution'|i18n( 'extension/exp_ip_login' )}</span>{/if}</td></tr>
            <tr><th scope="row">{'Connection from'|i18n( 'extension/exp_ip_login' )}</th><td><code class="a4-code">{$remote_addr|wash}</code> <span class="a4-muted">REMOTE_ADDR</span></td></tr>
            <tr><th scope="row">{'Worked out by'|i18n( 'extension/exp_ip_login' )}</th><td>{$address_source|wash}
                {if eq( $address_source, 'kernel' )}<span class="a4-muted">site.ini [HTTPHeaderSettings] ClientIpByCustomHTTPHeader={$client_ip_header|wash}, TrustedProxies[]={if $trusted_proxies|count}{$trusted_proxies|implode( ', ' )|wash}{else}{'none'|i18n( 'extension/exp_ip_login' )}{/if}</span>{/if}</td></tr>
        </tbody></table>
        <p class="a4-help">{'If the address shown is the one of your proxy or load balancer rather than your own, every visitor looks the same to the site: list that proxy in TrustedProxies[] before you add any range.'|i18n( 'extension/exp_ip_login' )}</p>

        <form method="post" action={'expiplogin/list'|ezurl} class="a4-form expiplogin-tester">
            <div class="a4-field">
                <label class="a4-label" for="expiplogin-test">{'Test an address'|i18n( 'extension/exp_ip_login' )}</label>
                <input class="a4-input" type="text" id="expiplogin-test" name="TestAddress" maxlength="64" value="{$test.address|wash}" placeholder="192.0.2.10 / 2001:db8::10" />
            </div>
            <button class="a4-btn" type="submit" name="TestAddressButton" value="1">{'Test'|i18n( 'extension/exp_ip_login' )}</button>
        </form>
        {if $test.address}
        <p role="status">
            {if $test.valid|not}<span class="a4-tag is-bad">{'not an address'|i18n( 'extension/exp_ip_login' )}</span>
            {elseif $test.match}<span class="a4-tag is-ok">{$test.address|wash} &rarr; {$test.match.name|wash} ({$test.match.range|wash})</span>
            {else}<span class="a4-tag">{$test.address|wash} &rarr; {'no institution'|i18n( 'extension/exp_ip_login' )}</span>{/if}
        </p>
        {/if}
    </div>
</section>

<section class="a4-card a4-section" aria-labelledby="expiplogin-institutions">
    <div class="a4-card-head"><h2 class="a4-h3 a4-card-title" id="expiplogin-institutions">{'Institutions'|i18n( 'extension/exp_ip_login' )} ({$institutions|count})</h2></div>
    <div class="a4-card-body">
    {if $institutions|count}
    <div class="a4-table-wrap">
    <table class="a4-table expiplogin-table">
        <thead><tr>
            <th scope="col">{'Institution'|i18n( 'extension/exp_ip_login' )}</th>
            <th scope="col">{'Account'|i18n( 'extension/exp_ip_login' )}</th>
            <th scope="col">{'Address ranges'|i18n( 'extension/exp_ip_login' )}</th>
            <th scope="col">{'Portal link'|i18n( 'extension/exp_ip_login' )}</th>
            <th scope="col">{'Last matched'|i18n( 'extension/exp_ip_login' )}</th>
            <th scope="col" class="a4-num">{'Sign-ins'|i18n( 'extension/exp_ip_login' )}</th>
        </tr></thead>
        <tbody>
        {foreach $institutions as $i}
        <tr>
            <td><a href={concat( 'expiplogin/edit/', $i.id )|ezurl}>{$i.name|wash}</a>
                <div class="a4-muted"><code>{$i.identifier|wash}</code></div>
                {if $i.enabled|not}<span class="a4-tag">{'disabled'|i18n( 'extension/exp_ip_login' )}</span>{/if}</td>
            <td>{if $i.user_node_id}<a href={concat( 'content/view/full/', $i.user_node_id )|ezurl}>{$i.user_name|wash}</a>{else}{$i.user_name|wash}{/if}
                <div class="a4-muted">{$i.user_login|wash}</div>
                {if $i.account_problem}<div class="a4-bad-text">{$i.account_problem|wash}</div>{/if}</td>
            <td>{if $i.ranges|count}<ul class="expiplogin-ranges">{foreach $i.ranges as $r}<li><code>{$r|wash}</code></li>{/foreach}</ul>{else}<span class="a4-muted">{'none'|i18n( 'extension/exp_ip_login' )}</span>{/if}</td>
            <td>{if $i.token_enabled}<span class="a4-tag is-ok">{'signed link'|i18n( 'extension/exp_ip_login' )}</span>{if $i.fingerprint} <span class="a4-muted">{'key'|i18n( 'extension/exp_ip_login' )} {$i.fingerprint|wash}</span>{/if}{else}<span class="a4-muted">{'off'|i18n( 'extension/exp_ip_login' )}</span>{/if}
                {if $i.referer_enabled}<div><span class="a4-tag is-warn">{'referer'|i18n( 'extension/exp_ip_login' )}</span> {$i.hosts|implode( ', ' )|wash}</div>{/if}</td>
            <td>{if $i.last_matched}{$i.last_matched|l10n( 'shortdatetime' )}
                <div class="a4-muted">{$i.last_method|wash}{if $i.last_range} {$i.last_range|wash}{/if}</div>{else}<span class="a4-muted">{'never'|i18n( 'extension/exp_ip_login' )}</span>{/if}</td>
            <td class="a4-num"><a href={concat( 'expiplogin/log/(institution)/', $i.id )|ezurl}>{$i.match_count|wash}</a></td>
        </tr>
        {/foreach}
        </tbody>
    </table>
    </div>
    {else}
    <p class="a4-empty">{'No institution yet.'|i18n( 'extension/exp_ip_login' )} <a href={'expiplogin/edit'|ezurl}>{'Add the first one'|i18n( 'extension/exp_ip_login' )}</a></p>
    {/if}
    </div>
</section>

</div>

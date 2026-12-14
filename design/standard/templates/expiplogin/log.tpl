{* expiplogin/log: the audit log of automatic sign-ins.
   Variables: rows, names (id => name), institution_id, offset, limit, total, view_parameters, retention_days,
   address_mode. *}
<div class="a4-page expiplogin-page" id="expiplogin-log">

<div class="a4-pagehead">
    <div class="a4-pagehead-main">
        <p class="a4-pagehead-pre"><a href={'expiplogin/list'|ezurl}>{'Institution sign-in'|i18n( 'extension/exp_ip_login' )}</a></p>
        <h1 class="a4-pagehead-title context-title">{'Sign-in log'|i18n( 'extension/exp_ip_login' )}{if $institution_id} &ndash; {$names[$institution_id]|wash}{/if}</h1>
        <p class="a4-pagehead-sub">{'Every automatic sign-in and every refusal worth knowing about. Rows are kept %days days; addresses are stored as: %mode.'|i18n( 'extension/exp_ip_login', '', hash( '%days', $retention_days, '%mode', $address_mode ) )}</p>
    </div>
</div>

<div class="a4-filterbar">
    <a class="a4-chip{if $institution_id|not} is-current{/if}" href={'expiplogin/log'|ezurl}>{'All'|i18n( 'extension/exp_ip_login' )}</a>
    {foreach $names as $id => $name}
    <a class="a4-chip{if eq( $institution_id, $id )} is-current{/if}" href={concat( 'expiplogin/log/(institution)/', $id )|ezurl}>{$name|wash}</a>
    {/foreach}
</div>

<section class="a4-card a4-section">
    <div class="a4-card-body">
    {if $rows|count}
    <div class="a4-table-wrap">
    <table class="a4-table expiplogin-table">
        <thead><tr>
            <th scope="col">{'Time'|i18n( 'extension/exp_ip_login' )}</th>
            <th scope="col">{'Result'|i18n( 'extension/exp_ip_login' )}</th>
            <th scope="col">{'Institution'|i18n( 'extension/exp_ip_login' )}</th>
            <th scope="col">{'How'|i18n( 'extension/exp_ip_login' )}</th>
            <th scope="col">{'Detail'|i18n( 'extension/exp_ip_login' )}</th>
            <th scope="col">{'Address'|i18n( 'extension/exp_ip_login' )}</th>
            <th scope="col">{'Siteaccess and page'|i18n( 'extension/exp_ip_login' )}</th>
        </tr></thead>
        <tbody>
        {foreach $rows as $r}
        <tr>
            <td class="a4-nowrap">{$r.created|l10n( 'shortdatetime' )}</td>
            <td>{if eq( $r.result, 'signed_in' )}<span class="a4-tag is-ok">{'signed in'|i18n( 'extension/exp_ip_login' )}</span>{else}<span class="a4-tag is-bad">{'refused'|i18n( 'extension/exp_ip_login' )}</span>{/if}</td>
            <td>{if $r.institution}{$r.institution|wash}{elseif $r.institution_id}#{$r.institution_id}{else}<span class="a4-muted">&ndash;</span>{/if}</td>
            <td>{$r.method|wash}</td>
            <td><code>{$r.reason|wash}</code></td>
            <td><code>{$r.address|wash}</code></td>
            <td>{$r.siteaccess|wash} <span class="a4-muted">{$r.uri|wash}</span></td>
        </tr>
        {/foreach}
        </tbody>
    </table>
    </div>
    {include name=navigator uri='design:navigator/google.tpl' page_uri='expiplogin/log' item_count=$total view_parameters=$view_parameters item_limit=$limit}
    {else}
    <p class="a4-empty">{'Nothing logged yet.'|i18n( 'extension/exp_ip_login' )}</p>
    {/if}
    </div>
</section>

</div>

<?php die();?>
{* Template Name:Toolbar controls * Template Type:none *}
<div class="nb-toolbar-tools">
    <form class="nb-site-search" role="search" action="{$host}zb_system/cmd.php?act=search" method="post" aria-label="站内搜索">
        <input type="search" name="q" placeholder="搜文章" aria-label="搜索文章" required />
        <button type="submit" aria-label="提交搜索" title="搜索文章"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4 4"/></svg></button>
    </form>
    <button class="nb-mode-toggle" type="button" aria-label="暗色模式" title="切换明暗模式" aria-pressed="false" hidden>
        <svg class="nb-mode-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.9 13.3A9 9 0 0 1 10.7 3.1a9 9 0 1 0 10.2 10.2Z"/></svg>
        <svg class="nb-mode-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5"/></svg>
    </button>
</div>

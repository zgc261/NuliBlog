<?php die();?>
{* Template Name:NuliBlog · 更新日志 * Template Type:page *}
{php}$nuliblog_page_kind = 'changelog';{/php}
{template:header}
{template:page-toolbar}
<section class="artshow content nuliblog-showcase showcase-changelog" data-showcase="changelog" data-filter-unit="次更新"><div class="box">
{php}echo NuliBlog_ShowcaseHeading($article, 'changelog');{/php}
<div class="words showcase-page-content">{$article.Content}</div>
{php}echo NuliBlog_ShowcaseExtra('changelog', $article);{/php}
{if !$article.IsLock}
<div class="showcase-comments">{template:comments}</div>
{/if}
</div></section>
{template:footer}

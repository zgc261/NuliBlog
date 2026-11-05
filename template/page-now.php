<?php die();?>
{* Template Name:NuliBlog · 近况 * Template Type:page *}
{php}$nuliblog_page_kind = 'now';{/php}
{template:header}
{template:page-toolbar}
<section class="artshow content nuliblog-showcase showcase-now" data-showcase="now" data-filter-unit="项近况"><div class="box">
{php}echo NuliBlog_ShowcaseHeading($article, 'now');{/php}
<div class="words showcase-page-content">{$article.Content}</div>
{php}echo NuliBlog_ShowcaseExtra('now', $article);{/php}
{if !$article.IsLock}
<div class="showcase-comments">{template:comments}</div>
{/if}
</div></section>
{template:footer}

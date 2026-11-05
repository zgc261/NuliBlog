<?php die();?>
{* Template Name:NuliBlog · 说说动态 * Template Type:page *}
{php}$nuliblog_page_kind = 'moments';{/php}
{template:header}
{template:page-toolbar}
<section class="artshow content nuliblog-showcase showcase-moments" data-showcase="moments" data-filter-unit="条动态"><div class="box">
{php}echo NuliBlog_ShowcaseHeading($article, 'moments');{/php}
<div class="words showcase-page-content">{$article.Content}</div>
{php}echo NuliBlog_ShowcaseExtra('moments', $article);{/php}
{if !$article.IsLock}
<div class="showcase-comments">{template:comments}</div>
{/if}
</div></section>
{template:footer}

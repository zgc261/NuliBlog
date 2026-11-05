<?php die();?>
{* Template Name:NuliBlog · 书影音 * Template Type:page *}
{php}$nuliblog_page_kind = 'reading';{/php}
{template:header}
{template:page-toolbar}
<section class="artshow content nuliblog-showcase showcase-reading" data-showcase="reading" data-filter-unit="部作品"><div class="box">
{php}echo NuliBlog_ShowcaseHeading($article, 'reading');{/php}
<div class="words showcase-page-content">{$article.Content}</div>
{php}echo NuliBlog_ShowcaseExtra('reading', $article);{/php}
{if !$article.IsLock}
<div class="showcase-comments">{template:comments}</div>
{/if}
</div></section>
{template:footer}

<?php die();?>
{* Template Name:NuliBlog · 摄影作品集 * Template Type:page *}
{php}$nuliblog_page_kind = 'photography';{/php}
{template:header}
{template:page-toolbar}
<section class="artshow content nuliblog-showcase showcase-photography" data-showcase="photography" data-filter-unit="组作品"><div class="box">
{php}echo NuliBlog_ShowcaseHeading($article, 'photography');{/php}
<div class="words showcase-page-content">{$article.Content}</div>
{php}echo NuliBlog_ShowcaseExtra('photography', $article);{/php}
{if !$article.IsLock}
<div class="showcase-comments">{template:comments}</div>
{/if}
</div></section>
{template:footer}

<?php die();?>
{* Template Name:NuliBlog · 标签云 * Template Type:page *}
{php}$nuliblog_page_kind = 'tags';{/php}
{template:header}
{template:page-toolbar}
<section class="artshow content nuliblog-showcase showcase-tags" data-showcase="tags" data-filter-unit="项"><div class="box">
{php}echo NuliBlog_ShowcaseHeading($article, 'tags');{/php}
<div class="words showcase-page-content">{$article.Content}</div>
{php}echo NuliBlog_ShowcaseExtra('tags', $article);{/php}
{if !$article.IsLock}
<div class="showcase-comments">{template:comments}</div>
{/if}
</div></section>
{template:footer}

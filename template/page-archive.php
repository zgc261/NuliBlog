<?php die();?>
{* Template Name:NuliBlog · 文章归档 * Template Type:page *}
{php}$nuliblog_page_kind = 'archive';{/php}
{template:header}
{template:page-toolbar}
<section class="artshow content nuliblog-showcase showcase-archive" data-showcase="archive" data-filter-unit="项"><div class="box">
{php}echo NuliBlog_ShowcaseHeading($article, 'archive');{/php}
<div class="words showcase-page-content">{$article.Content}</div>
{php}echo NuliBlog_ArchiveCalendar();{/php}
{php}echo NuliBlog_ShowcaseExtra('archive', $article);{/php}
{if !$article.IsLock}
<div class="showcase-comments">{template:comments}</div>
{/if}
</div></section>
{template:footer}

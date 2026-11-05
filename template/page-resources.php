<?php die();?>
{* Template Name:NuliBlog · 资源导航 * Template Type:page *}
{php}$nuliblog_page_kind = 'resources';{/php}
{template:header}
{template:page-toolbar}
<section class="artshow content nuliblog-showcase showcase-resources" data-showcase="resources" data-filter-unit="项资源"><div class="box">
{php}echo NuliBlog_ShowcaseHeading($article, 'resources');{/php}
<div class="words showcase-page-content">{$article.Content}</div>
{php}echo NuliBlog_ShowcaseExtra('resources', $article);{/php}
{if !$article.IsLock}
<div class="showcase-comments">{template:comments}</div>
{/if}
</div></section>
{template:footer}

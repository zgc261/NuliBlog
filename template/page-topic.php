<?php die();?>
{* Template Name:NuliBlog · 专题导航 * Template Type:page *}
{php}$nuliblog_page_kind = 'topic';{/php}
{template:header}
{template:page-toolbar}
<section class="artshow content nuliblog-showcase showcase-topic" data-showcase="topic" data-filter-unit="个条目"><div class="box">
{php}echo NuliBlog_TopicHeading($article);{/php}
<div class="words showcase-page-content">{$article.Content}</div>
{php}echo NuliBlog_TopicFeed($article);{/php}
{if !$article.IsLock}<div class="showcase-comments">{template:comments}</div>{/if}
</div></section>
{template:footer}

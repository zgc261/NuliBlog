<?php die();?>
{* Template Name:NuliBlog · 系列文章 * Template Type:article *}
{php}$nuliblog_page_kind = 'series';{/php}
{template:header}
{template:page-toolbar}
<section class="artshow content nuliblog-showcase showcase-series" data-showcase="series"><div class="box">
{php}echo NuliBlog_SeriesHero($article);{/php}
<div class="words showcase-page-content">{$article.Content}</div>
{php}echo NuliBlog_SeriesCatalogue($article);{/php}
{php}echo NuliBlog_ArticleNavigation($article);{/php}
{if !$article.IsLock}<div class="showcase-comments">{template:comments}</div>{/if}
</div></section>
{template:footer}

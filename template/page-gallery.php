<?php die();?>
{* Template Name:NuliBlog · 相册 * Template Type:page *}
{php}$nuliblog_page_kind = 'gallery';{/php}
{template:header}
{template:page-toolbar}
<section class="artshow content nuliblog-showcase showcase-gallery" data-showcase="gallery" data-filter-unit="张照片"><div class="box">
{php}echo NuliBlog_ShowcaseHeading($article, 'gallery');{/php}
<div class="words showcase-page-content">{$article.Content}</div>
{php}echo NuliBlog_ShowcaseExtra('gallery', $article);{/php}
{if !$article.IsLock}
<div class="showcase-comments">{template:comments}</div>
{/if}
</div></section>
{template:footer}

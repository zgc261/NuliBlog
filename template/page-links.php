<?php die();?>
{* Template Name:NuliBlog · 友情链接 * Template Type:page *}
{php}$nuliblog_page_kind = 'links';{/php}
{template:header}
{template:page-toolbar}
<section class="artshow content nuliblog-showcase showcase-links" data-showcase="links"><div class="box">
{php}echo NuliBlog_ShowcaseHeading($article, 'links');{/php}
<div class="words showcase-page-content">{$article.Content}</div>
{php}echo NuliBlog_ShowcaseLinks($article);{/php}
{if !$article.IsLock}
<div class="showcase-comments">{template:comments}</div>
{/if}
</div></section>
{template:footer}

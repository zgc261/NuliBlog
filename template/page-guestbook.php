<?php die();?>
{* Template Name:NuliBlog · 留言板 * Template Type:page *}
{php}$nuliblog_page_kind = 'guestbook';{/php}
{template:header}
{template:page-toolbar}
<section class="artshow content nuliblog-showcase showcase-guestbook" data-showcase="guestbook" data-filter-unit="项"><div class="box">
{php}echo NuliBlog_ShowcaseHeading($article, 'guestbook');{/php}
<div class="words showcase-page-content">{$article.Content}</div>
{php}echo NuliBlog_ShowcaseExtra('guestbook', $article);{/php}
{if !$article.IsLock}
<div class="showcase-comments">{template:comments}</div>
{/if}
</div></section>
{template:footer}

<?php die();?>
{* Template Name:NuliBlog · 关于我 * Template Type:page *}
{php}$nuliblog_page_kind = 'about';{/php}
{template:header}
{template:page-toolbar}
<section class="artshow content nuliblog-showcase showcase-about" data-showcase="about"><div class="box">
{php}echo NuliBlog_ShowcaseHeading($article, 'about');{/php}
{php}echo NuliBlog_ShowcaseAbout();{/php}
<div class="words showcase-page-content">{$article.Content}</div>
{php}echo NuliBlog_ShowcaseTimeline();{/php}
{if !$article.IsLock}
<div class="showcase-comments">{template:comments}</div>
{/if}
</div></section>
{template:footer}

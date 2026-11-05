<?php die();?>
{* Template Name:NuliBlog · 项目详情 * Template Type:article *}
{php}$nuliblog_page_kind = 'project';{/php}
{template:header}
{template:page-toolbar}
<section class="artshow content nuliblog-showcase showcase-project" data-showcase="project"><div class="box">
{php}echo NuliBlog_ShowcaseProjectHero($article);{/php}
<div class="words showcase-page-content">{$article.Content}</div>
{php}echo NuliBlog_SeriesMembership($article);{/php}
{php}echo NuliBlog_ArticleNavigation($article);{/php}
{if !$article.IsLock}
<div class="showcase-comments">{template:comments}</div>
{/if}
</div></section>
{template:footer}

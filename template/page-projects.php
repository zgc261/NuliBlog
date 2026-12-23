<?php die();?>
{* Template Name:NuliBlog · 项目分享 * Template Type:page *}
{php}$nuliblog_page_kind = 'projects'; $article = clone $article; if (in_array($article->Title, array('个人项目','个人项目集'), true)) $article->Title = '项目分享';{/php}
{template:header}
{template:page-toolbar}
<section class="artshow content nuliblog-showcase showcase-projects" data-showcase="projects"><div class="box">
{php}echo NuliBlog_ShowcaseHeading($article, 'projects');{/php}
<div class="words showcase-page-content">{$article.Content}</div>
{php}echo NuliBlog_ShowcaseProjects();{/php}
{if !$article.IsLock}
<div class="showcase-comments">{template:comments}</div>
{/if}
</div></section>
{template:footer}

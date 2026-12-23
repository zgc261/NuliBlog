<?php die();?>
{* Template Name:展示页工具栏 * Template Type:none *}
{php}$nuliblog_toolbar_article=NuliBlog_IsArticle($article);{/php}
{if $nuliblog_visual_sample=='photo'}
{php}$nbTopProps=NuliBlog_Properties($article);{/php}
<span hidden id="nb-photo-cover" data-cover="{php}echo NuliBlog_ShowcaseEscape($nbTopProps['cover']??'');{/php}"></span>
{/if}
<section class="toolbar showcase-toolbar{if $nuliblog_toolbar_article} nb-reading-toolbar{/if}">
 <a class="mobile-brand" href="{$host}" aria-label="返回首页"><img src="{$host}zb_users/theme/{$theme}/images/logo.png" alt="{$name}" width="36" height="36" /></a>
 <a class="homelink" role="button" tabindex="0" aria-label="展开或收起菜单"><span class="switch glyphicon glyphicon-th-list"></span></a>
 {if $nuliblog_toolbar_article}<a class="nb-toolbar-name" href="{$host}">{$name}</a>{else}<span class="showcase-toolbar-label">{$article.Title}</span>{/if}
 {php}echo NuliBlog_ToolbarNavigation($article);{/php}
 <div class="nb-toolbar-right">{php}echo NuliBlog_ToolbarBack($article);{/php}{template:toolbar-controls}</div>
</section>

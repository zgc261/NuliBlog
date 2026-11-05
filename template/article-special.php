<?php die();?>
{* Template Name:说说与摄影正文 * Template Type:none *}
<section class="artshow content nuliblog-showcase nuliblog-special special-{$nuliblog_special_kind}" data-showcase="{$nuliblog_special_kind}" data-special-kind="{$nuliblog_special_kind}"><div class="box">
{php}echo NuliBlog_ContentTypeHero($nuliblog_special_kind, $article);{/php}
<div class="words special-post-content">{$article.Content}</div>
{if count($article.Tags)>0}
<div class="special-post-tags">{foreach $article.Tags as $tag}<a href="{$tag.Url}"># {$tag.Name}</a>{/foreach}</div>
{/if}
{php}$nuliblog_content_back = NuliBlog_ShowcaseEscape(NuliBlog_ShowcasePageUrl($nuliblog_special_kind === 'moment' ? 'page-moments' : 'page-photography'));{/php}
{if $nuliblog_special_kind=='moment' && $nuliblog_content_back!=''}<p class="showcase-back"><a class="showcase-text-link" href="{$nuliblog_content_back}">← {if $nuliblog_special_kind=='moment'}全部说说{else}返回摄影作品集{/if}</a></p>{/if}
{php}echo NuliBlog_SeriesMembership($article);{/php}
{php}echo NuliBlog_ArticleNavigation($article);{/php}
{if !$article.IsLock}<div class="showcase-comments">{template:comments}</div>{/if}
</div></section>

<?php die();?>
{* Template Name:NuliBlog · 产品汇总 * Template Type:page *}
{php}$nuliblog_page_kind = 'products';{/php}
{template:header}
{template:page-toolbar}
<section class="artshow content nuliblog-showcase showcase-products" data-showcase="products" data-filter-unit="个产品"><div class="box">
{php}echo NuliBlog_ShowcaseHeading($article, 'products');{/php}
<div class="words showcase-page-content">{$article.Content}</div>
{php}echo NuliBlog_ShowcaseProducts();{/php}
{if !$article.IsLock}
<div class="showcase-comments">{template:comments}</div>
{/if}
</div></section>
{template:footer}

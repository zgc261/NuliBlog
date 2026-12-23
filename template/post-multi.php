<?php die();?>
{if $article.Template=='article-moment'}
{template:post-moment}
{else}
{php}$nb_feed_cover = ''; if ($article->Template === 'article-photo') { $nb_feed_props = NuliBlog_Properties($article); $nb_feed_cover = !empty($nb_feed_props['cover']) ? NuliBlog_ShowcaseUrl($nb_feed_props['cover']) : ''; }{/php}
<li class="post-entry{if $nb_feed_cover!=''} nb-feed-photo{/if}">
  <div class="right post-entry-body">
    <h2 class="title"><a href="{$article.Url}" target="_blank" rel="noopener">{$article.Title}</a></h2>
    {php}$NuliBlog_list_summary = NuliBlog_ListSummary($article);{/php}
    {if $NuliBlog_list_summary!=''}<p class="summary post-excerpt">{$NuliBlog_list_summary}</p>{/if}
    <div class="rel post-entry-meta">
      <span class="meta-item post-date"><time>{$article.Time('Y-m-d')}</time></span>
      <span class="meta-item post-category"><a href="{$article.Category.Url}">{$article.Category.Name}</a></span>
      <span class="meta-item post-views">阅读 {$article.ViewNums}</span>
    </div>
  </div>
  {if $nb_feed_cover!=''}<a class="nb-feed-cover" href="{$article.Url}" aria-label="查看摄影作品"><img src="{php}echo NuliBlog_ShowcaseEscape($nb_feed_cover);{/php}" alt="" loading="lazy" decoding="async"></a>{/if}
</li>

{/if}

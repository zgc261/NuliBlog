<?php die();?>
{php}
$nuliblog_special = isset($nuliblog_special_kind) && in_array($nuliblog_special_kind, array('moment','photo'), true);
$nuliblog_showcase = isset($nuliblog_page_kind) && (isset(NuliBlog_ShowcaseKinds()[$nuliblog_page_kind]) || $nuliblog_page_kind === 'series');
$nuliblog_reading = ($type === 'article' || $type === 'page') && (!$nuliblog_showcase || in_array($nuliblog_page_kind,array('project','series'),true));
$nuliblog_toc = ($type === 'article' || $type === 'page') && !$nuliblog_special;
$nuliblog_visual_sample = $type === 'index' ? 'home' : ($nuliblog_special ? $nuliblog_special_kind : ($nuliblog_showcase ? (in_array($nuliblog_page_kind,array('project','series'),true) ? $nuliblog_page_kind : 'collection') : (($type === 'article' || $type === 'page') ? 'article' : 'listing')));
{/php}
<!DOCTYPE HTML>
<html class="nb-visual-sample" data-nb-visual="{$nuliblog_visual_sample}" data-nuliblog-page-group="{if $type=='page'}page{elseif $nuliblog_reading}article{else}listing{/if}">
<head>
<script>try { if (localStorage.getItem("NuliBlog-color-mode") === "dark") document.documentElement.setAttribute("data-nb-dark", ""); } catch (error) {}</script>
<script>
(function() {
 var root = document.documentElement;
 var group = root.getAttribute('data-nuliblog-page-group');
 if (['article','page','listing'].indexOf(group) < 0) group = 'listing';
 var menuKey = group === 'article' ? 'NuliBlog-article-nav-open' : group === 'page' ? 'NuliBlog-page-nav-open' : 'NuliBlog-list-nav-open';
 var tocKey = 'NuliBlog-article-toc-open';
 // Migrate compatible browser preferences without retaining a former namespace.
 try {
  var savedKeys = [], prefixes = {};
  for (var i = 0; i < localStorage.length; i++) savedKeys.push(localStorage.key(i));
  ['article-nav-open', 'list-nav-open', 'article-toc-open'].forEach(function(suffix) {
   var target = 'NuliBlog-' + suffix;
   var matches = savedKeys.filter(function(key) {
    return key !== target && new RegExp('^[A-Za-z]+-' + suffix + '$').test(key);
   });
   if (matches.length !== 1) return;
   var source = matches[0], value = localStorage.getItem(source);
   if (value !== '0' && value !== '1') return;
   if (localStorage.getItem(target) === null) localStorage.setItem(target, value);
   prefixes[source.slice(0, -suffix.length)] = true;
   localStorage.removeItem(source);
  });
  Object.keys(prefixes).forEach(function(prefix) { localStorage.removeItem(prefix + 'nav-open'); });
 } catch (ignore) {}
 var memory = {};
 function read(key, fallback) {
  var value = memory[key];
  try { var stored = localStorage.getItem(key); if (stored !== null) value = stored; } catch (ignore) {}
  return value === '1' ? true : value === '0' ? false : fallback;
 }
 function write(key, value) {
  memory[key] = value ? '1' : '0';
  try { localStorage.setItem(key, memory[key]); } catch (ignore) {}
 }
 window.NuliBlogLayoutState = {
  group: group,
  getMenu: function() {
   var desktop = window.matchMedia('(min-width:1101px)').matches;
   return desktop ? !root.querySelector('.artshow.content.article-toc-visible') : read(menuKey, false);
  },
  setMenu: function(value) { write(menuKey, value); },
  getToc: function() { return read(tocKey, true); },
  setToc: function(value) { write(tocKey, value); }
 };
 root.classList.toggle('nav-expanded', window.NuliBlogLayoutState.getMenu());
})();
</script>
<meta http-equiv="Content-Type" content="text/html;charset=utf-8" />
<meta http-equiv="Content-Language" content="{$language}" />
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=5, viewport-fit=cover">
{if $type=='article'}
<title>{$title}-{$article.Category.Name}-{$name}</title>
<meta name="keywords" content="{foreach $article.Tags as $tag}{$tag.Name},{/foreach}" />
{php}$description = preg_replace('/[\r\n\s]+/', ' ', trim(SubStrUTF8(TransferHTML($article->Content,'[nohtml]'),100)).'...');{/php}
<meta name="description" content="{$description}" />
<meta property="og:type" content="article" />
<meta property="og:title" content="{$title}" />
<meta property="og:description" content="{$description}" />
{elseif $type=='page'}
<title>{$title}-{$name}</title>
<meta name="keywords" content="{$title},{$name}"/>
{php}$description = preg_replace('/[\r\n\s]+/', ' ', trim(SubStrUTF8(TransferHTML($article->Content,'[nohtml]'),100)).'...');{/php}
<meta name="description" content="{$description}"/>
<meta property="og:type" content="website" />
<meta property="og:title" content="{$title}" />
<meta property="og:description" content="{$description}" />
<meta name="author" content="{$article.Author.StaticName}">
{elseif $type=='index'}
<title>{$name}{if $page>'1'}-第{$pagebar.PageNow}页{/if}-{$subname}</title>
<meta name="Keywords" content="{$zbp->Config('NuliBlog')->NuliBlog_keywords}">
<meta name="description" content="{$zbp->Config('NuliBlog')->NuliBlog_description}">
{elseif $type=='category'}
<title>{$title}-{$name}</title>
<meta name="Keywords" content="{$title},{$name}">
<meta name="description" content="{$category.Intro}">
{else}
<title>{$title}-{$name}</title>
<meta name="Keywords" content="{$zbp->Config('NuliBlog')->NuliBlog_keywords}">
<meta name="description" content="{$zbp->Config('NuliBlog')->NuliBlog_description}">
{/if}
<link rel="icon" href="{$host}zb_users/theme/{$theme}/images/favicon.ico" type="image/x-icon" /> 
<link rel="stylesheet" href="{$host}zb_users/theme/{$theme}/style/bootstrap.min.css" type="text/css" media="all"/>
<link rel="stylesheet" href="{$host}zb_users/theme/{$theme}/style/NuliBlog.css?v=20261109-codefont1" type="text/css" media="all"/>
<link rel="stylesheet" href="{$host}zb_users/theme/{$theme}/style/misans-subsets.css?v=20261031-nuliblog1" type="text/css" media="all"/>
<link rel="stylesheet" href="{$host}zb_users/theme/{$theme}/style/responsive.css?v=20261109-codefont1" type="text/css" media="all"/>
<script src="{$host}zb_users/theme/{$theme}/js/properties.js?v=20261109-media1"></script>
<script src="{$host}zb_users/theme/{$theme}/js/article-gallery.js?v=20261121-caption2"></script>
<script src="{$host}zb_users/theme/{$theme}/js/article-media.js?v=20261117-media6"></script>
<link rel="stylesheet" href="{$host}zb_users/theme/{$theme}/style/article-media.css?v=20261117-media6"/>
<script src="{$host}zb_users/theme/{$theme}/js/image-viewer.js?v=20261121-caption2" defer></script>
<script src="{$host}zb_users/theme/{$theme}/js/article-features.js?v=20261106-products1" defer></script>
<link rel="stylesheet" href="{$host}zb_users/theme/{$theme}/style/content-types.css?v=20261104i" type="text/css" media="all"/>
{if $nuliblog_toc}
<link rel="stylesheet" href="{$host}zb_users/theme/{$theme}/style/article-toc.css?v=20261109-contentfix2" type="text/css" media="all"/>
<script src="{$host}zb_users/theme/{$theme}/js/article-toc.js?v=20261222-nav" defer></script>
{/if}
{if $nuliblog_showcase || $nuliblog_special}
<link rel="stylesheet" href="{$host}zb_users/theme/{$theme}/style/showcase.css?v=20261104i" type="text/css" media="all"/>
<script src="{$host}zb_users/theme/{$theme}/js/showcase.js?v=20261209-projects" defer></script>
<link rel="stylesheet" href="{$host}zb_users/theme/{$theme}/style/showcase-extra.css?v=20261209-projects" type="text/css" media="all"/>
<script src="{$host}zb_users/theme/{$theme}/js/showcase-extra.js?v=20261106-gallery1" defer></script>
<script src="{$host}zb_users/theme/{$theme}/js/content-types.js?v=20261121-caption2" defer></script>
<link rel="stylesheet" href="{$host}zb_users/theme/{$theme}/style/gallery.css?v=20261104i"/>
<script src="{$host}zb_users/theme/{$theme}/js/gallery.js?v=20261104i" defer></script>
{/if}
{if $nuliblog_showcase && $nuliblog_page_kind=='series'}<script src="{$host}zb_users/theme/{$theme}/js/series.js?v=20261109-contentfix2" defer></script>{/if}
<link rel="stylesheet" href="{$host}zb_users/theme/{$theme}/style/series.css?v=20261105-tree1"/>
<link rel="stylesheet" href="{$host}zb_users/theme/{$theme}/style/article-features.css?v=20261109-contentfix2"/>
<link rel="stylesheet" href="{$host}zb_users/theme/{$theme}/style/article-gallery.css?v=20261121-gallery-caption"/>
<link rel="stylesheet" href="{$host}zb_users/theme/{$theme}/style/image-viewer.css?v=20261121-caption1"/>
<link rel="stylesheet" href="{$host}zb_users/theme/{$theme}/style/products.css?v=20261106-products1"/>
{if $type=="index" && $page=="1"}
<link rel="alternate" type="application/rss+xml" href="{$feedurl}" title="{$name}" />
<link rel="EditURI" type="application/rsd+xml" title="RSD" href="{$host}zb_system/xml-rpc/?rsd" />
<link rel="wlwmanifest" type="application/wlwmanifest+xml" href="{$host}zb_system/xml-rpc/wlwmanifest.xml" />
{/if}
<script src="{$host}zb_system/script/jquery-2.2.4.min.js" type="text/javascript"></script>
<script src="{$host}zb_system/script/zblogphp.js" type="text/javascript"></script>
<script src="{$host}zb_system/script/c_html_js_add.php" type="text/javascript"></script>
<script src="{$host}zb_users/theme/{$theme}/js/bootstrap.min.js" type="text/javascript"></script>
<script src="{$host}zb_users/theme/{$theme}/js/inner.min.js?v=20261222-nav" type="text/javascript"></script>
<link rel="stylesheet" href="{$host}zb_users/theme/{$theme}/style/nav-overflow.css?v=20261106-navcompact1"/>
{if !in_array($nuliblog_visual_sample,array('project','photo','series'),true)}
<script src="{$host}zb_users/theme/{$theme}/js/nav-overflow.js?v=20261106-navcompact1" defer></script>
{/if}
<link rel="stylesheet" href="{$host}zb_users/theme/{$theme}/style/visual-system.css?v=20261109-codefont1"/>
{if $nuliblog_showcase && $nuliblog_page_kind=='now'}<link rel="stylesheet" href="{$host}zb_users/theme/{$theme}/style/tasks.css?v=20261118-task2"/><script src="{$host}zb_users/theme/{$theme}/js/tasks.js?v=20261118" defer></script>{/if}
{if $nuliblog_showcase && $nuliblog_page_kind=='topic'}<link rel="stylesheet" href="{$host}zb_users/theme/{$theme}/style/topics.css?v=20261117-topic1"/><script src="{$host}zb_users/theme/{$theme}/js/topics.js?v=20261117-topic1" defer></script>{/if}
{if $nuliblog_showcase && $nuliblog_page_kind=='resources'}<link rel="stylesheet" href="{$host}zb_users/theme/{$theme}/style/resources.css?v=20261110-resources1"/>{/if}


<!--[if lt IE 9]>
<script src="{$host}zb_users/theme/{$theme}/js/html5shiv.min.js"></script>
<![endif]-->
{$header}
<link rel="stylesheet" href="{$host}zb_users/theme/{$theme}/style/color-mode.css?v=20261119-mode3"/>
<script src="{$host}zb_users/theme/{$theme}/js/color-mode.js?v=20261119-mode2" defer></script>
{if $nuliblog_showcase && $nuliblog_page_kind=='archive'}
<link rel="stylesheet" href="{$host}zb_users/theme/{$theme}/style/archive-calendar.css?v=20261125"/>
<script src="{$host}zb_users/theme/{$theme}/js/archive-calendar.js?v=20261125" defer></script>
{/if}
<link rel="stylesheet" href="{$host}zb_users/theme/{$theme}/style/feed-enhancements.css?v=20261209"/>
{if in_array($nuliblog_visual_sample,array('project','photo','series'),true)}
<link rel="stylesheet" href="{$host}zb_users/theme/{$theme}/style/detail-top.css?v=4"/>
{if $nuliblog_visual_sample!='project'}<link rel="stylesheet" href="{$host}zb_users/theme/{$theme}/style/detail-{$nuliblog_visual_sample}.css?v=3"/>{/if}
<script defer src="{$host}zb_users/theme/{$theme}/js/detail-top.js?v=6"></script>
{/if}
</head>
<body>
<header>
	<div class="box">
    	<a class="logo" href="{$host}" title="{$title}"><img src="{$host}zb_users/theme/{$theme}/images/logo.png" alt="{$name}" /></a>
        <div class="title">{$name}</div>
        <div class="subtitle">
        	<p>{php} echo $subname {/php}<i></i></p>
        </div>
        <nav {php}echo NuliBlog_NavOverflowAttributes();{/php}>
          <ul>
            {php}if (isset($modules['navbar'])) echo NuliBlog_Navbar($modules['navbar']->Content);{/php}
          </ul>
        </nav>
    </div>
</header>

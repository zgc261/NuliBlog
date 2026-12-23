<?php
if (!defined('ZBP_PATH')) { exit('Access denied'); }
function NuliBlog_ContentTypeTemplate($kind) {
    $map=array('moment'=>'article-moment','photo'=>'article-photo');
    return isset($map[$kind])?$map[$kind]:'';
}
/** Recover Markdown from editor storage, or keep ordinary HTML unchanged. */
function NuliBlog_ContentTypeSource($content) {
    try {$content=NuliBlog_ParseProperties($content)['body'];} catch (InvalidArgumentException $e) {} 
    if(preg_match('/<textarea\b[^>]*>([\s\S]*?)<\/textarea>/i',$content,$m)) {
        $source=html_entity_decode($m[1],ENT_QUOTES,'UTF-8');
        try {$source=NuliBlog_ParseProperties($source)['body'];} catch (InvalidArgumentException $e) {}
        return array($source,true);
    }
    return array($content,(bool)preg_match('/!\[[^\]]*\](?:\(|\[)|^#{1,6}\s/m',$content));
}
function NuliBlog_ContentTypeImages($content,$limit=30) {
    list($source,$markdown)=NuliBlog_ContentTypeSource($content);
    $source=preg_replace('/<(script|style)\b[^>]*>[\s\S]*?<\/\1>/i','',$source);
    $found=array(); $images=array();
    $add=function($url,$alt='') use (&$images,&$found,$limit) {
        $url=html_entity_decode(trim($url),ENT_QUOTES,'UTF-8');
        if(count($images)>=$limit||!NuliBlog_ShowcaseUrl($url)||isset($found[$url]))return;
        $found[$url]=true;$images[]=array('url'=>$url,'alt'=>html_entity_decode($alt,ENT_QUOTES,'UTF-8'));
    };
    if($markdown) {
        $source=preg_replace('/^(`{3,}|~{3,})[^\r\n]*\r?\n[\s\S]*?^\1[ \t]*$/m','',$source);
        preg_match_all('/!\[([^\]\r\n]*)\]\(\s*(<[^>\r\n]+>|(?:[^()\s]|\([^()\r\n]*\))+)\s*(?:["\'][^\r\n]*?["\'])?\s*\)/u',$source,$matches,PREG_SET_ORDER);
        foreach($matches as $match)$add(trim($match[2],'<>'),$match[1]);
        preg_match_all('/^\[([^\]\r\n]+)\]:[ \t]*(<[^>\r\n]+>|\S+)/m',$source,$definitions,PREG_SET_ORDER);$refs=array();
        foreach($definitions as $ref)$refs[strtolower(trim($ref[1]))]=trim($ref[2],'<>');
        preg_match_all('/!\[([^\]\r\n]*)\]\[([^\]\r\n]*)\]/',$source,$matches,PREG_SET_ORDER);
        foreach($matches as $match){$key=strtolower(trim($match[2]!==''?$match[2]:$match[1]));if(isset($refs[$key]))$add($refs[$key],$match[1]);}
    }
    preg_match_all('/<img\b[^>]*>/i',$source,$tags);
    foreach($tags[0] as $tag) {
        $attrs=array();preg_match_all('/([a-z][a-z0-9_-]*)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/i',$tag,$pairs,PREG_SET_ORDER);
        foreach($pairs as $pair)$attrs[strtolower($pair[1])]=isset($pair[4])&&$pair[4]!==''?$pair[4]:(isset($pair[3])&&$pair[3]!==''?$pair[3]:$pair[2]);
        $url=isset($attrs['data-src'])?$attrs['data-src']:(isset($attrs['src'])?$attrs['src']:'');$add($url,isset($attrs['alt'])?$attrs['alt']:'');
    }
    return $images;
}
function NuliBlog_ContentTypeSummary($post,$limit=420) {
    $source=trim((string)$post->Intro)!==''?$post->Intro:$post->Content;
    list($source,$markdown)=NuliBlog_ContentTypeSource($source);
    $source=preg_replace('/<(script|style|pre)\b[^>]*>[\s\S]*?<\/\1>/i',' ',$source);
    if($markdown){
        $source=preg_replace('/^(`{3,}|~{3,})[^\r\n]*\r?\n[\s\S]*?^\1[ \t]*$/m',' ',$source);
        $source=preg_replace('/!\[[^\]]*\]\(\s*(<[^>\r\n]+>|(?:[^()\s]|\([^()\r\n]*\))+)\s*(?:["\'][^\r\n]*?["\'])?\s*\)|!\[[^\]]*\]\[[^\]]*\]/u',' ',$source);
        $source=preg_replace('/^\[[^\]]+\]:[^\r\n]*$/m',' ',$source);
        $source=preg_replace('/\[([^\]]+)\]\([^\r\n]*?\)/','$1',$source);
        $source=preg_replace('/^[ \t]*[>#*+-]+[ \t]*/m','',$source);
        $source=str_replace(array('**','__','`'),'',$source);
    }
    $source=preg_replace('/<(?:br|\/p|\/div|\/li|\/h[1-6])\b[^>]*>/i',"\n",$source);
    $text=trim(html_entity_decode(strip_tags($source),ENT_QUOTES,'UTF-8'));
    $text=preg_replace('/[ \t\x{00a0}\x{3000}]+/u',' ',$text);$text=preg_replace('/\r?\n\s*\r?\n+/u',"\n\n",$text);
    $short=SubStrUTF8($text,$limit);
    return nl2br(NuliBlog_ShowcaseEscape($short.($short!==$text?'…':'')));
}
function NuliBlog_ContentTypePage($kind) {
    $key=$kind==='moment'?'nb_moment_page':'nb_photo_page';$raw=isset($_GET[$key])?$_GET[$key]:'1';
    return is_string($raw)&&preg_match('/^[1-9][0-9]{0,4}$/D',$raw)?(int)$raw:1;
}
function NuliBlog_ContentTypePageUrl($url,$kind,$page) {
    if(!NuliBlog_ShowcaseUrl($url))return '';
    $url=preg_replace('/#.*$/','',$url);$key=$kind==='moment'?'nb_moment_page':'nb_photo_page';
    return $url.(strpos($url,'?')===false?'?':'&').$key.'='.(int)$page.'#nuliblog-content-feed';
}
function NuliBlog_ContentTypeFeed($kind,$article) {
    global $zbp;
    if($kind==='photo')return NuliBlog_GalleryFeed($article);
    $template=NuliBlog_ContentTypeTemplate($kind);if($template==='')return '';
    $page=NuliBlog_ContentTypePage($kind);$size=12;
    $posts=$zbp->GetArticleList('*',array(array('=','log_Status',0),array('=','log_Template',$template)),array('log_PostTime'=>'DESC','log_ID'=>'DESC'),array(($page-1)*$size,$size+1),null,false);
    $more=count($posts)>$size;$posts=array_slice($posts,0,$size);
    $html='<div class="content-type-feed feed-moment" id="nuliblog-content-feed">';
    foreach($posts as $post)$html.=NuliBlog_MomentStreamCard($post);
    if(!$posts)$html.='<div class="showcase-empty">新的想法与日常，正在慢慢积累。</div>';
    $html.='</div><nav class="showcase-archive-pages" aria-label="说说翻页">';
    if($page>1)$html.='<a class="showcase-button secondary" href="'.NuliBlog_ShowcaseEscape(NuliBlog_ContentTypePageUrl($article->Url,$kind,$page-1)).'">← 上一页</a>';
    if($more)$html.='<a class="showcase-button" href="'.NuliBlog_ShowcaseEscape(NuliBlog_ContentTypePageUrl($article->Url,$kind,$page+1)).'">下一页 →</a>';
    $html.='</nav>';
    if($page===1){$data=NuliBlog_ShowcaseData();if($data['moments'])$html.='<div class="content-type-legacy" data-showcase="legacy-moments" data-filter-unit="条动态">'.NuliBlog_ShowcaseExtraCards('moments').'</div>';}
    return $html;
}
function NuliBlog_ContentTypeHero($kind,$article) {
    $author=$article->Author;
    return '<div class="special-post-heading">'.($kind==='photo'?NuliBlog_Banner($article):'').'<div class="moment-author"><span class="showcase-avatar">'.NuliBlog_ShowcaseMonogram($author->StaticName,$author->Avatar).'</span><div><strong>'.NuliBlog_ShowcaseEscape($author->StaticName).'</strong><time datetime="'.$article->Time('Y-m-d').'">'.$article->Time('Y-m-d H:i').'</time></div><span class="showcase-extra-tag">'.($kind==='moment'?'说说':'摄影作品').'</span></div><h1'.($kind==='moment'?' class="special-auto-title"':'').'>'.NuliBlog_ShowcaseEscape($article->Title).'</h1>'.($kind==='photo'?NuliBlog_PhotoDetails($article):'').'</div>';
}


/** A moment may omit its title; the native post hook runs before FilterPost and Save. */
function NuliBlog_MomentAutoTitle(&$article) {
    global $zbp;
    if ((int)$article->Type !== 0 || $article->Template !== 'article-moment' || !is_scalar($article->Title)) return;
    $plain=html_entity_decode(strip_tags((string)$article->Title),ENT_QUOTES,'UTF-8');
    $plain=preg_replace('/^[\s\p{Z}\x{FEFF}]+|[\s\p{Z}\x{FEFF}]+$/u','',$plain);
    $unnamed=isset($zbp->lang['msg']['unnamed'])?(string)$zbp->lang['msg']['unnamed']:'';
    if ($plain !== '' && !((int)$article->ID === 0 && $unnamed !== '' && $plain === $unnamed)) return;
    $stamp=(int)$article->PostTime;
    $article->Title='说说 '.date('Y/m/d',$stamp>0?$stamp:time());
}
function NuliBlog_MomentEditorAssets() {
    global $zbp;
    $base=NuliBlog_ShowcaseEscape($zbp->host.'zb_users/theme/NuliBlog/');
    $unnamed=isset($zbp->lang['msg']['unnamed'])?$zbp->lang['msg']['unnamed']:'';
    echo '<script src="'.$base.'js/properties.js?v=20261109-media1"></script>';
    echo '<link rel="stylesheet" href="'.$base.'style/article-gallery.css?v=20261121-gallery-caption"><link rel="stylesheet" href="'.$base.'style/gallery-editor.css?v=20261106-justified1"><link rel="stylesheet" href="'.$base.'style/image-viewer.css?v=20261109-media1"><script src="'.$base.'js/article-gallery.js?v=20261121-caption2"></script><script src="'.$base.'js/image-viewer.js?v=20261121-caption2" defer></script><script src="'.$base.'js/gallery-editor.js?v=20261106-gallerycombo1" defer></script>';
    echo '<link rel="stylesheet" href="'.$base.'style/moment-editor.css?v=20261104i"><script src="'.$base.'js/moment-editor.js?v=20261104i" data-unnamed="'.NuliBlog_ShowcaseEscape($unnamed).'" data-today="'.date('Y/m/d').'" defer></script>';
    echo '<link rel="stylesheet" href="'.$base.'style/article-media.css?v=20261117-media6"><script src="'.$base.'js/article-media.js?v=20261117-media6"></script><script src="'.$base.'js/media-editor.js?v=20261117-media6" defer></script>';
}
function NuliBlog_MomentListEntry($article) {
    $url=NuliBlog_ShowcaseUrl($article->Url);if($url==='')return '';
    $title=NuliBlog_ShowcaseEscape($article->Title);$href=NuliBlog_ShowcaseEscape($url);
    $html='<li class="post-entry moment-list-entry'.($article->IsTop?' toplist':'').'"><div class="post-entry-body"><span class="moment-list-quote" aria-hidden="true">”</span><div class="moment-list-heading"><a class="moment-list-badge" href="'.$href.'" aria-label="'.$title.'">'.NuliBlog_ShowcaseIcon('guestbook').'<span>说说</span></a><a class="moment-list-date" href="'.$href.'" aria-label="'.$title.'"><time datetime="'.$article->Time('Y-m-d').'">'.$article->Time('Y-m-d H:i').'</time></a><a class="moment-list-comments" href="'.NuliBlog_ShowcaseEscape(preg_replace('/#.*$/','',$url).'#divCommentPost').'" aria-label="评论：'.$title.'">'.NuliBlog_ShowcaseIcon('guestbook').'<span>'.max(0,(int)$article->CommNums).'</span></a>';
    if($article->IsTop)$html.='<span class="moment-list-pin">置顶</span>';
    $text=preg_replace('/(?:<br\s*\/?>\s*)+/i',' ',NuliBlog_ContentTypeSummary($article,220));$images=NuliBlog_ContentTypeImages($article->Content,3);
    $html.='</div><div class="moment-list-content'.($text===''?' is-image-only':'').'">';
    if($text!=='')$html.='<div class="moment-list-text">'.$text.'</div>';
    if($images){$html.='<div class="moment-list-images">';foreach($images as $image)$html.='<a href="'.$href.'" aria-label="'.$title.'"><img src="'.NuliBlog_ShowcaseEscape($image['url']).'" alt="'.NuliBlog_ShowcaseEscape($image['alt']).'" loading="lazy" decoding="async"></a>';$html.='</div>';}
    return $html.'</div></div></li>';
}
function NuliBlog_MomentStreamCard($post) {
    $url=NuliBlog_ShowcaseUrl($post->Url);if($url==='')return '';
    $title=NuliBlog_ShowcaseEscape($post->Title);$author=$post->Author;$group='moment-'.(int)$post->ID;
    $html='<article class="moment-stream-row" data-showcase-card><span class="showcase-avatar">'.NuliBlog_ShowcaseMonogram($author->StaticName,$author->Avatar).'</span><div class="moment-stream-main"><div class="moment-stream-meta"><strong>'.NuliBlog_ShowcaseEscape($author->StaticName).'</strong><a href="'.NuliBlog_ShowcaseEscape($url).'" aria-label="'.$title.'"><time datetime="'.$post->Time('Y-m-d').'">'.$post->Time('Y-m-d H:i').'</time></a><a class="moment-stream-comments" href="'.NuliBlog_ShowcaseEscape(preg_replace('/#.*$/','',$url).'#divCommentPost').'" aria-label="评论：'.$title.'">'.NuliBlog_ShowcaseIcon('guestbook').'<span>'.max(0,(int)$post->CommNums).'</span></a></div><div class="moment-stream-text" id="moment-text-'.(int)$post->ID.'" data-moment-text>'.NuliBlog_ContentTypeSummary($post,1800).'</div><button type="button" class="moment-expand" data-moment-expand aria-controls="moment-text-'.(int)$post->ID.'" aria-expanded="false" hidden>展开</button>';
    $images=NuliBlog_ContentTypeImages($post->Content);
    if($images){$html.='<div class="moment-stream-images">';foreach($images as $i=>$image)$html.='<a href="'.NuliBlog_ShowcaseEscape($image['url']).'" data-gallery-open data-gallery-group="'.$group.'" data-title="'.$title.'" data-caption="'.NuliBlog_ShowcaseEscape($image['alt']).'"'.($i>=3?' hidden tabindex="-1" aria-hidden="true"':'').'>'.($i<3?'<img src="'.NuliBlog_ShowcaseEscape($image['url']).'" alt="'.NuliBlog_ShowcaseEscape($image['alt']).'" loading="lazy" decoding="async">':'').($i===2&&count($images)>3?'<span>＋'.(count($images)-3).'</span>':'').'</a>';$html.='</div>';}
    return $html.'</div></article>';
}
function NuliBlog_MomentIsAutoTitle($title) {
    return is_string($title) && (bool)preg_match('/^说说 [0-9]{4}\/[0-9]{2}\/[0-9]{2}$/u',$title);
}

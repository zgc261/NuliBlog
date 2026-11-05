<?php
if (!defined('ZBP_PATH')) { exit('Access denied'); }
function NuliBlog_GalleryBool($raw,$label) {
    if (!is_scalar($raw) || !in_array((string)$raw,array('','0','1'),true)) throw new InvalidArgumentException($label.'格式不正确。');
    return (string)$raw==='1';
}
function NuliBlog_GalleryOrder($raw) {
    if (!is_scalar($raw) || !preg_match('/^[0-9]{1,7}$/D',(string)$raw) || (int)$raw>1000000) throw new InvalidArgumentException('相册排序值不正确。');
    return (int)$raw;
}
function NuliBlog_GalleryNormalizeSettings($rows) {
    if (!is_array($rows) || count($rows)>3000) throw new InvalidArgumentException('摄影文章展示设置格式或数量不正确。');
    $result=array();
    foreach($rows as $id=>$row) {
        if (!preg_match('/^[1-9][0-9]{0,9}$/D',(string)$id) || !is_array($row)) throw new InvalidArgumentException('摄影文章编号不正确。');
        $result[(int)$id]=array('featured'=>NuliBlog_GalleryBool(isset($row['featured'])?$row['featured']:'0','摄影精选'),'hidden'=>NuliBlog_GalleryBool(isset($row['hidden'])?$row['hidden']:'0','摄影展示状态'),'order'=>NuliBlog_GalleryOrder(isset($row['order'])?$row['order']:0));
    }
    return $result;
}
/** Read only metadata for all published photo articles; load bodies for the displayed page in one batch. */
function NuliBlog_GalleryArticleIndex() {
    global $zbp;
    static $index=null;
    if ($index!==null) return $index;
    $select=array('log_ID','log_Title','log_Type','log_Template','log_Status','log_PostTime','log_Alias','log_CateID','log_AuthorID','log_Meta');
    $index=array();
    foreach(NuliBlog_QueryPosts($select,array(array('=','log_Status',0),array('=','log_Template','article-photo')),array('log_PostTime'=>'DESC','log_ID'=>'DESC'),null) as $post) $index[(int)$post->ID]=$post;
    return $index;
}
function NuliBlog_GalleryItems(array $data,$includeHidden=false,$featuredFirst=true) {
    $items=array();
    foreach($data['gallery'] as $i=>$row) {
        $get=function($key)use($row){return isset($row[$key])&&is_scalar($row[$key])?(string)$row[$key]:'';};
        $time=$get('date')!==''?strtotime($get('date')):0;
        $items[]=array('key'=>'manual-'.$i,'source'=>'manual','index'=>$i,'post_id'=>0,'title'=>$get('title'),'image'=>$get('image'),'description'=>$get('description'),'group'=>$get('group')?:'生活片段','date'=>$get('date'),'time'=>$time?:0,'url'=>$get('image'),'featured'=>!empty($row['featured']),'hidden'=>false,'order'=>isset($row['order'])&&is_scalar($row['order'])?(int)$row['order']:$i);
    }
    foreach(NuliBlog_GalleryArticleIndex() as $id=>$post) {
        $settings=isset($data['photo_articles'][$id])&&is_array($data['photo_articles'][$id])?$data['photo_articles'][$id]:array();
        $hidden=!empty($settings['hidden']);if($hidden&&!$includeHidden)continue;
        $items[]=array('key'=>'article-'.$id,'source'=>'article','index'=>-1,'post_id'=>$id,'title'=>html_entity_decode($post->Title,ENT_QUOTES,'UTF-8'),'image'=>'','description'=>'','group'=>'摄影作品','date'=>$post->Time('Y-m-d'),'time'=>(int)$post->PostTime,'url'=>NuliBlog_ShowcaseUrl($post->Url),'featured'=>!empty($settings['featured']),'hidden'=>$hidden,'order'=>isset($settings['order'])&&is_scalar($settings['order'])?(int)$settings['order']:-1);
    }
    usort($items,function($a,$b)use($featuredFirst){
        if($featuredFirst&&$a['featured']!==$b['featured'])return $a['featured']?-1:1;
        if($a['order']!==$b['order'])return $a['order']<$b['order']?-1:1;
        if($a['time']!==$b['time'])return $a['time']>$b['time']?-1:1;
        return strcmp($a['key'],$b['key']);
    });
    return $items;
}
function NuliBlog_GalleryQuery($key,$max=300) {
    return isset($_GET[$key])&&is_string($_GET[$key])?trim(substr($_GET[$key],0,$max)):'';
}
function NuliBlog_GalleryUrl($url,$page,$group,$search) {
    if(!NuliBlog_ShowcaseUrl($url))return '';
    $url=preg_replace('/#.*$/','',$url);$parts=explode('?',$url,2);$query=array();if(isset($parts[1]))parse_str($parts[1],$query);
    foreach(array('nb_photo_page','nb_photo_group','nb_photo_q') as $key)unset($query[$key]);
    if($page>1)$query['nb_photo_page']=$page;if($group!=='')$query['nb_photo_group']=$group;if($search!=='')$query['nb_photo_q']=$search;
    return $parts[0].($query?'?'.http_build_query($query,'','&',PHP_QUERY_RFC3986):'').'#nuliblog-gallery';
}
function NuliBlog_GalleryFeed($article) {
    global $zbp;
    $data=NuliBlog_ShowcaseData();$all=NuliBlog_GalleryItems($data);$groups=array();foreach($all as $item)$groups[$item['group']]=true;
    $group=NuliBlog_GalleryQuery('nb_photo_group',120);$search=NuliBlog_GalleryQuery('nb_photo_q');$page=NuliBlog_ContentTypePage('photo');$size=12;
    $filtered=array_values(array_filter($all,function($item)use($group,$search){return ($group===''||$item['group']===$group)&&($search===''||stripos($item['title'].' '.$item['description'],$search)!==false);}));
    $visible=array_slice($filtered,($page-1)*$size,$size);$ids=array();foreach($visible as $item)if($item['source']==='article')$ids[]=$item['post_id'];
    $posts=array();if($ids)foreach(NuliBlog_QueryPosts('*',array(array('=','log_Status',0),array('=','log_Template','article-photo'),array('IN','log_ID',$ids)),null,null) as $post)$posts[(int)$post->ID]=$post;
    $html='<div class="nuliblog-gallery" id="nuliblog-gallery" data-gallery-layout="grid-2"><div class="gallery-toolbar"><form class="gallery-filter" method="get" action="'.NuliBlog_ShowcaseEscape(preg_replace('/[?#].*$/','',$article->Url)).'">';
    $query=parse_url($article->Url,PHP_URL_QUERY);$original=array();if(is_string($query))parse_str($query,$original);
    foreach($original as $key=>$value)if(is_scalar($value)&&!in_array($key,array('nb_photo_page','nb_photo_group','nb_photo_q'),true))$html.='<input type="hidden" name="'.NuliBlog_ShowcaseEscape($key).'" value="'.NuliBlog_ShowcaseEscape($value).'">';
    $html.='<label><span class="showcase-sr-only">相册分组</span><select name="nb_photo_group"><option value="">全部分组</option>';
    foreach($groups as $name=>$unused)$html.='<option value="'.NuliBlog_ShowcaseEscape($name).'"'.($group===(string)$name?' selected':'').'>'.NuliBlog_ShowcaseEscape($name).'</option>';
    $html.='</select></label><label><span class="showcase-sr-only">搜索照片或作品</span><input type="search" name="nb_photo_q" placeholder="搜索照片或作品" value="'.NuliBlog_ShowcaseEscape($search).'"></label><button type="submit">筛选</button></form><div class="gallery-layout-switch" role="group" aria-label="摄影展示方式">';
    foreach(array('list'=>'列表','grid-2'=>'双列','grid-3'=>'三列') as $mode=>$label)$html.='<button type="button" data-gallery-layout-button="'.$mode.'" aria-pressed="'.($mode==='grid-2'?'true':'false').'">'.NuliBlog_ShowcaseIcon($mode==='list'?'archive':'categories').'<span>'.$label.'</span></button>';
    $html.='</div></div><p class="gallery-result" role="status">共 '.count($filtered).' 项 · 第 '.$page.' 页</p><div class="gallery-collection">';
    foreach($visible as $item) {
        $isArticle=$item['source']==='article';$count=1;
        if($isArticle){if(!isset($posts[$item['post_id']]))continue;$post=$posts[$item['post_id']];$images=NuliBlog_ContentTypeImages($post->Content);$props=NuliBlog_Properties($post);$item['image']=$props['cover']??($images?$images[0]['url']:'');$item['description']=NuliBlog_ContentTypeSummary($post,100);$count=count($images);}
        $title=NuliBlog_ShowcaseEscape($item['title']);$url=NuliBlog_ShowcaseEscape($item['url']);
        $html.='<article class="gallery-item'.($item['featured']?' gallery-featured':'').'" data-showcase-card><a class="gallery-item-cover" href="'.$url.'"'.(!$isArticle?' data-gallery-open data-title="'.$title.'" data-caption="'.NuliBlog_ShowcaseEscape($item['description']).'"':'').'>'.NuliBlog_ShowcaseMonogram($item['title'],$item['image'],true);
        if($item['featured'])$html.='<span class="gallery-featured-label">★ 精选</span>';
        if($isArticle)$html.='<span class="gallery-item-count">'.$count.($count>=30?'+':'').' 张</span>';
        $html.='</a><div class="gallery-item-copy"><span class="gallery-item-group">'.NuliBlog_ShowcaseEscape($item['group']).'</span><h2><a href="'.$url.'"'.(!$isArticle?' data-gallery-open data-gallery-copy data-title="'.$title.'" data-caption="'.NuliBlog_ShowcaseEscape($item['description']).'"':'').'>'.$title.'</a></h2>';
        if($item['date']!=='')$html.='<time datetime="'.$item['date'].'">'.$item['date'].'</time>';
        $html.='<p>'.($isArticle?$item['description']:nl2br(NuliBlog_ShowcaseEscape($item['description']))).'</p></div></article>';
    }
    if(!$visible)$html.='<div class="showcase-empty">暂时没有匹配的照片或作品。</div>';
    $html.='</div><nav class="showcase-archive-pages" aria-label="相册翻页">';
    if($page>1)$html.='<a class="showcase-button secondary" href="'.NuliBlog_ShowcaseEscape(NuliBlog_GalleryUrl($article->Url,$page-1,$group,$search)).'">← 上一页</a>';
    if($page*$size<count($filtered))$html.='<a class="showcase-button" href="'.NuliBlog_ShowcaseEscape(NuliBlog_GalleryUrl($article->Url,$page+1,$group,$search)).'">下一页 →</a>';
    return $html.'</nav></div>';
}

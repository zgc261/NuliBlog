<?php
if (!defined('ZBP_PATH')) { exit('Access denied'); }
function NuliBlog_SeriesHubTemplates(){return array('article-series','page-series');}
function NuliBlog_SeriesIsHub($post){return $post&&(((int)$post->Type===0&&$post->Template==='article-series')||((int)$post->Type===1&&$post->Template==='page-series'));}
/** Series hubs can be native articles or pages, sharing the Post ID namespace. */
function NuliBlog_QuerySeriesHubs($select,$where,$order=null,$limit=null){
    global $zbp;$class=$zbp->GetPostType_ClassName(0);$model=new $class();
    array_unshift($where,array('IN','log_Type',array(0,1)),array('OR',array('AND',array('=','log_Type',0),array('=','log_Template','article-series')),array('AND',array('=','log_Type',1),array('=','log_Template','page-series'))));
    $sql=$zbp->db->sql->Select($model->GetTable(),$select,$where,$order,$limit);$result=array();
    foreach($zbp->GetListOrigin($sql) as $row){$class=$zbp->GetPostType_ClassName((int)$row['log_Type']);$post=new $class();$post->LoadInfoByAssoc($row);if(NuliBlog_SeriesIsHub($post))$result[]=$post;}
    return $result;
}
function NuliBlog_SeriesID($value) {
    if(!is_scalar($value)||!preg_match('/^[0-9]{1,10}$/D',(string)$value))throw new InvalidArgumentException('系列或文章编号格式不正确。');
    return (int)$value;
}
function NuliBlog_SeriesLegacyNodes($chapters){
    if(!is_array($chapters)||count($chapters)>30)throw new InvalidArgumentException('旧版章节格式不正确。');
    $nodes=array();$index=0;
    foreach($chapters as $chapter){
        if(!is_array($chapter))throw new InvalidArgumentException('旧版章节资料不正确。');
        $title=NuliBlog_ShowcaseText($chapter,'title',240,'章节名称');$articles=$chapter['articles']??array();
        if(!is_array($articles)||count($articles)>500)throw new InvalidArgumentException('旧版文章清单不正确。');
        if($title===''&&!$articles)continue;$parent='n'.(++$index);$nodes[]=array('id'=>$parent,'parent'=>'','title'=>$title,'article_id'=>0);
        foreach($articles as $raw){$id=NuliBlog_SeriesID($raw);if($id)$nodes[]=array('id'=>'n'.(++$index),'parent'=>$parent,'title'=>'','article_id'=>$id);}
    }
    return $nodes;
}
function NuliBlog_SeriesNormalizeNodes($raw,$hub){
    if(!is_array($raw)||count($raw)>1000)throw new InvalidArgumentException('每个系列最多 1000 个目录节点。');
    $map=array();$children=array(''=>array());$seen=array();
    foreach($raw as $node){
        if(!is_array($node))throw new InvalidArgumentException('目录节点格式不正确。');
        $id=$node['id']??'';$parent=$node['parent']??'';
        if(!is_string($id)||!preg_match('/^[a-zA-Z][a-zA-Z0-9_-]{0,47}$/D',$id)||!is_string($parent)||($parent!==''&&!preg_match('/^[a-zA-Z][a-zA-Z0-9_-]{0,47}$/D',$parent)))throw new InvalidArgumentException('目录节点编号或父目录不正确。');
        if(isset($map[$id]))throw new InvalidArgumentException('目录节点编号不能重复。');
        $article=NuliBlog_SeriesID($node['article_id']??0);$title=NuliBlog_ShowcaseText($node,'title',240,'目录名称');
        if($article===$hub&&$article)throw new InvalidArgumentException('系列汇总不能包含自身。');
        if($article&&isset($seen[$article]))throw new InvalidArgumentException('同一篇文章不能在同一系列重复加入。');
        if($article)$seen[$article]=true;
        $map[$id]=array('id'=>$id,'parent'=>$parent,'title'=>$title,'article_id'=>$article);
        if(!isset($children[$parent]))$children[$parent]=array();$children[$parent][]=$id;
    }
    if(count($seen)>500)throw new InvalidArgumentException('每个系列最多编排 500 篇文章。');
    foreach($map as $node)if($node['parent']!==''&&!isset($map[$node['parent']]))throw new InvalidArgumentException('父目录不存在，请重新选择。');
    $visited=array();$walk=function($parent,$depth)use(&$walk,&$visited,$children,$map){
        $result=array();foreach($children[$parent]??array() as $id){
            if($depth>3)throw new InvalidArgumentException('系列目录最多三级，请先调整子目录层级。');
            if(isset($visited[$id]))throw new InvalidArgumentException('目录存在循环引用。');$visited[$id]=true;
            $child=$walk($id,$depth+1);$node=$map[$id];
            if(!$node['article_id']&&$node['title']===''){if(!$child)continue;throw new InvalidArgumentException('分组目录需要填写名称。');}
            $result[]=$node;$result=array_merge($result,$child);
        }return $result;
    };
    $result=$walk('',1);if(count($visited)!==count($map))throw new InvalidArgumentException('目录存在循环引用，请重新选择父目录。');return $result;
}
function NuliBlog_SeriesStatus($value){
    $aliases=array('ongoing'=>'ongoing','completed'=>'completed','planned'=>'planned','持续更新'=>'ongoing','连载中'=>'ongoing','已完结'=>'completed','规划中'=>'planned');
    if(!is_string($value)||!isset($aliases[$value]))throw new InvalidArgumentException('status 请填写 ongoing、completed 或 planned。');return $aliases[$value];
}
function NuliBlog_SeriesNormalize($rows) {
    if(!is_array($rows)||count($rows)>50)throw new InvalidArgumentException('系列最多设置 50 个。');$result=array();$hubs=array();
    foreach($rows as $row){
        if(!is_array($row))throw new InvalidArgumentException('系列资料格式不正确。');$id=NuliBlog_SeriesID($row['hub_id']??0);$tag=NuliBlog_SeriesID($row['tag_id']??0);
        $item=array('hub_id'=>$id,'tag_id'=>$tag);
        foreach(array('summary'=>1800,'banner'=>1200,'cover'=>1200,'subtitle'=>360,'audience'=>600) as $key=>$limit)$item[$key]=NuliBlog_ShowcaseText($row,$key,$limit,'系列 '.$key);
        foreach(array('banner','cover') as $key)if($item[$key]!==''&&!NuliBlog_ShowcaseUrl($item[$key]))throw new InvalidArgumentException('系列图片需填写 HTTP/HTTPS 地址或 / 开头的站内路径。');
        $layout=NuliBlog_ShowcaseText($row,'cover_layout',10,'封面位置')?:'left';if(!in_array($layout,array('left','right'),true))throw new InvalidArgumentException('封面位置需为 left 或 right。');$item['cover_layout']=$layout;
        $status=NuliBlog_ShowcaseText($row,'status',30,'系列状态')?:'ongoing';$item['status']=NuliBlog_SeriesStatus($status);
        $item['nodes']=NuliBlog_SeriesNormalizeNodes(array_key_exists('nodes',$row)?$row['nodes']:NuliBlog_SeriesLegacyNodes($row['chapters']??array()),$id);
        if(!$id&&!$tag&&!$item['nodes']&&implode('',array_intersect_key($item,array_flip(array('summary','banner','cover','subtitle','audience'))))==='')continue;
        if(!$id)throw new InvalidArgumentException('请先发布使用系列汇总模板的文章或独立页面，再选择关联。');
        if(isset($hubs[$id]))throw new InvalidArgumentException('同一篇汇总只能配置一个系列。');$hubs[$id]=true;$result[]=$item;
    }return $result;
}
function NuliBlog_SeriesColumns($intro=false) {
    $select=array('log_ID','log_Title','log_Type','log_Status','log_Template','log_PostTime','log_UpdateTime','log_Alias','log_CateID','log_AuthorID','log_Meta');
    if($intro)$select[]='log_Intro';return $select;
}
/** Scope caches independently; admin draft titles never enter public lookups. */
function NuliBlog_SeriesPosts($ids,$public=true,$intro=false,$hubs=false) {
    static $cache=array();$key=($public?'public':'admin').($intro?'-intro':'').($hubs?'-hubs':'');
    if(!isset($cache[$key]))$cache[$key]=array();$ids=array_values(array_unique(array_filter(array_map('intval',$ids),function($id){return $id>0;})));$missing=array();
    foreach($ids as $id)if(!array_key_exists($id,$cache[$key]))$missing[]=$id;
    foreach(array_chunk($missing,400) as $batch){foreach($batch as $id)$cache[$key][$id]=false;$where=array(array('IN','log_ID',$batch));if($public)$where[]=array('=','log_Status',0);$query=$hubs?'NuliBlog_QuerySeriesHubs':'NuliBlog_QueryPosts';foreach($query(NuliBlog_SeriesColumns($intro),$where) as $post)$cache[$key][(int)$post->ID]=$post;}
    $result=array();foreach($ids as $id)if($cache[$key][$id]!==false)$result[$id]=$cache[$key][$id];return $result;
}
function NuliBlog_SeriesIDs($row){$ids=array();foreach($row['nodes'] as $node)if($node['article_id'])$ids[]=$node['article_id'];return $ids;}
function NuliBlog_SeriesPublicTree($row,$intro=false){
    $posts=NuliBlog_SeriesPosts(NuliBlog_SeriesIDs($row),true,$intro);$children=array();foreach($row['nodes'] as $node)$children[$node['parent']][]=$node;
    $walk=function($parent)use(&$walk,$children,$posts){$result=array();foreach($children[$parent]??array() as $node){
        $post=$posts[$node['article_id']]??null;if($post&&(in_array($post->Template,NuliBlog_SeriesHubTemplates(),true)||!NuliBlog_ShowcaseUrl($post->Url)))$post=null;
        $sub=$walk($node['id']);if($node['article_id']&&!$post&&!$sub)continue;
        $title=$node['article_id']&&!$post?'章节整理中':($node['title']!==''?$node['title']:($post?html_entity_decode($post->Title,ENT_QUOTES,'UTF-8'):''));
        $result[]=array('id'=>$node['id'],'title'=>$title,'post'=>$post,'children'=>$sub);
    }return $result;};return $walk('');
}
function NuliBlog_SeriesTreePosts($tree){$result=array();foreach($tree as $node){if($node['post'])$result[]=$node['post'];$result=array_merge($result,NuliBlog_SeriesTreePosts($node['children']));}return $result;}
/** Stale saved associations survive unrelated edits; new associations must be public and valid. */
function NuliBlog_SeriesValidateReferences($rows,$oldRows) {
    $old=array();foreach($oldRows as $row)$old[$row['hub_id']]=array_flip(NuliBlog_SeriesIDs($row));
    $ids=array();foreach($rows as $row){$ids[]=$row['hub_id'];$ids=array_merge($ids,NuliBlog_SeriesIDs($row));}
    if(!$ids)return;$posts=NuliBlog_SeriesPosts($ids);$hubIDs=array_column($rows,'hub_id');$hubPosts=NuliBlog_SeriesPosts($hubIDs,true,false,true);
    foreach($rows as $row){$id=$row['hub_id'];if(!isset($hubPosts[$id])&&!isset($old[$id]))throw new InvalidArgumentException('请关联已发布的系列汇总文章或系列汇总页面。');foreach(NuliBlog_SeriesIDs($row) as $pid)if((!isset($posts[$pid])||in_array($posts[$pid]->Template,NuliBlog_SeriesHubTemplates(),true))&&!isset($old[$id][$pid]))throw new InvalidArgumentException('新加入的条目必须是已发布的文章，且不能是系列汇总。');}
}
function NuliBlog_SeriesFind($id) { $data=NuliBlog_ShowcaseData();foreach($data['series'] as $row)if($row['hub_id']===(int)$id)return $row;return null; }
/** Compatibility view for integrations that previously read top-level chapters. */
function NuliBlog_SeriesChapters($row,$intro=false){$result=array();foreach(NuliBlog_SeriesPublicTree($row,$intro) as $node){$posts=NuliBlog_SeriesTreePosts(array($node));if($posts)$result[]=array('title'=>$node['title'],'posts'=>$posts);}return $result;}
function NuliBlog_SeriesHero($article){
    $row=NuliBlog_SeriesFind($article->ID);$props=NuliBlog_Properties($article);$data=NuliBlog_ShowcaseData();$tree=$row?NuliBlog_SeriesPublicTree($row):array();$posts=NuliBlog_SeriesTreePosts($tree);
    $get=function($key,$default='')use($row,$props){return $props[$key]??($row[$key]??$default);};$cover=$get('cover');$layout=$get('cover_layout','left');$status=$get('status','ongoing');$labels=array('ongoing'=>'持续更新','completed'=>'已完结','planned'=>'规划中');
    $author=$article->Author;$authorName=$props['author']??(is_object($author)?$author->StaticName:'');$updated=max((int)$article->PostTime,(int)$article->UpdateTime);foreach($posts as $post)$updated=max($updated,(int)$post->PostTime,(int)$post->UpdateTime);
    $banner=$get('banner');if($banner==='')$banner=$data['appearance']['banner']??'';
    $html='<section class="series-book series-book--'.$layout.'">';if($banner!=='')$html.='<span class="heading-art" aria-hidden="true"><img src="'.NuliBlog_ShowcaseEscape($banner).'" alt="" decoding="async"></span>';
    $html.='<div class="series-book-cover"><div class="series-book-fallback"><span>专题系列</span><strong>'.NuliBlog_ShowcaseEscape($article->Title).'</strong><small>NuliBlog · 阅读与实践</small></div>';
    if($cover!=='')$html.='<img src="'.NuliBlog_ShowcaseEscape($cover).'" alt="'.NuliBlog_ShowcaseEscape($article->Title).' 封面" decoding="async">';
    $html.='</div><div class="series-book-copy"><span class="series-book-eyebrow">'.NuliBlog_ShowcaseIcon('reading').'系列文章</span><h1>'.NuliBlog_ShowcaseEscape($article->Title).'</h1>';
    if($get('subtitle')!=='')$html.='<p class="series-book-subtitle">'.NuliBlog_ShowcaseEscape($get('subtitle')).'</p>';
    if($get('summary')!=='')$html.='<p class="series-book-summary">'.NuliBlog_ShowcaseEscape($get('summary')).'</p>';
    $html.='<dl class="series-book-meta">';if($authorName!=='')$html.='<div><dt>作者</dt><dd>'.NuliBlog_ShowcaseEscape($authorName).'</dd></div>';
    $html.='<div><dt>状态</dt><dd>'.$labels[$status].'</dd></div>';if($get('audience')!=='')$html.='<div class="series-book-audience"><dt>适合读者</dt><dd>'.NuliBlog_ShowcaseEscape($get('audience')).'</dd></div>';
    $html.='</dl><div class="series-stat"><span>'.count($tree).' 个一级目录</span><span>'.count($posts).' 篇文章</span><span>内容更新 '.date('Y-m-d',$updated).'</span></div><div class="series-book-actions">';
    if($posts)$html.='<a class="showcase-button" href="'.NuliBlog_ShowcaseEscape($posts[0]->Url).'">开始阅读 ↗</a>';
    return $html.'<a class="showcase-button secondary" href="#nb-series-catalogue">查看目录 ↓</a></div></div></section>';
}
function NuliBlog_SeriesRenderTree($tree,$hub,$prefix=array()){
    $html='<ol class="'.($prefix?'series-tree-children':'series-tree').'">';
    foreach($tree as $index=>$node){$path=array_merge($prefix,array($index+1));$depth=count($path);$number=implode('.',$path);$post=$node['post'];$children=$node['children'];$id='nb-series-'.$hub.'-'.$node['id'];$excerpt=$post?NuliBlog_ListSummary($post):'';
        $html.='<li class="series-tree-node" data-series-depth="'.$depth.'"><div class="series-tree-row">';
        if($children)$html.='<button type="button" class="series-tree-toggle" data-series-toggle aria-expanded="true" aria-controls="'.$id.'" aria-label="折叠子目录">'.NuliBlog_ShowcaseIcon('arrow').'</button>';else $html.='<span class="series-tree-spacer" aria-hidden="true"></span>';
        $html.='<span class="series-tree-number">'.$number.'</span>';if($post)$html.='<a class="series-tree-title" href="'.NuliBlog_ShowcaseEscape($post->Url).'">'.NuliBlog_ShowcaseEscape($node['title']).'</a>';else $html.='<span class="series-tree-title is-group">'.NuliBlog_ShowcaseEscape($node['title']).'</span>';
        if($post)$html.='<time datetime="'.$post->Time('Y-m-d').'">'.$post->Time('Y-m-d').'</time>';
        if($excerpt!=='')$html.='<button type="button" class="series-excerpt-toggle" data-series-excerpt aria-expanded="false" aria-controls="'.$id.'-excerpt">摘要</button>';
        $html.='</div>';if($excerpt!=='')$html.='<p class="series-node-excerpt" id="'.$id.'-excerpt" hidden>'.$excerpt.'</p>';
        if($children)$html.='<div class="series-tree-branch" id="'.$id.'">'.NuliBlog_SeriesRenderTree($children,$hub,$path).'</div>';
        $html.='</li>';
    }return $html.'</ol>';
}
function NuliBlog_SeriesCatalogue($article){
    $row=NuliBlog_SeriesFind($article->ID);$tree=$row?NuliBlog_SeriesPublicTree($row,true):array();$html='<section class="series-catalogue" id="nb-series-catalogue" aria-label="系列文章目录"><div class="series-catalogue-title"><h2>系列目录</h2><span>按推荐顺序阅读</span>';
    if($tree)$html.='<div class="series-tree-actions" role="group" aria-label="系列目录操作"><button type="button" data-series-expand-all>全部展开</button><button type="button" data-series-collapse-all>全部折叠</button><button type="button" data-series-show-excerpts>显示摘要</button><button type="button" data-series-hide-excerpts>隐藏摘要</button></div>';
    $html.='</div>';if(!$tree)return $html.'<p class="series-empty">系列目录正在整理中，欢迎稍后回来阅读。</p></section>';
    return $html.'<nav aria-label="三级系列目录">'.NuliBlog_SeriesRenderTree($tree,(int)$article->ID).'</nav></section>';
}
function NuliBlog_SeriesMembership($article) {
    if(!NuliBlog_IsArticle($article)||(int)$article->Status!==0||in_array($article->Template,NuliBlog_SeriesHubTemplates(),true))return '';
    $data=NuliBlog_ShowcaseData();$rows=array();$ids=array();foreach($data['series'] as $row)if(in_array((int)$article->ID,NuliBlog_SeriesIDs($row),true)){$rows[]=$row;$ids[]=$row['hub_id'];}
    if(!$rows)return '';$hubs=NuliBlog_SeriesPosts($ids,true,false,true);$html='';
    foreach($rows as $row){$hub=$hubs[$row['hub_id']]??null;if(!NuliBlog_SeriesIsHub($hub))continue;$url=NuliBlog_ShowcaseUrl($hub->Url);if($url==='')continue;$posts=NuliBlog_SeriesTreePosts(NuliBlog_SeriesPublicTree($row));$position=null;foreach($posts as $i=>$post)if((int)$post->ID===(int)$article->ID){$position=$i;break;}if($position===null)continue;
        $html.='<section class="series-membership" aria-label="所属系列"><div class="series-membership-head"><div><small>所属系列 · '.($position+1).' / '.count($posts).'</small><a href="'.NuliBlog_ShowcaseEscape($url).'">'.NuliBlog_ShowcaseEscape(html_entity_decode($hub->Title,ENT_QUOTES,'UTF-8')).'</a></div><a class="series-return" href="'.NuliBlog_ShowcaseEscape(preg_replace('/#.*$/','',$url).'#nb-series-catalogue').'">返回系列目录 ↗</a></div><nav class="series-neighbors" aria-label="系列内翻篇">';
        foreach(array(-1=>'系列上一篇',1=>'系列下一篇') as $offset=>$label){$target=$posts[$position+$offset]??null;if(!$target)continue;$targetUrl=NuliBlog_ShowcaseUrl($target->Url);if($targetUrl==='')continue;$html.='<a href="'.NuliBlog_ShowcaseEscape($targetUrl).'"'.($offset===1?' class="is-next"':'').'><small>'.$label.'</small><span>'.NuliBlog_ShowcaseEscape(html_entity_decode($target->Title,ENT_QUOTES,'UTF-8')).'</span></a>';}
        $html.='</nav></section>';
    }
    return $html;
}
/** Auth/CSRF is enforced by the endpoint before calling this bounded, read-only search. */
function NuliBlog_SeriesSearch($action,$query,$page,$tag=0) {
    global $zbp;$size=20;$where=array();$offset=($page-1)*$size;
    if($action==='tags'){$where[]=array('=','tag_Type',0);if($query!=='')$where[]=array('LIKE','tag_Name','%'.$query.'%');$rows=$zbp->GetTagList('*',$where,array('tag_Name'=>'ASC'),array($offset,$size+1));$items=array();foreach(array_slice($rows,0,$size) as $row)$items[]=array('id'=>(int)$row->ID,'title'=>html_entity_decode($row->Name,ENT_QUOTES,'UTF-8'));}
    else {$where[]=array('=','log_Status',0);if($action!=='hubs')$where[]=array('NOT IN','log_Template',NuliBlog_SeriesHubTemplates());if($query!=='')$where[]=preg_match('/^[1-9][0-9]{0,9}$/D',$query)?array('=','log_ID',(int)$query):array('LIKE','log_Title','%'.$query.'%');if($action==='discover'){if(!$tag)throw new InvalidArgumentException('请先选择用于发现文章的标签。');$where[]=array('LIKE','log_Tag','%{'.$tag.'}%');}$queryFunction=$action==='hubs'?'NuliBlog_QuerySeriesHubs':'NuliBlog_QueryPosts';$rows=$queryFunction(NuliBlog_SeriesColumns(),$where,array('log_PostTime'=>'DESC','log_ID'=>'DESC'),array($offset,$size+1));$items=array();foreach(array_slice($rows,0,$size) as $post)$items[]=array('id'=>(int)$post->ID,'title'=>html_entity_decode($post->Title,ENT_QUOTES,'UTF-8'),'date'=>$post->Time('Y-m-d'),'type'=>(int)$post->Type);}
    return array('items'=>$items,'has_more'=>count($rows)>$size,'page'=>$page);
}

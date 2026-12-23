<?php
if(!defined('ZBP_PATH'))exit('Access denied');
function NuliBlog_TopicQuery($where,$order=null,$limit=null){
    global $zbp;$class=$zbp->GetPostType_ClassName(0);$model=new $class();
    array_unshift($where,array('IN','log_Type',array(0,1)));
    $sql=$zbp->db->sql->Select($model->GetTable(),NuliBlog_SeriesColumns(),$where,$order,$limit);$out=array();
    foreach($zbp->GetListOrigin($sql) as $row){$class=$zbp->GetPostType_ClassName((int)$row['log_Type']);$post=new $class();$post->LoadInfoByAssoc($row);$out[]=$post;}return $out;
}
function NuliBlog_TopicPosts($ids,$public=true){
    $out=array();$ids=array_values(array_unique(array_filter(array_map('intval',$ids))));
    foreach(array_chunk($ids,200) as $batch){$where=array(array('IN','log_ID',$batch));if($public)$where[]=array('=','log_Status',0);foreach(NuliBlog_TopicQuery($where) as $post)$out[(int)$post->ID]=$post;}return $out;
}
function NuliBlog_TopicsNormalize($rows){
    if(!is_array($rows)||count($rows)>30)throw new InvalidArgumentException('最多设置30个专题。');$out=array();$pages=array();$total=0;
    foreach($rows as $row){
        if(!is_array($row))throw new InvalidArgumentException('专题资料格式不正确。');
        $id=NuliBlog_SeriesID($row['page_id']??0);$name=NuliBlog_ShowcaseText($row,'name',240,'专题名称');$description=NuliBlog_ShowcaseText($row,'description',1800,'专题简介');$banner=NuliBlog_ShowcaseText($row,'banner',1200,'专题背景图');
        $items=NuliBlog_ShowcaseRows($row,'items',200);$normalized=array();$used=array();
        foreach($items as $item){
            $pid=NuliBlog_SeriesID($item['post_id']??0);$entry=array('post_id'=>$pid);
            foreach(array('title'=>240,'description'=>1800,'image'=>1200,'url'=>1200,'group'=>120) as $key=>$max)$entry[$key]=NuliBlog_ShowcaseText($item,$key,$max,'专题条目 '.$key);
            $meaningful=$pid||implode('',array_diff_key($entry,array('post_id'=>true)))!=='';if(!$meaningful)continue;
            if(!$pid&&($entry['title']===''||$entry['url']===''))throw new InvalidArgumentException('手动链接条目需要填写标题和跳转地址，或选择站内文章/页面。');
            foreach(array('image','url') as $key)if($entry[$key]!==''&&!NuliBlog_ShowcaseUrl($entry[$key]))throw new InvalidArgumentException('专题图片和链接需使用 HTTP/HTTPS 地址或 / 开头的站内路径。');
            if($id&&$pid===$id)throw new InvalidArgumentException('专题条目不能跳转到本专题自身。');
            $identity=$pid?'post:'.$pid:'url:'.$entry['url'];if(isset($used[$identity]))throw new InvalidArgumentException('同一专题不能重复添加同一个目标。');$used[$identity]=true;
            $entry['featured']=NuliBlog_GalleryBool($item['featured']??0,'专题精选');$entry['order']=NuliBlog_GalleryOrder($item['order']??count($normalized));$normalized[]=$entry;
        }
        if(!$id&&$name===''&&$description===''&&$banner===''&&!$normalized)continue;
        if(!$id)throw new InvalidArgumentException('请先发布一个“专题导航”页面，再选择关联页面。');
        if(isset($pages[$id]))throw new InvalidArgumentException('一个页面只能关联一份专题资料。');$pages[$id]=true;
        if($banner!==''&&!NuliBlog_ShowcaseUrl($banner))throw new InvalidArgumentException('专题背景图地址不正确。');
        $view=$row['view']??'grid2';if(!is_string($view)||!in_array($view,array('list','grid2','grid3'),true))throw new InvalidArgumentException('专题默认布局不正确。');
        $total+=count($normalized);if($total>600)throw new InvalidArgumentException('全部专题合计最多600个条目。');
        $out[]=array('page_id'=>$id,'name'=>$name,'description'=>$description,'banner'=>$banner,'view'=>$view,'filters'=>NuliBlog_GalleryBool($row['filters']??1,'专题筛选'),'items'=>$normalized);
    }return $out;
}
function NuliBlog_TopicsValidateReferences($rows,$previous){
    $old=array();foreach($previous as $row){$old[$row['page_id']]=array_fill_keys(array_column($row['items'],'post_id'),true);}
    $ids=array();foreach($rows as $row){$ids[]=$row['page_id'];foreach($row['items'] as $item)if($item['post_id'])$ids[]=$item['post_id'];}$posts=NuliBlog_TopicPosts($ids);
    foreach($rows as $row){$id=$row['page_id'];$hub=$posts[$id]??null;if((!$hub||(int)$hub->Type!==1||$hub->Template!=='page-topic')&&!isset($old[$id]))throw new InvalidArgumentException('专题需关联已发布、使用“NuliBlog · 专题导航”模板的独立页面。');foreach($row['items'] as $item)if($item['post_id']&&!isset($posts[$item['post_id']])&&!isset($old[$id][$item['post_id']]))throw new InvalidArgumentException('新关联的条目必须是已发布的文章或页面。');}
}
function NuliBlog_TopicFind($page){$data=NuliBlog_ShowcaseData();foreach($data['topics'] as $row)if($row['page_id']===(int)$page->ID)return $row;return null;}
function NuliBlog_TopicHeading($page){
    $row=NuliBlog_TopicFind($page);$description=$row&&$row['description']!==''?$row['description']:NuliBlog_ShowcaseKinds()['topic']['description'];
    $banner=$row&&$row['banner']!==''?'<span class="heading-art" aria-hidden="true"><img src="'.NuliBlog_ShowcaseEscape($row['banner']).'" alt="" decoding="async"></span>':NuliBlog_Banner($page,'topic');
    return '<div class="showcase-heading">'.$banner.'<span class="showcase-eyebrow">'.NuliBlog_ShowcaseIcon('topic').'专题导航</span><h1>'.NuliBlog_ShowcaseEscape($page->Title).'</h1><p>'.nl2br(NuliBlog_ShowcaseEscape($description)).'</p></div>';
}
function NuliBlog_TopicFeed($page){
    $topic=NuliBlog_TopicFind($page);if(!$topic)return '<div class="showcase-empty">专题内容正在整理中。</div>';
    $posts=NuliBlog_TopicPosts(array_column($topic['items'],'post_id'));$rows=array();$groups=array();
    foreach($topic['items'] as $index=>$item){$post=$item['post_id']?($posts[$item['post_id']]??null):null;if($item['post_id']&&!$post)continue;
        $item['url']=$post?NuliBlog_ShowcaseUrl($post->Url):$item['url'];if(!$item['url'])continue;
        if($item['title']==='')$item['title']=$post?html_entity_decode($post->Title,ENT_QUOTES,'UTF-8'):'';
        $item['position']=$index;$item['filter_group']=$item['group']?:'其他';$groups[$item['filter_group']]=true;$rows[]=$item;
    }
    usort($rows,function($a,$b){return ($b['featured']<=>$a['featured'])?:($a['order']<=>$b['order'])?:($a['position']<=>$b['position']);});
    $html='<div class="topic-collection" data-topic-page="'.(int)$page->ID.'" data-topic-view="'.$topic['view'].'"><div class="topic-toolbar">';
    if($topic['filters']&&$rows)$html.=NuliBlog_ShowcaseFilter($groups,'专题条目','topic');
    $html.='<div class="topic-view-tools" role="group" aria-label="条目显示方式">';foreach(array('list'=>'列表','grid2'=>'两列','grid3'=>'三列') as $key=>$label)$html.='<button type="button" data-topic-view-button="'.$key.'" aria-pressed="'.($key===$topic['view']?'true':'false').'">'.$label.'</button>';
    $html.='</div></div><div class="topic-grid">';
    foreach($rows as $item){$title=NuliBlog_ShowcaseEscape($item['title']);$html.='<a class="topic-card'.($item['featured']?' is-featured':'').'" href="'.NuliBlog_ShowcaseEscape($item['url']).'" data-showcase-card data-group="'.NuliBlog_ShowcaseEscape($item['filter_group']).'" data-search="'.NuliBlog_ShowcaseEscape($item['title'].' '.$item['description'].' '.$item['group']).'"><div class="topic-cover">';
        if($item['image']!=='')$html.='<img src="'.NuliBlog_ShowcaseEscape($item['image']).'" alt="" loading="lazy" decoding="async">';
        $html.='<span class="topic-cover-fallback" aria-hidden="true">'.NuliBlog_ShowcaseIcon('topic').'</span></div><div class="topic-copy"><div class="topic-card-meta">'.($item['group']!==''?'<span>'.NuliBlog_ShowcaseEscape($item['group']).'</span>':'').($item['featured']?'<span class="topic-featured">精选</span>':'').'</div><h2>'.$title.'<span class="topic-card-arrow" aria-hidden="true">↗</span></h2>'.($item['description']!==''?'<p>'.nl2br(NuliBlog_ShowcaseEscape($item['description'])).'</p>':'').'</div></a>';
    }
    return $html.'</div><div class="showcase-empty" data-filter-empty'.($rows?' hidden':'').'>'.($rows?'没有匹配的条目，请尝试其他分组或关键词。':'专题内容正在整理中。').'</div></div>';
}
function NuliBlog_TopicSearch($query,$page,$hubs=false){
    $where=array(array('=','log_Status',0));if($hubs){$where[]=array('=','log_Type',1);$where[]=array('=','log_Template','page-topic');}
    if($query!=='')$where[]=preg_match('/^[1-9][0-9]{0,9}$/D',$query)?array('=','log_ID',(int)$query):array('LIKE','log_Title','%'.$query.'%');
    $posts=NuliBlog_TopicQuery($where,array('log_PostTime'=>'DESC','log_ID'=>'DESC'),array(($page-1)*20,21));$items=array();foreach(array_slice($posts,0,20) as $post)$items[]=array('id'=>(int)$post->ID,'title'=>html_entity_decode($post->Title,ENT_QUOTES,'UTF-8'),'type'=>(int)$post->Type,'date'=>$post->Time('Y-m-d'));return array('items'=>$items,'page'=>$page,'has_more'=>count($posts)>20);
}

<?php
if (!defined('ZBP_PATH')) { exit('Access denied'); }

/** Shared catalogue: native page templates, labels and structured content fields. */
function NuliBlog_ShowcaseKinds() {
    return array(
        'topic' => array('name'=>'专题导航','eyebrow'=>'主题精选','description'=>'围绕一个主题，汇集值得阅读与探索的内容。'),
        'links' => array('name'=>'友情链接','eyebrow'=>'朋友与推荐','description'=>'连接有趣的人，发现值得阅读的内容。'),
        'products' => array('name'=>'产品汇总','eyebrow'=>'我的设备','description'=>'记录使用过的设备、收藏与真实体验。'),
        'projects' => array('name'=>'项目分享','eyebrow'=>'项目发现','description'=>'分享自己的实践，也发现值得体验的第三方项目。'),
        'project' => array('name'=>'项目详情','eyebrow'=>'项目介绍','description'=>''),
        'about' => array('name'=>'关于我','eyebrow'=>'认识一下','description'=>'关于我，以及这个记录与分享的地方。'),
        'archive' => array('name'=>'文章归档','eyebrow'=>'时间里的文字','description'=>'沿着时间线，重新发现那些写下的想法。'),
        'categories' => array('name'=>'分类导航','eyebrow'=>'探索主题','description'=>'从感兴趣的领域出发，找到值得深入阅读的内容。'),
        'tags' => array('name'=>'标签云','eyebrow'=>'关键词索引','description'=>'每一个关键词，都是通向另一段阅读的入口。'),
        'guestbook' => array('name'=>'留言板','eyebrow'=>'来聊一聊','description'=>'分享一个想法，留下一句问候，很高兴在这里遇见你。'),
        'moments' => array('name'=>'说说动态','eyebrow'=>'日常片段','description'=>'不一定写成长文，也值得留住的灵感与日常。'),
        'resources' => array('name'=>'资源导航','eyebrow'=>'发现好工具','description'=>'整理真正用过、值得收藏的工具、网站与学习资源。'),
        'reading' => array('name'=>'书影音','eyebrow'=>'阅读与欣赏','description'=>'书页、光影与旋律，记录那些留下回响的作品。'),
        'photography' => array('name'=>'摄影作品集','eyebrow'=>'用照片讲故事','description'=>'以光影记录生活，在镜头里发现值得珍藏的瞬间。'),
        'gallery' => array('name'=>'相册','eyebrow'=>'光影留存','description'=>'收集生活里的画面，留住值得回看的瞬间。'),
        'now' => array('name'=>'任务时间轴','eyebrow'=>'任务进展','description'=>'最近的关注、正在推进的事情，以及下一步的小目标。'),
        'changelog' => array('name'=>'更新日志','eyebrow'=>'持续生长','description'=>'记录网站与作品的变化，让每一次进步都有迹可循。')
    );
}
function NuliBlog_ShowcaseExtraSchema() {
    return array(
        'products'=>array('limit'=>200,'label'=>'产品','unit'=>'个产品','empty'=>'设备与体验正在整理中。','fields'=>array()),
        'moments'=>array('limit'=>100,'label'=>'动态','unit'=>'条动态','empty'=>'新的日常片段，正在慢慢积累。','fields'=>array(
            'date'=>array('时间','date',10), 'group'=>array('话题','text',120), 'text'=>array('动态正文','textarea',6000,'required'=>true), 'image'=>array('配图地址','url',1200), 'url'=>array('相关链接','url',1200))),
        'resources'=>array('limit'=>200,'label'=>'资源','unit'=>'项资源','empty'=>'好用的资源正在整理中。','fields'=>array(
            'name'=>array('资源名称','text',240,'required'=>true), 'group'=>array('分组','text',120), 'url'=>array('访问地址','url',1200,'required'=>true), 'image'=>array('图标地址','url',1200), 'description'=>array('推荐理由','textarea',1200))),
        'reading'=>array('limit'=>100,'label'=>'作品','unit'=>'部作品','empty'=>'把喜欢的书、电影和音乐，慢慢收藏在这里。','fields'=>array(
            'title'=>array('作品名称','text',240,'required'=>true), 'creator'=>array('作者 / 导演 / 音乐人','text',240), 'kind'=>array('作品类型','select',20,'options'=>array('book'=>'图书','movie'=>'电影 / 剧集','music'=>'音乐')), 'status'=>array('欣赏状态','select',20,'options'=>array('planned'=>'想看 / 想听','current'=>'正在进行','done'=>'已完成')), 'rating'=>array('个人评分（0 为不评分，最高 5）','rating',1), 'image'=>array('封面地址','url',1200), 'url'=>array('作品链接','url',1200), 'description'=>array('简短感想','textarea',1800))),
        'gallery'=>array('limit'=>120,'label'=>'照片','unit'=>'张照片','empty'=>'值得珍藏的画面，即将在这里相遇。','fields'=>array(
            'title'=>array('照片标题','text',240,'required'=>true), 'image'=>array('图片地址','url',1200,'required'=>true), 'group'=>array('相册分组','text',120), 'date'=>array('拍摄日期','date',10), 'description'=>array('照片说明 / 地点','textarea',1200), 'featured'=>array('精选照片','checkbox',1))),
        'now'=>array('limit'=>30,'label'=>'近况','unit'=>'项近况','empty'=>'最近的关注与计划，正在整理中。','fields'=>array(
            'title'=>array('正在做的事','text',240,'required'=>true), 'group'=>array('领域','text',120), 'status'=>array('状态','select',20,'options'=>array('current'=>'进行中','planned'=>'接下来','done'=>'已完成')), 'date'=>array('更新日期','date',10), 'text'=>array('近况说明','textarea',2400), 'url'=>array('相关链接','url',1200))),
        'changelog'=>array('limit'=>60,'label'=>'更新','unit'=>'次更新','empty'=>'每一次值得记录的变化，都会留在这里。','fields'=>array(
            'version'=>array('版本 / 阶段','text',90), 'date'=>array('更新日期','date',10), 'title'=>array('更新标题','text',240,'required'=>true), 'kind'=>array('更新类型','select',20,'options'=>array('feature'=>'新增功能','improve'=>'体验优化','fix'=>'问题修复','note'=>'其他记录')), 'text'=>array('更新内容','textarea',6000), 'url'=>array('详情链接','url',1200)))
    );
}
function NuliBlog_ShowcaseExtraNormalize(array $data, array $result) {
    foreach (NuliBlog_ShowcaseExtraSchema() as $kind => $schema) {
        if($kind==='products'){$result[$kind]=NuliBlog_ProductsNormalize($data[$kind]??array());continue;}
        $result[$kind] = array();
        foreach (NuliBlog_ShowcaseRows($data,$kind,$schema['limit']) as $row) {
            $item = array(); $hasContent = false;
            foreach ($schema['fields'] as $key => $field) {
                if ($field[1] === 'checkbox') { $item[$key] = NuliBlog_GalleryBool(isset($row[$key])?$row[$key]:'0', $field[0]); continue; }
                if ($field[1] === 'rating') {
                    $raw = isset($row[$key]) ? $row[$key] : '0';
                    if (!is_scalar($raw) || !preg_match('/^[0-5]$/D',(string)$raw)) throw new InvalidArgumentException('评分请填写 0 至 5 的整数。');
                    $item[$key] = (int)$raw;
                    continue;
                }
                $value = NuliBlog_ShowcaseText($row,$key,$field[2],$field[0]);
                if ($field[1] === 'select') {
                    if ($value === '') { $keys = array_keys($field['options']); $value = $keys[0]; }
                    if (!isset($field['options'][$value])) throw new InvalidArgumentException($field[0].'选项不正确。');
                } else {
                    if ($value !== '') $hasContent = true;
                    if ($value !== '' && $field[1] === 'url' && !NuliBlog_ShowcaseUrl($value)) throw new InvalidArgumentException($field[0].'需填写 HTTP/HTTPS 地址或 / 开头的站内路径。');
                    if ($value !== '' && $field[1] === 'date') {
                        $date = DateTime::createFromFormat('!Y-m-d',$value);
                        if (!$date || $date->format('Y-m-d') !== $value) throw new InvalidArgumentException($field[0].'需填写有效的 YYYY-MM-DD 日期。');
                    }
                }
                $item[$key] = $value;
            }
            if (!$hasContent) continue;
            foreach ($schema['fields'] as $key => $field) if (!empty($field['required']) && $item[$key] === '') throw new InvalidArgumentException($schema['label'].'中的“'.$field[0].'”不能为空。');
            if ($kind === 'gallery') $item['order'] = NuliBlog_GalleryOrder(isset($row['order'])?$row['order']:count($result[$kind]));
            $result[$kind][] = $item;
        }
    }
    $result['nav_icons']=NuliBlog_NavIconsNormalize($data['nav_icons']??array());
    $result['nav_priority']=NuliBlog_NavPriorityNormalize($data['nav_priority']??array());
    $result['tasks']=NuliBlog_TasksNormalize($data['tasks']??array());
    $result['topics']=NuliBlog_TopicsNormalize($data['topics']??array());
    $result['series']=NuliBlog_SeriesNormalize(isset($data['series'])?$data['series']:array());
    $result['page_banners']=NuliBlog_PageBannersNormalize(isset($data['page_banners'])?$data['page_banners']:array());
    $result['appearance']=NuliBlog_AppearanceNormalize(isset($data['appearance'])?$data['appearance']:array());
    $result['photo_articles'] = NuliBlog_GalleryNormalizeSettings(isset($data['photo_articles'])?$data['photo_articles']:array());
    return $result;
}
function NuliBlog_ShowcaseExtraGroup($kind, array $row) {
    $schema = NuliBlog_ShowcaseExtraSchema();
    if ($kind === 'reading') return $schema[$kind]['fields']['kind']['options'][$row['kind']];
    if ($kind === 'changelog') return $schema[$kind]['fields']['kind']['options'][$row['kind']];
    return isset($row['group']) && $row['group'] !== '' ? $row['group'] : array('moments'=>'日常','resources'=>'精选资源','gallery'=>'生活片段','now'=>'最近关注')[$kind];
}
function NuliBlog_ShowcaseExtraHeader($kind,array $rows) {
    $groups = array();
    foreach ($rows as $row) $groups[NuliBlog_ShowcaseExtraGroup($kind,$row)] = true;
    return NuliBlog_ShowcaseFilter($groups,NuliBlog_ShowcaseKinds()[$kind]['name'],$kind);
}
/** Small built-in SVGs; resource styling does not depend on an icon font. */
function NuliBlog_ResourceIcon($group) {
    $name='tag';
    if($group==='')$name='layers';
    elseif(preg_match('/开发|编程|代码|程序|developer|coding|code/iu',$group))$name='code';
    elseif(preg_match('/文本|文档|文字|笔记|text|document/iu',$group))$name='book';
    elseif(preg_match('/图片|图像|摄影|视频|媒体|image|photo|video|media/iu',$group))$name='image';
    elseif(preg_match('/音乐|音频|audio|music/iu',$group))$name='headphones';
    elseif(preg_match('/无线电|收音|radio/iu',$group))$name='radio';
    elseif(preg_match('/工具|实用|tool|utility/iu',$group))$name='toolbox';
    elseif(preg_match('/学习|教程|资料|阅读|learn|read/iu',$group))$name='book';
    $paths=NuliBlog_NavIconPaths();
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.$paths[$name].'"/></svg>';
}
function NuliBlog_ShowcaseExtraLink($url,$label='了解更多') {
    if ($url === '' || !NuliBlog_ShowcaseUrl($url)) return '';
    return '<a class="showcase-text-link" href="'.NuliBlog_ShowcaseEscape($url).'" target="_blank" rel="noopener noreferrer">'.$label.' ↗</a>';
}
function NuliBlog_ShowcaseExtraCards($kind) {
    $data=NuliBlog_ShowcaseData(); $schema=NuliBlog_ShowcaseExtraSchema();
    if (!isset($schema[$kind])) return '';
    $rows=$data[$kind]; $html=NuliBlog_ShowcaseExtraHeader($kind,$rows);
    if (!$rows) return '<div class="showcase-empty">'.$schema[$kind]['empty'].'</div>';
    $html.='<div class="showcase-extra-grid extra-'.$kind.'">';
    foreach($rows as $row) {
        $group=NuliBlog_ShowcaseExtraGroup($kind,$row);
        $title=isset($row['name'])?$row['name']:(isset($row['title'])?$row['title']:'');
        $body=isset($row['text'])?$row['text']:(isset($row['description'])?$row['description']:'');
        $attrs=' data-showcase-card data-group="'.NuliBlog_ShowcaseEscape($group).'" data-search="'.NuliBlog_ShowcaseEscape($title.' '.$body.' '.($row['creator']??'').($kind==='resources'?' '.$group:'')).'"';
        $date=empty($row['date'])?'':'<time datetime="'.$row['date'].'">'.$row['date'].'</time>';
        $tag='<span class="showcase-extra-tag">'.NuliBlog_ShowcaseEscape($group).'</span>';
        if ($kind==='resources') {
            $icon=$row['image']!==''?NuliBlog_ShowcaseMonogram($title,$row['image']):NuliBlog_ResourceIcon($group);
            $html.='<a class="showcase-resource-card"'.$attrs.' href="'.NuliBlog_ShowcaseEscape($row['url']).'" target="_blank" rel="noopener noreferrer"><div class="resource-card-heading"><span class="showcase-avatar" aria-hidden="true">'.$icon.'</span><h2>'.NuliBlog_ShowcaseEscape($title).'</h2></div><p class="resource-card-description">'.nl2br(NuliBlog_ShowcaseEscape($body)).'</p><div class="resource-card-footer">'.$tag.'<span class="resource-card-launch"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3h7v7M21 3l-11 11M10 3H3v18h18v-7"/></svg><span>访问</span></span></div></a>';
        } elseif ($kind==='gallery') {
            $html.='<figure class="showcase-photo-card"'.$attrs.'><a class="showcase-photo-open" data-gallery-open data-title="'.NuliBlog_ShowcaseEscape($title).'" data-caption="'.NuliBlog_ShowcaseEscape($body).'" href="'.NuliBlog_ShowcaseEscape($row['image']).'" aria-label="查看照片：'.NuliBlog_ShowcaseEscape($title).'"><img src="'.NuliBlog_ShowcaseEscape($row['image']).'" alt="'.NuliBlog_ShowcaseEscape($title).'" loading="lazy" decoding="async"><span class="showcase-photo-fallback" hidden>图片暂时无法显示</span><span class="showcase-photo-zoom" aria-hidden="true">＋</span></a><figcaption>'.$tag.'<h2>'.NuliBlog_ShowcaseEscape($title).'</h2>'.$date.'<p>'.nl2br(NuliBlog_ShowcaseEscape($body)).'</p></figcaption></figure>';
        } elseif ($kind==='reading') {
            $states=$schema[$kind]['fields']['status']['options'];
            $html.='<article class="showcase-reading-card"'.$attrs.' data-rating="'.(int)$row['rating'].'"><div class="showcase-reading-cover">'.NuliBlog_ShowcaseMonogram($title,$row['image'],true).'</div><div class="showcase-reading-copy"><div class="showcase-reading-meta">'.$tag.'<span class="showcase-reading-state">'.$states[$row['status']].'</span>'.($row['url']!==''?'<div class="showcase-reading-detail">'.NuliBlog_ShowcaseExtraLink($row['url'],'作品详情').'</div>':'').'</div><h2>'.NuliBlog_ShowcaseEscape($title).'</h2>';
            if($row['creator']!=='')$html.='<p class="showcase-creator">'.NuliBlog_ShowcaseEscape($row['creator']).'</p>';
            if($row['rating'])$html.='<span class="showcase-rating" aria-label="个人评分 '.$row['rating'].' 分，满分 5 分">'.str_repeat('★',$row['rating']).'<span aria-hidden="true">'.str_repeat('☆',5-$row['rating']).'</span></span>';
            $html.='<p>'.nl2br(NuliBlog_ShowcaseEscape($body)).'</p></div></article>';
        } elseif ($kind==='moments') {
            $html.='<article class="showcase-moment"'.$attrs.'><div class="showcase-moment-dot" aria-hidden="true"></div><div class="showcase-moment-meta">'.$tag.$date.'</div><p class="showcase-moment-text">'.nl2br(NuliBlog_ShowcaseEscape($body)).'</p>';
            if($row['image']!=='')$html.='<a class="showcase-moment-image" href="'.NuliBlog_ShowcaseEscape($row['image']).'" target="_blank" rel="noopener noreferrer"><img src="'.NuliBlog_ShowcaseEscape($row['image']).'" alt="动态配图" loading="lazy" decoding="async"></a>';
            $html.=NuliBlog_ShowcaseExtraLink($row['url'],'相关内容').'</article>';
        } elseif ($kind==='now') {
            $states=$schema[$kind]['fields']['status']['options'];
            $html.='<article class="showcase-now-card"'.$attrs.'><div class="showcase-now-meta">'.$tag.'<span class="showcase-status now-'.$row['status'].'">'.$states[$row['status']].'</span></div><h2>'.NuliBlog_ShowcaseEscape($title).'</h2><p>'.nl2br(NuliBlog_ShowcaseEscape($body)).'</p><div class="showcase-now-footer">'.$date.NuliBlog_ShowcaseExtraLink($row['url'],'相关进展').'</div></article>';
        } else {
            $html.='<article class="showcase-change"'.$attrs.'><div class="showcase-change-meta">'.$tag.$date;
            if($row['version']!=='')$html.='<span class="showcase-version">'.NuliBlog_ShowcaseEscape($row['version']).'</span>';
            $html.='</div><h2>'.NuliBlog_ShowcaseEscape($title).'</h2><p>'.nl2br(NuliBlog_ShowcaseEscape($body)).'</p>'.NuliBlog_ShowcaseExtraLink($row['url'],'更新详情').'</article>';
        }
    }
    return $html.'</div><div class="showcase-empty" data-filter-empty hidden>暂时没有匹配的内容，请尝试其他分类或关键词。</div>';
}
function NuliBlog_ShowcaseQueryPage() {
    $value=isset($_GET['nb_archive_page'])?$_GET['nb_archive_page']:'1';
    return is_string($value) && preg_match('/^[1-9][0-9]{0,4}$/D',$value)?(int)$value:1;
}
function NuliBlog_ShowcaseArchiveUrl($url,$page) {
    if(!NuliBlog_ShowcaseUrl($url))return '';
    $url=preg_replace('/#.*$/','',$url);
    return $url.(strpos($url,'?')===false?'?':'&').'nb_archive_page='.(int)$page.'#showcase-archive';
}
function NuliBlog_ShowcaseArchive($article) {
    global $zbp;
    $page=NuliBlog_ShowcaseQueryPage(); $size=50;
    $posts=$zbp->GetArticleList('*',array(array('=','log_Status',0)),array('log_PostTime'=>'DESC','log_ID'=>'DESC'),array(($page-1)*$size,$size+1),null,false);
    $more=count($posts)>$size; $posts=array_slice($posts,0,$size); $years=array();
    foreach($posts as $post)$years[$post->Time('Y')][]=$post;
    $html='<div class="showcase-archive" id="showcase-archive"><div class="showcase-archive-summary"><span>按发布时间排列</span><span>第 '.$page.' 页 · 本页 '.count($posts).' 篇</span></div>';
    if(!$posts)$html.='<div class="showcase-empty">这一页暂时没有可展示的文章。</div>';
    foreach($years as $year=>$items){
        $html.='<section class="showcase-archive-year"><div class="showcase-archive-year-label"><h2>'.(int)$year.'</h2><span>本页 '.count($items).' 篇</span></div><ol>';
        foreach($items as $post){
            $url=NuliBlog_ShowcaseUrl($post->Url);if($url==='')continue;
            $html.='<li><time datetime="'.$post->Time('Y-m-d').'">'.$post->Time('m-d').'</time><a href="'.NuliBlog_ShowcaseEscape($url).'">'.NuliBlog_ShowcaseEscape($post->Title).'</a></li>';
        }
        $html.='</ol></section>';
    }
    $html.='<nav class="showcase-archive-pages" aria-label="归档翻页">';
    if($page>1)$html.='<a class="showcase-button secondary" href="'.NuliBlog_ShowcaseEscape(NuliBlog_ShowcaseArchiveUrl($article->Url,$page-1)).'">← 上一页</a>';
    if($more)$html.='<a class="showcase-button" href="'.NuliBlog_ShowcaseEscape(NuliBlog_ShowcaseArchiveUrl($article->Url,$page+1)).'">下一页 →</a>';
    return $html.'</nav></div>';
}
function NuliBlog_ShowcaseTaxonomy($kind) {
    global $zbp;
    if($kind==='categories') {
        $items=$zbp->GetCategoryList('*',array(array('=','cate_Type',0)),array('cate_Order'=>'ASC','cate_ID'=>'ASC'));
    } else {
        $items=$zbp->GetTagList('*',array(array('=','tag_Type',0),array('>','tag_Count',0)),array('tag_Count'=>'DESC','tag_ID'=>'ASC'));
    }
    if(!$items)return '<div class="showcase-empty">'.($kind==='categories'?'还没有分类，新的主题即将展开。':'关键词正在积累，欢迎稍后再来。').'</div>';
    $html='<div class="showcase-taxonomy-tools"><label class="showcase-search"><span class="showcase-sr-only">搜索'.($kind==='categories'?'分类':'标签').'</span><input type="search" data-taxonomy-search placeholder="搜索'.($kind==='categories'?'分类':'标签').'" autocomplete="off"></label><span data-taxonomy-count role="status" aria-live="polite">'.count($items).' 个'.($kind==='categories'?'分类':'标签').'</span></div><div class="showcase-taxonomy '.($kind==='categories'?'showcase-category-grid':'showcase-tag-cloud').'">';
    foreach($items as $item) {
        $url=NuliBlog_ShowcaseUrl($item->Url);if($url==='')continue;
        $count=max(0,(int)$item->Count);$name=NuliBlog_ShowcaseEscape($item->Name);
        if($kind==='categories') {
            $parent='';
            if((int)$item->ParentID && isset($zbp->categories[$item->ParentID]))$parent='<span class="showcase-category-parent">'.NuliBlog_ShowcaseEscape($zbp->categories[$item->ParentID]->Name).' /</span>';
            $html.='<a class="showcase-category-card" data-taxonomy-item data-search="'.$name.'" href="'.NuliBlog_ShowcaseEscape($url).'"><span class="showcase-category-symbol" aria-hidden="true">#</span><div>'.$parent.'<h2>'.$name.'</h2><p>'.NuliBlog_ShowcaseEscape(trim(strip_tags($item->Intro)) ?: '浏览这个分类下的文章').'</p></div><span class="showcase-taxonomy-badge">'.$count.'</span></a>';
        } else {
            $weight=$count>=20?3:($count>=5?2:1);
            $html.='<a class="showcase-tag weight-'.$weight.'" data-taxonomy-item data-search="'.$name.'" href="'.NuliBlog_ShowcaseEscape($url).'"><span aria-hidden="true">#</span>'.$name.'<small>'.$count.'</small></a>';
        }
    }
    return $html.'</div><div class="showcase-empty" data-taxonomy-empty hidden>没有找到匹配的内容。</div>';
}
function NuliBlog_ShowcaseGuestbook($article) {
    $html='<div class="showcase-guestbook-welcome"><span class="showcase-guestbook-symbol" aria-hidden="true">“</span><div><h2>你的每一句话，都值得认真回应</h2><p>欢迎交流技术、分享生活，也可以留下对这个小站的建议。</p></div>';
    if(!$article->IsLock)$html.='<a class="showcase-button" href="#divCommentPost">写下留言 ↓</a>';
    return $html.'</div>'.($article->IsLock?'<div class="showcase-empty">留言暂未开放，感谢你的来访。</div>':'');
}
function NuliBlog_ShowcaseExtra($kind,$article) {
    if($kind==='gallery'||$kind==='photography')return NuliBlog_GalleryFeed($article);
    if($kind==='moments')return NuliBlog_ContentTypeFeed('moment',$article);
    if($kind==='archive')return NuliBlog_ShowcaseArchive($article);
    if($kind==='categories'||$kind==='tags')return NuliBlog_ShowcaseTaxonomy($kind);
    if($kind==='guestbook')return NuliBlog_ShowcaseGuestbook($article);
    return NuliBlog_ShowcaseExtraCards($kind);
}

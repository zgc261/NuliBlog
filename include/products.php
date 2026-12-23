<?php
if(!defined('ZBP_PATH'))exit('Access denied');
function NuliBlog_ProductStatuses(){return array('in_use'=>'在用','collected'=>'收藏','transferred'=>'已转让','planned'=>'计划购入');}
function NuliBlog_ProductEligible($post){return $post&&(int)$post->Type===0&&(int)$post->Status===0&&!in_array($post->Template,array('article-project','article-photo','article-moment','article-series'),true)&&strpos($post->Template,'page-')!==0;}
function NuliBlog_ProductsNormalize($rows){
    if(!is_array($rows)||count($rows)>200)throw new InvalidArgumentException('产品最多设置 200 项。');$out=array();$used=array();
    foreach($rows as $row){if(!is_array($row))throw new InvalidArgumentException('产品资料格式不正确。');$id=NuliBlog_SeriesID($row['article_id']??0);$group=NuliBlog_ShowcaseText($row,'group',120,'产品分类');$featured=NuliBlog_GalleryBool($row['featured']??'0','产品精选');if(!$id&&$group===''&&!$featured)continue;if(!$id)throw new InvalidArgumentException('请先选择关联的产品介绍文章。');if(isset($used[$id]))throw new InvalidArgumentException('同一篇文章只能关联一个产品。');$used[$id]=true;$out[]=array('article_id'=>$id,'group'=>$group,'featured'=>$featured);}
    return $out;
}
function NuliBlog_ProductPosts($ids,$public=true){
    $out=array();$ids=array_values(array_unique(array_filter(array_map('intval',$ids))));
    foreach(array_chunk($ids,200) as $batch){$where=array(array('IN','log_ID',$batch));if($public)$where[]=array('=','log_Status',0);foreach(NuliBlog_QueryPosts(NuliBlog_SeriesColumns(true),$where) as $post)if(!$public||NuliBlog_ProductEligible($post))$out[(int)$post->ID]=$post;}
    return $out;
}
function NuliBlog_ProductsValidateReferences($rows,$old){$posts=NuliBlog_ProductPosts(array_column($rows,'article_id'));$prior=array_flip(array_column($old,'article_id'));foreach($rows as $row)if(!isset($posts[$row['article_id']])&&!isset($prior[$row['article_id']]))throw new InvalidArgumentException('新关联的产品必须是已发布的普通文章，不能使用说说、摄影、项目或系列模板。');}
function NuliBlog_ProductSearch($query,$page){
    $where=array(array('=','log_Status',0),array('NOT IN','log_Template',array('article-project','article-photo','article-moment','article-series')));
    if($query!=='')$where[]=preg_match('/^[1-9][0-9]{0,9}$/D',$query)?array('=','log_ID',(int)$query):array('LIKE','log_Title','%'.$query.'%');
    $posts=NuliBlog_QueryPosts(NuliBlog_SeriesColumns(),$where,array('log_PostTime'=>'DESC','log_ID'=>'DESC'),array(($page-1)*20,21));$items=array();foreach(array_slice($posts,0,20) as $post)if(NuliBlog_ProductEligible($post))$items[]=array('id'=>(int)$post->ID,'title'=>html_entity_decode($post->Title,ENT_QUOTES,'UTF-8'),'date'=>$post->Time('Y-m-d'));return array('items'=>$items,'page'=>$page,'has_more'=>count($posts)>20);
}
function NuliBlog_ProductInformation($post){
    $props=NuliBlog_Properties($post);$items=array();foreach(array('product_brand'=>'品牌','product_model'=>'型号','product_category'=>'分类','purchase_date'=>'购入日期') as $key=>$label)if(!empty($props[$key]))$items[$label]=$props[$key];
    if(isset($props['product_status']))$items['状态']=NuliBlog_ProductStatuses()[$props['product_status']];return $items;
}
function NuliBlog_ProductDetails($post){
    $items=NuliBlog_ProductInformation($post);if(!$items)return '';$html='<dl class="product-detail-meta" aria-label="产品资料">';foreach($items as $label=>$value)$html.='<div><dt>'.NuliBlog_ShowcaseEscape($label).'</dt><dd>'.NuliBlog_ShowcaseEscape($value).'</dd></div>';$html.='</dl>';
    $data=NuliBlog_ShowcaseData();foreach($data['products'] as $row)if($row['article_id']===(int)$post->ID){$url=NuliBlog_ShowcasePageUrl('page-products');if($url!=='')$html.='<a class="product-detail-return" href="'.NuliBlog_ShowcaseEscape($url).'">'.NuliBlog_ShowcaseIcon('back').'返回产品汇总</a>';break;}return $html;
}
function NuliBlog_ShowcaseProducts(){
    $data=NuliBlog_ShowcaseData();$posts=NuliBlog_ProductPosts(array_column($data['products'],'article_id'));$groups=array();$featured=array();$others=array();
    foreach($data['products'] as $row){$post=$posts[$row['article_id']]??null;if(!$post||!NuliBlog_ShowcaseUrl($post->Url))continue;$props=NuliBlog_Properties($post);$row['group']=$row['group']?:($props['product_category']??'其他设备');$row['post']=$post;$row['props']=$props;$groups[$row['group']]=true;if($row['featured'])$featured[]=$row;else $others[]=$row;}
    if(!$groups)return '<div class="showcase-empty">设备与使用体验正在整理中。</div>';
    $html=NuliBlog_ShowcaseFilter($groups,'产品','products');foreach(array('精选产品'=>$featured,'全部产品'=>$others) as $title=>$rows){if(!$rows)continue;$html.='<section class="showcase-group'.($title==='精选产品'?' products-featured':'').'" data-card-group><div class="showcase-section-title"><h2>'.$title.'</h2><span>'.count($rows).' 个产品</span></div><div class="products-grid">';
        foreach($rows as $row){$post=$row['post'];$p=$row['props'];$name=html_entity_decode($post->Title,ENT_QUOTES,'UTF-8');$description=$p['summary']??html_entity_decode(strip_tags(NuliBlog_ListSummary($post)),ENT_QUOTES,'UTF-8');$status=$p['product_status']??'in_use';$search=implode(' ',array($name,$description,$p['product_brand']??'',$p['product_model']??'',$row['group'],NuliBlog_ProductStatuses()[$status]));
            $html.='<article class="product-card" data-showcase-card data-group="'.NuliBlog_ShowcaseEscape($row['group']).'" data-search="'.NuliBlog_ShowcaseEscape($search).'"><a class="product-cover" href="'.NuliBlog_ShowcaseEscape($post->Url).'" aria-label="'.NuliBlog_ShowcaseEscape($name).'">'.NuliBlog_ShowcaseMonogram($name,$p['cover']??'').'</a><div class="product-copy"><div class="product-card-top"><span>'.NuliBlog_ShowcaseEscape($row['group']).'</span><span class="product-status status-'.$status.'">'.NuliBlog_ProductStatuses()[$status].'</span></div><h2><a href="'.NuliBlog_ShowcaseEscape($post->Url).'">'.NuliBlog_ShowcaseEscape($name).'</a></h2><span class="product-model">'.NuliBlog_ShowcaseEscape(trim(($p['product_brand']??'').' '.($p['product_model']??''))).'</span>';
            if(!empty($p['purchase_date']))$html.='<time datetime="'.$p['purchase_date'].'">购入于 '.$p['purchase_date'].'</time>';if($description!=='')$html.='<p>'.NuliBlog_ShowcaseEscape($description).'</p>';$html.='<a class="product-read" href="'.NuliBlog_ShowcaseEscape($post->Url).'">阅读介绍 ↗</a></div></article>';
        }$html.='</div></section>';
    }return $html.'<div class="showcase-empty" data-filter-empty hidden>没有匹配的产品，试试其他分类或关键词。</div>';
}
function NuliBlog_ProductAdminFields($row,$prefix){
    $raw=$row['article_id']??0;$id=is_scalar($raw)&&preg_match('/^[0-9]{1,10}$/D',(string)$raw)?(int)$raw:0;$posts=$GLOBALS['NuliBlog_product_admin_posts']??($id?NuliBlog_ProductPosts(array($id),false):array());$post=$posts[$id]??null;$title=$post?html_entity_decode($post->Title,ENT_QUOTES,'UTF-8'):($id?'原关联文章 #'.$id:'未选择文章');
    echo '<div class="product-admin-picker"><strong data-product-label>'.NuliBlog_ShowcaseEscape($title).'</strong><input type="hidden" name="'.$prefix.'[article_id]" value="'.$id.'"><button type="button" data-product-pick>搜索选择文章</button><small>'.($post&&!NuliBlog_ProductEligible($post)?'此文章暂不可公开展示；保留关联，恢复后会自动显示。':'标题和链接自动读取原文章，封面与产品资料在文章 Markdown 属性中填写。').'</small></div>';
    // Display-only name feeds the shared collapsed-row summary; it is not stored in configuration.
    echo '<input type="hidden" data-product-name name="'.$prefix.'[name]" value="'.NuliBlog_ShowcaseEscape($title).'">';
    NuliBlog_ShowcaseField($prefix.'[group]','分类覆盖（可选）',$row['group']??'','text','留空读取文章 product_category；仍未设置则归入“其他设备”。');
    echo '<label class="nb-check"><input type="hidden" name="'.$prefix.'[featured]" value="0"><input type="checkbox" name="'.$prefix.'[featured]" value="1"'.(!empty($row['featured'])?' checked':'').'>精选产品（固定列表展示）</label>';
}

<?php
if (!defined('ZBP_PATH')) { exit('Access denied'); }
/** Do not populate Z-Blog's object cache with partial-column Post objects. */
function NuliBlog_QueryPosts($select,$where,$order=null,$limit=null) {
    global $zbp;
    $class=$zbp->GetPostType_ClassName(0);$model=new $class();
    array_unshift($where,array('=','log_Type',0));
    $sql=$zbp->db->sql->Select($model->GetTable(),$select,$where,$order,$limit);
    $result=array();
    foreach($zbp->GetListOrigin($sql) as $row){$post=new $class();$post->LoadInfoByAssoc($row);$result[]=$post;}
    return $result;
}
function NuliBlog_PropertyKeys() { return array('location','shot_date','camera','lens','cover','summary','series','layout','banner','cover_layout','subtitle','audience','status','author','product_brand','product_model','product_category','purchase_date','product_status'); }
function NuliBlog_ValidateProperties(array $input) {
    $out=array();
    foreach(NuliBlog_PropertyKeys() as $key) {
        if(!isset($input[$key]))continue;
        if(!is_string($input[$key])||strlen($input[$key])>($key==='summary'?1800:1200)||preg_match('/[\x00-\x1f\x7f]/',$input[$key]))throw new InvalidArgumentException('属性 '.$key.' 格式不正确或过长。');
        $value=trim($input[$key]);if($value==='')continue;
        if(in_array($key,array('cover','banner'),true)&&!NuliBlog_ShowcaseUrl($value))throw new InvalidArgumentException('属性 '.$key.' 需使用 HTTP/HTTPS 地址或 / 开头的站内路径。');
        if($key==='layout'&&!in_array($value,array('single','grid','justified','masonry','caption'),true))throw new InvalidArgumentException('layout 需填写 single、grid、justified、masonry 或 caption。');
        if($key==='cover_layout'&&!in_array($value,array('left','right'),true))throw new InvalidArgumentException('cover_layout 请填写 left 或 right。');
        if($key==='product_status'&&!isset(NuliBlog_ProductStatuses()[$value]))throw new InvalidArgumentException('product_status 请填写 in_use、collected、transferred 或 planned。');
        if($key==='status')$value=NuliBlog_SeriesStatus($value);
        if(in_array($key,array('shot_date','purchase_date'),true)){$date=DateTime::createFromFormat('!Y-m-d',$value);if(!$date||$date->format('Y-m-d')!==$value)throw new InvalidArgumentException($key.' 需填写有效的 YYYY-MM-DD 日期。');}
        $out[$key]=$value;
    }
    return $out;
}
/** A small, explicit scalar format, not a YAML interpreter. Unknown-only blocks remain ordinary Markdown. */
function NuliBlog_ParseProperties($source) {
    $result=array('properties'=>array(),'body'=>$source,'recognized'=>false);
    if(!is_string($source)||!preg_match('/\A(?:\xEF\xBB\xBF)?---[ \t]*\r?\n([\s\S]{0,16384}?)\r?\n---[ \t]*(?:\r?\n|$)/',$source,$match))return $result;
    $input=array();$known=false;
    foreach(preg_split('/\r?\n/',$match[1]) as $line) {
        if(!preg_match('/^([a-z_]+):[ \t]*(.*)$/D',$line,$pair))continue;
        if(!in_array($pair[1],NuliBlog_PropertyKeys(),true))continue;
        $known=true;$value=trim($pair[2]);
        if(strlen($value)>=2&&(($value[0]==='"'&&substr($value,-1)==='"')||($value[0]==="'"&&substr($value,-1)==="'")))$value=substr($value,1,-1);
        $input[$pair[1]]=$value;
    }
    if(!$known)return $result;
    $result['properties']=NuliBlog_ValidateProperties($input);$result['body']=substr($source,strlen($match[0]));$result['recognized']=true;
    return $result;
}
function NuliBlog_Properties($post) {
    if(isset($post->Metas)) {
        $stored=$post->Metas->NuliBlog_properties;
        if(is_string($stored)&&strlen($stored)<=16384){$data=json_decode($stored,true);if(is_array($data)){try{return NuliBlog_ValidateProperties($data);}catch(InvalidArgumentException $e){return array();}}}
        $source=$post->Metas->md_content;
        if(is_string($source)){try{$parsed=NuliBlog_ParseProperties($source);if($parsed['recognized'])return $parsed['properties'];}catch(InvalidArgumentException $e){return array();}}
    }
    try{$parsed=NuliBlog_ParseProperties((string)$post->Content);return $parsed['properties'];}catch(InvalidArgumentException $e){return array();}
}
/** Auto excerpts describe the article, rather than displaying gallery control markers. */
function NuliBlog_GalleryExcerptBody($source){
    $lines=explode("\n",$source);$out=array();$fence=null;$length=count($lines);
    for($i=0;$i<$length;$i++){
        $line=$lines[$i];
        if($fence!==null){$out[]=$line;if(preg_match('/^ {0,3}'.preg_quote($fence[0],'/').'{'.$fence[1].',}[ \t]*\r?$/D',$line))$fence=null;continue;}
        if(preg_match('/^ {0,3}(`{3,}|~{3,})/',$line,$match)){$fence=array($match[1][0],strlen($match[1]));$out[]=$line;continue;}
        if(preg_match('/^:::gallery(?:[ \t]+[^\r\n]*)?[ \t]*\r?$/D',$line)){
            $end=$i+1;while($end<$length&&!preg_match('/^:::[ \t]*\r?$/D',$lines[$end]))$end++;
            if($end<$length){$out[]='';$i=$end;continue;}
        }
        $out[]=$line;
    }
    return implode("\n",$out);
}
/** Runs before Markdown plugins, some of which save inside their own hook. Never alter the editor's source. */
function NuliBlog_SaveProperties(&$post) {
    global $zbp;
    $parsed=NuliBlog_ParseProperties((string)$post->Content);
    $excerptBody=NuliBlog_GalleryExcerptBody($parsed['body']);
    if($parsed['recognized']||$excerptBody!==$parsed['body']) {
        if(strpos((string)$post->Intro,'<!--autointro-->')!==false) {
            $limit=isset($zbp->option['ZC_ARTICLE_EXCERPT_MAX'])?max(1,min(10000,(int)$zbp->option['ZC_ARTICLE_EXCERPT_MAX'])):250;
            $post->Intro=SubStrUTF8($excerptBody,$limit).'<!--autointro-->';
        } else {$post->Intro=NuliBlog_ParseProperties((string)$post->Intro)['body'];}
    }
    if($parsed['recognized']||isset($_POST['xiurr-editor-html-code']))$post->Metas->NuliBlog_properties=json_encode($parsed['properties'],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
}
function NuliBlog_AppearanceNormalize($raw) {
    if(!is_array($raw))throw new InvalidArgumentException('展示设置格式不正确。');
    $banner=NuliBlog_ShowcaseText($raw,'banner',1200,'标题背景');
    if($banner!==''&&!NuliBlog_ShowcaseUrl($banner))throw new InvalidArgumentException('标题背景需使用 HTTP/HTTPS 地址或 / 开头的站内路径。');
    $scope=NuliBlog_ShowcaseText($raw,'navigation',10,'翻篇范围')?:'typed';
    if(!in_array($scope,array('typed','mixed'),true))throw new InvalidArgumentException('翻篇范围不正确。');
    return array('banner'=>$banner,'navigation'=>$scope);
}
function NuliBlog_PageBannersNormalize($raw) {
    if(!is_array($raw))throw new InvalidArgumentException('页面标题背景设置格式不正确。');
    $result=array();
    foreach(NuliBlog_ShowcaseKinds() as $kind=>$info) {
        if($kind==='project')continue;
        $value=NuliBlog_ShowcaseText($raw,$kind,1200,$info['name'].'背景');
        if($value!==''&&!NuliBlog_ShowcaseUrl($value))throw new InvalidArgumentException($info['name'].'背景需填写 HTTP/HTTPS 地址或 / 开头的站内路径。');
        if($value!=='')$result[$kind]=$value;
    }
    return $result;
}
function NuliBlog_Banner($post,$kind='') {
    $props=NuliBlog_Properties($post);$data=NuliBlog_ShowcaseData();
    $image=$props['banner']??($data['page_banners'][$kind]??($data['appearance']['banner']??''));
    return $image!==''?'<span class="heading-art" aria-hidden="true"><img src="'.NuliBlog_ShowcaseEscape($image).'" alt="" decoding="async"></span>':'';
}
function NuliBlog_PhotoDetails($post) {
    $props=NuliBlog_Properties($post);$html='';
    if(!empty($props['summary']))$html.='<p class="photo-summary">'.NuliBlog_ShowcaseEscape($props['summary']).'</p>';
    $items='';foreach(array('location'=>'拍摄地','shot_date'=>'拍摄日期','camera'=>'相机','lens'=>'镜头','series'=>'系列') as $key=>$label)if(isset($props[$key]))$items.='<div><dt>'.$label.'</dt><dd>'.NuliBlog_ShowcaseEscape($props[$key]).'</dd></div>';
    if($items!=='')$html.='<dl class="photo-properties">'.$items.'</dl>';
    $layout=$props['layout']??'single';
    $html.='<div class="photo-layout-tools" data-photo-layout-default="'.$layout.'" role="group" aria-label="照片排版">';
    foreach(array('single'=>'单列','grid'=>'网格','justified'=>'拼接','masonry'=>'瀑布流','caption'=>'图片＋侧注') as $key=>$label)$html.='<button type="button" data-photo-layout="'.$key.'" aria-pressed="'.($key===$layout?'true':'false').'">'.$label.'</button>';
    return $html.'</div>';
}
function NuliBlog_Neighbors($post) {
    if((int)$post->Type!==0||(int)$post->Status!==0)return array(null,null);
    $data=NuliBlog_ShowcaseData();$special=array('article-moment','article-photo','article-project','article-series');
    static $cache=array();
    $key=implode(':',array((int)$post->ID,(int)$post->PostTime,$post->Template,$data['appearance']['navigation']??'typed'));
    if(isset($cache[$key]))return $cache[$key];
    $base=array(array('=','log_Status',0));
    if(($data['appearance']['navigation']??'typed')!=='mixed')$base[]=in_array($post->Template,$special,true)?array('=','log_Template',$post->Template):array('NOT IN','log_Template',$special);
    $select=array('log_ID','log_Title','log_Type','log_Template','log_Status','log_PostTime','log_Alias','log_CateID','log_AuthorID','log_Meta');$result=array();
    // Separate tie queries keep this portable across the database drivers supported by Z-Blog.
    foreach(array(array('<','DESC'),array('>','ASC')) as $direction) {
        list($op,$order)=$direction;
        $same=NuliBlog_QueryPosts($select,array_merge($base,array(array('=','log_PostTime',(int)$post->PostTime),array($op,'log_ID',(int)$post->ID))),array('log_ID'=>$order),array(1));
        if($same){$result[]=$same[0];continue;}
        $other=NuliBlog_QueryPosts($select,array_merge($base,array(array($op,'log_PostTime',(int)$post->PostTime))),array('log_PostTime'=>$order,'log_ID'=>$order),array(1));
        $result[]=$other?$other[0]:null;
    }
    return $cache[$key]=$result;
}
function NuliBlog_ArticleNavigation($post) {
    if((int)$post->Type!==0)return '';
    $neighbors=NuliBlog_Neighbors($post);$labels=array('article-moment'=>'条说说','article-photo'=>'篇摄影','article-project'=>'个项目','article-series'=>'个系列');$suffix=$labels[$post->Template]??'篇文章';
    $html='';foreach($neighbors as $i=>$item){if(!$item)continue;$url=NuliBlog_ShowcaseUrl($item->Url);if($url==='')continue;$suffix=$labels[$item->Template]??'篇文章';$html.='<a class="article-neighbor '.($i?'is-next':'is-prev').'" href="'.NuliBlog_ShowcaseEscape($url).'"><small>'.($i?'下一':'上一').$suffix.'</small><span>'.NuliBlog_ShowcaseEscape(html_entity_decode($item->Title,ENT_QUOTES,'UTF-8')).'</span></a>';}
    return $html!==''?'<nav class="article-neighbors" aria-label="文章翻篇">'.$html.'</nav>':'';
}
function NuliBlog_LayoutIcon($columns){
    if($columns===1)return NuliBlog_ShowcaseIcon('archive');
    $width=(18-($columns-1)*2)/$columns;$html='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">';
    for($y=3;$y<=14;$y+=11)for($x=0;$x<$columns;$x++)$html.='<rect x="'.(3+$x*($width+2)).'" y="'.$y.'" width="'.$width.'" height="7" rx=".7"/>';
    return $html.'</svg>';
}
function NuliBlog_ViewTools($kind) {
    $modes=$kind==='reading'?array('detail'=>'详细','cover-large'=>'封面-大','cover-small'=>'封面-小'):(in_array($kind,array('projects','products'),true)?array('list'=>'列表','2'=>'两列','3'=>'三列'):array('2'=>'两列','3'=>'三列','4'=>'四列'));
    $html='<div class="gallery-layout-switch showcase-layout-switch" role="group" aria-label="显示方式">';
    foreach($modes as $key=>$label){$columns=in_array($key,array('detail','list'),true)?1:($key==='cover-large'?2:($key==='cover-small'?3:(int)$key));$html.='<button type="button" data-view-mode="'.$key.'" aria-pressed="false" aria-label="'.$label.'" title="'.$label.'">'.NuliBlog_LayoutIcon($columns).'<span>'.$label.'</span></button>';}
    return $html.'</div>';
}

function NuliBlog_IsArticle($post) { return isset($post->Type)&&(int)$post->Type===0; }
function NuliBlog_ToolbarNavigation($post) {
    if(!NuliBlog_IsArticle($post))return '';
    $neighbors=NuliBlog_Neighbors($post);$html='<nav class="nb-toolbar-navigation" aria-label="文章快捷翻篇">';
    foreach($neighbors as $i=>$item) {
        $label=$i?'下一篇':'上一篇';$path=$i?'M9 5l7 7-7 7':'M15 5l-7 7 7 7';
        $icon='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.$path.'"/></svg>';
        $body=($i?'':$icon).'<span class="nb-button-label">'.$label.'</span>'.($i?$icon:'');
        $url=$item?NuliBlog_ShowcaseUrl($item->Url):'';
        if($url!==''){$title=$label.'：'.html_entity_decode($item->Title,ENT_QUOTES,'UTF-8');$html.='<a class="nb-toolbar-button" href="'.NuliBlog_ShowcaseEscape($url).'" title="'.NuliBlog_ShowcaseEscape($title).'" aria-label="'.NuliBlog_ShowcaseEscape($title).'">'.$body.'</a>';}
        else $html.='<button class="nb-toolbar-button" type="button" disabled title="没有'.$label.'" aria-label="没有'.$label.'">'.$body.'</button>';
    }
    return $html.'</nav>';
}
function NuliBlog_ToolbarBack($post) {
    $template=isset($post->Template)?$post->Template:'';
    if(!in_array($template,array('article-photo','article-project','page-project'),true))return '';
    $photo=$template==='article-photo';$url=NuliBlog_ShowcasePageUrl($photo?'page-photography':'page-projects');
    if($photo&&$url==='')$url=NuliBlog_ShowcasePageUrl('page-gallery');
    if($url==='')return '';
    $label=$photo?'返回摄影作品集':'返回项目分享';
    return '<a class="nb-toolbar-button nb-toolbar-back" href="'.NuliBlog_ShowcaseEscape($url).'" title="'.$label.'" aria-label="'.$label.'">'.NuliBlog_ShowcaseIcon($photo?'gallery':'projects').'<span class="nb-button-label">'.$label.'</span></a>';
}

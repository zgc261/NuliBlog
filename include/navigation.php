<?php
if(!defined('ZBP_PATH'))exit('Access denied');
function NuliBlog_NavIconPaths(){return array(
'home'=>'M3 10l9-7 9 7M5 9v12h5v-7h4v7h5V9',
'archive'=>'M4 4h16v5H4zM6 9v12h12V9M10 13h4',
'categories'=>'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
'tag'=>'M3 3h8l10 10-8 8L3 11zM7 7h.01',
'project'=>'M3 7h7l2 3h9v11H3zM3 7V3h7l2 4M8 14l-2 2 2 2M16 14l2 2-2 2',
'device'=>'M4 3h16v18H4zM7 6h10v6H7zM8 16h.01M12 16h.01M16 16h.01',
'camera'=>'M3 7h4l2-3h6l2 3h4v14H3zM16 14a4 4 0 11-8 0 4 4 0 018 0',
'image'=>'M3 4h18v16H3zM3 17l6-6 4 4 3-3 5 5M16 8h.01',
'book'=>'M12 5v16M12 5C8 2 4 3 2 4v15c4-2 7-1 10 2 3-3 6-4 10-2V4c-2-1-6-2-10 1z',
'headphones'=>'M4 14v-3a8 8 0 0116 0v3M4 12h3v8H4zM17 12h3v8h-3z',
'toolbox'=>'M3 8h18v12H3zM8 8V4h8v4M3 13h18M10 12v3h4v-3',
'moment'=>'M4 4h16v12H9l-5 4zM8 8h8M8 12h5',
'link'=>'M10 13a5 5 0 007 0l4-4a5 5 0 00-7-7l-3 3M14 11a5 5 0 00-7 0l-4 4a5 5 0 007 7l3-3',
'user'=>'M16 7a4 4 0 11-8 0 4 4 0 018 0M4 21v-3a8 8 0 0116 0v3',
'history'=>'M3 11a9 9 0 119 10M3 4v7h7M12 7v5l4 2',
'layers'=>'M12 2l10 6-10 6L2 8zM2 12l10 6 10-6M2 16l10 6 10-6',
'globe'=>'M21 12a9 9 0 11-18 0 9 9 0 0118 0M3 12h18M12 3c4 5 4 13 0 18-4-5-4-13 0-18',
'code'=>'M8 6l-6 6 6 6M16 6l6 6-6 6M14 3l-4 18',
'radio'=>'M4 8h16v13H4zM5 8l13-6M7 12h6M7 16h3M17 14v3',
'wave'=>'M3 12h3l2-7 4 14 4-14 2 7h3',
'antenna'=>'M12 10v11M8 21h8M8 8a4 4 0 018 0M5 5a9 9 0 0114 0M12 7h.01',
'chip'=>'M7 7h10v10H7zM10 10h4v4h-4zM9 3v4M15 3v4M9 17v4M15 17v4M3 9h4M3 15h4M17 9h4M17 15h4',
'car'=>'M3 14l3-8h12l3 8v6h-3v-3H6v3H3zM3 13h18M7 15h1M16 15h1',
'coffee'=>'M4 8h12v8a5 5 0 01-10 0V8M16 9h2a3 3 0 010 6h-2M3 22h16M8 2v3M12 2v3',
'message'=>'M3 3h18v14H9l-6 4zM7 7h10M7 12h7',
'compass'=>'M21 12a9 9 0 11-18 0 9 9 0 0118 0M16 8l-3 5-5 3 3-5z',
'bookmark'=>'M6 3h12v18l-6-4-6 4z',
'grid'=>'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z'
);}
function NuliBlog_NavIconNames(){return array('home'=>'首页','archive'=>'归档','categories'=>'分类','tag'=>'标签','project'=>'项目','device'=>'设备','camera'=>'相机','image'=>'相册','book'=>'书籍','headphones'=>'音乐','toolbox'=>'工具箱','moment'=>'说说','link'=>'链接','user'=>'人物','history'=>'历史','layers'=>'系列','globe'=>'网络','code'=>'代码','radio'=>'收音机','wave'=>'波形','antenna'=>'天线','chip'=>'芯片','car'=>'汽车','coffee'=>'生活','message'=>'留言','compass'=>'探索','bookmark'=>'收藏','grid'=>'网格');}
function NuliBlog_NavIconUrlKey($url){global $zbp;$parts=parse_url($url);if(!$parts)return $url;$base=parse_url($zbp->host);if(isset($parts['host'])&&strtolower($parts['host'])!==strtolower($base['host']??''))return $url;$path=$parts['path']??'/';$path=rtrim($path,'/')?:'/';return $path.(isset($parts['query'])?'?'.$parts['query']:'').(isset($parts['fragment'])?'#'.$parts['fragment']:'');}
function NuliBlog_NavIconsNormalize($rows){if(!is_array($rows)||count($rows)>200)throw new InvalidArgumentException('导航图标最多设置 200 项。');$out=array();$seen=array();$icons=NuliBlog_NavIconPaths();foreach($rows as $row){if(!is_array($row))throw new InvalidArgumentException('导航图标格式不正确。');$url=NuliBlog_ShowcaseText($row,'url',1200,'导航地址');$icon=NuliBlog_ShowcaseText($row,'icon',40,'导航图标');if(!NuliBlog_ShowcaseUrl($url))throw new InvalidArgumentException('导航图标地址不正确。');if($icon==='')continue;if(!isset($icons[$icon]))throw new InvalidArgumentException('请选择内置导航图标。');$key=NuliBlog_NavIconUrlKey($url);if(isset($seen[$key]))throw new InvalidArgumentException('同一导航地址不能重复设置图标。');$seen[$key]=true;$out[]=array('url'=>$url,'icon'=>$icon);}return $out;}
function NuliBlog_NavAllLinks($content){preg_match_all('/<a\b[^>]*>.*?<\/a>/is',(string)$content,$matches);$out=array();$seen=array();foreach($matches[0] as $token){if(!preg_match('/\shref\s*=\s*([\x22\x27])(.*?)\1/is',$token,$m))continue;$url=html_entity_decode($m[2],ENT_QUOTES,'UTF-8');if(!NuliBlog_ShowcaseUrl($url)||isset($seen[$url]))continue;$seen[$url]=true;$name=trim(html_entity_decode(strip_tags($token),ENT_QUOTES,'UTF-8'));$out[]=array('url'=>$url,'name'=>$name?:$url);}return $out;}
function NuliBlog_NavIconPanel($data,$content){
    $rows=NuliBlog_NavAllLinks($content);$saved=array();foreach($data['nav_icons'] as $item)$saved[$item['url']]=$item['icon'];$known=array_column($rows,'url');foreach($saved as $url=>$icon)if(!in_array($url,$known,true))$rows[]=array('url'=>$url,'name'=>'原导航链接（当前未找到）');$paths=NuliBlog_NavIconPaths();
    echo '<h3>导航图标</h3><p>自动按入口含义匹配不同的 SVG 图标，也可逐项指定；子菜单和“更多”中的图标保持一致。图标不依赖外部字体。</p><input type="hidden" name="showcase[nav_icons_present]" value="1"><div class="nb-nav-icon-list">';
    foreach($rows as $index=>$item){$value=$saved[$item['url']]??'';echo '<label class="nb-nav-icon-row"><svg class="nb-nav-icon-preview" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.$paths[$value?:'grid'].'"/></svg><span>'.NuliBlog_ShowcaseEscape($item['name']).'<small>'.NuliBlog_ShowcaseEscape($item['url']).'</small></span><input type="hidden" name="showcase[nav_icons]['.$index.'][url]" value="'.NuliBlog_ShowcaseEscape($item['url']).'"><select data-nav-icon-select name="showcase[nav_icons]['.$index.'][icon]"><option value="" data-path="'.$paths['grid'].'">自动匹配</option>';foreach(NuliBlog_NavIconNames() as $key=>$name)echo '<option value="'.$key.'" data-path="'.$paths[$key].'"'.($key===$value?' selected':'').'>'.$name.'</option>';echo '</select></label>';}
    echo '</div>';
}
function NuliBlog_NavPriorityNormalize($values){
    if(!is_array($values)||count($values)>200)throw new InvalidArgumentException('导航优先项最多设置 200 个。');$out=array();foreach($values as $value){if(!is_string($value)||strlen($value)>1200||!NuliBlog_ShowcaseUrl($value))throw new InvalidArgumentException('导航优先项需使用 HTTP/HTTPS 地址或 / 开头的站内路径。');if(!in_array($value,$out,true))$out[]=$value;}return $out;
}
/** Read only first-level list links; child links travel with their parent. */
function NuliBlog_NavTopLinks($content){
    preg_match_all('/<\/?li\b[^>]*>|<a\b[^>]*>.*?<\/a>/is',(string)$content,$tokens);$depth=0;$seen=false;$out=array();
    foreach($tokens[0] as $token){if(preg_match('/^<\/li/i',$token)){$depth=max(0,$depth-1);continue;}if(preg_match('/^<li\b/i',$token)){$depth++;if($depth===1)$seen=false;continue;}if($depth!==1||$seen)continue;$seen=true;
        if(!preg_match('/\bhref\s*=\s*([\x22\x27])(.*?)\1/is',$token,$match))continue;$url=html_entity_decode($match[2],ENT_QUOTES,'UTF-8');if(!NuliBlog_ShowcaseUrl($url))continue;$name=trim(html_entity_decode(strip_tags($token),ENT_QUOTES,'UTF-8'));$out[]=array('url'=>$url,'name'=>$name?:$url);
    }return $out;
}
function NuliBlog_NavOverflowAttributes(){global $zbp;$data=NuliBlog_ShowcaseData();return 'data-nav-overflow data-nav-home="'.NuliBlog_ShowcaseEscape($zbp->host).'" data-nav-priority="'.NuliBlog_ShowcaseEscape(json_encode($data['nav_priority'],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)).'"';}
function NuliBlog_NavPriorityPanel($data){
    global $zbp;$module=$zbp->modulesbyfilename['navbar']??null;$links=NuliBlog_NavTopLinks($module?$module->Content:'');$known=array();
    echo '<section class="nb-section" data-tab-panel id="nb-navigation"><h2>导航收纳</h2><p>在系统“模块管理 → 导航栏”中添加并排序全部导航。电脑端根据窗口高度、Logo、介绍及页脚占用，自动将放不下的条目收进“更多”；一级菜单及其子项整体移动，原排序不变。手机端使用原顶部菜单。</p><p>勾选的条目优先保留在左栏，首页始终优先；极矮窗口仍可能收纳优先项，保证“更多”可点击。这里只设置优先级，不创建或修改系统导航。</p><input type="hidden" name="showcase[nav_priority_present]" value="1"><div class="nb-nav-priority-list">';
    foreach($links as $link){$known[]=$link['url'];echo '<label class="nb-check"><input type="checkbox" name="showcase[nav_priority][]" value="'.NuliBlog_ShowcaseEscape($link['url']).'"'.(in_array($link['url'],$data['nav_priority'],true)?' checked':'').'><span>'.NuliBlog_ShowcaseEscape($link['name']).'<small>'.NuliBlog_ShowcaseEscape($link['url']).'</small></span></label>';}
    if(!$links)echo '<p>尚未读取到可配置的一级导航链接，请先在系统导航栏中添加链接，再刷新此页。</p>';
    foreach($data['nav_priority'] as $url)if(!in_array($url,$known,true))echo '<label class="nb-check"><input type="checkbox" checked name="showcase[nav_priority][]" value="'.NuliBlog_ShowcaseEscape($url).'"><span>原优先链接（当前导航未找到）<small>'.NuliBlog_ShowcaseEscape($url).'</small></span></label>';
    echo '</div><p>取消勾选不会删除导航，只恢复自动收纳。保存页面内容后生效；新增或修改导航链接后，可回到这里调整优先项。</p>';NuliBlog_NavIconPanel($data,$module?$module->Content:'');echo '</section>';
}

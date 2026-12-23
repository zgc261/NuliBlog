<?php
if(PHP_SAPI!=='cli')exit;
$topicMode=$argv[1]??'';$argv[1]='';ob_start();require __DIR__.'/series-test.php';ob_end_clean();
require_once $theme.'/include/topics-admin.php';
require_once $theme.'/include/tasks-admin.php';
class TopicTestBlog extends SeriesTestBlog{function VerifyCSRFToken($token,$scope){return $token==='valid'&&in_array($scope,array('NuliBlog_topics','NuliBlog_showcase'),true);}}
$zbp=new TopicTestBlog($root);
$zbp->rows=array(seriesTestRow(6000,'广播专题','page-topic',0,1),seriesTestRow(6001,'技术专题','page-topic',0,1),seriesTestRow(6002,'短波频率表','single',0,1),seriesTestRow(6003,'收音机设备','single',0,0),seriesTestRow(6004,'保密草稿标题','single',1,1),seriesTestRow(6005,'普通介绍页面','single',0,1),seriesTestRow(6006,'<img src=x onerror=alert(1)> 安全标题','single',0,0));
$entry=function($id,$name='',$order=0,$featured=0){return array('post_id'=>$id,'title'=>$name,'description'=>'介绍与使用方法，方便了解和访问。','image'=>'/zb_users/upload/2024/12/202412021733145482213443.jpg','group'=>'收听资料','url'=>'','order'=>$order,'featured'=>$featured);};
$topics=array(array('page_id'=>6000,'name'=>'广播','description'=>'广播、设备与资料的统一入口。','banner'=>'','view'=>'grid2','filters'=>1,'items'=>array($entry(6002,'',3),$entry(6003,'',1,1),array('title'=>'在线电台','url'=>'https://example.com/radio','image'=>'/missing.jpg','description'=>'在线收听电台','group'=>'在线收听','order'=>2),$entry(6004,'',4),$entry(99999,'已删除条目',5),$entry(6006,'',6))),array('page_id'=>6001,'name'=>'技术','items'=>array($entry(6003,'另一个专题的条目'))));
$data=NuliBlog_ShowcaseDefaults();$data['topics']=NuliBlog_TopicsNormalize($topics);$zbp->config->NuliBlog_showcase=json_encode($data,JSON_UNESCAPED_UNICODE);
if(strpos($topicMode,'api:')===0){$_SERVER['REQUEST_METHOD']='GET';parse_str(substr($topicMode,4),$_GET);if(isset($_GET['denied']))$zbp->rights=false;if(isset($_GET['method']))$_SERVER['REQUEST_METHOD']=$_GET['method'];$source=file_get_contents($theme.'/topics-api.php');$source=str_replace(array("require dirname(__DIR__,3).'/zb_system/function/c_system_base.php';","require_once __DIR__.'/include/showcase.php';"),'',$source);eval('?>'.$source);exit;}
if(in_array($topicMode,array('save','admin'),true)){
 require_once $theme.'/include/series-admin.php';$_GET=array();$_POST=array();$_SERVER['REQUEST_METHOD']=$topicMode==='save'?'POST':'GET';
 if($topicMode==='save')parse_str(file_get_contents($argv[2]),$_POST);
 $source=file_get_contents($theme.'/showcase.php');$source=str_replace(array("require '../../../zb_system/function/c_system_base.php';","require '../../../zb_system/function/c_system_admin.php';","require_once __DIR__ . '/include/showcase.php';","require_once __DIR__ . '/include/series-admin.php';","require_once __DIR__ . '/include/topics-admin.php';","require_once __DIR__ . '/include/tasks-admin.php';"),'',$source);
 $head='<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="/zb_users/theme/NuliBlog/style/showcase-admin.css"><link rel="stylesheet" href="/zb_users/theme/NuliBlog/style/topics-admin.css"><script src="/zb_users/theme/NuliBlog/js/showcase-admin.js" defer></script><script src="/zb_users/theme/NuliBlog/js/topics-admin.js" defer></script></head><body>';
 $source=str_replace("require \$blogpath . 'zb_system/admin/admin_header.php';",'echo '.var_export($head,true).';',$source);$source=str_replace("require \$blogpath . 'zb_system/admin/admin_top.php';",'',$source);$source=str_replace("require \$blogpath . 'zb_system/admin/admin_footer.php';",'echo "</body></html>";',$source);eval('?>'.$source);exit;
}
$check=function($ok,$message){if(!$ok)throw new RuntimeException($message);echo 'PASS '.$message."\n";};
$reject=function($fn,$message)use($check){$thrown=false;try{$fn();}catch(InvalidArgumentException $e){$thrown=true;}$check($thrown,$message);};
$check(NuliBlog_ShowcaseNormalize($data)===$data,'topic normalization is idempotent and preserves existing configuration');
$page=NuliBlog_TopicPosts(array(6000))[6000];$html=NuliBlog_TopicFeed($page);
$check(substr_count($html,'data-showcase-card')===4,'public rendering skips draft and deleted targets');
$check(strpos($html,'保密草稿标题')===false&&strpos($html,'已删除条目')===false,'unpublished titles never leak');
$check(strpos($html,'收音机设备')<strpos($html,'短波频率表'),'featured entries sort ahead of numeric order');
$check(strpos($html,'&lt;img src=x')!==false&&strpos($html,'<img src=x')===false,'titles are escaped');
$check(strpos($html,'href="/page-6002.html"')!==false&&strpos($html,'href="https://example.com/radio"')!==false,'native IDs resolve to live URLs and external links remain links');
$check(strpos($html,'data-gallery-open')===false,'topic covers are navigation links, never lightbox triggers');
$other=NuliBlog_TopicFeed(NuliBlog_TopicPosts(array(6001))[6001]);$check(strpos($other,'另一个专题的条目')!==false&&strpos($other,'在线电台')===false,'topic contents remain isolated by page ID');
$check(count(NuliBlog_TopicSearch('专题',1,true)['items'])===2,'hub picker only returns published topic pages');
$check(count(NuliBlog_TopicSearch('短波',1)['items'])===1,'target search supports pages as well as articles');
NuliBlog_TopicsValidateReferences($data['topics'],$data['topics']);$check(true,'stale saved links survive unrelated edits');
$reject(function()use($data){NuliBlog_TopicsValidateReferences($data['topics'],array());},'new draft or missing targets are rejected');
foreach(array('self','duplicate-page','duplicate-target','unsafe','no-title','bad-view','bad-id','wrong-hub','scalar-items') as $case){$bad=$topics;$bad[0]['items']=array($bad[0]['items'][0]);$bad[1]['items']=array();if($case==='self')$bad[0]['items'][0]['post_id']=6000;if($case==='duplicate-page')$bad[1]['page_id']=6000;if($case==='duplicate-target')$bad[0]['items'][]=$bad[0]['items'][0];if($case==='unsafe')$bad[0]['items'][0]['image']='javascript:alert(1)';if($case==='no-title')$bad[0]['items']=array(array('url'=>'/radio'));if($case==='bad-view')$bad[0]['view']='grid9';if($case==='bad-id')$bad[0]['page_id']=array(6000);if($case==='wrong-hub')$bad[0]['page_id']=6005;if($case==='scalar-items')$bad[0]['items']='bad';$reject(function()use($bad){$next=NuliBlog_TopicsNormalize($bad);NuliBlog_TopicsValidateReferences($next,array());},'reject '.$case);}
if($topicMode!=='render')exit;
require $root.'zb_system/function/lib/template.php';preg_match_all("/hooks'\]\['([^']+)'/",file_get_contents($root.'zb_system/function/lib/template.php'),$m);foreach($m[1] as $hook)$GLOBALS['hooks'][$hook]=array();
$t=new Template();$t->theme='NuliBlog';$t->SetPath($output.'/topics-compiled');$t->LoadTemplates();$t->BuildTemplate();$zbp->template=$t;
$tags=array('host'=>'/','theme'=>'NuliBlog','type'=>'page','language'=>'zh-CN','name'=>'张宁的个人博客','subname'=>'广播与技术','header'=>'','footer'=>'','copyright'=>'All Rights Reserved','modules'=>array('navbar'=>(object)array('Content'=>'<li><a href="/">首页</a></li>')),'zbp'=>$zbp,'sidebar'=>array(),'pagebar'=>null,'socialcomment'=>'','comments'=>array());
foreach(array(6000,6001) as $id){$post=NuliBlog_TopicPosts(array($id))[$id];$post->Content='<p>围绕感兴趣的主题，把分散的内容整理成清楚的入口。</p>';$tags['article']=$post;$tags['title']=$post->Title;$t->SetTagsAll($tags);file_put_contents($output.'/topic-'.$id.'.html',$t->Output('page-topic'));}
$check($t->templates_Type['page-topic']==='page','native template discovery registers topic as a page');
require $root.'zb_system/function/c_system_admin_function.php';$zbp->lang=array('msg'=>array('none'=>'默认','current_template'=>'当前模板'));$GLOBALS['hooks']['Filter_Plugin_OutputOptionItemsOfTemplate']=array();$options=OutputOptionItemsOfTemplate('',array('index','404','module','search','lm-'),array('single','page'));$check(strpos($options,'value="page-topic"')!==false,'topic appears in native page template dropdown');
ob_start();NuliBlog_TopicsAdminPanel($data);$admin=ob_get_clean();file_put_contents($output.'/topics-admin.html','<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="/zb_users/theme/NuliBlog/style/showcase-admin.css"><link rel="stylesheet" href="/zb_users/theme/NuliBlog/style/topics-admin.css"><script src="/zb_users/theme/NuliBlog/js/topics-admin.js" defer></script></head><body><form id="nb-showcase-form">'.$admin.'<button type="submit">保存</button></form></body></html>');
echo "PASS topic browser fixtures rendered\n";

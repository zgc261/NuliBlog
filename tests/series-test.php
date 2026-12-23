<?php
// Run from the site root: php zb_users/theme/NuliBlog/tests/series-test.php
if(PHP_SAPI!=='cli')exit;
error_reporting(E_ALL & ~E_DEPRECATED);
set_error_handler(function($level,$message,$file,$line){if(error_reporting()&$level)throw new ErrorException($message,0,$level,$file,$line);return false;});
$theme=dirname(__DIR__);$root=str_replace('\\','/',dirname($theme,3)).'/';$blogpath=$root;
define('ZBP_PATH',$root);define('ZC_POST_TYPE_ARTICLE',0);
function RegisterPlugin(...$args){}function Add_Filter_Plugin(...$args){}function RunTime(){}
function SubStrUTF8($s,$n){return implode('',array_slice(preg_split('//u',$s,-1,PREG_SPLIT_NO_EMPTY),0,$n));}
function RemoveBOM($s){return preg_replace('/^\xEF\xBB\xBF/','',$s);}function TransferHTML($s,$type){return strip_tags($s);}
function GetFilesInDir($dir,$ext){$files=array();foreach(glob($dir.'*.'.$ext) as $path)$files[pathinfo($path,PATHINFO_FILENAME)]=$path;return $files;}
require $theme.'/include.php';
require_once $theme.'/include/topics-admin.php';
require_once $theme.'/include/tasks-admin.php';
class SeriesTestSQL{function Select(...$args){return $args;}}
class SeriesTestPost{
 public $ID=0,$Title='',$Template='single',$Type=0,$Status=0,$PostTime=0,$UpdateTime=0,$Alias='',$CateID=0,$AuthorID=1,$Meta='',$Tag='',$Intro='',$Content='',$Url='',$Author,$Metas,$Category,$Tags=array(),$IsLock=true,$CommNums=0,$ViewNums=0,$IsTop=0;
 function __construct(){$this->Author=(object)array('StaticName'=>'测试作者','Avatar'=>'/zb_users/theme/NuliBlog/images/logo.png');$this->Category=(object)array('Name'=>'技术','Url'=>'/category.html');$this->Metas=(object)array('NuliBlog_properties'=>'','md_content'=>'');}
 function GetTable(){return 'posts';}function Time($format){return date($format,$this->PostTime);}
 function LoadInfoByAssoc($row){foreach($row as $key=>$value){$name=substr($key,4);$this->$name=$value;}$this->Url=((int)$this->Type===1?'/page-':'/article-').$this->ID.'.html';}
}
class SeriesTestBlog{
 public $host='/',$name='NuliBlog 系列测试',$subname='技术与生活',$autofill_template_htmltags=false,$usersdir,$systemdir,$modulesbyfilename=array(),$categories=array(),$config,$db,$queries=array(),$rows=array(),$saved=null,$rights=true,$option=array('ZC_ARTICLE_EXCERPT_MAX'=>160),$tags=array();
 function __construct($root){$this->usersdir=$root.'zb_users/';$this->systemdir=$root.'zb_system/';$this->config=(object)array('NuliBlog_showcase'=>'','NuliBlog_telnum'=>'','NuliBlog_qqnum'=>'');$this->db=(object)array('sql'=>new SeriesTestSQL());}
 function Config($name){return $this->config;}function GetPostType_ClassName($type){return 'SeriesTestPost';}
 function Load(){}function CheckRights($right){return $this->rights;}function CheckPlugin($name){return true;}function GetCSRFToken($scope){return 'valid';}function VerifyCSRFToken($token,$scope){return $token==='valid'&&in_array($scope,array('NuliBlog_series','NuliBlog_showcase'),true);}
 function SaveConfig($name){$this->saved=$this->config->NuliBlog_showcase;if(getenv('NB_SERIES_SAVE_FILE'))file_put_contents(getenv('NB_SERIES_SAVE_FILE'),$this->saved);}
 function ShowError($code){throw new RuntimeException('DENIED:'.$code);}
 function GetPageList(...$args){return array();}function GetArticleList(...$args){return array();}
 function matches($row,$conditions){foreach($conditions as $condition){$op=$condition[0];if($op==='OR'||$op==='AND'){$parts=array();foreach(array_slice($condition,1) as $part)$parts[]=$this->matches($row,array($part));$ok=$op==='OR'?in_array(true,$parts,true):!in_array(false,$parts,true);if(!$ok)return false;continue;}list($op,$key,$value)=$condition;$actual=$row[$key]??null;switch($op){case '=':$ok=$actual==$value;break;case '<>':$ok=$actual!=$value;break;case '<':$ok=$actual<$value;break;case '>':$ok=$actual>$value;break;case 'IN':$ok=in_array($actual,$value);break;case 'NOT IN':$ok=!in_array($actual,$value);break;case 'LIKE':$pattern=str_replace(array('%','_'),array('.*','.'),preg_quote($value,'/'));$ok=(bool)preg_match('/^'.$pattern.'$/ui',(string)$actual);break;default:throw new Exception('unexpected operator '.$op);}if(!$ok)return false;}return true;}
 function GetListOrigin($args){list($table,$select,$where,$order,$limit)=$args;$this->queries[]=$args;if($where[0]!==array('=','log_Type',0)&&$where[0]!==array('IN','log_Type',array(0,1)))throw new Exception('missing article type restriction');$rows=array_values(array_filter($this->rows,function($row)use($where){return $this->matches($row,$where);}));if($order)usort($rows,function($a,$b)use($order){foreach($order as $key=>$direction){$cmp=$a[$key]<=>$b[$key];if($cmp)return $direction==='DESC'?-$cmp:$cmp;}return 0;});if($limit)$rows=count($limit)===1?array_slice($rows,0,$limit[0]):array_slice($rows,$limit[0],$limit[1]);if(is_array($select))$rows=array_map(function($row)use($select){return array_intersect_key($row,array_flip($select));},$rows);return $rows;}
 function GetTagList($select,$where,$order=null,$limit=null){$rows=array_values(array_filter($this->tags,function($row)use($where){return $this->matches($row,$where);}));if($limit)$rows=array_slice($rows,$limit[0],$limit[1]);return array_map(function($row){return (object)array('ID'=>$row['tag_ID'],'Name'=>$row['tag_Name'],'Type'=>$row['tag_Type']);},$rows);}
}
$zbp=new SeriesTestBlog($root);
function seriesTestRow($id,$title,$template='single',$status=0,$type=0,$tags='{5}') {return array('log_ID'=>$id,'log_Title'=>$title,'log_Template'=>$template,'log_Status'=>$status,'log_Type'=>$type,'log_PostTime'=>strtotime('2026-11-01')+$id*50,'log_UpdateTime'=>strtotime('2026-11-04'),'log_Alias'=>'','log_CateID'=>0,'log_AuthorID'=>1,'log_Meta'=>'','log_Tag'=>$tags,'log_Intro'=>'<p>这是文章 #'.$id.' 的内容摘要。</p>','log_Content'=>'<h2>文章正文</h2><p>继续使用原来的 Markdown 编辑器编写。</p>');}
$zbp->rows=array(seriesTestRow(1000,'智能座舱技术入门','article-series'),seriesTestRow(1001,'系统架构与边界'),seriesTestRow(1002,'接口、网络与协议'),seriesTestRow(1003,'未发布的敏感标题','single',1),seriesTestRow(1004,'页面不应进入系列','single',0,1),seriesTestRow(1006,'海外合规指南','article-series'),seriesTestRow(1007,'隐私与数据保护'),seriesTestRow(1008,'暂未发布的系列','article-series',1),seriesTestRow(1009,'<img src=x onerror=alert(1)> 标签转义检查'),seriesTestRow(1010,'工程开发方法汇总','article-series'),seriesTestRow(2000,'座舱学习路径（独立页面）','page-series',0,1),seriesTestRow(2001,'未公开的系列页面','page-series',1,1),seriesTestRow(2002,'普通独立页面','single',0,1),seriesTestRow(2003,'错误类型页面','article-series',0,1),seriesTestRow(2004,'错误类型文章','page-series',0,0));
for($i=0;$i<23;$i++)$zbp->rows[]=seriesTestRow(1100+$i,'座舱候选文章 '.($i+1),'single',0,0,$i===22?'{15}':'{5}');
$zbp->tags=array(array('tag_ID'=>5,'tag_Name'=>'座舱技术系列','tag_Type'=>0),array('tag_ID'=>15,'tag_Name'=>'其他标签','tag_Type'=>0),array('tag_ID'=>16,'tag_Name'=>'其他类型标签','tag_Type'=>1));
$series=array(array('hub_id'=>'1000','summary'=>'从架构到软硬件的系统学习路线','banner'=>'/zb_users/theme/NuliBlog/images/banners/projects.png','tag_id'=>'5','chapters'=>array(array('title'=>'系统基础','articles'=>array('1002','1001','1003','1004','1999')),array('title'=>'法规与实践','articles'=>array('1007','1009')))),array('hub_id'=>'1006','summary'=>'面向出口项目的海外合规记录','chapters'=>array(array('title'=>'隐私合规','articles'=>array('1001','1007')))));
$series[]=array('hub_id'=>'2000','summary'=>'独立页面形式的系列总览','chapters'=>array(array('title'=>'推荐阅读','articles'=>array('1001','1007'))));
$seed=NuliBlog_ShowcaseDefaults();$seed['series']=NuliBlog_SeriesNormalize($series);$seed['links']=array(array('name'=>'保留的友链','url'=>'https://example.com'));$seed['moments']=array(array('text'=>'历史动态保留','date'=>'2026-11-01'));$seed=NuliBlog_ShowcaseNormalize($seed);$zbp->config->NuliBlog_showcase=json_encode($seed,JSON_UNESCAPED_UNICODE);
$mode=$argv[1]??'test';
if(in_array($mode,array('tree-render','tree-admin','tree-save'),true)){
 $row=$seed['series'][0];$row['nodes']=array(array('id'=>'part1','parent'=>'','title'=>'第一篇 · 座舱系统基础','article_id'=>0),array('id'=>'arch','parent'=>'part1','title'=>'系统架构','article_id'=>0),array('id'=>'article1','parent'=>'arch','title'=>'','article_id'=>1002),array('id'=>'article2','parent'=>'arch','title'=>'','article_id'=>1001),array('id'=>'part2','parent'=>'','title'=>'第二篇 · 合规与实践','article_id'=>1007),array('id'=>'article3','parent'=>'part2','title'=>'','article_id'=>1009));
 $row['subtitle']='从整车架构到软硬件方案';$row['audience']='座舱产品经理、开发工程师';$row['cover_layout']='left';$row['status']='ongoing';$seed['series'][0]=$row;$seed=NuliBlog_ShowcaseNormalize($seed);$zbp->config->NuliBlog_showcase=json_encode($seed,JSON_UNESCAPED_UNICODE);
 $mode=str_replace('tree-','',$mode);
}
$output=getenv('NB_SERIES_TEST_DIR')?:sys_get_temp_dir().'/nuliblog-showcase-tests';
if(strpos($mode,'api:')===0){$_SERVER['REQUEST_METHOD']='GET';parse_str(substr($mode,4),$_GET);if(isset($_GET['denied']))$zbp->rights=false;if(isset($_GET['method']))$_SERVER['REQUEST_METHOD']=$_GET['method'];$source=file_get_contents($theme.'/series-api.php');$source=str_replace(array("require '../../../zb_system/function/c_system_base.php';","require '../../../zb_system/function/c_system_admin.php';"),'',$source);$source=str_replace("require_once __DIR__.'/include/showcase.php';",'',$source);eval('?>'.$source);exit;}
if($mode==='admin'||$mode==='save'){
 require $theme.'/include/series-admin.php';$_GET=array();$_POST=array();$_SERVER['REQUEST_METHOD']=$mode==='save'?'POST':'GET';
 if($mode==='save'){$raw=file_get_contents($argv[2]);$_POST=json_decode($raw,true);if(!is_array($_POST))parse_str($raw,$_POST);}
 $source=file_get_contents($theme.'/showcase.php');$source=str_replace(array("require '../../../zb_system/function/c_system_base.php';","require '../../../zb_system/function/c_system_admin.php';","require_once __DIR__ . '/include/showcase.php';","require_once __DIR__ . '/include/series-admin.php';","require_once __DIR__ . '/include/topics-admin.php';","require_once __DIR__ . '/include/tasks-admin.php';"),'',$source);
 $head='<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="/zb_users/theme/NuliBlog/style/showcase-admin.css"><script defer src="/zb_users/theme/NuliBlog/js/showcase-admin.js"></script><script defer src="/zb_users/theme/NuliBlog/js/series-admin.js"></script></head><body>';
 $source=str_replace("require \$blogpath . 'zb_system/admin/admin_header.php';",'echo '.var_export($head,true).';',$source);$source=str_replace("require \$blogpath . 'zb_system/admin/admin_top.php';",'',$source);$source=str_replace("require \$blogpath . 'zb_system/admin/admin_footer.php';",'echo "</body></html>";',$source);eval('?>'.$source);exit;
}
function seriesCheck($ok,$message){if(!$ok)throw new Exception($message);echo 'PASS '.$message."\n";}
if($mode==='render'){
 require $root.'zb_system/function/lib/template.php';preg_match_all("/hooks'\]\['([^']+)'/",file_get_contents($root.'zb_system/function/lib/template.php'),$matches);foreach($matches[1] as $hook)$GLOBALS['hooks'][$hook]=array();
 $t=new Template();$t->theme='NuliBlog';$t->SetPath($output.'/series-compiled');$t->LoadTemplates();$t->BuildTemplate();$zbp->template=$t;
 $tags=array('host'=>'/','theme'=>'NuliBlog','type'=>'article','language'=>'zh-CN','name'=>$zbp->name,'subname'=>$zbp->subname,'header'=>'','footer'=>'','copyright'=>'All Rights Reserved','modules'=>array('navbar'=>(object)array('Content'=>'<li><a href="/">首页</a></li>')),'zbp'=>$zbp);
 file_put_contents($t->GetPath().'series-test-normal.php',$t->CompileFile('{template:header}{template:post-single}{template:footer}','series-test-normal'));
 foreach(array(1000=>'article-series',1001=>'series-test-normal',1006=>'article-series',2000=>'page-series') as $id=>$template){$post=new SeriesTestPost();foreach($zbp->rows as $row)if($row['log_ID']===$id)$post->LoadInfoByAssoc($row);$tags['article']=$post;$tags['title']=$post->Title;$tags['type']=(int)$post->Type===1?'page':'article';$t->SetTagsAll($tags);file_put_contents($output.'/series-'.$id.'.html',$t->Output($template));
 if($id===1000){$post->Metas->NuliBlog_properties=json_encode(array('cover_layout'=>'right','cover'=>'/missing-cover.jpg','subtitle'=>'属性中的副标题','status'=>'completed','audience'=>'产品与技术读者','author'=>'系列编辑'));$tags['article']=$post;$t->SetTagsAll($tags);file_put_contents($output.'/series-right.html',$t->Output($template));}
}
 seriesCheck($t->templates_Type['article-series']==='article','series registered as article template');
 require $root.'zb_system/function/c_system_admin_function.php';$zbp->lang=array('msg'=>array('none'=>'默认','current_template'=>'当前模板'));$GLOBALS['hooks']['Filter_Plugin_OutputOptionItemsOfTemplate']=array();$articleOptions=OutputOptionItemsOfTemplate('',array('index','404','module','search','lm-'),array('single','article'));$pageOptions=OutputOptionItemsOfTemplate('',array('index','404','module','search','lm-'),array('single','page'));seriesCheck(strpos($articleOptions,'value="article-series"')!==false&&strpos($pageOptions,'value="article-series"')===false,'native article dropdown includes series and page dropdown excludes it');seriesCheck(strpos($pageOptions,'value="page-series"')!==false&&strpos($articleOptions,'value="page-series"')===false,'native page dropdown includes page-series only');
 exit;
}
seriesCheck(NuliBlog_ShowcaseNormalize($seed)===$seed,'configuration normalization is idempotent and keeps legacy data');
$private=NuliBlog_SeriesPosts(array(1003),false);seriesCheck(isset($private[1003])&&!isset(NuliBlog_SeriesPosts(array(1003))[1003]),'admin draft lookup cannot pollute public cache');
$chapters=NuliBlog_SeriesChapters($seed['series'][0]);seriesCheck(array_map(function($p){return $p->ID;},$chapters[0]['posts'])===array(1002,1001),'curated order preserved; drafts, pages and deleted articles skipped');
$hub=NuliBlog_SeriesPosts(array(1000))[1000];$html=NuliBlog_SeriesCatalogue($hub);seriesCheck(strpos($html,'未发布的敏感标题')===false&&strpos($html,'页面不应进入系列')===false,'private and page titles excluded from public catalogue');seriesCheck(strpos($html,'&lt;img src=x')!==false&&strpos($html,'<img src=x')===false,'article titles escaped');
$member=NuliBlog_SeriesPosts(array(1001))[1001];$membership=NuliBlog_SeriesMembership($member);seriesCheck(substr_count($membership,'class="series-membership"')===3,'one article can belong to multiple independently ordered series');seriesCheck(strpos($membership,'href="/article-1002.html"')!==false&&strpos($membership,'href="/article-1007.html"')!==false,'series navigation crosses chapters and skips nonpublic records');
seriesCheck(NuliBlog_SeriesMembership($hub)==='','series hubs do not link to themselves');
$ordinaryNeighbors=NuliBlog_Neighbors($member);$hubNeighbors=NuliBlog_Neighbors($hub);seriesCheck($ordinaryNeighbors[0]===null&&$ordinaryNeighbors[1]->ID===1002&&$hubNeighbors[1]->ID===1006,'global typed browsing keeps normal articles and series hubs in separate scopes');
foreach(array('duplicate','self','missing-hub','bad-url','array-id','blank-chapter','duplicate-hub') as $case){$bad=$series;if($case==='duplicate')$bad[0]['chapters'][1]['articles'][]='1001';if($case==='self')$bad[0]['chapters'][0]['articles'][]='1000';if($case==='missing-hub')$bad[0]['hub_id']='0';if($case==='bad-url')$bad[0]['banner']='javascript:alert(1)';if($case==='array-id')$bad[0]['hub_id']=array('1000');if($case==='blank-chapter')$bad[0]['chapters'][0]['title']='';if($case==='duplicate-hub')$bad[1]['hub_id']='1000';try{NuliBlog_SeriesNormalize($bad);throw new Exception('accepted '.$case);}catch(InvalidArgumentException $e){}}
seriesCheck(true,'malformed IDs, duplicates, self links, missing titles and unsafe URLs rejected');
NuliBlog_SeriesValidateReferences($seed['series'],$seed['series']);seriesCheck(true,'saved stale associations retained during unrelated edits');
foreach(array(1003,1004,1006,1998) as $badID){$row=array('hub_id'=>1000,'chapters'=>array(array('title'=>'章节','articles'=>array($badID))));try{NuliBlog_SeriesValidateReferences(NuliBlog_SeriesNormalize(array($row)),array());throw new Exception('accepted invalid new association');}catch(InvalidArgumentException $e){}}
seriesCheck(true,'new unpublished, page, nested-hub and deleted associations rejected');
$found=NuliBlog_SeriesSearch('discover','',1,5);seriesCheck($found['has_more']&&count($found['items'])===20,'tag discovery uses bounded pagination');$next=NuliBlog_SeriesSearch('discover','',2,5);$allFound=array_merge($found['items'],$next['items']);seriesCheck(!array_intersect(array_column($allFound,'id'),array(1000,1003,1004,1006,1008,1122,2000,2001,2002,2003,2004)),'tag match has correct boundaries and public article scope');
$search=NuliBlog_SeriesSearch('articles','1002',1);seriesCheck(count($search['items'])===1&&$search['items'][0]['id']===1002,'article ID search');$hubs=NuliBlog_SeriesSearch('hubs','',1);seriesCheck(count($hubs['items'])===4,'hub picker offers only public series articles and pages');$tags=NuliBlog_SeriesSearch('tags','系列',1);seriesCheck(count($tags['items'])===1&&$tags['items'][0]['id']===5,'tag search restricted to article tags');
NuliBlog_SeriesValidateReferences(array($seed['series'][2]),array());seriesCheck(true,'new public page-series associations accepted');
foreach(array(2001,2002,2003,2004) as $badHub){$row=array('hub_id'=>$badHub,'chapters'=>array(array('title'=>'章节','articles'=>array(1001))));try{NuliBlog_SeriesValidateReferences(NuliBlog_SeriesNormalize(array($row)),array());throw new Exception('invalid page hub accepted');}catch(InvalidArgumentException $e){}}seriesCheck(true,'unpublished and wrong-template page hub associations rejected');
$pageHub=NuliBlog_SeriesPosts(array(2000),true,false,true)[2000];seriesCheck(NuliBlog_SeriesIsHub($pageHub)&&strpos(NuliBlog_SeriesCatalogue($pageHub),'/article-1001.html')!==false,'independent page hub renders its configured article directory');seriesCheck(strpos($membership,'/page-2000.html')!==false,'article membership links back to page hub');
$hubIDs=array_column($hubs['items'],'id');seriesCheck(in_array(2000,$hubIDs,true)&&!array_intersect($hubIDs,array(2001,2002,2003,2004)),'hub picker enforces status and correct template/type pairs');
$old=$seed;unset($old['series']);seriesCheck(NuliBlog_ShowcaseNormalize($old)['series']===array(),'old theme configurations remain compatible');

seriesCheck(isset($seed['series'][0]['nodes'])&&!isset($seed['series'][0]['chapters']),'legacy chapters migrate to canonical nodes without duplicated storage');
$treeNodes=array(array('id'=>'a','parent'=>'b','title'=>'','article_id'=>1002),array('id'=>'root','parent'=>'','title'=>'第一篇','article_id'=>0),array('id'=>'b','parent'=>'root','title'=>'系统架构','article_id'=>0),array('id'=>'linked','parent'=>'','title'=>'总述','article_id'=>1001),array('id'=>'child','parent'=>'linked','title'=>'','article_id'=>1007));
$treeRow=NuliBlog_SeriesNormalize(array(array('hub_id'=>1000,'nodes'=>$treeNodes)))[0];
seriesCheck(array_column($treeRow['nodes'],'id')===array('root','b','a','linked','child'),'parents can appear later in input; canonical preorder is stable');
seriesCheck(NuliBlog_SeriesNormalize(array($treeRow))[0]===$treeRow,'tree normalization is idempotent');
$public=NuliBlog_SeriesPublicTree($treeRow);seriesCheck(array_map(function($p){return $p->ID;},NuliBlog_SeriesTreePosts($public))===array(1002,1001,1007),'linked parent nodes precede their children in reading order');
foreach(array('depth','cycle','orphan','duplicate-key','duplicate-article','self','blank-group','unsafe-key') as $case){$bad=$treeNodes;
 if($case==='depth'){$bad[]=array('id'=>'tooDeep','parent'=>'a','title'=>'第四级','article_id'=>0);}
 if($case==='cycle'){$bad[1]['parent']='b';}
 if($case==='orphan'){$bad[0]['parent']='missing';}
 if($case==='duplicate-key'){$bad[4]['id']='a';}
 if($case==='duplicate-article'){$bad[4]['article_id']=1002;}
 if($case==='self'){$bad[4]['article_id']=1000;}
 if($case==='blank-group'){$bad[1]['title']='';}
 if($case==='unsafe-key'){$bad[1]['id']='x" onmouseover="bad';}
 try{NuliBlog_SeriesNormalize(array(array('hub_id'=>1000,'nodes'=>$bad)));throw new Exception('invalid tree accepted '.$case);}catch(InvalidArgumentException $e){}
}
seriesCheck(true,'fourth levels, cycles, orphans, duplicates, self links and unsafe IDs rejected');
$hiddenParent=NuliBlog_SeriesNormalize(array(array('hub_id'=>1000,'nodes'=>array(array('id'=>'private','parent'=>'','title'=>'私密目录名称','article_id'=>1003),array('id'=>'public','parent'=>'private','title'=>'','article_id'=>1001)))))[0];
$hiddenTree=NuliBlog_SeriesPublicTree($hiddenParent);seriesCheck($hiddenTree[0]['title']==='章节整理中'&&$hiddenTree[0]['children'][0]['post']->ID===1001,'private linked parents reveal no title while public descendants remain accessible');
$props=NuliBlog_ParseProperties("---\ncover_layout: right\nsubtitle: 系列介绍\naudience: 产品经理\nstatus: 已完结\nauthor: 编辑团队\n---\n正文");
seriesCheck($props['properties']['status']==='completed'&&$props['body']==='正文','series presentation properties parsed and removed from body');
foreach(array('cover_layout: center','status: broken','cover: javascript:bad') as $line){try{NuliBlog_ParseProperties("---\n".$line."\n---\n正文");throw new Exception('invalid series property');}catch(InvalidArgumentException $e){}}
seriesCheck(true,'invalid cover positions, status values and cover URLs rejected');
$originalConfig=$zbp->config->NuliBlog_showcase;$treeData=$seed;$treeData['series'][0]=$treeRow;$zbp->config->NuliBlog_showcase=json_encode($treeData);$hub->Metas->NuliBlog_properties=json_encode(array('cover_layout'=>'right','subtitle'=>'<script>标题</script>','author'=>'编辑团队','status'=>'completed'));
$hero=NuliBlog_SeriesHero($hub);seriesCheck(strpos($hero,'series-book--right')!==false&&strpos($hero,'&lt;script&gt;')!==false&&strpos($hero,'已完结')!==false,'book hero respects property overrides and escapes metadata');
$html=NuliBlog_SeriesCatalogue($hub);seriesCheck(strpos($html,'data-series-depth="3"')!==false&&strpos($html,'1.1.1')!==false&&strpos($html,'data-series-collapse-all')!==false,'three-level tree and expand controls rendered');
$zbp->config->NuliBlog_showcase=$originalConfig;$hub->Metas->NuliBlog_properties='';

if(file_exists($root.'zb_system/function/lib/dbsql.php')){
 require $root.'zb_system/function/lib/dbsql.php';require $root.'zb_system/function/lib/sql/global.php';require $root.'zb_system/function/lib/sql/sqlite.php';
 class SeriesNativeSQLDB{public $type='sqlite',$dbpre='zbp_';function EscapeString($value){return str_replace("'","''",$value);}}
 $native=new SeriesNativeSQLDB();$builder=new DbSql($native);$hubQuery=null;foreach($zbp->queries as $args)if($args[2][0]===array('IN','log_Type',array(0,1))){$hubQuery=$args;break;}
 $sql=$builder->Select('posts',$hubQuery[1],$hubQuery[2],$hubQuery[3],$hubQuery[4]);seriesCheck(strpos($sql,' OR ')!==false&&strpos($sql,'page-series')!==false&&strpos($sql,'article-series')!==false,'native SQL builder supports paired article/page hub query');
}
echo "ALL SERIES CHECKS PASSED\n";

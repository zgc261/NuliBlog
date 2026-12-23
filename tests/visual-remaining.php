<?php
// Run from site root. All records are isolated fixtures, never production posts.
if(PHP_SAPI!=='cli')exit;
$argv[1]='';ob_start();require __DIR__.'/series-test.php';ob_end_clean();
class VisualRemainingPost extends SeriesTestPost {
 public $Prev=null,$Next=null,$CommentPostUrl='/test-comment-disabled',$ValidCodeUrl='';
 function __construct(){parent::__construct();$this->Author->ID=1;}
 function LoadInfoByAssoc($row){parent::LoadInfoByAssoc($row);$props=json_decode($this->Meta,true);if(is_array($props))$this->Metas->NuliBlog_properties=json_encode($props);}
}
class VisualRemainingBlog extends SeriesTestBlog {
 function GetPostType_ClassName($type){return 'VisualRemainingPost';}
 function posts($where,$order,$limit){
  $rows=array_values(array_filter($this->rows,function($row)use($where){return $this->matches($row,$where);}));
  if($order)usort($rows,function($a,$b)use($order){foreach($order as $key=>$direction){$v=$a[$key]<=>$b[$key];if($v)return $direction==='DESC'?-$v:$v;}return 0;});
  if($limit)$rows=count($limit)===1?array_slice($rows,0,$limit[0]):array_slice($rows,$limit[0],$limit[1]);
  return array_map(function($row){$p=new VisualRemainingPost();$p->LoadInfoByAssoc($row);return $p;},$rows);
 }
 function GetArticleList(...$args){$where=$args[1]??array();$where[]=array('=','log_Type',0);return $this->posts($where,$args[2]??null,$args[3]??null);}
 function GetPageList(...$args){$where=$args[1]??array();$where[]=array('=','log_Type',1);return $this->posts($where,$args[2]??null,$args[3]??null);}
 function GetCategoryList(...$args){return array_values($this->categories);}
 function GetTagList(...$args){return $this->tags;}
}
class VisualRemainingComment {
 public $ID=1,$Comments=array(),$Author,$Content='<p>内容清楚，图片说明也很方便阅读。期待继续分享。</p>';
 function __construct(){$this->Author=(object)array('ID'=>2,'Avatar'=>'/zb_users/theme/NuliBlog/images/logo.png','HomePage'=>'','StaticName'=>'一位读者');}
 function Time(){return '2026-11-09 10:30';}
}
$zbp=new VisualRemainingBlog($root);$zbp->rows=array();$zbp->name='张宁的个人博客';
$zbp->config->NuliBlog_keywords='技术,生活';$zbp->config->NuliBlog_description='技术探索与生活记录';$zbp->config->NuliBlog_tagnum=8;
$names=array('智能座舱','海外合规','无线电','摄影');
foreach($names as $i=>$name){$zbp->categories[$i+1]=(object)array('ID'=>$i+1,'Name'=>$name,'Count'=>18+$i,'Url'=>'/category-'.$i.'.html','Intro'=>'学习与实践中的记录。','ParentID'=>0);$zbp->tags[]=(object)array('ID'=>$i+1,'Name'=>$name,'Type'=>0,'Count'=>4+$i*9,'Url'=>'/tag-'.$i.'.html');}
$image='/zb_users/upload/2024/12/202412021733145482213443.jpg';$image2='/zb_users/upload/2024/12/202412021733145482201829.jpg';
$body='<p>记录学习与实践中的经验，把复杂的问题一步一步梳理清楚。</p><h2>设计与思考</h2><p>从真实需求出发，保留清楚的边界，持续验证每一次改进。</p><h3>持续完善</h3><p>让内容保持可读，让操作保持简单。</p>';
$add=function($id,$name,$template='single',$type=0,$content='')use($zbp,$body){$row=seriesTestRow($id,$name,$template,0,$type,'');$row['log_PostTime']=strtotime('2026-11-09')-($id%20)*3600;$row['log_UpdateTime']=strtotime('2026-11-09');$row['log_Content']=$content?:$body;$row['log_Intro']='<p>记录技术与生活中的观察、经验和思考。</p>';$zbp->rows[]=$row;};
$add(51001,'车载语音的识别与理解');$add(51002,'离线翻译与问题定位');$add(51003,'我的收音设备');$add(51004,'座舱技术学习路线','article-series');$add(51005,'NuliBlog：一个持续完善的主题','article-project');$add(51006,'说说 2026/11/09','article-moment',0,'<p>'.str_repeat('天气晴朗，沿着湖边走一走，记录一点日常的想法。',8).'</p><p><img src="'.$image.'" alt="湖畔" title="傍晚散步时拍摄"></p>');
$add(51007,'金鸡湖畔','article-photo',0,'<p><img src="'.$image.'" alt="城市光影" title="湖面与建筑之间的暮色"></p>');
$kinds=NuliBlog_ShowcaseKinds();unset($kinds['project']);$id=52000;$pageIds=array();
foreach($kinds as $kind=>$info){$pageIds[$kind]=++$id;$add($id,$info['name'],'page-'.$kind,1,'<p>记录真实的体验，整理值得分享的内容。</p>');}
$pageIds['series']=++$id;$add($id,'系列阅读路线','page-series',1);
$add(53000,'普通独立页面','single',1);$add(53001,'旧版项目详情','page-project',1);
$data=NuliBlog_ShowcaseDefaults();
foreach(array('技术记录','生活灵感') as $group)for($i=1;$i<=3;$i++)$data['links'][]=array('name'=>$group.' '.$i,'group'=>$group,'url'=>'https://example.com/'.$i,'description'=>'分享原创内容，连接有趣的想法。');
foreach(array('NuliBlog 主题','在线电台','Markdown 工具','摄影记录') as $i=>$title)$data['projects'][]=array('name'=>$title,'group'=>$i<2?'开源项目':'小工具','description'=>'把一个想法逐步变成可以使用、体验与分享的作品。','page_id'=>$i===0?51005:0,'featured'=>$i===0?'1':'0','status'=>$i===1?'developing':'maintained','demo'=>'https://example.com','source'=>'https://github.com','download'=>'https://example.com/download','updated'=>'2026-11-09');
$data['about']=array('name'=>'张宁','tagline'=>'技术探索者 / 生活记录者','bio'=>'关注智能座舱，喜欢无线电、摄影与动手实践。','interests'=>'汽车电子,无线电,摄影','contacts'=>array(array('name'=>'GitHub','url'=>'https://github.com'),array('name'=>'邮件','url'=>'mailto:hello@example.com')),'timeline'=>array(array('date'=>'2026','title'=>'持续打磨','text'=>'完善博客与个人项目。'),array('date'=>'2025','title'=>'记录与分享','text'=>'整理学习中的经验与观察。')));
foreach(array('开发工具','学习资源') as $group)for($i=1;$i<=4;$i++)$data['resources'][]=array('name'=>$group.' '.$i,'group'=>$group,'url'=>'https://example.com','description'=>'实用的工具与资料，帮助理解知识并完成日常实践。');
for($i=0;$i<9;$i++)$data['reading'][]=array('title'=>array('设计中的设计','观看的方式','远方的声音')[$i%3].' '.($i+1),'kind'=>array('book','movie','music')[$i%3],'creator'=>'作者 / 创作者','rating'=>($i%5)+1,'status'=>$i%2?'done':'planned','image'=>$i%2?$image:$image2,'url'=>'https://example.com','description'=>'在文字、光影与旋律中，发现另一种生活视角。');
for($i=0;$i<4;$i++)$data['gallery'][]=array('title'=>'湖边的片刻 '.($i+1),'image'=>$i%2?$image:$image2,'group'=>$i%2?'城市':'日常','date'=>'2026-11-09','description'=>'留住光线与风景。','featured'=>$i===0?'1':'0');
foreach(array('current','planned','done') as $status)$data['now'][]=array('title'=>array('current'=>'打磨个人博客','planned'=>'下一次无线电实践','done'=>'整理技术笔记')[$status],'group'=>'学习与创作','status'=>$status,'date'=>'2026-11-09','text'=>'向前推进一小步，持续积累真实的体验。');
foreach(array('feature','improve','fix') as $kind)$data['changelog'][]=array('title'=>array('feature'=>'新增内容模板','improve'=>'统一视觉规范','fix'=>'完善响应式布局')[$kind],'kind'=>$kind,'version'=>'1.17.0','date'=>'2026-11-09','text'=>'记录这次更新的主要变化与持续完善的细节。');
$data['products']=array(array('article_id'=>51003,'featured'=>'1','group'=>'收音机'));
$data['series']=array(array('hub_id'=>51004,'subtitle'=>'从基础概念到问题定位','summary'=>'一份逐步生长的座舱技术阅读路线。','audience'=>'产品、开发与测试工程师','nodes'=>array(array('id'=>'part','title'=>'第一篇 · 基础与实践','parent'=>'','article_id'=>0),array('id'=>'chapter','title'=>'语音能力','parent'=>'part','article_id'=>0),array('id'=>'asr','title'=>'','parent'=>'chapter','article_id'=>51001),array('id'=>'translate','title'=>'','parent'=>'chapter','article_id'=>51002))));
$data['page_banners']=array('projects'=>$image,'photography'=>$image2);
$zbp->config->NuliBlog_showcase=json_encode(NuliBlog_ShowcaseNormalize($data),JSON_UNESCAPED_UNICODE);
require $root.'zb_system/function/lib/template.php';preg_match_all("/hooks'\]\['([^']+)'/",file_get_contents($root.'zb_system/function/lib/template.php'),$m);foreach($m[1] as $hook)$GLOBALS['hooks'][$hook]=array();
$t=new Template();$t->theme='NuliBlog';$t->SetPath($output.'/visual-remaining-compiled');$t->LoadTemplates();$t->BuildTemplate();$zbp->template=$t;
$navbar='<li><a href="/">首页</a></li>';foreach($pageIds as $kind=>$id)$navbar.='<li><a href="/remaining-'.$kind.'.html">'.($kinds[$kind]['name']??'系列').'</a></li>';
$tags=array('host'=>'/','theme'=>'NuliBlog','type'=>'page','language'=>'zh-CN','name'=>'张宁的个人博客','subname'=>'莫道君行早，更有早行人。','header'=>'','footer'=>'','copyright'=>'All Rights Reserved','modules'=>array('navbar'=>(object)array('Content'=>$navbar)),'zbp'=>$zbp,'sidebar'=>array(),'pagebar'=>null,'socialcomment'=>'','user'=>(object)array('ID'=>0,'Name'=>'','Email'=>'','HomePage'=>''),'option'=>array('ZC_COMMENT_VERIFY_ENABLE'=>false),'comments'=>array(new VisualRemainingComment()),'feedurl'=>'/feed.php','page'=>1);
$render=function($id,$file,$template=null)use($t,&$tags,$zbp,$output){$post=$zbp->posts(array(array('=','log_ID',$id)),null,null)[0];if($id===53000||$id===51005)$post->IsLock=false;if(!$post->IsLock)$post->CommNums=1;$tags['type']=$post->Type?'page':'article';$tags['article']=$post;$tags['title']=$post->Title;$t->SetTagsAll($tags);file_put_contents($output.'/remaining-'.$file.'.html',$t->Output($template?:$post->Template));};
foreach($pageIds as $kind=>$id)$render($id,$kind);
$render(51004,'series-article');$render(51005,'project');$render(51006,'moment');$render(53000,'plain','single');$render(53001,'legacy-project','page-project');
$t->SetTagsAll($tags);file_put_contents($output.'/remaining-404.html',$t->Output('404'));
// Compile the real index template for native category, tag and search feeds.
$tags['articles']=$zbp->GetArticleList('*',array(array('=','log_Status',0)),array('log_ID'=>'ASC'),array(5));
foreach(array('category','tag','search') as $kind){$tags['type']=$kind;$tags['title']=$kind==='search'?'搜索结果：技术':'技术探索';$tags['category']=$zbp->categories[1];$t->SetTagsAll($tags);file_put_contents($output.'/remaining-listing-'.$kind.'.html',$t->Output('index'));}
echo "Remaining visual fixtures rendered: ".(count($pageIds)+9)." pages\n";

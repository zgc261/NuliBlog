<?php
// CLI-only, isolated native-template fixtures. No production database writes.
if (PHP_SAPI !== 'cli') exit;
$argv[1] = '';
ob_start();
require __DIR__ . '/media-test.php';
ob_end_clean();
require $root . 'zb_system/function/lib/template.php';
preg_match_all("/hooks'\]\['([^']+)'/", file_get_contents($root . 'zb_system/function/lib/template.php'), $matches);
foreach ($matches[1] as $hook) $GLOBALS['hooks'][$hook] = array();
$t = new Template();
$t->theme = 'NuliBlog';
$t->SetPath($output . '/visual-compiled');
$t->LoadTemplates();
$t->BuildTemplate();
$zbp->template = $t;
$zbp->config->NuliBlog_keywords='技术探索,摄影,无线电';
$zbp->config->NuliBlog_description='技术探索与生活记录';
$tags = array('host'=>'/', 'theme'=>'NuliBlog', 'type'=>'article', 'language'=>'zh-CN', 'name'=>'张宁的个人博客', 'subname'=>'莫道君行早，更有早行人。', 'header'=>'', 'footer'=>'', 'copyright'=>'All Rights Reserved', 'modules'=>array('navbar'=>(object)array('Content'=>$navbar)), 'zbp'=>$zbp);
$photo = '/zb_users/upload/2024/12/202412021733145482213443.jpg';
$post = new SeriesTestPost();
$post->LoadInfoByAssoc(seriesTestRow(1001,'从一句指令到车窗动作：理解车载语音的完整链路','single'));
$post->Intro = '从声音采集、识别与翻译，到语义理解和车控执行，梳理多语言车载语音的关键环节与问题定位方法。';
$post->Content = '<p>一句“关闭主驾车窗”，需要经过声音采集、语音识别、语义理解与指令执行。理解每个环节的输入和输出，才能更快定位问题。</p><h2>01 · 从声音到文字</h2><p>语音识别负责把声音转换为文本。在线与离线能力可以采用不同引擎，但界面显示和功能执行需要有清楚的交接规则。</p><blockquote><p>先明确问题出现在哪个环节，再讨论算法或交互的改进方向。</p></blockquote><h3>过程文本与最终结果</h3><p>过程文本用于及时反馈；最终文本用于语义判断。将二者职责分开，可以避免未完成识别就触发操作。</p><ul><li>输入：用户说出的自然语言。</li><li>输出：用于理解意图的最终识别文本。</li></ul><h2>02 · 从文字到意图</h2><p>多语言处理需要关注翻译是否保留否定、方向与对象等关键信息。<a href="#">查看相关系列笔记</a>。</p><table><thead><tr><th>环节</th><th>输入</th><th>输出</th></tr></thead><tbody><tr><td>识别</td><td>语音</td><td>文字</td></tr><tr><td>理解</td><td>文字</td><td>意图与参数</td></tr></tbody></table><h2>03 · 观察与记录</h2><p>技术记录也可以穿插实地观察。下面的照片用于验证图片与长文排版的协调关系。</p><p><img src="'.$photo.'" alt="金鸡湖畔" title="傍晚的城市立面，与湖面上的柔和光线。"></p>';
$tags['article']=$post; $tags['title']=$post->Title; $t->SetTagsAll($tags);
file_put_contents($t->GetPath().'visual-article.php',$t->CompileFile('{template:header}{template:post-single}{template:footer}','visual-article'));
file_put_contents($output.'/visual-article.html',$t->Output('visual-article'));
$post->Template='article-photo';$post->Title='金鸡湖畔 · 光线停留的片刻';
$post->Metas->NuliBlog_properties=json_encode(array('layout'=>'caption','location'=>'江苏 · 苏州','shot_date'=>'2026-11-04','summary'=>'沿着湖边走一走，记录城市与水面之间安静的片刻。'),JSON_UNESCAPED_UNICODE);
$post->Content='<p><img src="'.$photo.'" alt="城市与湖面" title="日落之前，建筑的轮廓逐渐融进柔和的暮色。湖边的风很轻，适合慢慢走一段路。"></p><p><img src="/zb_users/upload/2024/12/202412021733145482201829.jpg" alt="湖畔细节" title="换一个角度，观察城市与自然之间的关系。"></p>';
$tags['article']=$post;$tags['title']=$post->Title;$t->SetTagsAll($tags);
file_put_contents($output.'/visual-photo.html',$t->Output('article-photo'));
$post->Metas->NuliBlog_properties=json_encode(array('layout'=>'caption','banner'=>$photo,'summary'=>'有背景图时仍保留作者设置的标题背景。'),JSON_UNESCAPED_UNICODE);
$t->SetTagsAll($tags);
file_put_contents($output.'/visual-photo-banner.html',$t->Output('article-photo'));
// Use native list templates while bypassing a real tag/database query.
$articles=array();
foreach(array('主流国际电台普通话广播 B26 版时间频率表','多语言车载语音：从识别到执行','NULI 在线电台：功能介绍与使用指南','Z-Blog 与缤纷云 S4 图片存储插件','用 Markdown 整理技术笔记') as $i=>$title){
 $item=new SeriesTestPost();$item->LoadInfoByAssoc(seriesTestRow(2000+$i,$title,'single'));$item->IsTop=$i===0?1:0;
 $item->Intro=array('整理各电台的播出时间和频率，方便日常收听与查阅。北京时间，按电台与时段排列。','梳理声音采集、识别、翻译、语义理解和车控执行之间的关系，记录测试中的问题与思考。','一个可以直接在浏览器中收听的在线电台，支持多源切换、收藏与最近播放。','从本地上传到对象存储，介绍插件的安装、配置及云端图片管理方式。','把复杂内容分成清楚的章节，让图片、表格和代码各自承担合适的表达任务。')[$i];
 $item->Content=$item->Intro;$item->ViewNums=268+$i*49;$item->Category=(object)array('Name'=>$i===0?'业余无线电':'技术探索','Url'=>'/category.html');$articles[]=$item;
}
$tags['type']='index';$tags['articles']=$articles;$tags['title']='最新文章';$tags['page']=1;
$tags['feedurl']='/feed.php';
unset($tags['nuliblog_special_kind'],$tags['nuliblog_page_kind']);$t->SetTagsAll($tags);
$home='{template:header}<section class="toolbar"><a class="mobile-brand" href="/" aria-label="返回首页"><img src="/zb_users/theme/NuliBlog/images/logo.png" alt="张宁的个人博客" width="36" height="36"></a><a class="homelink" role="button" tabindex="0" aria-label="展开或收起菜单"><span class="switch glyphicon glyphicon-th-list"></span></a><div class="category btn-group" role="navigation" aria-label="文章标签"><a class="btn btn-default">Tags</a><a class="btn btn-default" href="#">智能座舱</a><a class="btn btn-default" href="#">海外合规</a><a class="btn btn-default" href="#">无线电</a><a class="btn btn-default" href="#">摄影</a></div></section><section class="artlist content home-feed"><div class="article-feed-heading"><h1>最新文章</h1><span>技术探索与生活记录</span></div><ul class="items">{foreach $articles as $article}{if $article.IsTop}{template:post-istop}{else}{template:post-multi}{/if}{/foreach}</ul><div class="paging"><div class="qzPagination"><span class="now-page">1</span><a href="#"><span class="page">2</span></a></div></div></section>{template:footer}';
file_put_contents($t->GetPath().'visual-home.php',$t->CompileFile($home,'visual-home'));
file_put_contents($output.'/visual-home.html',$t->Output('visual-home'));
$tags['type']='page';$tags['title']='个人项目';
$post->Type=1;$post->Template='page-projects';$post->Title='个人项目';$post->Content='';
$tags['article']=$post;$t->SetTagsAll($tags);
file_put_contents($output.'/visual-base.html',$t->Output('page-projects'));
echo "Visual samples rendered in $output\n";

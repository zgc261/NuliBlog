<?php
if(PHP_SAPI!=='cli')exit('CLI only');
define('ZBP_PATH',dirname(__DIR__,4).'/');
require dirname(__DIR__).'/include/article-features.php';
function SubStrUTF8($text,$length){return substr($text,0,$length);}
function checkGallery($ok,$message){if(!$ok)throw new RuntimeException($message);echo 'PASS '.$message."\n";}
$source="Introduction\n\n:::gallery layout=feature main=1 columns=3\n![front](/front.jpg)\n![side](/side.jpg)\n:::\n\nFeatures";
$body=NuliBlog_GalleryExcerptBody($source);checkGallery(strpos($body,'Introduction')!==false&&strpos($body,'Features')!==false&&strpos($body,':::gallery')===false,'auto excerpt omits gallery controls and images');
$code="```markdown\n".$source."\n```";checkGallery(NuliBlog_GalleryExcerptBody($code)===$code,'fenced gallery example remains unchanged');
$unfinished=":::gallery layout=grid\n![x](/x.jpg)\nFollowing text";checkGallery(NuliBlog_GalleryExcerptBody($unfinished)===$unfinished,'unfinished block does not remove following text');
$zbp=(object)array('option'=>array('ZC_ARTICLE_EXCERPT_MAX'=>250));$post=(object)array('Content'=>$source,'Intro'=>'old<!--autointro-->','Metas'=>new stdClass());$_POST=array('xiurr-editor-html-code'=>'html');
NuliBlog_SaveProperties($post);checkGallery($post->Content===$source&&strpos($post->Intro,':::gallery')===false&&strpos($post->Intro,'Features')!==false,'save hook keeps raw Markdown and generates a clean auto excerpt');
$post->Intro='Manual summary';NuliBlog_SaveProperties($post);checkGallery($post->Intro==='Manual summary','manual summary is retained');

<?php
require dirname(__DIR__,3).'/zb_system/function/c_system_base.php';
$zbp->Load();header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store, private');header('X-Content-Type-Options: nosniff');
function NuliBlog_TopicAPIError($status,$message){http_response_code($status);echo json_encode(array('error'=>$message),JSON_UNESCAPED_UNICODE);exit;}
if(!$zbp->CheckRights('root')||!$zbp->CheckPlugin('NuliBlog'))NuliBlog_TopicAPIError(403,'没有读取权限。');
if($_SERVER['REQUEST_METHOD']!=='GET')NuliBlog_TopicAPIError(405,'只支持读取。');
$token=isset($_GET['token'])&&is_string($_GET['token'])?$_GET['token']:'';
if(!$zbp->VerifyCSRFToken($token,'NuliBlog_topics'))NuliBlog_TopicAPIError(403,'验证已过期，请刷新页面。');
require_once __DIR__.'/include/showcase.php';
try{$query=$_GET['q']??'';if(!is_string($query)||strlen($query)>360||preg_match('/[\x00-\x1f\x7f]/',$query))throw new InvalidArgumentException('搜索内容过长或格式不正确。');$page=NuliBlog_SeriesID($_GET['page']??1);$mode=$_GET['mode']??'targets';if($page<1||$page>1000||!is_string($mode)||!in_array($mode,array('pages','targets'),true))throw new InvalidArgumentException('搜索参数不正确。');echo json_encode(NuliBlog_TopicSearch(trim($query),$page,$mode==='pages'),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);}catch(InvalidArgumentException $e){NuliBlog_TopicAPIError(400,$e->getMessage());}catch(Throwable $e){NuliBlog_TopicAPIError(500,'搜索失败，请稍后重试。');}

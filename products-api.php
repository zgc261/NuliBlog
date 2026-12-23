<?php
require '../../../zb_system/function/c_system_base.php';
require '../../../zb_system/function/c_system_admin.php';
$zbp->Load();
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
function NuliBlog_ProductsAPIError($status,$message){http_response_code($status);echo json_encode(array('error'=>$message),JSON_UNESCAPED_UNICODE);exit;}
if(!$zbp->CheckRights('root')||!$zbp->CheckPlugin('NuliBlog'))NuliBlog_ProductsAPIError(403,'没有权限读取产品文章资料。');
if($_SERVER['REQUEST_METHOD']!=='GET')NuliBlog_ProductsAPIError(405,'仅支持读取。');
$token=isset($_GET['token'])&&is_string($_GET['token'])?$_GET['token']:'';
if(!$zbp->VerifyCSRFToken($token,'NuliBlog_products'))NuliBlog_ProductsAPIError(403,'验证已过期，请刷新设置页面。');
require_once __DIR__.'/include/showcase.php';
try{
    $query=isset($_GET['q'])?$_GET['q']:'';if(!is_string($query)||strlen($query)>360||preg_match('/[\x00-\x1f\x7f]/',$query))throw new InvalidArgumentException('搜索内容过长或格式不正确。');
    $page=isset($_GET['page'])?NuliBlog_SeriesID($_GET['page']):1;if($page<1||$page>1000)throw new InvalidArgumentException('页码超出范围。');
    echo json_encode(NuliBlog_ProductSearch(trim($query),$page),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
}catch(InvalidArgumentException $e){NuliBlog_ProductsAPIError(400,$e->getMessage());}catch(Throwable $e){NuliBlog_ProductsAPIError(500,'读取失败，请稍后重试。');}

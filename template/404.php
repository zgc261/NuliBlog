<?php die();?>
<!DOCTYPE html>
<html lang="zh-CN" class="nb-visual-sample" data-nb-visual="error">
<head>
<script>try { if (localStorage.getItem("NuliBlog-color-mode") === "dark") document.documentElement.setAttribute("data-nb-dark", ""); } catch (error) {}</script>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>页面未找到 · {$name}</title>
<link rel="stylesheet" href="{$host}zb_users/theme/{$theme}/style/misans-subsets.css?v=20261031-nuliblog1">
<link rel="stylesheet" href="{$host}zb_users/theme/{$theme}/style/visual-system.css?v=20261109-layoutfix1">
<link rel="stylesheet" href="{$host}zb_users/theme/{$theme}/style/color-mode.css?v=20261119-mode1"/>
<script src="{$host}zb_users/theme/{$theme}/js/color-mode.js?v=20261119-mode1" defer></script>
</head>
<body class="nb-error-page">
<main class="nb-error-card">
<a class="nb-error-brand" href="{$host}"><img src="{$host}zb_users/theme/{$theme}/images/logo.png" alt="" width="40" height="40"><span>{$name}</span></a>
<p class="nb-error-code" aria-hidden="true">404</p>
<h1>这一页，暂时没有找到</h1>
<p>链接可能已经变更，或者页面已被移除。回到首页，继续发现值得阅读的内容。</p>
<a class="nb-error-home" href="{$host}">返回首页 <span aria-hidden="true">→</span></a>
</main>
</body>
</html>

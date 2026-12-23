<?php
if (!defined('ZBP_PATH')) { exit('Access denied'); }
require_once __DIR__ . '/showcase-extra.php';
require_once __DIR__ . '/gallery.php';
require_once __DIR__ . '/article-features.php';
require_once __DIR__ . '/series.php';
require_once __DIR__ . '/products.php';
require_once __DIR__ . '/topics.php';
require_once __DIR__ . '/tasks.php';
require_once __DIR__ . '/navigation.php';

function NuliBlog_ShowcaseEscape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function NuliBlog_ShowcaseDefaults() {
    $data = array('tasks'=>array(), 'topics'=>array(), 'nav_icons'=>array(), 'nav_priority'=>array(), 'series'=>array(), 'page_banners'=>array(), 'appearance'=>array('banner'=>'','navigation'=>'typed'), 'photo_articles' => array(), 'links' => array(), 'projects' => array(), 'about' => array('name' => '', 'tagline' => '', 'bio' => '', 'avatar' => '', 'interests' => '', 'contacts' => array(), 'timeline' => array()));
    foreach (NuliBlog_ShowcaseExtraSchema() as $kind => $schema) $data[$kind] = array();
    return $data;
}
function NuliBlog_ShowcaseUrl($value, $mail = false) {
    if (!is_string($value) || $value === '' || preg_match('/[\x00-\x20\x7f\\\\]/', $value)) return '';
    if ($mail && preg_match('/^mailto:([^?]+)$/iD', $value, $m) && filter_var($m[1], FILTER_VALIDATE_EMAIL)) return $value;
    if ($value[0] === '/' && substr($value, 0, 2) !== '//') return $value;
    $parts = parse_url($value);
    if (!$parts || empty($parts['host']) || !isset($parts['scheme']) || !in_array(strtolower($parts['scheme']), array('http', 'https'), true) || isset($parts['user']) || isset($parts['pass'])) return '';
    return $value;
}
function NuliBlog_ShowcaseText(array $row, $key, $limit, $label) {
    if (!isset($row[$key])) return '';
    if (!is_string($row[$key]) || strlen($row[$key]) > $limit || preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', $row[$key])) throw new InvalidArgumentException($label . '格式不正确或内容过长。');
    return trim($row[$key]);
}
function NuliBlog_ShowcaseRows(array $data, $key, $limit) {
    if (!isset($data[$key])) return array();
    if (!is_array($data[$key]) || count($data[$key]) > $limit) throw new InvalidArgumentException('条目数量超过限制。');
    foreach ($data[$key] as $row) if (!is_array($row)) throw new InvalidArgumentException('条目格式不正确。');
    return array_values($data[$key]);
}
function NuliBlog_ShowcaseNormalize(array $data) {
    $result = NuliBlog_ShowcaseDefaults();
    foreach (NuliBlog_ShowcaseRows($data, 'links', 200) as $row) {
        $name = NuliBlog_ShowcaseText($row, 'name', 240, '网站名称');
        $url = NuliBlog_ShowcaseText($row, 'url', 1200, '网站地址');
        if ($name === '' && $url === '') continue;
        if ($name === '' || !NuliBlog_ShowcaseUrl($url)) throw new InvalidArgumentException('请填写友链名称及有效的 HTTP/HTTPS 网站地址。');
        $image = NuliBlog_ShowcaseText($row, 'image', 1200, '头像地址');
        if ($image !== '' && !NuliBlog_ShowcaseUrl($image)) throw new InvalidArgumentException('友链头像应填写 HTTP/HTTPS 地址或站内绝对路径。');
        $result['links'][] = array('name' => $name, 'url' => $url, 'image' => $image, 'group' => NuliBlog_ShowcaseText($row, 'group', 120, '友链分组') ?: '朋友们', 'description' => NuliBlog_ShowcaseText($row, 'description', 900, '友链介绍'));
    }
    $usedPages = array();
    foreach (NuliBlog_ShowcaseRows($data, 'projects', 100) as $row) {
        $name = NuliBlog_ShowcaseText($row, 'name', 240, '项目名称');
        if ($name === '') continue;
        $item = array('name' => $name, 'description' => NuliBlog_ShowcaseText($row, 'description', 1200, '项目介绍'), 'group' => NuliBlog_ShowcaseText($row, 'group', 120, '项目分类') ?: '个人项目');
        foreach (array('image', 'demo', 'source', 'download') as $field) {
            $item[$field] = NuliBlog_ShowcaseText($row, $field, 1200, '项目链接');
            if ($item[$field] !== '' && !NuliBlog_ShowcaseUrl($item[$field])) throw new InvalidArgumentException('项目封面和操作链接应填写 HTTP/HTTPS 地址或站内绝对路径。');
        }
        $id = isset($row['page_id']) ? $row['page_id'] : '0';
        if (!is_scalar($id) || !preg_match('/^[0-9]{1,10}$/D', (string)$id)) throw new InvalidArgumentException('项目详情内容编号不正确。');
        $item['page_id'] = (int)$id;
        if ($item['page_id'] && isset($usedPages[$item['page_id']])) throw new InvalidArgumentException('同一篇项目详情只能关联一个项目。');
        $usedPages[$item['page_id']] = true;
        $status = NuliBlog_ShowcaseText($row, 'status', 20, '项目状态') ?: 'active';
        if (!in_array($status, array('active', 'developing', 'maintained', 'archived'), true)) throw new InvalidArgumentException('项目状态不正确。');
        $item['status'] = $status;
        $owner = NuliBlog_ShowcaseText($row, 'owner', 20, '项目归属') ?: 'personal';
        if (!in_array($owner, array('personal', 'third-party'), true)) throw new InvalidArgumentException('项目归属不正确。');
        $item['owner'] = $owner;
        if (isset($row['featured']) && !is_scalar($row['featured'])) throw new InvalidArgumentException('精选状态格式不正确。');
        $item['featured'] = isset($row['featured']) && (string)$row['featured'] === '1';
        $item['updated'] = NuliBlog_ShowcaseText($row, 'updated', 10, '更新日期');
        if ($item['updated'] !== '') {
            $date = DateTime::createFromFormat('!Y-m-d', $item['updated']);
            if (!$date || $date->format('Y-m-d') !== $item['updated']) throw new InvalidArgumentException('项目更新日期应为有效的 YYYY-MM-DD。');
        }
        $result['projects'][] = $item;
    }
    $about = isset($data['about']) && is_array($data['about']) ? $data['about'] : array();
    foreach (array('name' => 240, 'tagline' => 360, 'bio' => 1800, 'avatar' => 1200, 'interests' => 600) as $key => $limit) $result['about'][$key] = NuliBlog_ShowcaseText($about, $key, $limit, '个人介绍');
    if ($result['about']['avatar'] !== '' && !NuliBlog_ShowcaseUrl($result['about']['avatar'])) throw new InvalidArgumentException('个人头像地址不正确。');
    foreach (NuliBlog_ShowcaseRows($about, 'contacts', 10) as $row) {
        $name = NuliBlog_ShowcaseText($row, 'name', 90, '联系入口名称');
        $url = NuliBlog_ShowcaseText($row, 'url', 1200, '联系入口地址');
        if ($name === '' && $url === '') continue;
        if ($name === '' || !NuliBlog_ShowcaseUrl($url, true)) throw new InvalidArgumentException('联系入口需填写名称和有效地址，邮箱使用 mailto:地址。');
        $result['about']['contacts'][] = array('name' => $name, 'url' => $url);
    }
    foreach (NuliBlog_ShowcaseRows($about, 'timeline', 30) as $row) {
        $title = NuliBlog_ShowcaseText($row, 'title', 240, '经历标题');
        if ($title === '') continue;
        $result['about']['timeline'][] = array('title' => $title, 'date' => NuliBlog_ShowcaseText($row, 'date', 90, '经历时间'), 'text' => NuliBlog_ShowcaseText($row, 'text', 900, '经历说明'));
    }
    return NuliBlog_ShowcaseExtraNormalize($data, $result);
}
function NuliBlog_ShowcaseData() {
    global $zbp;
    $raw = $zbp->Config('NuliBlog')->NuliBlog_showcase;
    if (!is_string($raw) || strlen($raw) > 1048576) return NuliBlog_ShowcaseDefaults();
    $data = json_decode($raw, true);
    if (!is_array($data)) return NuliBlog_ShowcaseDefaults();
    try { return NuliBlog_ShowcaseNormalize($data); } catch (Throwable $e) { return NuliBlog_ShowcaseDefaults(); }
}
function NuliBlog_ShowcasePages() {
    global $zbp;
    static $pages = null;
    if ($pages !== null) return $pages;
    $pages = array();
    foreach ($zbp->GetPageList('*', array(array('=', 'log_Status', 0)), array('log_PostTime' => 'DESC')) as $page) $pages[(int)$page->ID] = $page;
    return $pages;
}
/** Project details now use articles; published legacy pages keep their existing links. */
function NuliBlog_ShowcaseProjectTargets() {
    global $zbp;
    static $targets = null;
    if ($targets !== null) return $targets;
    $targets = array();
    foreach ($zbp->GetArticleList('*', array(array('=', 'log_Status', 0), array('=', 'log_Template', 'article-project')), array('log_PostTime'=>'DESC','log_ID'=>'DESC'), null, null, false) as $article) $targets[(int)$article->ID] = $article;
    foreach (NuliBlog_ShowcasePages() as $page) if ($page->Template === 'page-project') $targets[(int)$page->ID] = $page;
    return $targets;
}
/** Keep a legacy page's current template selected when editing; do not offer it on new pages. */
function NuliBlog_LegacyProjectTemplateOption($default, &$options, $refuse, $accept) {
    if ($default === 'page-project' && in_array('page', $accept, true)) $options['page-project'] = '[当前模板] page-project（NuliBlog · 旧版项目详情）';
}
function NuliBlog_ShowcasePageUrl($template) {
    foreach (NuliBlog_ShowcasePages() as $page) if ($page->Template === $template) return NuliBlog_ShowcaseUrl($page->Url);
    return '';
}
function NuliBlog_ShowcaseIcon($name) {
    if($name==='series')$name='reading';
    if($name==='products')$name='demo';
    if($name==='topic')$name='categories';
    if ($name === 'github') return '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 .297a12 12 0 00-3.793 23.384c.6.111.82-.261.82-.577v-2.234c-3.338.726-4.043-1.416-4.043-1.416-.546-1.387-1.333-1.756-1.333-1.756-1.09-.745.083-.729.083-.729 1.205.084 1.839 1.237 1.839 1.237 1.07 1.834 2.807 1.304 3.492.997.108-.775.418-1.305.762-1.605-2.665-.303-5.467-1.334-5.467-5.932 0-1.31.469-2.381 1.236-3.221-.124-.303-.536-1.524.117-3.176 0 0 1.008-.322 3.301 1.23a11.51 11.51 0 016.008 0c2.291-1.552 3.297-1.23 3.297-1.23.655 1.652.243 2.873.119 3.176.77.84 1.235 1.911 1.235 3.221 0 4.61-2.807 5.625-5.479 5.922.43.372.823 1.102.823 2.222v3.294c0 .319.216.694.825.576A12.004 12.004 0 0012 .297z"/></svg>';

    $paths = array('links' => 'M10 13a5 5 0 007 0l4-4a5 5 0 00-7-7l-3 3M14 11a5 5 0 00-7 0l-4 4a5 5 0 007 7l3-3', 'projects' => 'M3 7h7l2 3h9v11H3zM3 7V3h7l2 4', 'about' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0M4 21v-3a8 8 0 0116 0v3', 'arrow' => 'M5 12h14M13 6l6 6-6 6');
    $paths += array(
        'info'=>'M12 11v6M12 7h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0',
        'demo'=>'M3 4h18v14H3zM9 21h6M12 18v3M10 8l5 3-5 3z',
        'download'=>'M12 3v12M7 10l5 5 5-5M4 16v5h16v-5',
        'back'=>'M10 6l-6 6 6 6M4 12h16',
        'archive'=>'M4 4h16v16H4zM4 8h16M8 12h8M8 16h5',
        'categories'=>'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
        'tags'=>'M3 3h8l10 10-8 8L3 11zM7 7h.01',
        'guestbook'=>'M3 4h18v13H9l-6 4zM7 8h10M7 12h7',
        'moments'=>'M12 3a9 9 0 109 9M16 3h5v5M21 3l-9 9',
        'resources'=>'M12 3l9 9-9 9-9-9zM15 9l-2 4-4 2 2-4z',
        'reading'=>'M3 4h6a4 4 0 013 3 4 4 0 013-3h6v16h-6a4 4 0 00-3 1 4 4 0 00-3-1H3zM12 7v14',
        'gallery'=>'M3 4h18v16H3zM3 17l5-5 4 4 3-3 6 6M15 8h.01',
        'photography'=>'M3 6h5l2-3h4l2 3h5v15H3zM16 13a4 4 0 11-8 0 4 4 0 018 0',
        'now'=>'M3 12h4l3-8 4 16 3-8h4',
        'changelog'=>'M3 11a9 9 0 119 10M3 4v7h7M12 7v5l4 2'
    );
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . ($paths[$name] ?? $paths['projects']) . '"/></svg>';
}
function NuliBlog_ShowcaseActionLabel($key,$label) {
    $icons=array('intro'=>'info','demo'=>'demo','source'=>'github','download'=>'download','back'=>'back');
    return NuliBlog_ShowcaseIcon(isset($icons[$key])?$icons[$key]:'links') . '<span>' . NuliBlog_ShowcaseEscape($label) . '</span>';
}
function NuliBlog_ShowcaseHeading($article, $kind) {
    $kinds = NuliBlog_ShowcaseKinds(); $info = isset($kinds[$kind]) ? $kinds[$kind] : $kinds['about'];
    return '<div class="showcase-heading">' . NuliBlog_Banner($article,$kind) . '<span class="showcase-eyebrow">' . NuliBlog_ShowcaseIcon($kind) . NuliBlog_ShowcaseEscape($info['eyebrow']) . '</span><h1>' . NuliBlog_ShowcaseEscape($article->Title) . '</h1><p>' . NuliBlog_ShowcaseEscape($info['description']) . '</p></div>';
}
function NuliBlog_ShowcaseFilter(array $groups, $label, $kind='') {
    if (!$groups) return '';
    $collection=in_array($kind,array('reading','resources','products'),true);
    if($kind==='resources') {
        $html='<div class="showcase-filter showcase-collection-filter collection-filter-resources resource-filter-bar" data-showcase-filter><span class="resource-filter-stats">'.NuliBlog_ResourceIcon('').'<span data-filter-count role="status" aria-live="polite"></span></span><div class="showcase-filter-tabs" role="group" aria-label="资源分类"><button type="button" data-filter-group="" aria-pressed="true">'.NuliBlog_ResourceIcon('').'<span>全部</span></button>';
        foreach(array_keys($groups) as $group)$html.='<button type="button" data-filter-group="'.NuliBlog_ShowcaseEscape($group).'" aria-pressed="false">'.NuliBlog_ResourceIcon($group).'<span>'.NuliBlog_ShowcaseEscape($group).'</span></button>';
        $html.='</div><label class="showcase-search"><span class="showcase-sr-only">搜索资源名称、介绍或分类</span><input type="search" placeholder="搜索资源…" data-showcase-search autocomplete="off"></label>'.NuliBlog_ViewTools($kind);
        return $html.'</div>';
    }
    $html='<div class="showcase-filter'.($collection?' showcase-collection-filter collection-filter-'.$kind:'').'" data-showcase-filter><div class="showcase-filter-tabs" role="group" aria-label="'.NuliBlog_ShowcaseEscape($label).'"><button type="button" data-filter-group="" aria-pressed="true">全部</button>';
    foreach(array_keys($groups) as $group)$html.='<button type="button" data-filter-group="'.NuliBlog_ShowcaseEscape($group).'" aria-pressed="false">'.NuliBlog_ShowcaseEscape($group).'</button>';
    $html.='</div>';
    if($kind==='reading'){$html.='<label class="showcase-rating-filter"><span class="showcase-sr-only">按星级筛选</span><select data-rating-filter><option value="">全部评分</option>';foreach(array(5,4,3,2,1,0) as $rating)$html.='<option value="'.$rating.'">'.($rating?str_repeat('★',$rating):'未评分').'</option>';$html.='</select></label>';}
    $html.='<label class="showcase-search"><span class="showcase-sr-only">搜索'.NuliBlog_ShowcaseEscape($label).'</span><input type="search" placeholder="搜索名称或介绍" data-showcase-search autocomplete="off"></label>';
    if($collection)$html.=NuliBlog_ViewTools($kind);
    return $html.'</div><p class="showcase-search-count" data-filter-count role="status" aria-live="polite"></p>';
}
function NuliBlog_ShowcaseMonogram($name, $image, $cover = false) {
    $first = preg_match('/^./us', $name, $m) ? $m[0] : 'N';
    $html = '<span class="showcase-monogram" aria-hidden="true">' . NuliBlog_ShowcaseEscape($first) . '</span>';
    if ($image !== '' && NuliBlog_ShowcaseUrl($image)) $html .= '<img src="' . NuliBlog_ShowcaseEscape($image) . '" alt="' . NuliBlog_ShowcaseEscape($cover ? $name . ' 项目预览' : '') . '" loading="lazy" decoding="async">';
    return $html;
}
function NuliBlog_ShowcaseLinks($article) {
    global $zbp;
    $data = NuliBlog_ShowcaseData(); $groups = array();
    foreach ($data['links'] as $item) $groups[$item['group']][] = $item;
    $html = NuliBlog_ShowcaseFilter($groups, '友链');
    foreach ($groups as $group => $items) {
        $html .= '<section class="showcase-group" data-card-group><div class="showcase-section-title"><h2>' . NuliBlog_ShowcaseEscape($group) . '</h2><span>' . count($items) . ' 个站点</span></div><div class="showcase-links-grid">';
        foreach ($items as $item) {
            $html .= '<a class="showcase-link-card" data-showcase-card data-group="' . NuliBlog_ShowcaseEscape($group) . '" data-search="' . NuliBlog_ShowcaseEscape($item['name'] . ' ' . $item['description']) . '" href="' . NuliBlog_ShowcaseEscape($item['url']) . '" target="_blank" rel="noopener noreferrer"><span class="showcase-avatar">' . NuliBlog_ShowcaseMonogram($item['name'], $item['image']) . '</span><span class="showcase-link-copy"><strong>' . NuliBlog_ShowcaseEscape($item['name']) . '</strong><span>' . NuliBlog_ShowcaseEscape($item['description'] ?: '访问这个站点') . '</span></span><span class="showcase-card-arrow">↗</span></a>';
        }
        $html .= '</div></section>';
    }
    if (!$groups) $html .= '<div class="showcase-empty">这里将分享值得阅读的博客与网站。</div>';
    $html .= '<div class="showcase-empty" data-filter-empty hidden>没有找到匹配的站点，试试其他分类或关键词。</div>';
    $siteName = (string)$zbp->name; $siteUrl = (string)$zbp->host;
    $intro = isset($zbp->subname) ? (string)$zbp->subname : '';
    $logo = rtrim($siteUrl, '/') . '/zb_users/theme/NuliBlog/images/logo.png';
    $copy = "名称：" . $siteName . "\n地址：" . $siteUrl . "\n介绍：" . $intro . "\n图标：" . $logo;
    $html .= '<section class="showcase-site-info"><div><span class="showcase-eyebrow">交换友链</span><h2>也欢迎认识你</h2><p>分享你的网站与简短介绍，一起发现更多有趣的内容。</p>';
    if (!$article->IsLock) $html .= '<a class="showcase-button secondary" href="#divCommentPost">留言申请</a>';
    $html .= '</div><div class="showcase-site-details"><dl><dt>名称</dt><dd>' . NuliBlog_ShowcaseEscape($siteName) . '</dd><dt>地址</dt><dd>' . NuliBlog_ShowcaseEscape($siteUrl) . '</dd><dt>介绍</dt><dd>' . NuliBlog_ShowcaseEscape($intro) . '</dd></dl><button type="button" class="showcase-copy showcase-button" data-copy="' . NuliBlog_ShowcaseEscape($copy) . '">复制本站信息</button><span class="showcase-copy-status" role="status" aria-live="polite"></span></div></section>';
    return $html;
}
function NuliBlog_ShowcaseProjectCard(array $item, array $targets) {
    $owner = isset($item['owner']) && $item['owner'] === 'third-party' ? '第三方项目' : '个人项目';
    $labels = array('active' => '可使用', 'developing' => '开发中', 'maintained' => '持续维护', 'archived' => '已归档');
    $html = '<article class="showcase-project-card" data-showcase-card data-owner="' . (isset($item['owner']) ? $item['owner'] : 'personal') . '" data-group="' . NuliBlog_ShowcaseEscape($item['group']) . '" data-search="' . NuliBlog_ShowcaseEscape($item['name'] . ' ' . $item['description']) . '"><div class="showcase-project-cover">' . NuliBlog_ShowcaseMonogram($item['name'], $item['image'], true) . '<span class="showcase-status status-' . $item['status'] . '">' . $labels[$item['status']] . '</span></div><div class="showcase-project-copy"><span class="showcase-card-category">' . NuliBlog_ShowcaseEscape($item['group']) . '</span><span class="nb-project-owner">' . $owner . '</span><h3>' . NuliBlog_ShowcaseEscape($item['name']) . '</h3><p>' . NuliBlog_ShowcaseEscape($item['description']) . '</p><div class="showcase-project-actions">';
    if ($item['page_id'] && isset($targets[$item['page_id']])) $html .= '<a class="showcase-button" href="' . NuliBlog_ShowcaseEscape($targets[$item['page_id']]->Url) . '">' . NuliBlog_ShowcaseActionLabel('intro', '查看介绍') . '</a>';
    foreach (array('demo' => '在线体验', 'source' => '源代码') as $key => $label) if ($item[$key] !== '') $html .= '<a class="showcase-text-link" href="' . NuliBlog_ShowcaseEscape($item[$key]) . '" target="_blank" rel="noopener noreferrer">' . NuliBlog_ShowcaseActionLabel($key, $label) . '</a>';
    $html .= '</div>';
    if ($item['updated'] !== '') $html .= '<p class="showcase-updated">更新于 ' . NuliBlog_ShowcaseEscape($item['updated']) . '</p>';
    return $html . '</div></article>';
}
function NuliBlog_ShowcaseProjects() {
    $data = NuliBlog_ShowcaseData();
    $groups = array();
    $sections = array('featured'=>array(), 'personal'=>array(), 'third-party'=>array());
    $featuredThirdParty = array();
    foreach ($data['projects'] as $item) {
        $owner = isset($item['owner']) && $item['owner'] === 'third-party' ? 'third-party' : 'personal';
        $groups[$item['group']] = true;
        if ($item['featured']) {
            if ($owner === 'personal') $sections['featured'][] = $item;
            else $featuredThirdParty[] = $item;
        } else $sections[$owner][] = $item;
    }
    $sections['featured'] = array_merge($sections['featured'], $featuredThirdParty);
    $html = NuliBlog_ShowcaseFilter($groups, '项目');
    $html .= '<label class="nb-project-owner-filter">项目来源 <select data-project-owner-filter><option value="">全部来源</option><option value="personal">个人项目</option><option value="third-party">第三方项目</option></select></label>';
    $targets = $data['projects'] ? NuliBlog_ShowcaseProjectTargets() : array();
    $titles = array('featured'=>'精选项目', 'personal'=>'个人项目', 'third-party'=>'第三方项目');
    $viewToolsShown = false;
    foreach ($sections as $key => $items) {
        if (!$items) continue;
        $tools = $key !== 'featured' && !$viewToolsShown ? NuliBlog_ViewTools('projects') : '';
        if ($tools !== '') $viewToolsShown = true;
        $html .= '<section class="showcase-group' . ($key === 'featured' ? ' showcase-featured' : '') . '" data-card-group><div class="showcase-section-title showcase-projects-heading"><h2>' . $titles[$key] . '</h2><span>' . count($items) . ' 个项目</span>' . $tools . '</div><div class="showcase-projects-grid">';
        foreach ($items as $item) $html .= NuliBlog_ShowcaseProjectCard($item, $targets);
        $html .= '</div></section>';
    }
    if (!$data['projects']) $html .= '<div class="showcase-empty">项目正在整理中。</div>';
    return $html . '<div class="showcase-empty" data-filter-empty hidden>没有找到匹配的项目，请尝试其他条件。</div>';
}
function NuliBlog_ShowcaseProjectHero($article) {
    $data = NuliBlog_ShowcaseData(); $project = null;
    foreach ($data['projects'] as $item) if ($item['page_id'] === (int)$article->ID) { $project = $item; break; }
    $labels = array('active'=>'可使用','developing'=>'开发中','maintained'=>'持续维护','archived'=>'已归档');
    $html = '<div class="showcase-heading showcase-project-hero"><span class="showcase-eyebrow">' . NuliBlog_ShowcaseIcon('projects') . '项目介绍';
    if ($project) $html .= '<span class="showcase-status status-' . $project['status'] . '">' . $labels[$project['status']] . '</span>';
    $html .= '</span><h1>' . NuliBlog_ShowcaseEscape($article->Title) . '</h1>';
    if ($project && $project['description'] !== '') $html .= '<p>' . NuliBlog_ShowcaseEscape($project['description']) . '</p>';
    $projectsUrl = NuliBlog_ShowcasePageUrl('page-projects');
    if ($project || $projectsUrl !== '') {
        $html .= '<div class="showcase-hero-actions">';
        if ($project) foreach (array('demo'=>'在线体验','source'=>'源代码') as $key=>$label) if ($project[$key] !== '') $html .= '<a class="showcase-button ' . ($key==='demo'?'':'secondary') . '" href="' . NuliBlog_ShowcaseEscape($project[$key]) . '" target="_blank" rel="noopener noreferrer">' . NuliBlog_ShowcaseActionLabel($key,$label) . '</a>';
        if ($projectsUrl !== '') $html .= '<a class="showcase-button secondary showcase-project-back" href="' . NuliBlog_ShowcaseEscape($projectsUrl) . '">' . NuliBlog_ShowcaseActionLabel('back','返回项目列表') . '</a>';
        $html .= '</div>';
    }
    if ($project) {
        if ($project['updated'] !== '') $html .= '<p class="showcase-updated">最近更新 ' . NuliBlog_ShowcaseEscape($project['updated']) . '</p>';
        if ($project['image'] !== '') $html .= '<div class="showcase-detail-cover">' . NuliBlog_ShowcaseMonogram($project['name'],$project['image'],true) . '</div>';
    }
    return $html . '</div>';
}
function NuliBlog_ShowcaseAbout() {
    global $zbp;
    $data = NuliBlog_ShowcaseData(); $about = $data['about'];
    $name = $about['name'] ?: (string)$zbp->name;
    $avatar = $about['avatar'] ?: rtrim($zbp->host, '/') . '/zb_users/theme/NuliBlog/images/logo.png';
    $html = '<section class="showcase-profile"><span class="showcase-profile-avatar">' . NuliBlog_ShowcaseMonogram($name, $avatar) . '</span><div><span class="showcase-eyebrow">你好，很高兴在这里遇见你</span><h2>' . NuliBlog_ShowcaseEscape($name) . '</h2>';
    if ($about['tagline'] !== '') $html .= '<p class="showcase-profile-tagline">' . NuliBlog_ShowcaseEscape($about['tagline']) . '</p>';
    if ($about['bio'] !== '') $html .= '<p>' . nl2br(NuliBlog_ShowcaseEscape($about['bio'])) . '</p>';
    if ($about['interests'] !== '') {
        $html .= '<div class="showcase-interests">';
        foreach (preg_split('/[,，、\n]+/u', $about['interests']) as $interest) if (trim($interest) !== '') $html .= '<span>' . NuliBlog_ShowcaseEscape(trim($interest)) . '</span>';
        $html .= '</div>';
    }
    if ($about['contacts']) {
        $html .= '<div class="showcase-hero-actions">';
        foreach ($about['contacts'] as $contact) $html .= '<a class="showcase-button secondary" href="' . NuliBlog_ShowcaseEscape($contact['url']) . '" target="_blank" rel="noopener noreferrer">' . NuliBlog_ShowcaseIcon('links') . '<span>' . NuliBlog_ShowcaseEscape($contact['name']) . '</span></a>';
        $html .= '</div>';
    }
    return $html . '</div></section>';
}
function NuliBlog_ShowcaseTimeline() {
    $data = NuliBlog_ShowcaseData();
    if (!$data['about']['timeline']) return '';
    $html = '<section class="showcase-timeline-section"><div class="showcase-section-title"><h2>一路走来</h2></div><ol class="showcase-timeline">';
    foreach ($data['about']['timeline'] as $item) $html .= '<li><span>' . NuliBlog_ShowcaseEscape($item['date']) . '</span><div><h3>' . NuliBlog_ShowcaseEscape($item['title']) . '</h3><p>' . nl2br(NuliBlog_ShowcaseEscape($item['text'])) . '</p></div></li>';
    return $html . '</ol></section>';
}
function NuliBlog_ShowcaseAdminAssets() {
    global $zbp;
    $base = NuliBlog_ShowcaseEscape($zbp->host . 'zb_users/theme/NuliBlog/');
    echo '<script src="'.$base.'js/tasks-admin.js?v=20261118-task2" defer></script>';
    echo '<link rel="stylesheet" href="'.$base.'style/topics-admin.css?v=20261117-topic1"><script src="'.$base.'js/topics-admin.js?v=20261117-topic1" defer></script>';
    echo '<link rel="stylesheet" href="' . $base . 'style/showcase-admin.css?v=20261118-layout"><script src="' . $base . 'js/showcase-admin.js?v=20261118-layout" defer></script><script src="' . $base . 'js/series-admin.js?v=20261105-tree1" defer></script><script src="'.$base.'js/products-admin.js?v=20261106-products1" defer></script><script src="'.$base.'js/navigation-admin.js?v=20261109-media1" defer></script>';
}

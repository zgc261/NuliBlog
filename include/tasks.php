<?php
if (!defined('ZBP_PATH')) exit('Access denied');

function NuliBlog_TaskStates() {
    return array('planned'=>'计划中', 'current'=>'进行中', 'done'=>'已完成', 'paused'=>'已暂停');
}
function NuliBlog_TaskKinds() {
    return array('progress'=>'进展', 'decision'=>'决策', 'milestone'=>'里程碑', 'todo'=>'待办');
}
function NuliBlog_TasksNormalize($input) {
    $tasks = array();
    foreach (NuliBlog_ShowcaseRows(array('tasks'=>$input), 'tasks', 30) as $row) {
        $id = NuliBlog_SeriesID($row['page_id'] ?? 0);
        if (!$id || isset($tasks[$id])) throw new InvalidArgumentException('请选择任务页面，每个页面只能关联一份任务资料。');
        $task = array('page_id'=>$id);
        foreach (array('description'=>1800,'next'=>1800,'banner'=>1200) as $field=>$limit) {
            $task[$field] = NuliBlog_ShowcaseText($row,$field,$limit,'任务概览');
        }
        $task['status'] = $row['status'] ?? 'current';
        if (!is_string($task['status']) || !isset(NuliBlog_TaskStates()[$task['status']])) throw new InvalidArgumentException('任务状态无效。');
        if ($task['banner'] !== '' && !NuliBlog_ShowcaseUrl($task['banner'])) throw new InvalidArgumentException('任务背景图地址无效。');
        $task['items'] = array();
        foreach (NuliBlog_ShowcaseRows($row,'items',150) as $entry) {
            $item = array();
            foreach (array('date'=>10,'title'=>240,'text'=>6000,'url'=>1200,'link_label'=>240,'group'=>120,'image'=>1200) as $field=>$limit) {
                $item[$field] = NuliBlog_ShowcaseText($entry,$field,$limit,'任务记录');
            }
            $postID = $entry['post_id'] ?? '';
            $item['post_id'] = NuliBlog_SeriesID($postID === '' ? 0 : $postID);
            if (implode('',array_diff_key($item,array('post_id'=>true))) === '' && !$item['post_id']) continue;
            if ($item['title'] === '') throw new InvalidArgumentException('请填写任务记录标题。');
            if ($item['date'] !== '') {
                $date = DateTime::createFromFormat('!Y-m-d',$item['date']);
                if (!$date || $date->format('Y-m-d') !== $item['date']) throw new InvalidArgumentException('请输入有效的记录日期。');
            }
            $item['kind'] = $entry['kind'] ?? 'progress';
            $item['status'] = $entry['status'] ?? '';
            if (!is_string($item['kind']) || !isset(NuliBlog_TaskKinds()[$item['kind']])) throw new InvalidArgumentException('任务记录类型无效。');
            if (!is_string($item['status']) || ($item['status'] !== '' && !isset(NuliBlog_TaskStates()[$item['status']]))) throw new InvalidArgumentException('任务记录状态无效。');
            if ($item['url'] !== '' && !NuliBlog_ShowcaseUrl($item['url'])) throw new InvalidArgumentException('成果链接需使用 HTTP/HTTPS 地址或站内绝对路径。');
            if ($item['image'] !== '' && !NuliBlog_ShowcaseUrl($item['image'])) throw new InvalidArgumentException('记录图片需使用 HTTP/HTTPS 地址或站内绝对路径。');
            if ($item['post_id'] === $id) throw new InvalidArgumentException('成果链接不能关联任务页自身。');
            $task['items'][] = $item;
        }
        $tasks[$id] = $task;
    }
    return $tasks;
}
function NuliBlog_TasksValidate($tasks,$previous) {
    $ids = array_keys($tasks);
    foreach ($tasks as $task) $ids = array_merge($ids,array_column($task['items'],'post_id'));
    $posts = NuliBlog_TopicPosts($ids);
    foreach ($tasks as $id=>$task) {
        $page = $posts[$id] ?? null;
        if (!isset($previous[$id]) && (!$page || (int)$page->Type !== 1 || $page->Template !== 'page-now')) throw new InvalidArgumentException('请关联已发布的任务时间轴页面。');
        $old = array_column($previous[$id]['items'] ?? array(),'post_id');
        foreach ($task['items'] as $item) {
            if ($item['post_id'] && !isset($posts[$item['post_id']]) && !in_array($item['post_id'],$old,true)) throw new InvalidArgumentException('关联成果需要是已公开的文章或页面。');
        }
    }
}
function NuliBlog_TaskPages() {
    return NuliBlog_TopicQuery(array(array('=','log_Type',1),array('=','log_Status',0),array('=','log_Template','page-now')),array('log_ID'=>'ASC'));
}
function NuliBlog_TaskLegacyItems($rows) {
    $items = array();
    foreach ($rows as $row) {
        $row['kind'] = $row['status'] === 'planned' ? 'todo' : 'progress';
        $row['post_id'] = 0;
        $row['link_label'] = '';
        $row['image'] = '';
        $items[] = $row;
    }
    return $items;
}
function NuliBlog_TaskText($text) {
    $html = '';
    $list = false;
    foreach (preg_split('/\r\n|\n|\r/',$text) as $line) {
        if (preg_match('/^\s*[-*]\s+(.+)$/u',$line,$match)) {
            if (!$list) $html .= '<ul>';
            $list = true;
            $html .= '<li>'.NuliBlog_ShowcaseEscape($match[1]).'</li>';
        } else {
            if ($list) $html .= '</ul>';
            $list = false;
            if (trim($line) !== '') $html .= '<p>'.NuliBlog_ShowcaseEscape($line).'</p>';
        }
    }
    return $html.($list ? '</ul>' : '');
}
function NuliBlog_TaskRender($page,$part) {
    $data = NuliBlog_ShowcaseData();
    $task = $data['tasks'][(int)$page->ID] ?? null;
    $items = $task['items'] ?? array();
    if (!$task && $data['now']) {
        // The oldest published former Now page is the default home for the shared legacy data.
        foreach (NuliBlog_TaskPages() as $legacyPage) {
            if ((int)$legacyPage->ID === (int)$page->ID) $items = NuliBlog_TaskLegacyItems($data['now']);
            break;
        }
    }
    $latest = '';
    foreach ($items as $item) if ($item['date'] > $latest) $latest = $item['date'];
    if ($part === 'heading') {
        $banner = empty($task['banner']) ? NuliBlog_Banner($page,'now') : '<span class="heading-art" aria-hidden="true"><img alt="" src="'.NuliBlog_ShowcaseEscape($task['banner']).'"></span>';
        $html = '<div class="showcase-heading">'.$banner.'<span class="showcase-eyebrow">'.NuliBlog_ShowcaseIcon('now').'任务时间轴</span><h1>'.NuliBlog_ShowcaseEscape($page->Title).'</h1>';
        if (!empty($task['description'])) $html .= '<p>'.nl2br(NuliBlog_ShowcaseEscape($task['description'])).'</p>';
        if ($task || $latest !== '') {
            $html .= '<div class="task-overview">';
            if ($task) $html .= '<span>'.NuliBlog_TaskStates()[$task['status']].'</span>';
            if ($latest !== '') $html .= '<span>最近记录 <time datetime="'.$latest.'">'.$latest.'</time></span>';
            $html .= '</div>';
        }
        if (!empty($task['next'])) $html .= '<p class="task-next"><strong>下一步</strong> '.nl2br(NuliBlog_ShowcaseEscape($task['next'])).'</p>';
        return $html.'</div>';
    }
    if (!$items) return '<p class="showcase-empty">暂无任务记录。</p>';
    $dates = array_column($items,'date');
    $positions = array_keys($items);
    array_multisort($dates,SORT_DESC,SORT_STRING,$positions,SORT_ASC,SORT_NUMERIC,$items);
    $posts = NuliBlog_TopicPosts(array_column($items,'post_id'));
    $html = '<section class="task-timeline" data-task-timeline><div class="task-toolbar"><h2>工作记录</h2><button type="button" data-task-order hidden>从头看</button></div><div data-task-months>';
    $month = null;
    foreach ($items as $item) {
        $date = $item['date'];
        $group = $date === '' ? '' : substr($date,0,7);
        if ($group !== $month) {
            if ($month !== null) $html .= '</ol></section>';
            $month = $group;
            $label = $month === '' ? '未标日期' : substr($month,0,4).' 年 '.(int)substr($month,5).' 月';
            $html .= '<section class="task-month" data-task-month="'.$month.'"><h3>'.$label.'</h3><ol>';
        }
        $image = NuliBlog_ShowcaseEscape($item['image']);
        $title = NuliBlog_ShowcaseEscape($item['title']);
        $html .= '<li class="task-entry task-'.$item['kind'].'" data-task-date="'.$date.'"><div class="task-date">'.($date === '' ? '日期待补' : '<time datetime="'.$date.'">'.substr($date,5).'</time>').'</div><div class="task-record'.($image !== '' ? ' has-image' : '').'"><div class="task-copy"><div class="task-entry-heading"><h4>'.$title.'</h4><div class="task-tags"><span>'.NuliBlog_TaskKinds()[$item['kind']].'</span>';
        if ($item['status'] !== '') $html .= '<span>'.NuliBlog_TaskStates()[$item['status']].'</span>';
        if ($item['group'] !== '') $html .= '<span>'.NuliBlog_ShowcaseEscape($item['group']).'</span>';
        $html .= '</div></div>'.NuliBlog_TaskText($item['text']);
        $post = $posts[$item['post_id']] ?? null;
        $url = $item['post_id'] ? ($post ? NuliBlog_ShowcaseUrl($post->Url) : '') : $item['url'];
        if ($url !== '') $html .= '<a class="task-result" href="'.NuliBlog_ShowcaseEscape($url).'">'.NuliBlog_ShowcaseEscape($item['link_label'] ?: ($post ? html_entity_decode($post->Title,ENT_QUOTES,'UTF-8') : '查看相关成果')).' ↗</a>';
        $html .= '</div>';
        if ($image !== '') {
            $html .= '<a class="task-image" href="'.$image.'" data-gallery-open data-gallery-group="task-'.(int)$page->ID.'" data-title="'.$title.'" aria-label="查看图片：'.$title.'"><img src="'.$image.'" alt="" loading="lazy" decoding="async"></a>';
        }
        $html .= '</div></li>';
    }
    return $html.'</ol></section></div></section>';
}

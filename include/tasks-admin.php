<?php
if (!defined('ZBP_PATH')) exit('Access denied');

function NuliBlog_TaskAdminSelect($name,$label,$values,$selected) {
    echo '<label class="nb-field"><span>'.NuliBlog_ShowcaseEscape($label).'</span><select name="'.$name.'">';
    foreach ($values as $value=>$text) {
        echo '<option value="'.NuliBlog_ShowcaseEscape($value).'"'.((string)$selected===(string)$value?' selected':'').'>'.NuliBlog_ShowcaseEscape($text).'</option>';
    }
    echo '</select></label>';
}
function NuliBlog_TaskAdminItem($prefix,$item,$open=false) {
    $date=is_string($item['date']??null)?$item['date']:'';
    $title=is_string($item['title']??null)?$item['title']:'';
    echo '<details class="nb-topic-item" data-task-record'.($open?' open':'').'><summary><span data-task-label>'.NuliBlog_ShowcaseEscape(trim($date.' '.$title)?:'新记录').'</span></summary><div class="nb-topic-fields">';
    foreach (array('date'=>array('日期（可留空）','date'),'title'=>array('记录标题','text'),'group'=>array('标签（可选）','text'),'image'=>array('图片地址（可选，每条一张）','text'),'text'=>array('工作记录（换行分段，- 开头为列表）','textarea'),'post_id'=>array('站内成果文章或页面 ID（可选）','number'),'url'=>array('成果网址（未填站内 ID 时使用）','text'),'link_label'=>array('成果链接文字（可选）','text')) as $field=>$spec) {
        NuliBlog_ShowcaseField($prefix.'['.$field.']',$spec[0],$item[$field]??'',$spec[1]);
    }
    NuliBlog_TaskAdminSelect($prefix.'[kind]','记录类型',NuliBlog_TaskKinds(),$item['kind']??'progress');
    NuliBlog_TaskAdminSelect($prefix.'[status]','记录状态',array(''=>'不显示')+NuliBlog_TaskStates(),$item['status']??'');
    echo '<button type="button" data-task-remove>移除记录</button></div></details>';
}
function NuliBlog_TaskAdminRow($row,$index,$pages,$legacy,$open=false) {
    $prefix='showcase[tasks]['.$index.']';
    $id=is_scalar($row['page_id']??null)?(int)$row['page_id']:0;
    $choices=array(0=>'请选择已发布页面')+$pages;
    if ($id && !isset($choices[$id])) $choices[$id]='原关联页面 #'.$id.'（当前不可用）';
    echo '<details class="nb-topic-row" data-task-row'.($open?' open':'').'><summary><span data-task-label>'.NuliBlog_ShowcaseEscape($choices[$id]).'</span><span data-task-summary></span></summary><div class="nb-topic-body"><h3 class="nb-edit-section">任务概览</h3><div class="nb-fields task-admin-overview">';
    NuliBlog_TaskAdminSelect($prefix.'[page_id]','任务所在页面',$choices,$id);
    NuliBlog_ShowcaseField($prefix.'[description]','任务简介',$row['description']??'','textarea');
    NuliBlog_TaskAdminSelect($prefix.'[status]','整体状态',NuliBlog_TaskStates(),$row['status']??'current');
    NuliBlog_ShowcaseField($prefix.'[next]','下一步（可选）',$row['next']??'','textarea');
    NuliBlog_ShowcaseField($prefix.'[banner]','背景图地址（可选）',$row['banner']??'');
    echo '</div><div class="nb-topic-entry-tools"><strong>工作记录</strong><button type="button" data-task-add>＋ 新增记录</button><button type="button" data-task-fold>折叠记录</button>';
    if ($legacy) echo '<button type="button" data-task-import>复制旧近况记录</button>';
    echo '</div><div data-task-records>';
    $items=is_array($row['items']??null)?$row['items']:array();
    foreach (array_slice($items,0,150) as $i=>$item) if (is_array($item)) NuliBlog_TaskAdminItem($prefix.'[items]['.(int)$i.']',$item);
    echo '</div><template data-task-record-template>';
    NuliBlog_TaskAdminItem($prefix.'[items][__RECORD__]',array(),true);
    echo '</template>';
    if ($legacy) {
        echo '<template data-task-legacy-template>';
        foreach ($legacy as $item) NuliBlog_TaskAdminItem($prefix.'[items][__RECORD__]',$item);
        echo '</template>';
    }
    echo '<button type="button" data-task-remove>移除任务配置</button></div></details>';
}
function NuliBlog_TasksAdminPanel($data) {
    $pages=array();
    foreach (NuliBlog_TaskPages() as $page) $pages[(int)$page->ID]=html_entity_decode($page->Title,ENT_QUOTES,'UTF-8').' (#'.(int)$page->ID.')';
    $legacy=NuliBlog_TaskLegacyItems($data['now']);
    echo '<section class="nb-section" id="nb-now" data-tab-panel><h2>任务时间轴</h2><p>为每个任务页单独维护概览和工作记录。</p><details class="nb-inline-help"><summary>使用说明</summary><p>先发布使用「NuliBlog · 任务时间轴」模板的独立页面，再关联并添加记录。</p></details>';
    if ($legacy) echo '<p>原近况记录仍保留。可通过「复制旧近况记录」导入当前任务，建议先确认目标页。</p>';
    echo '<input type="hidden" name="showcase[tasks_present]" value="1"><div data-task-admin><div data-task-rows>';
    foreach (array_values($data['tasks']) as $i=>$task) if (is_array($task)) NuliBlog_TaskAdminRow($task,$i,$pages,$legacy);
    echo '</div><button type="button" class="nb-add" data-task-new>＋ 添加任务</button><p role="status" data-task-admin-status></p><template data-task-template>';
    NuliBlog_TaskAdminRow(array(),'__TASK__',$pages,$legacy,true);
    echo '</template></div></section>';
}

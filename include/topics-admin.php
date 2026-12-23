<?php
if(!defined('ZBP_PATH'))exit('Access denied');
function NuliBlog_TopicAdminField($prefix,$key,$label,$value,$item=false,$type='text'){
    $value=is_scalar($value)?(string)$value:'';$attr=$item?'data-topic-item-field':'data-topic-field';$name=$prefix.'['.$key.']';
    echo '<label class="nb-field"><span>'.NuliBlog_ShowcaseEscape($label).'</span>';
    if($type==='textarea')echo '<textarea rows="3" '.$attr.'="'.$key.'" name="'.$name.'">'.NuliBlog_ShowcaseEscape($value).'</textarea>';
    else echo '<input type="'.$type.'" '.$attr.'="'.$key.'" name="'.$name.'" value="'.NuliBlog_ShowcaseEscape($value).'"'.($type==='number'?' min="0" max="1000000"':'').'>';
    echo '</label>';
}
function NuliBlog_TopicAdminPicker($prefix,$key,$id,$posts,$item=false){
    $id=is_scalar($id)?(int)$id:0;$post=$posts[$id]??null;$title=$post?html_entity_decode($post->Title,ENT_QUOTES,'UTF-8'):($id?'原关联 #'.$id:'未选择');$attr=$item?'data-topic-item-field':'data-topic-field';
    echo '<div class="nb-topic-picker"><span>'.($item?'关联文章 / 页面':'专题所在页面').'</span><strong data-topic-picked>'.NuliBlog_ShowcaseEscape($title).'</strong><input type="hidden" '.$attr.'="'.$key.'" name="'.$prefix.'['.$key.']" value="'.$id.'"><button type="button" data-topic-pick="'.($item?'targets':'pages').'">搜索选择</button><button type="button" data-topic-clear>清除关联</button><small>'.($item?'关联后使用目标的实时链接；标题留空时也实时读取。手填跳转地址只在未关联时使用。':'先发布一个使用“专题导航”模板的独立页面，再搜索选择。每个页面使用独立资料。').'</small></div>';
}
function NuliBlog_TopicAdminItem($item,$prefix,$posts,$fresh=false){
    echo '<details class="nb-topic-item" data-topic-item'.($fresh?' open':'').'><summary><span data-topic-item-label>条目</span><span class="nb-topic-item-actions"><button type="button" data-topic-action="up" aria-label="向上移动条目">↑</button><button type="button" data-topic-action="down" aria-label="向下移动条目">↓</button><button type="button" data-topic-action="remove">移除</button></span></summary><div class="nb-topic-fields"><h4 class="nb-edit-group">跳转目标</h4>';
    NuliBlog_TopicAdminPicker($prefix,'post_id',$item['post_id']??0,$posts,true);
    NuliBlog_TopicAdminField($prefix,'url','手填跳转地址（未关联时必填）',$item['url']??'',true);
    echo '<h4 class="nb-edit-group">展示内容</h4>';
    foreach(array('title'=>'标题覆盖（站内关联可留空）','group'=>'分组（可选）','image'=>'封面图片地址','description'=>'简介（可选）') as $key=>$label)NuliBlog_TopicAdminField($prefix,$key,$label,$item[$key]??($key==='order'?0:''),true,$key==='description'?'textarea':($key==='order'?'number':'text'));
    echo '<h4 class="nb-edit-group">排序与精选</h4>';
    NuliBlog_TopicAdminField($prefix,'order','排序数字（小的在前）',$item['order']??0,true,'number');
    echo '<label class="nb-check nb-topic-featured-field"><input type="hidden" data-topic-item-field="featured" name="'.$prefix.'[featured]" value="0"><input type="checkbox" data-topic-item-field="featured" name="'.$prefix.'[featured]" value="1"'.(!empty($item['featured'])?' checked':'').'>精选：优先排列</label></div></details>';
}
function NuliBlog_TopicAdminRow($row,$index,$posts,$fresh=false){
    $prefix='showcase[topics]['.$index.']';$items=isset($row['items'])&&is_array($row['items'])?array_values(array_filter(array_slice($row['items'],0,200),'is_array')):array();
    echo '<details class="nb-topic-row" data-topic-admin-row'.($fresh?' open':'').'><summary><span data-topic-label>专题</span><span data-topic-count>'.count($items).' 个条目</span><button type="button" data-topic-remove>移除专题</button></summary><div class="nb-topic-body"><h3 class="nb-edit-section">页面设置</h3>';
    NuliBlog_TopicAdminPicker($prefix,'page_id',$row['page_id']??0,$posts);
    echo '<div class="nb-fields">';
    NuliBlog_TopicAdminField($prefix,'name','管理名称（可选，不覆盖页面标题）',$row['name']??'');
    echo '<label class="nb-field"><span>默认显示方式</span><select data-topic-field="view" name="'.$prefix.'[view]">';foreach(array('grid2'=>'两列大图（推荐）','grid3'=>'三列','list'=>'列表') as $value=>$label)echo '<option value="'.$value.'"'.(($row['view']??'grid2')===$value?' selected':'').'>'.$label.'</option>';echo '</select></label>';
    foreach(array('description'=>'顶部简介（可选）','banner'=>'标题背景图片（可选）') as $key=>$label)NuliBlog_TopicAdminField($prefix,$key,$label,$row[$key]??'',false,$key==='description'?'textarea':'text');
    echo '<label class="nb-check"><input type="hidden" data-topic-field="filters" name="'.$prefix.'[filters]" value="0"><input type="checkbox" data-topic-field="filters" name="'.$prefix.'[filters]" value="1"'.(!isset($row['filters'])||!empty($row['filters'])?' checked':'').'>显示分组筛选和搜索</label></div><div class="nb-topic-entry-tools"><strong>专题条目</strong><button type="button" data-topic-expand>全部展开</button><button type="button" data-topic-collapse>全部折叠</button></div><div data-topic-items>';
    foreach($items as $i=>$item)NuliBlog_TopicAdminItem($item,$prefix.'[items]['.$i.']',$posts);
    echo '</div><button type="button" class="nb-add" data-topic-add-item>＋ 添加条目</button><template data-topic-item-template>';NuliBlog_TopicAdminItem(array(),$prefix.'[items][__ITEM__]',array(),true);echo '</template></div></details>';
}
function NuliBlog_TopicsAdminPanel($data){
    global $zbp;$rows=isset($data['topics'])&&is_array($data['topics'])?array_values(array_filter(array_slice($data['topics'],0,30),'is_array')):array();$ids=array();foreach($rows as $row){$ids[]=is_scalar($row['page_id']??0)?(int)($row['page_id']??0):0;foreach(isset($row['items'])&&is_array($row['items'])?$row['items']:array() as $item)if(is_array($item)&&is_scalar($item['post_id']??0))$ids[]=(int)($item['post_id']??0);}$posts=NuliBlog_TopicPosts($ids,false);
    echo '<section class="nb-section" data-tab-panel id="nb-topic"><h2>专题导航</h2><p>管理独立专题页面及其站内外跳转条目。</p><details class="nb-inline-help"><summary>使用说明</summary><p>先发布使用「NuliBlog · 专题导航」模板的页面，再关联页面并添加条目。简介也可写在页面正文中。两列封面约 200px 高，手机自动单列。卡片点击跳转。移除配置不会删除原页面或文章。</p></details><input type="hidden" name="showcase[topics_present]" value="1"><div data-topic-admin data-api="'.NuliBlog_ShowcaseEscape($zbp->host.'zb_users/theme/NuliBlog/topics-api.php').'" data-token="'.NuliBlog_ShowcaseEscape($zbp->GetCSRFToken('NuliBlog_topics')).'"><div data-topics>';
    foreach($rows as $index=>$row)NuliBlog_TopicAdminRow($row,$index,$posts);
    echo '</div><button type="button" class="nb-add" data-topic-add>＋ 添加专题</button><template data-topic-template>';NuliBlog_TopicAdminRow(array(),'__TOPIC__',array(),true);echo '</template><p class="nb-topic-status" role="status" aria-live="polite"></p></div></section>';
}

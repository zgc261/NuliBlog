<?php
require '../../../zb_system/function/c_system_base.php';
require '../../../zb_system/function/c_system_admin.php';
$zbp->Load();
if (!$zbp->CheckRights('root')) { $zbp->ShowError(6); exit; }
if (!$zbp->CheckPlugin('NuliBlog')) { $zbp->ShowError(48); exit; }
require_once __DIR__ . '/include/showcase.php';
require_once __DIR__ . '/include/series-admin.php';
require_once __DIR__ . '/include/topics-admin.php';
require_once __DIR__ . '/include/tasks-admin.php';
$tabIds = array('nb-links','nb-projects','nb-about','nb-series','nb-navigation','nb-appearance','nb-template-guide');
foreach (NuliBlog_ShowcaseKinds() as $kind => $info) if ($kind !== 'project') $tabIds[] = 'nb-' . $kind;
$bannerOnlyKinds=array_diff_key(NuliBlog_ShowcaseKinds(),array_flip(array_merge(array('links','projects','project','about','topic'),array_keys(NuliBlog_ShowcaseExtraSchema()))));
$bannerOnlyKinds['moments']=NuliBlog_ShowcaseKinds()['moments'];
$activeTab = isset($_POST['nb_active_tab']) && is_string($_POST['nb_active_tab']) && in_array($_POST['nb_active_tab'],$tabIds,true) ? $_POST['nb_active_tab'] : '';
$data = NuliBlog_ShowcaseData();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$zbp->VerifyCSRFToken(isset($_POST['csrfToken']) && is_string($_POST['csrfToken']) ? $_POST['csrfToken'] : '', 'NuliBlog_showcase')) {
        $error = '页面验证已过期，请刷新页面后重新保存。';
    } else {
        try {
            if (!isset($_POST['showcase_complete']) || $_POST['showcase_complete'] !== '1') throw new InvalidArgumentException('提交内容不完整，可能超过服务器表单字段限制；请提高 PHP max_input_vars 后重新保存，原资料未更改。');
            if (!isset($_POST['showcase']) || !is_array($_POST['showcase'])) throw new InvalidArgumentException('未收到页面资料，请检查表单。');
            $input = $_POST['showcase'];
            // The former manual moment data is retained, but is no longer edited here.
            $input['moments'] = $data['moments'];
            $input['now'] = $data['now'];
            if (!isset($input['tasks'])) $input['tasks'] = ($input['tasks_present']??'')==='1' ? array() : $data['tasks'];
            if(!isset($input['nav_icons']))$input['nav_icons']=isset($input['nav_icons_present'])&&$input['nav_icons_present']==='1'?array():$data['nav_icons'];
            if(!isset($input['nav_priority']))$input['nav_priority']=isset($input['nav_priority_present'])&&$input['nav_priority_present']==='1'?array():$data['nav_priority'];
            if(!isset($input['products']))$input['products']=isset($input['products_present'])&&$input['products_present']==='1'?array():$data['products'];
            if(!isset($input['topics']))$input['topics']=isset($input['topics_present'])&&$input['topics_present']==='1'?array():$data['topics'];
            if(!isset($input['series']))$input['series']=isset($input['series_present'])&&$input['series_present']==='1'?array():$data['series'];
            if(!isset($input['page_banners']))$input['page_banners']=$data['page_banners'];
            if (isset($input['photo_articles']) && !is_array($input['photo_articles'])) throw new InvalidArgumentException('摄影文章展示设置格式不正确。');
            $input['photo_articles'] = array_replace($data['photo_articles'], isset($input['photo_articles'])?$input['photo_articles']:array());
            $normalized = NuliBlog_ShowcaseNormalize($input);
            NuliBlog_ProductsValidateReferences($normalized['products'],$data['products']);
            NuliBlog_SeriesValidateReferences($normalized['series'],$data['series']);
            NuliBlog_TasksValidate($normalized['tasks'],$data['tasks']);
            NuliBlog_TopicsValidateReferences($normalized['topics'],$data['topics']);
            $targets = NuliBlog_ShowcaseProjectTargets();
            foreach ($normalized['projects'] as $project) {
                if ($project['page_id'] && (!isset($targets[$project['page_id']]) || !in_array($targets[$project['page_id']]->Template,array('article-project','page-project'),true))) throw new InvalidArgumentException('关联内容需已发布，并使用“NuliBlog · 项目详情”文章模板；旧版详情页面可继续关联。');
            }
            $json = json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($json === false || strlen($json) > 1048576) throw new InvalidArgumentException('页面资料过大或编码无效，请减少条目后重试。');
            $zbp->Config('NuliBlog')->NuliBlog_showcase = $json;
            $zbp->SaveConfig('NuliBlog');
            header('Location: showcase.php?saved=1' . ($activeTab !== '' ? '#' . $activeTab : '')); exit;
        } catch (InvalidArgumentException $e) {
            $error = $e->getMessage();
            // Preserve valid submitted strings for correction; never echo raw HTML.
            if (isset($input)) {
                $data = NuliBlog_ShowcaseDefaults();
                $data['now'] = $input['now'];
                if (is_array($input['tasks']??null)) $data['tasks']=array_slice($input['tasks'],0,30);
                if(isset($input['nav_icons'])&&is_array($input['nav_icons']))$data['nav_icons']=array_values(array_filter(array_slice($input['nav_icons'],0,200),'is_array'));
                if(isset($input['nav_priority'])&&is_array($input['nav_priority']))$data['nav_priority']=array_values(array_filter(array_slice($input['nav_priority'],0,200),'is_string'));
                if(isset($input['topics'])&&is_array($input['topics']))$data['topics']=array_values(array_filter(array_slice($input['topics'],0,30),'is_array'));
                if(isset($input['series'])&&is_array($input['series']))$data['series']=NuliBlog_SeriesAdminRows($input['series']);
                if (isset($input['photo_articles']) && is_array($input['photo_articles'])) $data['photo_articles'] = $input['photo_articles'];
                $limits = array('links' => 200, 'projects' => 100);
                foreach (NuliBlog_ShowcaseExtraSchema() as $key => $schema) $limits[$key] = $schema['limit'];
                foreach ($limits as $key => $limit) if (isset($input[$key]) && is_array($input[$key])) $data[$key] = array_values(array_filter(array_slice($input[$key], 0, $limit), 'is_array'));
                if (isset($input['page_banners']) && is_array($input['page_banners'])) $data['page_banners']=$input['page_banners'];
                if (isset($input['appearance']) && is_array($input['appearance'])) $data['appearance']=array_replace($data['appearance'],$input['appearance']);
                if (isset($input['about']) && is_array($input['about'])) $data['about'] = array_replace($data['about'], $input['about']);
                foreach (array('contacts' => 10, 'timeline' => 30) as $key => $limit) $data['about'][$key] = isset($data['about'][$key]) && is_array($data['about'][$key]) ? array_values(array_filter(array_slice($data['about'][$key], 0, $limit), 'is_array')) : array();
            }
        }
    }
}
$blogtitle = 'NuliBlog · 页面内容';
Add_Filter_Plugin('Filter_Plugin_Admin_Header', 'NuliBlog_ShowcaseAdminAssets');
require $blogpath . 'zb_system/admin/admin_header.php';
require $blogpath . 'zb_system/admin/admin_top.php';
function NuliBlog_ShowcaseField($name, $label, $value, $type = 'text', $hint = '') {
    $value = is_scalar($value) ? (string)$value : '';
    echo '<label class="nb-field"><span>' . NuliBlog_ShowcaseEscape($label) . '</span>';
    if ($type === 'textarea') echo '<textarea rows="3" name="' . NuliBlog_ShowcaseEscape($name) . '">' . NuliBlog_ShowcaseEscape($value) . '</textarea>';
    else echo '<input type="' . $type . '" name="' . NuliBlog_ShowcaseEscape($name) . '" value="' . NuliBlog_ShowcaseEscape($value) . '">';
    if ($hint !== '') echo '<small>' . NuliBlog_ShowcaseEscape($hint) . '</small>';
    echo '</label>';
}
function NuliBlog_ShowcasePageBannerField($kind,$data) {
    echo '<div class="nb-page-banner">';
    NuliBlog_ShowcaseField('showcase[page_banners]['.$kind.']','标题背景图片地址',isset($data['page_banners'][$kind])?$data['page_banners'][$kind]:'','text','留空使用全局背景；支持 HTTP/HTTPS 或 / 开头的站内路径。当前页面的 Markdown banner 属性优先。');
    echo '</div>';
}
function NuliBlog_ShowcaseRowStart($source,$saved,$name='',$description='') {
    echo '<div class="nb-row" data-row data-row-source="'.$source.'"'.($saved?' data-row-saved':'').' data-row-name="'.NuliBlog_ShowcaseEscape($name).'" data-row-description="'.NuliBlog_ShowcaseEscape($description).'"><div class="nb-row-tools"><button type="button" class="nb-row-toggle" data-row-toggle aria-expanded="true"><span class="nb-row-chevron" aria-hidden="true">›</span><span><strong data-row-title>'.NuliBlog_ShowcaseEscape($name?:'条目').'</strong><small data-row-summary>'.NuliBlog_ShowcaseEscape($description).'</small></span></button><div class="nb-row-actions"><span class="nb-row-featured" data-row-featured hidden>★ 精选</span><button type="button" data-move="up" aria-label="上移条目">↑</button><button type="button" data-move="down" aria-label="下移条目">↓</button>'.($source==='manual'?'<button type="button" data-remove>移除</button>':'').'</div></div><div data-row-body><div class="nb-fields">';
}
function NuliBlog_ShowcaseArticlePhotoRow($item,$settings) {
    global $zbp;
    if (!is_array($settings)) $settings = array();
    $id=(int)$item['post_id'];$prefix='showcase[photo_articles]['.$id.']';
    NuliBlog_ShowcaseRowStart('article',true,$item['title'],'摄影文章 · '.$item['date']);
    echo '<div class="nb-photo-article-info"><strong>'.NuliBlog_ShowcaseEscape($item['title']).'</strong><p>摄影文章 · '.NuliBlog_ShowcaseEscape($item['date']).'</p><a href="'.NuliBlog_ShowcaseEscape($zbp->host.'zb_system/cmd.php?act=ArticleEdt&id='.$id).'">编辑原文 ↗</a><p>标题、照片和正文随原文章同步；下方设置仅控制作品集展示。</p></div>';
    foreach(array('featured'=>'精选作品','hidden'=>'在作品集中隐藏') as $key=>$label) echo '<label class="nb-check"><input type="hidden" name="'.$prefix.'['.$key.']" value="0"><input type="checkbox" name="'.$prefix.'['.$key.']" value="1"'.(!empty($settings[$key])?' checked':'').'>'.$label.'</label>';
    echo '<input type="hidden" data-gallery-order name="'.$prefix.'[order]" value="'.max(0,(int)$item['order']).'"></div></div></div>';
}
function NuliBlog_ShowcaseAdminRow($kind, $row, $index, $targets) {
    $prefix = 'showcase[' . ($kind === 'contacts' || $kind === 'timeline' ? 'about][' . $kind : $kind) . '][' . $index . ']';
    $get = function ($key) use ($row) { return isset($row[$key]) && is_scalar($row[$key]) ? (string)$row[$key] : ''; };
    NuliBlog_ShowcaseRowStart('manual',$index!=='__INDEX__');
    if ($kind==='gallery') echo '<input type="hidden" data-gallery-order name="'.$prefix.'[order]" value="'.(isset($row['order'])&&is_scalar($row['order'])?(int)$row['order']:0).'">';
    if($kind==='products'){NuliBlog_ProductAdminFields($row,$prefix);}
    elseif (isset(NuliBlog_ShowcaseExtraSchema()[$kind])) {
        $schema = NuliBlog_ShowcaseExtraSchema()[$kind];
        foreach ($schema['fields'] as $key => $field) {
            $name = $prefix . '[' . $key . ']';
            $required = !empty($field['required']) ? '（必填）' : '';
            if ($field[1] === 'checkbox') {
                echo '<label class="nb-check"><input type="hidden" name="'.NuliBlog_ShowcaseEscape($name).'" value="0"><input type="checkbox" name="'.NuliBlog_ShowcaseEscape($name).'" value="1"'.($get($key)==='1'?' checked':'').'>'.NuliBlog_ShowcaseEscape($field[0]).'</label>';
            } elseif ($field[1] === 'select' || $field[1] === 'rating') {
                $options = $field[1] === 'rating' ? array('0'=>'不评分','1'=>'1 分','2'=>'2 分','3'=>'3 分','4'=>'4 分','5'=>'5 分') : $field['options'];
                echo '<label class="nb-field"><span>'.NuliBlog_ShowcaseEscape($field[0]).'</span><select name="'.NuliBlog_ShowcaseEscape($name).'">';
                foreach ($options as $value => $label) echo '<option value="'.NuliBlog_ShowcaseEscape($value).'"'.($get($key)===(string)$value?' selected':'').'>'.NuliBlog_ShowcaseEscape($label).'</option>';
                echo '</select></label>';
            } else {
                NuliBlog_ShowcaseField($name,$field[0].$required,$get($key),$field[1]==='url'?'text':$field[1],$field[1]==='url'?'支持 HTTP/HTTPS 完整地址或 / 开头的站内路径；图片可使用缤纷云链接。':'');
            }
        }
    } elseif ($kind === 'links') {
        foreach (array('name'=>'网站名称','group'=>'分组','url'=>'网站地址','image'=>'头像地址','description'=>'一句话简介') as $key=>$label) NuliBlog_ShowcaseField($prefix.'['.$key.']',$label,$get($key),$key==='description'?'textarea':'text',($key==='url'||$key==='image')?'支持 https:// 完整地址或 / 开头的站内路径；头像可留空。':'');
    } elseif ($kind === 'projects') {
        echo '<label class="nb-field"><span>项目来源</span><select name="'.$prefix.'[owner]">';
        foreach (array('personal'=>'个人项目','third-party'=>'第三方项目') as $owner=>$label) echo '<option value="'.$owner.'"'.(($get('owner')?:'personal')===$owner?' selected':'').'>'.$label.'</option>';
        echo '</select><small>已有项目默认归为个人项目。</small></label>';
        echo '<input type="hidden" name="'.$prefix.'[download]" value="'.NuliBlog_ShowcaseEscape($get('download')).'">';

        foreach (array('name'=>'项目名称','group'=>'分类','description'=>'项目简介','image'=>'封面地址','demo'=>'演示地址','source'=>'源码地址','updated'=>'更新日期') as $key=>$label) NuliBlog_ShowcaseField($prefix.'['.$key.']',$label,$get($key),$key==='description'?'textarea':($key==='updated'?'date':'text'));
        echo '<label class="nb-field"><span>项目状态</span><select name="'.$prefix.'[status]">';
        foreach (array('active'=>'可使用','developing'=>'开发中','maintained'=>'持续维护','archived'=>'已归档') as $key=>$label) echo '<option value="'.$key.'"'.($get('status')===$key?' selected':'').'>'.$label.'</option>';
        echo '</select></label><label class="nb-field"><span>关联项目详情文章</span><select name="'.$prefix.'[page_id]"><option value="0">不关联</option>';
        foreach (array('article-project'=>'项目文章','page-project'=>'旧版独立页（兼容）') as $template=>$groupLabel) {
            $options = '';
            foreach ($targets as $target) if ($target->Template === $template) $options .= '<option value="'.(int)$target->ID.'"'.((int)$get('page_id')===(int)$target->ID?' selected':'').'>'.NuliBlog_ShowcaseEscape($target->Title).' (#'.(int)$target->ID.')</option>';
            if ($options !== '') echo '<optgroup label="'.$groupLabel.'">'.$options.'</optgroup>';
        }
        if ((int)$get('page_id') && (!isset($targets[(int)$get('page_id')]) || !in_array($targets[(int)$get('page_id')]->Template,array('article-project','page-project'),true))) echo '<option selected value="'.(int)$get('page_id').'">原关联内容 #'.(int)$get('page_id').' 已不可用，请重新选择</option>';
        echo '</select><small>先在“文章 → 新建文章”中选择“NuliBlog · 项目详情”模板并发布，再回来关联。一篇详情文章只能关联一个项目。</small></label><label class="nb-check"><input type="checkbox" name="'.$prefix.'[featured]" value="1"'.($get('featured')==='1'?' checked':'').'>精选项目（在汇总页优先展示）</label>';
    } elseif ($kind === 'contacts') {
        NuliBlog_ShowcaseField($prefix.'[name]','显示名称',$get('name'));
        NuliBlog_ShowcaseField($prefix.'[url]','链接地址',$get('url'),'text','支持 https:// 地址，也可填写 mailto:你的邮箱。');
    } else {
        NuliBlog_ShowcaseField($prefix.'[date]','时间',$get('date'),'text','可填年份或年月，例如 2026.11');
        NuliBlog_ShowcaseField($prefix.'[title]','标题',$get('title'));
        NuliBlog_ShowcaseField($prefix.'[text]','说明',$get('text'),'textarea');
    }
    echo '</div></div></div>';
}
$targets = NuliBlog_ShowcaseProjectTargets();
function NuliBlog_ShowcaseRepeater($kind, $rows, $limit, $targets, $label) {
    global $data;
    if($kind==='products'){global $zbp;$productIDs=array();foreach($rows as $productRow){$raw=$productRow['article_id']??0;if(is_scalar($raw)&&preg_match('/^[0-9]{1,10}$/D',(string)$raw))$productIDs[]=(int)$raw;}$GLOBALS['NuliBlog_product_admin_posts']=NuliBlog_ProductPosts($productIDs,false);echo '<input type="hidden" name="showcase[products_present]" value="1"><div data-products-api="'.NuliBlog_ShowcaseEscape($zbp->host.'zb_users/theme/NuliBlog/products-api.php').'" data-token="'.NuliBlog_ShowcaseEscape($zbp->GetCSRFToken('NuliBlog_products')).'"></div>';}
    echo '<div class="nb-repeater" data-repeater="'.$kind.'" data-limit="'.$limit.'"><div class="nb-repeater-toolbar"><button type="button" data-rows-expand>全部展开</button><button type="button" data-rows-collapse>全部折叠</button></div><div data-rows>';
    if($kind==='gallery') {
        foreach(NuliBlog_GalleryItems($data,true,false) as $item) {
            if($item['source']==='manual')NuliBlog_ShowcaseAdminRow($kind,$rows[$item['index']],$item['index'],$targets);
            else NuliBlog_ShowcaseArticlePhotoRow($item,isset($data['photo_articles'][$item['post_id']])?$data['photo_articles'][$item['post_id']]:array());
        }
    } else foreach ($rows as $index=>$row) NuliBlog_ShowcaseAdminRow($kind,$row,$index,$targets);
    echo '</div><template data-row-template>'; NuliBlog_ShowcaseAdminRow($kind,array(),'__INDEX__',$targets);
    echo '</template><button type="button" class="nb-add" data-add>＋ 添加'.$label.'</button><span class="nb-row-count" data-row-count></span></div>';
}

?>
<div id="divMain">
 <div class="divHeader"><?php echo $blogtitle; ?></div>
 <div class="SubMenu"><?php NuliBlog_SubMenu('showcase'); ?></div>
 <div id="divMain2" class="nb-admin">
  <div class="nb-intro"><div><h2>页面内容</h2><p>维护友链、作品、日常与个人资料，长文内容继续用原编辑器编写。</p></div><a href="<?php echo NuliBlog_ShowcaseEscape($zbp->host); ?>zb_system/cmd.php?act=PageEdt">新建独立页面 ↗</a></div>
  <details class="nb-inline-help"><summary>页面模板使用说明</summary><p>新建独立页面 → 在模板下拉框选择对应的 <b>NuliBlog</b> 模板 → 发布后加入导航。这里保存的是展示卡片资料，不会自动创建或发布页面。各模板的完整说明见主题目录 README.md。</p></details>
  <?php if ($error !== '') { ?><div class="nb-notice error" role="alert"><?php echo NuliBlog_ShowcaseEscape($error); ?></div><?php } elseif (isset($_GET['saved'])) { ?><div class="nb-notice" role="status">页面内容已保存。</div><?php } ?>
  <form method="post" action="showcase.php" id="nb-showcase-form">
   <input type="hidden" name="csrfToken" value="<?php echo NuliBlog_ShowcaseEscape($zbp->GetCSRFToken('NuliBlog_showcase')); ?>">
   <input type="hidden" name="showcase[about][present]" value="1">
   <input type="hidden" name="nb_active_tab" value="<?php echo NuliBlog_ShowcaseEscape($activeTab); ?>">
   <nav class="nb-tabs" aria-label="页面内容分区">
   <?php $adminTabs = array('links'=>'友情链接','projects'=>'项目分享','topic'=>'专题导航','about'=>'关于我'); foreach (NuliBlog_ShowcaseExtraSchema() as $kind=>$schema) if ($kind!=='moments') $adminTabs[$kind]=NuliBlog_ShowcaseKinds()[$kind]['name']; foreach($bannerOnlyKinds as $kind=>$info)$adminTabs[$kind]=$info['name']; $adminTabs['series']='系列文章'; $adminTabs['navigation']='导航收纳'; $adminTabs['appearance']='展示设置'; $adminTabs['template-guide']='模板清单'; foreach ($adminTabs as $kind=>$label) { ?>
   <a href="#nb-<?php echo $kind; ?>"><span class="nb-tab-icon" aria-hidden="true"><?php echo NuliBlog_ShowcaseIcon($kind==='template-guide'?'reading':$kind); ?></span><span><?php echo $label; ?></span></a>
   <?php } ?>
   </nav>
   <section class="nb-section" data-tab-panel id="nb-links"><h2>友情链接</h2><p>同组站点集中展示，支持分类筛选和搜索。按列表顺序显示；头像可留空，加载失败时显示名称首字。</p><?php NuliBlog_ShowcasePageBannerField('links',$data); NuliBlog_ShowcaseRepeater('links',$data['links'],200,$targets,'友链'); ?></section>
   <section class="nb-section" data-tab-panel id="nb-projects"><h2>项目分享</h2><p>将重点作品设为精选，其他项目按列表顺序显示。详情通过“文章”发布后，在项目条目中关联；封面、演示、源码和下载地址均可留空。 <a href="<?php echo NuliBlog_ShowcaseEscape($zbp->host); ?>zb_system/cmd.php?act=ArticleEdt">前往新建文章 ↗</a></p><?php NuliBlog_ShowcasePageBannerField('projects',$data); NuliBlog_ShowcaseRepeater('projects',$data['projects'],100,$targets,'项目'); ?></section>
   <section class="nb-section" data-tab-panel id="nb-about"><h2>关于我</h2><p>个人名片、联系方式与成长经历。更长的自我介绍请写在“关于我”独立页面正文中。</p><?php NuliBlog_ShowcasePageBannerField('about',$data); ?><div class="nb-fields">
   <?php foreach (array('name'=>'显示名称','tagline'=>'一句话介绍','avatar'=>'头像地址','interests'=>'兴趣标签','bio'=>'简短自述') as $key=>$label) NuliBlog_ShowcaseField('showcase[about]['.$key.']',$label,$data['about'][$key],$key==='bio'?'textarea':'text',$key==='interests'?'多个标签用逗号分隔。':($key==='avatar'?'留空使用主题 Logo；支持完整网址或 / 开头的站内路径。':'')); ?>
   </div><h3>联系方式</h3><?php NuliBlog_ShowcaseRepeater('contacts',$data['about']['contacts'],10,$targets,'联系方式'); ?><h3>时间线</h3><p>按列表顺序展示，可用上下箭头调整顺序。</p><?php NuliBlog_ShowcaseRepeater('timeline',$data['about']['timeline'],30,$targets,'经历'); ?></section>
   <?php foreach (NuliBlog_ShowcaseExtraSchema() as $kind=>$schema) { if (in_array($kind,array('moments','now'),true)) continue; ?>
   <section class="nb-section nb-extra-section" data-tab-panel id="nb-<?php echo $kind; ?>"><h2><?php echo NuliBlog_ShowcaseKinds()[$kind]['name']; ?><small class="nb-section-count"><?php echo count($data[$kind])+($kind==='gallery'?count(NuliBlog_GalleryArticleIndex()):0); ?> 条资料</small></h2><p><?php echo $kind==='gallery'?'摄影文章会自动列入，与手动照片统一排序和设置精选。摄影文章可编辑原文或在作品集中隐藏；手动照片可直接编辑、移除。':NuliBlog_ShowcaseKinds()[$kind]['description'].' 按列表顺序展示，使用上下箭头调整；日期不会自动改变条目顺序。'; ?></p><?php NuliBlog_ShowcasePageBannerField($kind,$data); NuliBlog_ShowcaseRepeater($kind,$data[$kind],$schema['limit'],$targets,$schema['label']); ?></section>
   <?php } ?>
   <?php foreach($bannerOnlyKinds as $kind=>$info) { ?>
   <section class="nb-section" data-tab-panel id="nb-<?php echo $kind; ?>"><h2><?php echo NuliBlog_ShowcaseEscape($info['name']); ?></h2><p><?php echo $kind==='moments'?'说说内容在“文章”中选择说说模板发布；这里仅设置汇总页标题背景。':($kind==='photography'?'摄影内容与排序在“相册”Tab 管理；这里单独设置摄影作品集的标题背景。':'页面自动读取网站内容，这里仅设置标题背景。'); ?></p><?php NuliBlog_ShowcasePageBannerField($kind,$data); ?></section>
   <?php } ?>
   <?php NuliBlog_TasksAdminPanel($data); ?>
   <?php NuliBlog_TopicsAdminPanel($data); ?>
   <?php NuliBlog_SeriesAdminPanel($data); ?>
   <?php NuliBlog_NavPriorityPanel($data); ?>
   <section class="nb-section" data-tab-panel id="nb-appearance"><h2>展示设置</h2><p>标题背景由左侧透明渐变到右侧完整显示，文字不受透明度影响。独立页面可在 Markdown 顶部使用 banner 属性覆盖默认背景。</p><div class="nb-fields">
   <?php NuliBlog_ShowcaseField('showcase[appearance][banner]','默认标题背景图片',$data['appearance']['banner'],'text','留空保留原样式；支持 HTTP/HTTPS 或 / 开头的站内路径。'); ?>
   <label class="nb-field"><span>文章翻篇范围</span><select name="showcase[appearance][navigation]"><option value="typed"<?php echo $data['appearance']['navigation']==='typed'?' selected':''; ?>>按类型：说说、摄影、项目分别浏览</option><option value="mixed"<?php echo $data['appearance']['navigation']==='mixed'?' selected':''; ?>>混合浏览全部文章</option></select><small>按发布时间排序，同一时间按文章编号排序；到达首尾时停止，不循环。</small></label></div></section>
   <section class="nb-section" data-tab-panel id="nb-template-guide"><h2>全部页面模板</h2><p>归档、分类和标签自动读取公开网站内容，无需在这里逐条录入。留言板沿用独立页面的评论功能，请在编辑器中允许评论；新建页面后还需手动添加导航链接。说说与摄影作品在“文章 → 新建文章”中选择对应模板发布，独立汇总页自动读取，无需在这里录入。</p><div class="nb-template-grid">
   <?php foreach (NuliBlog_ShowcaseKinds() as $kind=>$info) { if ($kind === 'project') continue; ?><div><strong><?php echo $info['name']; ?></strong><code>page-<?php echo $kind; ?></code><p><?php echo $info['description']; ?></p></div><?php } ?>
   <div><strong>系列汇总页面</strong><code>page-series</code><p>通过独立页面发布系列介绍；与文章形式的系列共用最多三级的树状目录及书籍封面设置。</p></div>
   <div><strong>系列文章汇总</strong><code>article-series</code><p>作为文章发布系列介绍；在系列文章 Tab 中编排三级树状目录、顺序及书籍封面。</p></div>
   <div><strong>项目详情文章</strong><code>article-project</code><p>通过“文章”发布项目介绍，自动进入首页、分类及标签等文章列表；在项目卡片中关联已发布的详情文章。</p></div>
   <div><strong>说说文章</strong><code>article-moment</code><p>在文章编辑器选择此模板发布，“说说动态”独立页面自动汇总。</p></div><div><strong>摄影作品</strong><code>article-photo</code><p>在文章编辑器发布图片为主的作品，“摄影作品集”独立页面自动汇总。</p></div>
   </div></section>
   <input type="hidden" name="showcase_complete" value="1">
   <div class="nb-save"<?php if ($error !== '') echo ' data-save-retry'; ?>><button class="button" type="submit">保存页面内容</button><span>有未保存的修改</span><span role="status" data-admin-status></span></div>
  </form>
 </div>
</div>
<?php require $blogpath . 'zb_system/admin/admin_footer.php'; RunTime(); ?>

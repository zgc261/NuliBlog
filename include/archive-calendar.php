<?php
/** Published dates are based on Z-Blog's saved publication time. */
function NuliBlog_ArchiveCalendar() {
    global $zbp;
    $posts = $zbp->GetArticleList('*', array(array('=', 'log_Status', 0), array('<=', 'log_PostTime', time())), array('log_PostTime'=>'DESC'), null, null, false);
    $pages = $zbp->GetPageList('*', array(array('=', 'log_Status', 0), array('<=', 'log_PostTime', time())), array('log_PostTime'=>'DESC'));
    $items = array();
    foreach (array($posts, $pages) as $group) {
        foreach ($group as $post) {
            $url = NuliBlog_ShowcaseUrl($post->Url);
            if ($url === '') continue;
            $items[] = array(
                'date'=>$post->Time('Y-m-d'),
                'type'=>(int)$post->Type === 1 ? 'page' : 'article',
                'title'=>$post->Title,
                'url'=>$url
            );
        }
    }
    $json = json_encode($items, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE);
    return '<section class="nb-publish-calendar" aria-label="年度发布日历" data-current-year="'.date('Y').'">'.
        '<div class="nb-calendar-heading"><h2>年度发布日历</h2><div class="nb-calendar-filters"><label>年份 <select data-calendar-year aria-label="选择年份"></select></label><label>内容 <select data-calendar-type aria-label="筛选发布类型"><option value="all">全部</option><option value="article">文章</option><option value="page">页面</option></select></label></div></div>'.
        '<p class="nb-calendar-summary" aria-live="polite"></p>'.
        '<div class="nb-calendar-scroll" tabindex="0" aria-label="年度发布日历，可横向滚动"><div class="nb-calendar-chart"></div></div>'.
        '<div class="nb-calendar-legend"><span>发布数量</span><i data-level="0"></i><span>0</span><i data-level="1"></i><span>1</span><i data-level="2"></i><span>2</span><i data-level="3"></i><span>3+</span></div>'.
        '<div class="nb-calendar-details" aria-live="polite" hidden></div>'.
        '<script type="application/json" class="nb-calendar-data">'.($json === false ? '[]' : $json).'</script></section>';
}

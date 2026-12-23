<?php
if (PHP_SAPI!=='cli') exit;
$argv[1]='';ob_start();require __DIR__.'/series-test.php';ob_end_clean();
$zbp->rows[]=seriesTestRow(3000,'Old','page-now',0,1);
$zbp->rows[]=seriesTestRow(3001,'New','page-now',0,1);
$pages=NuliBlog_TaskPages();
$data=NuliBlog_ShowcaseDefaults();
$data['now']=array(array('title'=>'Legacy note','status'=>'planned','date'=>'','text'=>'Next','url'=>'/old','group'=>''));
$zbp->config->NuliBlog_showcase=json_encode($data);
seriesCheck(strpos(NuliBlog_TaskRender($pages[0],'timeline'),'Legacy note')!==false,'legacy notes render on oldest task page');
seriesCheck(strpos(NuliBlog_TaskRender($pages[1],'timeline'),'Legacy note')===false,'new pages remain independent');
$data['tasks']=NuliBlog_TasksNormalize(array(array('page_id'=>3001,'items'=>array(
    array('date'=>'2026-11-01','title'=>'Earlier','post_id'=>'','text'=>"- A\n- B"),
    array('date'=>'2026-11-18','title'=>'Latest','kind'=>'decision','post_id'=>1001,'image'=>'/example.png'),
    array('title'=>'Undated','url'=>'/outcome'),
    array('title'=>'','post_id'=>'')
))));
NuliBlog_TasksValidate($data['tasks'],array());
$zbp->config->NuliBlog_showcase=json_encode($data);
$html=NuliBlog_TaskRender($pages[1],'timeline');
seriesCheck(strpos($html,'Latest')<strpos($html,'Earlier')&&strpos($html,'Earlier')<strpos($html,'Undated'),'dated records sort latest first and undated last');
seriesCheck(strpos($html,'href="/article-1001.html"')!==false&&strpos($html,'<ul><li>A</li><li>B</li></ul>')!==false,'linked outcome and multiline notes render');
seriesCheck(count($data['tasks'][3001]['items'])===3,'blank optional association and empty record accepted');

seriesCheck(substr_count($html,'class="task-image"')===1 && strpos($html,'href="/example.png" data-gallery-open')!==false,'only the record with an image gets a viewer link');
try {
    NuliBlog_TasksNormalize(array(array('page_id'=>3001,'items'=>array(array('title'=>'Bad URL','image'=>'javascript:alert(1)')))));
    throw new RuntimeException('Invalid image URL accepted');
} catch (InvalidArgumentException $error) {
    echo "PASS unsafe image URL rejected\n";
}

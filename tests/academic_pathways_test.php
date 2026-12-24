<?php
require __DIR__ . '/academic_selection_delete_test.php';

function pathway_render($pdo, $selectionInput, $language = 'en')
{
    $_SESSION['welcome_lang'] = $language;
    $app = frm_v2_academic_context($pdo, 'AP1', 'K2641000');
    $state = frm_v2_academic_flow_state($pdo, 'AP1', 'K2641000', $app);
    $_SESSION['academic_flow']['AP1']['K2641000'] = frm_v2_academic_flow_selection($pdo, 'AP1', $app, $state, $selectionInput);
    $_SERVER['REQUEST_METHOD'] = 'GET'; $_GET = ['step' => 'details'];
    frm_v2_education_flow_handler([], 'education');
    extract($GLOBALS['academic_rendered']['data']);
    ob_start(); include FRM_V2_VIEWS_PATH . '/education/details.php'; $html = ob_get_clean();
    $dom = new DOMDocument(); $previous = libxml_use_internal_errors(true); $dom->loadHTML($html); libxml_clear_errors(); libxml_use_internal_errors($previous);
    return [$html, new DOMXPath($dom)];
}

$pathwayTests = [];
$pathwayTests['ISMPB school and STPM forms use compulsory sciences and numeric subject scores'] = function () {
    $pdo = fixture('1', true);
    foreach (['SUB232','SUB236','SUB247','SUB237','SUB242','SUB234'] as $code) {
        $pdo->exec("INSERT INTO kuinselect.iform_subjek VALUES ('$code','STPM',1,'Science subject','Science subject')");
    }
    [$html, $xpath] = pathway_render($pdo, ['exams' => ['SPM','STPM']]);
    expect($xpath->query('//div[contains(@class,"subject-compulsory")]')->length === 12, 'Medical compulsory subjects not shown.');
    expect($xpath->query('//input[contains(@name,"[gred]") and @inputmode="decimal"]')->length >= 6, 'Medical STPM subject score inputs missing.');
    expect($xpath->query('//select[contains(@name,"[ipt_loc]")]')->length === 2, 'Medical institution country selectors missing.');
    expect($xpath->query('//input[contains(@name,"[program]") and not(@type="hidden")]')->length === 0, 'School certificate incorrectly requires programme name.');
};
$pathwayTests['medical matriculation exposes subject results and allows saving certificate before grades'] = function () {
    $pdo = fixture('1', true);
    $pdo->exec("INSERT INTO kuinselect.iform_subjek VALUES ('MATBIO','MATRIK',1,'Biologi','Biology'),('MATCHEM','MATRIK',1,'Kimia','Chemistry')");
    [$html, $xpath] = pathway_render($pdo, ['higher' => [['level' => 'MATRIK']]]);
    expect(str_contains($html, 'Subject Details') && !str_contains($html, 'Semester Result Details'), 'Medical matriculation uses wrong results section.');
    expect($xpath->query('//input[contains(@name,"[program]") and not(@type="hidden")]')->length === 0, 'Medical matriculation requires a programme name.');
    expect($xpath->query('//div[contains(@class,"subject-compulsory")]')->length === 2, 'Medical matriculation subjects not highlighted.');
    $input = ['category' => 'sek_higher', 'level' => 'MATRIK', 'year' => '2021', 'schoolname' => 'College', 'ipt_loc' => 'X01', 'cgpa' => '3.6'];
    $code = frm_v2_academic_save('AP1', 'K2641000', $input, 'qualification');
    $app = frm_v2_academic_context($pdo, 'AP1', 'K2641000');
    $item = ['level' => 'MATRIK', 'code' => $code, 'draft' => null];
    expect(frm_v2_academic_flow_status($pdo, 'AP1', $app, $item) === 'incomplete', 'Missing required matriculation subjects marked complete.');
    frm_v2_academic_subject_action('AP1','K2641000',$code,'add',['subjek'=>'MATBIO','gred'=>'3.5']);
    frm_v2_academic_subject_action('AP1','K2641000',$code,'add',['subjek'=>'MATCHEM','gred'=>'3.8']);
    expect(frm_v2_academic_flow_status($pdo, 'AP1', $app, $item) === 'complete', 'Medical matriculation results did not save.');
};
$pathwayTests['international certificate preserves country percentage and bilingual qualification controls'] = function () {
    $pdo = fixture('2');
    [$html, $xpath] = pathway_render($pdo, ['higher' => [['level' => 'INTCERT']]]);
    expect(str_contains($html, 'Percentage (%)'), 'Percentage score label missing.');
    expect($xpath->query('//select[contains(@name,"[ipt_loc]")]')->length === 1, 'International country selector missing.');
    expect($xpath->query('//input[contains(@name,"[program]") and not(@type="hidden")]')->length === 1, 'International programme field missing.');
    expect(!str_contains($html, 'Semester Result Details'), 'International school certificate incorrectly shows semester-only results.');
    $_GET = []; frm_v2_education_flow_handler([], 'education'); extract($GLOBALS['academic_rendered']['data']);
    ob_start(); include FRM_V2_VIEWS_PATH . '/education/selection.php'; $selectionHtml = ob_get_clean();
    expect(str_contains($selectionHtml, 'International / Higher Education Qualifications'), 'International selection label incorrect.');
    expect(substr_count($selectionHtml, 'data-exam-selection="" disabled') === 3, 'International school examination availability changed.');
    $input = ['category'=>'INT','level'=>'INTCERT','year'=>'2021','schoolname'=>'Foreign school','program'=>'Certificate','ipt_loc'=>'X01','cgpa'=>'85.5'];
    frm_v2_academic_save('AP1','K2641000',$input,'qualification');
    expect(frm_v2_academic_records($pdo,'AP1')[0]['ipt_loc'] === 'X01', 'Foreign country was forced to Malaysia.');
};
$pathwayTests['international higher education retains semester and qualification fields'] = function () {
    $pdo = fixture('2');
    [$html, $xpath] = pathway_render($pdo, ['higher' => [['level' => 'DIP']]], 'bm');
    expect(str_contains($html, 'Butiran Keputusan Semester'), 'International diploma semester section missing.');
    expect($xpath->query('//select[contains(@name,"[ipt_loc]")]')->length === 1, 'Diploma country selector missing.');
    expect($xpath->query('//input[contains(@name,"[program]") and not(@type="hidden")]')->length === 1, 'Diploma programme field missing.');
};
$pathwayTests['international ISMPB uses own equivalent certificate subjects and grade references'] = function () {
    $pdo = fixture('2', true);
    $pdo->exec("INSERT INTO kuinselect.iform_subjek VALUES ('OLSCI','OLEVEL',1,'Sains O-Level','O-Level Science'),('ALSCI','ALEVEL',1,'Sains A-Level','A-Level Science')");
    $pdo->exec("INSERT INTO kuinselect.iform_gred VALUES ('OLEVEL',1,'','A','11',''),('ALEVEL',1,'','A','12','')");
    [$html, $xpath] = pathway_render($pdo, ['higher' => [['level' => 'OLEVEL'],['level'=>'ALEVEL']]]);
    expect(str_contains($html, 'O-Level Science') && str_contains($html, 'A-Level Science'), 'Equivalent-specific subjects not shown.');
    expect($xpath->query('//input[contains(@name,"[program]") and not(@type="hidden")]')->length === 0, 'Equivalent school certificate requires programme field.');
    foreach ([['OLEVEL','sek_lower','L','OLSCI','11'],['ALEVEL','sek_higher','LP','ALSCI','12']] as $row) {
        $code = frm_v2_academic_save('AP1','K2641000',['category'=>$row[1],'level'=>$row[0],'year'=>'2021','schoolname'=>'Foreign school','ipt_loc'=>'X01','grade'=>$row[2]],'qualification');
        frm_v2_academic_subject_action('AP1','K2641000',$code,'add',['subjek'=>$row[3],'gred'=>$row[4]]);
    }
    frm_v2_academic_check_next($pdo,'AP1',frm_v2_academic_context($pdo,'AP1','K2641000'));
};
$pathwayTests['medical equivalent fallback and pre-existing semester records stay accessible'] = function () {
    $pdo = fixture('1', true);
    expect(frm_v2_academic_subject_options($pdo,'OLEVEL',true) !== [], 'Existing equivalent fallback lost.');
    $input = diploma(); $input['category']='sek_higher'; $input['level']='MATRIK'; $input['stream']='SCI';
    frm_v2_academic_save('AP1','K2641000',$input);
    unset($_SESSION['academic_flow']);
    [$html, $xpath] = pathway_render($pdo,['higher'=>[['level'=>'MATRIK']]]);
    expect(str_contains($html, 'Semester results'), 'Previously saved semester rows were hidden.');
    expect($xpath->query('//input[contains(@name,"[gpa]")]')->length >= 2, 'Existing semester fields lost.');
};

foreach ($pathwayTests as $name => $test) { $test(); echo 'PASS: ' . $name . PHP_EOL; }
echo count($pathwayTests) . ' medical/international pathway regression groups passed.' . PHP_EOL;

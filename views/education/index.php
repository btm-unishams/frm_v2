<?php
if (!defined('FRM_V2')) { http_response_code(403); exit('Forbidden'); }
$routeName = 'education';
$english = frm_v2_language() === 'en';
$text = function ($bm, $en) use ($english) { return $english ? $en : $bm; };
$value = function ($row, $key) { return isset($row[$key]) && is_scalar($row[$key]) ? (string) $row[$key] : ''; };
$options = function ($rows, $key, $label, $selected) use ($value) {
    foreach ($rows as $row) {
        $code = $value($row, $key);
        echo '<option value="' . frm_v2_e($code) . '"' . ($code === (string) $selected ? ' selected' : '') . '>' . frm_v2_e($value($row, $label)) . '</option>';
    }
};
?>
<!DOCTYPE html>
<html lang="<?php echo $english ? 'en' : 'ms'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo frm_v2_e(frm_v2_t('Education')); ?></title>
    <link rel="stylesheet" href="assets/theme.css?v=<?php echo filemtime(FRM_V2_BASE_PATH . '/assets/theme.css'); ?>">
    <link rel="stylesheet" href="assets/application-form.css?v=<?php echo filemtime(FRM_V2_BASE_PATH . '/assets/application-form.css'); ?>">
    <link rel="stylesheet" href="assets/education.css?v=<?php echo filemtime(FRM_V2_BASE_PATH . '/assets/education.css'); ?>">
</head>
<body>
<?php require FRM_V2_VIEWS_PATH . '/layouts/header.php'; ?>
<main class="application-page">
    <div class="application-heading">
        <div><h1><?php echo frm_v2_e(frm_v2_t('Education')); ?></h1><p><?php echo $text('Lengkapkan kelayakan dan keputusan akademik anda.', 'Enter your academic qualifications and examination results.'); ?></p></div>
        <a href="index.php?route=dashboard"><?php echo frm_v2_e(frm_v2_t('Dashboard')); ?></a>
    </div>
    <?php if ($error !== '') { ?><div class="application-alert error" role="alert"><?php echo frm_v2_e($error); ?></div><?php } ?>
    <?php if (isset($_GET['saved'])) { ?><div class="application-alert" role="status"><?php echo $text('Maklumat akademik telah disimpan.', 'Academic information saved.'); ?></div><?php } ?>
    <?php if (isset($_GET['deleted'])) { ?><div class="application-alert" role="status"><?php echo $text('Kelayakan telah dipadam.', 'Qualification deleted.'); ?></div><?php } ?>
    <?php if ($application && !empty($categories)) { ?>
        <div class="academic-context"><strong><?php echo frm_v2_e($application['nama_intake']); ?></strong><span><?php echo frm_v2_e($application['sirimohon']); ?></span></div>
        <?php if (!$editable) { ?><div class="application-alert"><?php echo $text('Maklumat dipaparkan untuk rujukan. Permohonan ini tidak dibuka untuk kemas kini.', 'Information is shown for reference. This application is not open for editing.'); ?></div><?php } ?>
        <nav class="academic-tabs" aria-label="<?php echo $text('Kategori kelayakan', 'Qualification categories'); ?>">
        <?php foreach ($categories as $key => $label) { ?>
            <a href="index.php?route=education&amp;cert=<?php echo frm_v2_e($key); ?>"<?php echo $category === $key ? ' class="current" aria-current="page"' : ''; ?>><?php echo frm_v2_e($label); ?></a>
        <?php } ?>
        </nav>
        <?php if ($records) { ?>
        <details class="academic-records" open>
            <summary><?php echo $text('Kelayakan yang telah disimpan', 'Saved qualifications'); ?> (<?php echo count($records); ?>)</summary>
            <?php foreach ($records as $record) {
                $levelMeta = isset($levels[$record['level']]) ? $levels[$record['level']] : array();
                $label = isset($levelMeta[$english ? 'tahapBI' : 'tahapBM']) ? $levelMeta[$english ? 'tahapBI' : 'tahapBM'] : $record['level'];
            ?>
            <div class="academic-record">
                <div><strong><?php echo frm_v2_e($label); ?></strong> <span><?php echo frm_v2_e($record['year']); ?></span><p><?php echo frm_v2_e($record['schoolname']); ?><?php if (!empty($record['program'])) { echo ' · ' . frm_v2_e($record['program']); } ?></p></div>
                <div class="academic-record-actions">
                    <a href="index.php?route=education&amp;edit=<?php echo frm_v2_e(rawurlencode($record['kod_edu'])); ?>"><?php echo $editable ? $text('Kemaskini', 'Edit') : $text('Lihat', 'View'); ?></a>
                    <?php if ($editable) { ?>
                    <form method="post" action="index.php?route=education&amp;cert=<?php echo frm_v2_e($category); ?>" onsubmit="return confirm(<?php echo frm_v2_e(json_encode($text('Padam kelayakan ini bersama keputusan mata pelajaran dan semester?', 'Delete this qualification and its subject and semester results?'))); ?>)">
                        <?php echo frm_v2_csrf_field(); ?>
                        <input type="hidden" name="siri_mohon" value="<?php echo frm_v2_e($application['sirimohon']); ?>">
                        <input type="hidden" name="kod_edu" value="<?php echo frm_v2_e($record['kod_edu']); ?>">
                        <button class="academic-delete" type="submit" name="deleteQualification" value="1"><?php echo $text('Padam', 'Delete'); ?></button>
                    </form>
                    <?php } ?>
                </div>
            </div>
            <?php } ?>
        </details>
        <?php } ?>
        <form method="get" action="index.php" class="academic-selector">
            <input type="hidden" name="route" value="education">
            <input type="hidden" name="cert" value="<?php echo frm_v2_e($category); ?>">
            <?php if ($editor && $editor['kod_edu'] !== '') { ?><input type="hidden" name="edit" value="<?php echo frm_v2_e($editor['kod_edu']); ?>"><?php } ?>
            <div><label for="academic-level"><?php echo $text('Kelayakan', 'Qualification'); ?></label><select name="level" id="academic-level" required>
            <?php $options(array_values($allowed_levels), 'kod_app', $english ? 'tahapBI' : 'tahapBM', $editor ? $editor['level'] : ''); ?>
            </select></div>
            <div><label for="academic-year"><?php echo $text('Tahun peperiksaan / tamat', 'Examination / completion year'); ?></label><input type="number" id="academic-year" name="year" min="1900" max="<?php echo date('Y'); ?>" value="<?php echo frm_v2_e($editor ? $editor['year'] : date('Y')); ?>" required></div>
            <button type="submit"><?php echo $text('Papar borang', 'Load form'); ?></button>
        </form>
        <?php if (!in_array($category, array('SPM', 'STPM', 'STAM'), true) && $editable) { ?><p><a href="index.php?route=education&amp;cert=<?php echo frm_v2_e($category); ?>&amp;add=1"><?php echo $text('+ Tambah kelayakan baharu', '+ Add another qualification'); ?></a></p><?php } ?>
        <?php if ($editor) {
            $advanced = in_array($meta['klasifikasi'], array('ipt', 'int'), true) || in_array($meta['klasifikasi_medic'], array('dip', 'deg'), true);
            $scoreType = isset($meta['jenis_skor']) ? $meta['jenis_skor'] : '';
            $numericSubject = $application['medical'] && in_array($scoreType, array('C', 'P'), true);
            $subjectRows = $editor['subjects'];
            $requiredSubjects = array();
            if ($editor['level'] === 'SPM') { $requiredSubjects = $application['medical'] ? array('SUB194', 'SUB195', 'SUB193', 'SUB54', 'SUB50', 'SUB83') : array('SUB194', 'SUB195', 'SUB193', 'SUB175'); }
            if ($editor['level'] === 'STAM') { $requiredSubjects = array_column($subjects, 'kodsubjek'); }
            if ($application['medical'] && $editor['level'] === 'STPM') { $requiredSubjects = array_intersect(array('SUB232', 'SUB236', 'SUB247', 'SUB237', 'SUB242', 'SUB234'), array_column($subjects, 'kodsubjek')); }
            foreach ($requiredSubjects as $subject) { if (!in_array($subject, array_column($subjectRows, 'subjek'), true)) { $subjectRows[] = array('subjek' => $subject, 'gred' => ''); } }
            if (!$subjectRows && $subjects) { $subjectRows[] = array('subjek' => '', 'gred' => ''); }
            $subjectRow = function ($row, $index) use ($options, $value, $subjects, $grades, $english, $numericSubject, $text) { ?>
                <div class="academic-result-row">
                    <select name="subjects[<?php echo $index; ?>][subjek]" aria-label="<?php echo $text('Mata pelajaran', 'Subject'); ?>"><option value=""><?php echo $text('Pilih mata pelajaran', 'Select subject'); ?></option><?php $options($subjects, 'kodsubjek', $english ? 'subjek_bi' : 'subjek_bm', $value($row, 'subjek')); ?></select>
                    <?php if ($numericSubject) { ?><input name="subjects[<?php echo $index; ?>][gred]" aria-label="<?php echo $text('Skor mata pelajaran', 'Subject score'); ?>" inputmode="decimal" value="<?php echo frm_v2_e($value($row, 'gred')); ?>"><?php } else { ?>
                    <select name="subjects[<?php echo $index; ?>][gred]" aria-label="<?php echo $text('Gred', 'Grade'); ?>"><option value=""><?php echo $text('Pilih gred', 'Select grade'); ?></option><?php $options($grades, 'nilaigred', 'gred', $value($row, 'gred')); ?></select><?php } ?>
                    <button class="academic-remove" type="button" onclick="this.parentElement.remove()"><?php echo $text('Buang', 'Remove'); ?></button>
                </div>
            <?php };
            $semesterRow = function ($row, $index) use ($value, $text) { ?>
                <div class="academic-result-row"><input name="semesters[<?php echo $index; ?>][sem]" aria-label="Semester" placeholder="Semester" value="<?php echo frm_v2_e($value($row, 'sem')); ?>"><input type="number" min="0" max="4" step="0.0001" name="semesters[<?php echo $index; ?>][gpa]" aria-label="<?php echo $text('PNG semester', 'Semester GPA'); ?>" placeholder="PNG / GPA" value="<?php echo frm_v2_e($value($row, 'gpa')); ?>"><button class="academic-remove" type="button" onclick="this.parentElement.remove()"><?php echo $text('Buang', 'Remove'); ?></button></div>
            <?php }; ?>
            <form method="post" action="index.php?route=education&amp;cert=<?php echo frm_v2_e($category); ?>">
                <?php echo frm_v2_csrf_field(); ?>
                <?php foreach (array('kod_edu', 'level', 'year') as $key) { ?><input type="hidden" name="<?php echo $key; ?>" value="<?php echo frm_v2_e($editor[$key]); ?>"><?php } ?>
                <input type="hidden" name="category" value="<?php echo frm_v2_e($category); ?>">
                <input type="hidden" name="siri_mohon" value="<?php echo frm_v2_e($application['sirimohon']); ?>">
                <fieldset class="academic-editor"<?php echo !$editable ? ' disabled' : ''; ?>>
                    <legend><?php echo frm_v2_e($meta[$english ? 'tahapBI' : 'tahapBM']) . ' · ' . frm_v2_e($editor['year']); ?></legend>
                    <?php if ($editor['level'] === 'SPM') { ?><p class="application-help"><?php echo $text('Pilihan gred mengikut tahun peperiksaan. Tukar tahun di atas dan tekan Papar borang sebelum mengisi keputusan.', 'Grades depend on the examination year. Change the year above and load the form before entering results.'); ?></p><?php } ?>
                    <div class="academic-fields">
                        <div><label for="schoolname"><?php echo $text('Nama sekolah / institusi', 'School / institution name'); ?> *</label><input id="schoolname" name="schoolname" maxlength="255" value="<?php echo frm_v2_e($editor['schoolname']); ?>" required></div>
                        <?php if ($advanced) { ?><div><label for="academic-program"><?php echo $text('Nama program pengajian', 'Programme name'); ?> *</label><input id="academic-program" name="program" maxlength="255" value="<?php echo frm_v2_e($editor['program']); ?>" required></div><?php } ?>
                        <div><label for="academic-country"><?php echo $text('Negara institusi', 'Institution country'); ?> *</label><?php if (!$application['medical'] && $category !== 'INT') { ?><input id="academic-country" value="Malaysia" readonly><input type="hidden" name="ipt_loc" value="M01"><?php } else { ?><select id="academic-country" name="ipt_loc" required><?php $options($countries, 'negara_id', 'negara_nama', $editor['ipt_loc']); ?></select><?php } ?></div>
                        <div><label for="academic-overall"><?php echo $text('Keputusan keseluruhan', 'Overall result'); ?></label><select id="academic-overall" name="grade"><option value=""><?php echo $text('Pilih keputusan', 'Select result'); ?></option><?php foreach ($overall_grades as $code => $label) { ?><option value="<?php echo frm_v2_e($code); ?>"<?php echo (string) $code === (string) $editor['grade'] ? ' selected' : ''; ?>><?php echo frm_v2_e($label); ?></option><?php } ?></select></div>
                        <?php if ($advanced || $editor['level'] === 'STPM' || ($application['medical'] && in_array($scoreType, array('C', 'P'), true))) { ?><div><label for="academic-cgpa"><?php echo $scoreType === 'P' ? $text('Peratus (%)', 'Percentage (%)') : $text('PNGK / skor', 'CGPA / score'); ?></label><input id="academic-cgpa" name="cgpa" inputmode="decimal" value="<?php echo frm_v2_e($editor['cgpa']); ?>"></div><?php } ?>
                        <?php if ($advanced) { ?><div><label for="academic-stream"><?php echo $text('Bidang pengajian', 'Field of study'); ?></label><?php if ($fields) { ?><select id="academic-stream" name="stream"><option value=""><?php echo frm_v2_e(frm_v2_t('Select')); ?></option><?php $options($fields, 'kodbidang', 'bidang_bm', $editor['stream']); ?></select><?php } else { ?><input id="academic-stream" name="stream" maxlength="255" value="<?php echo frm_v2_e($editor['stream']); ?>"><?php } ?></div><?php } ?>
                    </div>
                    <?php if ($subjects || $subjectRows) { ?>
                    <section class="academic-results"><h2><?php echo $text('Keputusan mata pelajaran', 'Subject results'); ?></h2>
                        <?php if ($requiredSubjects) { ?><p class="application-help"><?php echo $text('Lengkapkan gred semua mata pelajaran wajib yang dipaparkan.', 'Complete all compulsory subjects shown below.'); ?></p><?php } ?>
                        <div id="subject-rows"><?php foreach ($subjectRows as $index => $row) { $subjectRow($row, $index); } ?></div>
                        <button type="button" class="academic-add" data-add="subject"><?php echo $text('+ Tambah mata pelajaran', '+ Add subject'); ?></button>
                        <template id="subject-template"><?php $subjectRow(array(), '__INDEX__'); ?></template>
                    </section>
                    <?php } ?>
                    <?php if ($advanced && !in_array($editor['level'], array('OLEVEL', 'ALEVEL'), true)) { ?>
                    <section class="academic-results"><h2><?php echo $text('Keputusan semester', 'Semester results'); ?></h2><p class="application-help"><?php echo $text('Isi keputusan setiap semester jika berkenaan.', 'Enter results for each semester, if applicable.'); ?></p>
                        <div id="semester-rows"><?php foreach ($editor['semesters'] as $index => $row) { $semesterRow($row, $index); } ?></div>
                        <button type="button" class="academic-add" data-add="semester"><?php echo $text('+ Tambah semester', '+ Add semester'); ?></button>
                        <template id="semester-template"><?php $semesterRow(array(), '__INDEX__'); ?></template>
                    </section>
                    <?php } ?>
                    <?php if ($editable) { ?><div class="application-footer academic-footer"><button type="submit" name="saveAcademic" value="1"><?php echo $text('Simpan', 'Save'); ?></button><button type="submit" name="saveAndNext" value="1"><?php echo frm_v2_e(frm_v2_t('Next')); ?> &rarr;</button></div><?php } ?>
                </fieldset>
            </form>
        <?php } else { ?><div class="application-alert"><?php echo $text('Tiada jenis kelayakan tersedia untuk kategori ini.', 'No qualification types are available in this category.'); ?></div><?php } ?>
        <?php if ($records) { ?><form class="academic-continue" method="post" action="index.php?route=education&amp;cert=<?php echo frm_v2_e($category); ?>"><?php echo frm_v2_csrf_field(); ?><input type="hidden" name="siri_mohon" value="<?php echo frm_v2_e($application['sirimohon']); ?>"><button type="submit" name="continueAcademic" value="1"><?php echo $text('Teruskan dengan rekod yang disimpan', 'Continue with saved records'); ?> &rarr;</button></form><?php } ?>
    <?php } ?>
</main>
<script>
(function () {
    var counts = {subject: <?php echo isset($subjectRows) ? count($subjectRows) : 0; ?>, semester: <?php echo isset($editor['semesters']) ? count($editor['semesters']) : 0; ?>};
    document.querySelectorAll('[data-add]').forEach(function (button) {
        button.addEventListener('click', function () {
            var kind = button.getAttribute('data-add');
            var template = document.getElementById(kind + '-template');
            var rows = document.getElementById(kind + '-rows');
            if (rows.children.length >= (kind === 'subject' ? 60 : 30)) { return; }
            rows.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(counts[kind]++)));
        });
    });
}());
</script>
</body>
</html>

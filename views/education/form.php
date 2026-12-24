<?php
$embedded = !empty($academicEmbedded);
$academicSectionId = isset($academicSectionId) ? $academicSectionId : "";
$fieldName = function ($name) use ($embedded, $academicSectionId) {
    return $embedded ? 'qualifications[' . $academicSectionId . '][' . $name . ']' : $name;
};
$subjectName = $fieldName('subjects');
$semesterName = $fieldName('semesters');
$idPrefix = $embedded ? 'qualification-' . $academicSectionId . '-' : '';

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
            $subjectRow = function ($row, $index) use ($options, $value, $subjects, $grades, $english, $numericSubject, $text, $subjectName) { ?>
                <div class="academic-result-row">
                    <select name="<?php echo frm_v2_e($subjectName); ?>[<?php echo $index; ?>][subjek]" aria-label="<?php echo $text('Mata pelajaran', 'Subject'); ?>"><option value=""><?php echo $text('Pilih mata pelajaran', 'Select subject'); ?></option><?php $options($subjects, 'kodsubjek', $english ? 'subjek_bi' : 'subjek_bm', $value($row, 'subjek')); ?></select>
                    <?php if ($numericSubject) { ?><input name="<?php echo frm_v2_e($subjectName); ?>[<?php echo $index; ?>][gred]" aria-label="<?php echo $text('Skor mata pelajaran', 'Subject score'); ?>" inputmode="decimal" value="<?php echo frm_v2_e($value($row, 'gred')); ?>"><?php } else { ?>
                    <select name="<?php echo frm_v2_e($subjectName); ?>[<?php echo $index; ?>][gred]" aria-label="<?php echo $text('Gred', 'Grade'); ?>"><option value=""><?php echo $text('Pilih gred', 'Select grade'); ?></option><?php $options($grades, 'nilaigred', 'gred', $value($row, 'gred')); ?></select><?php } ?>
                    <button class="academic-remove" type="button" onclick="this.parentElement.remove()"><?php echo $text('Buang', 'Remove'); ?></button>
                </div>
            <?php };
            $semesterRow = function ($row, $index) use ($value, $text, $semesterName) { ?>
                <div class="academic-result-row"><input name="<?php echo frm_v2_e($semesterName); ?>[<?php echo $index; ?>][sem]" aria-label="Semester" placeholder="Semester" value="<?php echo frm_v2_e($value($row, 'sem')); ?>"><input type="number" min="0" max="4" step="0.0001" name="<?php echo frm_v2_e($semesterName); ?>[<?php echo $index; ?>][gpa]" aria-label="<?php echo $text('PNG semester', 'Semester GPA'); ?>" placeholder="PNG / GPA" value="<?php echo frm_v2_e($value($row, 'gpa')); ?>"><button class="academic-remove" type="button" onclick="this.parentElement.remove()"><?php echo $text('Buang', 'Remove'); ?></button></div>
            <?php }; ?>
            <?php if (!$embedded) { ?><form method="post" action="index.php?route=education&amp;cert=<?php echo frm_v2_e($category); ?>"><?php } ?>
                <?php echo frm_v2_csrf_field(); ?>
                <?php foreach (array_merge(array('kod_edu', 'level'), $embedded ? array() : array('year')) as $key) { ?><input type="hidden" name="<?php echo frm_v2_e($fieldName($key)); ?>" value="<?php echo frm_v2_e($editor[$key]); ?>"><?php } ?>
                <input type="hidden" name="<?php echo frm_v2_e($fieldName('category')); ?>" value="<?php echo frm_v2_e($category); ?>">
                <input type="hidden" name="<?php echo frm_v2_e($fieldName('siri_mohon')); ?>" value="<?php echo frm_v2_e($application['sirimohon']); ?>">
                <fieldset class="academic-editor"<?php echo !$editable ? ' disabled' : ''; ?>>
                    <legend><?php echo frm_v2_e($meta[$english ? 'tahapBI' : 'tahapBM']) . ' · ' . frm_v2_e($editor['year']); ?></legend>
                    <?php if ($embedded) { ?><h2 class="academic-section-title"><?php echo $text('Maklumat Kelayakan', 'Qualification Details'); ?></h2><?php } ?>
                    <?php if ($editor['level'] === 'SPM') { ?><p class="application-help"><?php echo $embedded ? $text('Pilih tahun dan tekan “Muatkan Gred Mengikut Tahun”. Jika tahun berubah, semak semula gred yang telah diisi.', 'Select the year and click “Load Grades for Year”. If the year changes, review the grades already entered.') : $text('Pilihan gred mengikut tahun peperiksaan. Tukar tahun di atas dan tekan Papar borang sebelum mengisi keputusan.', 'Grades depend on the examination year. Change the year above and load the form before entering results.'); ?></p><?php } ?>
                    <div class="academic-fields">
                        <?php if ($embedded) { ?><div><label for="<?php echo frm_v2_e($idPrefix); ?>year"><?php echo $text('Tahun peperiksaan / tamat', 'Examination / completion year'); ?> *</label><input id="<?php echo frm_v2_e($idPrefix); ?>year" type="number" min="1900" max="<?php echo date('Y'); ?>" name="<?php echo frm_v2_e($fieldName('year')); ?>" value="<?php echo frm_v2_e($editor['year']); ?>" required><?php if ($editor['level'] === 'SPM') { ?><button class="academic-add refresh-grades" type="submit" name="refreshGrades" data-grade-year="<?php echo frm_v2_e($editor['year']); ?>" value="<?php echo frm_v2_e($academicSectionId); ?>"><?php echo $text('Muatkan Gred Mengikut Tahun', 'Load Grades for Year'); ?></button><?php } ?></div><?php } ?>
                        <div><label for="<?php echo frm_v2_e($idPrefix); ?>schoolname"><?php echo $text('Nama sekolah / institusi', 'School / institution name'); ?> *</label><input id="<?php echo frm_v2_e($idPrefix); ?>schoolname" name="<?php echo frm_v2_e($fieldName('schoolname')); ?>" maxlength="255" value="<?php echo frm_v2_e($editor['schoolname']); ?>" required></div>
                        <?php if ($advanced) { ?><div><label for="<?php echo frm_v2_e($idPrefix); ?>academic-program"><?php echo $text('Nama program pengajian', 'Programme name'); ?> *</label><input id="<?php echo frm_v2_e($idPrefix); ?>academic-program" name="<?php echo frm_v2_e($fieldName('program')); ?>" maxlength="255" value="<?php echo frm_v2_e($editor['program']); ?>" required></div><?php } ?>
                        <div><label for="<?php echo frm_v2_e($idPrefix); ?>academic-country"><?php echo $text('Negara institusi', 'Institution country'); ?> *</label><?php if (!$application['medical'] && $category !== 'INT') { ?><input id="<?php echo frm_v2_e($idPrefix); ?>academic-country" value="Malaysia" readonly><input type="hidden" name="<?php echo frm_v2_e($fieldName('ipt_loc')); ?>" value="M01"><?php } else { ?><select id="<?php echo frm_v2_e($idPrefix); ?>academic-country" name="<?php echo frm_v2_e($fieldName('ipt_loc')); ?>" required><?php $options($countries, 'negara_id', 'negara_nama', $editor['ipt_loc']); ?></select><?php } ?></div>
                        <div><label for="<?php echo frm_v2_e($idPrefix); ?>academic-overall"><?php echo $text('Keputusan keseluruhan', 'Overall result'); ?></label><select id="<?php echo frm_v2_e($idPrefix); ?>academic-overall" name="<?php echo frm_v2_e($fieldName('grade')); ?>"><option value=""><?php echo $text('Pilih keputusan', 'Select result'); ?></option><?php foreach ($overall_grades as $code => $label) { ?><option value="<?php echo frm_v2_e($code); ?>"<?php echo (string) $code === (string) $editor['grade'] ? ' selected' : ''; ?>><?php echo frm_v2_e($label); ?></option><?php } ?></select></div>
                        <?php if ($advanced || $editor['level'] === 'STPM' || ($application['medical'] && in_array($scoreType, array('C', 'P'), true))) { ?><div><label for="<?php echo frm_v2_e($idPrefix); ?>academic-cgpa"><?php echo $scoreType === 'P' ? $text('Peratus (%)', 'Percentage (%)') : $text('PNGK / skor', 'CGPA / score'); ?></label><input id="<?php echo frm_v2_e($idPrefix); ?>academic-cgpa" name="<?php echo frm_v2_e($fieldName('cgpa')); ?>" inputmode="decimal" value="<?php echo frm_v2_e($editor['cgpa']); ?>"></div><?php } ?>
                        <?php if ($advanced) { ?><div><label for="<?php echo frm_v2_e($idPrefix); ?>academic-stream"><?php echo $text('Bidang pengajian', 'Field of study'); ?></label><?php if ($fields) { ?><select id="<?php echo frm_v2_e($idPrefix); ?>academic-stream" name="<?php echo frm_v2_e($fieldName('stream')); ?>"><option value=""><?php echo frm_v2_e(frm_v2_t('Select')); ?></option><?php $options($fields, 'kodbidang', 'bidang_bm', $editor['stream']); ?></select><?php } else { ?><input id="<?php echo frm_v2_e($idPrefix); ?>academic-stream" name="<?php echo frm_v2_e($fieldName('stream')); ?>" maxlength="255" value="<?php echo frm_v2_e($editor['stream']); ?>"><?php } ?></div><?php } ?>
                    </div>
                    <?php if ($embedded && ($subjects || $subjectRows || ($advanced && !in_array($editor['level'], array('OLEVEL', 'ALEVEL'), true)))) { ?><h2 class="academic-section-title academic-results-heading"><?php echo $text('Keputusan Akademik', 'Academic Results'); ?></h2><?php } ?>
                    <?php if ($subjects || $subjectRows) { ?>
                    <section class="academic-results"><h3><?php echo $text('Keputusan mata pelajaran', 'Subject results'); ?></h3>
                        <?php if ($requiredSubjects) { ?><p class="application-help"><?php echo $text('Lengkapkan gred semua mata pelajaran wajib yang dipaparkan.', 'Complete all compulsory subjects shown below.'); ?></p><?php } ?>
                        <div id="<?php echo frm_v2_e($idPrefix); ?>subject-rows"><?php foreach ($subjectRows as $index => $row) { $subjectRow($row, $index); } ?></div>
                        <button type="button" class="academic-add" data-add="subject"><?php echo $text('+ Tambah mata pelajaran', '+ Add subject'); ?></button>
                        <template id="<?php echo frm_v2_e($idPrefix); ?>subject-template"><?php $subjectRow(array(), '__INDEX__'); ?></template>
                    </section>
                    <?php } ?>
                    <?php if ($advanced && !in_array($editor['level'], array('OLEVEL', 'ALEVEL'), true)) { ?>
                    <section class="academic-results"><h3><?php echo $text('Keputusan semester', 'Semester results'); ?></h3><p class="application-help"><?php echo $text('Isi keputusan setiap semester jika berkenaan.', 'Enter results for each semester, if applicable.'); ?></p>
                        <div id="<?php echo frm_v2_e($idPrefix); ?>semester-rows"><?php foreach ($editor['semesters'] as $index => $row) { $semesterRow($row, $index); } ?></div>
                        <button type="button" class="academic-add" data-add="semester"><?php echo $text('+ Tambah semester', '+ Add semester'); ?></button>
                        <template id="<?php echo frm_v2_e($idPrefix); ?>semester-template"><?php $semesterRow(array(), '__INDEX__'); ?></template>
                    </section>
                    <?php } ?>
                    <?php if ($editable && !$embedded) { ?><div class="application-footer academic-footer"><button type="submit" name="saveAcademic" value="1"><?php echo $text('Simpan', 'Save'); ?></button><button type="submit" name="saveAndNext" value="1"><?php echo frm_v2_e(frm_v2_t('Next')); ?> &rarr;</button></div><?php } ?>
                </fieldset>
            <?php if (!$embedded) { ?></form><?php } ?>

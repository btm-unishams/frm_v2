<?php
$detailPage = true;
require FRM_V2_VIEWS_PATH . '/education/flow_top.php';
$renderQualification = function ($section) use ($text, $value, $options, $english) {
    extract($section, EXTR_SKIP);
    $academicEmbedded = true;
    $academicSectionId = $item['id'];
    require FRM_V2_VIEWS_PATH . '/education/form.php';
};
if ($application) { ?>
    <a class="change-qualifications" href="index.php?route=education">&larr; <?php echo $text('Ubah Pilihan Kelayakan', 'Change Qualification Selection'); ?></a>
    <?php if (isset($_GET['saved'])) { ?><p class="application-alert" role="status"><?php echo $_GET['saved'] === 'draft' ? $text('Senarai gred dikemas kini. Maklumat yang belum disimpan dikekalkan dalam sesi ini.', 'Grade lists updated. Unsaved details are retained in this session.') : $text('Tindakan telah diproses. Semak status dan mesej pada seksyen berkaitan.', 'Action processed. Check the status and messages in the relevant section.'); ?></p><?php } ?>
    <?php if (!empty($selection['removed_saved'])) { ?><p class="application-help"><?php echo $text('Rekod bagi kelayakan yang tidak dipilih masih dikekalkan.', 'Records for unselected qualifications are retained.'); ?></p><?php } ?>
    <form method="post" action="index.php?route=education&amp;step=details" id="academic-details-form" novalidate>
        <?php echo frm_v2_csrf_field(); ?>
        <input type="hidden" name="siri_mohon" value="<?php echo frm_v2_e($application['sirimohon']); ?>">
        <?php $openedError = false; foreach ($sections as $section) {
            $status = $section['status'];
            $statusLabels = array('empty' => $text('Belum diisi', 'Not started'), 'incomplete' => $text('Belum lengkap', 'Incomplete'), 'complete' => $text('Lengkap', 'Complete'));
            $actionLabels = array('empty' => $text('Isi Maklumat', 'Enter Details'), 'incomplete' => $text('Lengkapkan Maklumat', 'Complete Details'), 'complete' => $text('Lihat / Kemaskini', 'View / Update'));
            $openError = !$openedError && (!empty($section['item']['error']) || !empty($section['item']['open']));
            if ($openError) { $openedError = true; }
        ?>
        <details class="qualification-accordion" data-qualification="<?php echo frm_v2_e($section['item']['id']); ?>" data-active-panel="<?php echo frm_v2_e($section['item']['active_panel'] ?? 'qualification'); ?>" data-validation-error="<?php echo frm_v2_e($section['item']['error'] ?? ''); ?>"<?php echo $openError ? ' open' : ''; ?>>
            <summary><span class="qualification-title"><?php echo frm_v2_e($section['meta'][$english ? 'tahapBI' : 'tahapBM']); ?></span><span class="qualification-status status-<?php echo $status; ?>"><?php echo $statusLabels[$status]; ?></span><span class="qualification-open"><?php echo $actionLabels[$status]; ?> <svg class="qualification-chevron" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></span></summary>
            <?php $renderQualification($section); ?>
        </details>
        <?php } ?>
        <input type="hidden" name="formComplete" value="1">
        <?php if ($editable && count($sections) === count($selection['items'])) { ?><div class="application-footer academic-footer"><button type="submit" name="continueAcademic" value="1"><?php echo frm_v2_e(frm_v2_t('Next')); ?> &rarr;</button></div><?php } ?>
    </form>
    <script src="assets/academic-sections.js?v=<?php echo filemtime(FRM_V2_BASE_PATH . '/assets/academic-sections.js'); ?>"></script>
    <script>
    document.getElementById('academic-details-form').addEventListener('submit', function (event) {
        var button = event.submitter;
        if (!button || button.name !== 'refreshGrades') { return; }
        var section = button.closest('[data-qualification]');
        var year = section.querySelector('input[name$="[year]"]');
        var gradesEntered = Array.from(section.querySelectorAll('[name$="[gred]"]')).some(function (field) { return field.value !== ''; });
        if (year.value !== button.dataset.gradeYear && gradesEntered && !confirm(<?php echo json_encode($text('Menukar tahun boleh mengubah senarai gred. Maklumat yang diisi dikekalkan, tetapi semak semula gred mata pelajaran selepas dimuatkan. Muatkan gred untuk tahun baharu?', 'Changing the year may change the available grades. Entered details will be retained, but please review the subject grades afterwards. Load grades for the new year?')); ?>)) {
            event.preventDefault();
        }
    });
    document.querySelectorAll('[data-qualification]').forEach(function (section) {
        section.addEventListener('click', function (event) {
            var button = event.target.closest('.academic-remove');
            if (!button) { return; }
            var row = button.closest('.academic-result-row');
            var filled = Array.from(row.querySelectorAll('input, select')).some(function (field) { return field.value !== ''; });
            if (filled && !confirm(<?php echo json_encode($text('Buang baris keputusan ini? Perubahan berkuat kuasa selepas disimpan.', 'Remove this result row? The change takes effect when saved.')); ?>)) {
                event.preventDefault();
                event.stopImmediatePropagation();
            }
        }, true);
        section.addEventListener('toggle', function () {
            if (!section.open) { return; }
            document.querySelectorAll('[data-qualification]').forEach(function (other) { if (other !== section) { other.open = false; } });
        });
        section.querySelectorAll('[data-add]').forEach(function (button) {
            var kind = button.dataset.add;
            var prefix = 'qualification-' + section.dataset.qualification + '-' + kind;
            var rows = document.getElementById(prefix + '-rows');
            var template = document.getElementById(prefix + '-template');
            var count = rows.children.length;
            button.addEventListener('click', function () {
                if (rows.children.length >= (kind === 'subject' ? 60 : 30)) { return; }
                rows.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(count++)));
            });
        });
    });
    </script>
<?php } ?>
</main></body></html>

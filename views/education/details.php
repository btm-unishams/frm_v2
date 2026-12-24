<?php
$detailPage = true;
require FRM_V2_VIEWS_PATH . '/education/flow_top.php';
$renderQualification = function ($section) use ($text, $value, $options, $english) {
    extract($section, EXTR_SKIP);
    $academicEmbedded = true;
    $academicSketch = true;
    $academicSectionId = $item['id'];
    require FRM_V2_VIEWS_PATH . '/education/form.php';
};
if ($application) { ?>
    <a class="change-qualifications" href="index.php?route=education">&larr; <?php echo $text('Ubah Pilihan Kelayakan', 'Change Qualification Selection'); ?></a>
    <?php if (isset($_GET['saved'])) { ?><p class="application-alert" role="status"><?php echo $_GET['saved'] === 'draft' ? $text('Senarai gred dikemas kini. Maklumat yang belum disimpan dikekalkan dalam sesi ini.', 'Grade lists updated. Unsaved details are retained in this session.') : $text('Tindakan telah diproses. Semak status dan mesej pada seksyen berkaitan.', 'Action processed. Check the status and messages in the relevant section.'); ?></p><?php } ?>
    <?php if (!empty($selection['removed_saved'])) { ?><p class="application-help"><?php echo $text('Rekod bagi kelayakan yang tidak dipilih masih dikekalkan.', 'Records for unselected qualifications are retained.'); ?></p><?php } ?>
    <?php
    $activeQualification = $sections[0]['item']['id'] ?? '';
    foreach ($sections as $section) { if (!empty($section['item']['error']) || !empty($section['item']['open'])) { $activeQualification = $section['item']['id']; break; } }
    $statusLabels = array('empty' => $text('Tidak lengkap', 'Not complete'), 'incomplete' => $text('Separa lengkap', 'Partially complete'), 'complete' => $text('Lengkap', 'Complete'));
    ?>
    <div class="qualification-picker" role="tablist" aria-label="<?php echo $text('Pencapaian akademik', 'Academic achievements'); ?>" data-qualification-tabs>
        <?php foreach ($sections as $section) { $sectionId = $section['item']['id']; ?>
        <button type="button" role="tab" id="qualification-tab-<?php echo frm_v2_e($sectionId); ?>" aria-controls="qualification-view-<?php echo frm_v2_e($sectionId); ?>" aria-selected="<?php echo $sectionId === $activeQualification ? 'true' : 'false'; ?>" tabindex="<?php echo $sectionId === $activeQualification ? '0' : '-1'; ?>" data-qualification-choice="<?php echo frm_v2_e($sectionId); ?>">
            <span class="qualification-dot dot-<?php echo $section['status']; ?>" aria-hidden="true"></span>
            <span><strong><?php echo frm_v2_e($section['meta'][$english ? 'tahapBI' : 'tahapBM']); ?></strong><small><?php echo $statusLabels[$section['status']]; ?></small></span>
        </button>
        <?php } ?>
    </div>
    <form method="post" action="index.php?route=education&amp;step=details" id="academic-details-form" novalidate data-sketch-form>
        <?php echo frm_v2_csrf_field(); ?>
        <input type="hidden" name="siri_mohon" value="<?php echo frm_v2_e($application['sirimohon']); ?>">
        <?php foreach ($sections as $section) { $sectionId = $section['item']['id']; ?>
        <section class="qualification-view" role="tabpanel" id="qualification-view-<?php echo frm_v2_e($sectionId); ?>" aria-labelledby="qualification-tab-<?php echo frm_v2_e($sectionId); ?>" data-layout="sketch" data-qualification="<?php echo frm_v2_e($sectionId); ?>" data-active-panel="<?php echo frm_v2_e($section['item']['active_panel'] ?? 'qualification'); ?>" data-validation-error="<?php echo frm_v2_e($section['item']['error'] ?? ''); ?>"<?php echo $sectionId !== $activeQualification ? ' hidden' : ''; ?>>
            <h2 class="qualification-view-title"><?php echo frm_v2_e($section['meta'][$english ? 'tahapBI' : 'tahapBM']); ?></h2>
            <?php $renderQualification($section); ?>
        </section>
        <?php } ?>
        <input type="hidden" name="formComplete" value="1">
        <?php if ($editable && count($sections) === count($selection['items'])) { ?><div class="application-footer academic-footer"><button type="submit" name="continueAcademic" value="1"><?php echo frm_v2_e(frm_v2_t('Next')); ?> &rarr;</button></div><?php } ?>
    </form>
    <dialog id="academic-subject-picker" class="subject-picker-dialog">
        <div class="subject-picker-heading"><h2><?php echo $text('Tambah Matapelajaran', 'Add Subject'); ?></h2><button type="button" data-close-picker aria-label="<?php echo $text('Tutup', 'Close'); ?>">&times;</button></div>
        <label for="subject-search"><?php echo $text('Cari nama atau kod mata pelajaran', 'Search subject name or code'); ?></label>
        <input type="search" id="subject-search" autocomplete="off" placeholder="<?php echo $text('Taip untuk mencari…', 'Type to search…'); ?>">
        <p data-search-count role="status"></p><div data-search-results class="subject-search-results"></div>
    </dialog>
    <script src="assets/academic-sketch.js?v=<?php echo filemtime(FRM_V2_BASE_PATH . '/assets/academic-sketch.js'); ?>"></script>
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
        section.querySelectorAll('[data-add]').forEach(function (button) {
            var kind = button.dataset.add;
            var prefix = 'qualification-' + section.dataset.qualification + '-' + kind;
            var rows = document.getElementById(prefix + '-rows');
            var template = document.getElementById(prefix + '-template');
            var count = rows.children.length;
            button.addEventListener('click', function () {
                if (rows.children.length >= (kind === 'subject' ? 60 : 30)) { return; }
                if (kind === 'subject') {
                    window.academicSubjectPicker.open(section, template, rows, function () { return count++; });
                } else {
                    rows.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(count++)));
                    rows.closest('details').open = true;
                    rows.lastElementChild.querySelector('input').focus();
                }
            });
        });
    });
    </script>
<?php } ?>
</main></body></html>

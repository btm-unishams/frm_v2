<?php
$detailPage = false;
require FRM_V2_VIEWS_PATH . '/education/flow_top.php';
if ($application) {
    $selectedExams = array_column($selection['items'], 'level');
    $higherItems = array_values(array_filter($selection['items'], function ($item) { return !in_array($item['level'], array('SPM', 'STPM', 'STAM'), true); }));
    $trashIcon = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M9 6V4h6v2M5 6l1 14h12l1-14M10 10v6M14 10v6"/></svg>';
?>
    <?php if (isset($_GET['deleted'])) { ?><p class="application-alert" role="status"><?php echo $text('Kelayakan dan rekod berkaitannya telah dipadam.', 'The qualification and its linked records have been deleted.'); ?></p><?php } ?>
    <form method="post" action="index.php?route=education" id="qualification-selection">
        <?php echo frm_v2_csrf_field(); ?>
        <input type="hidden" name="siri_mohon" value="<?php echo frm_v2_e($application['sirimohon']); ?>">
        <input type="hidden" name="selectQualifications" value="1">
        <section class="qualification-choices" aria-labelledby="exam-heading">
            <h2 id="exam-heading"><?php echo $text('Peperiksaan yang Pernah Diduduki', 'Examinations Taken'); ?></h2>
            <p class="application-help"><?php echo $text('Tandakan semua yang berkenaan.', 'Select all that apply.'); ?></p>
            <div class="exam-options">
            <?php foreach (array('SPM' => 'SPM / SPM(V)', 'STPM' => 'STPM', 'STAM' => 'STAM') as $code => $label) {
                $examSelectionId = '';
                foreach ($selection['items'] as $selectedItem) { if ($selectedItem['level'] === $code) { $examSelectionId = $selectedItem['id']; break; } }
            ?>
                <label class="exam-choice<?php echo $code === 'SPM' ? ' exam-important' : ''; ?>">
                    <input type="checkbox" name="exams[]" value="<?php echo $code; ?>" data-exam-selection="<?php echo frm_v2_e($examSelectionId); ?>"<?php echo in_array($code, $selectedExams, true) ? ' checked' : ''; ?><?php echo !isset($map[$code]) || !$editable ? ' disabled' : ''; ?>>
                    <span><strong><?php echo $label; ?></strong><?php if ($code === 'SPM') { ?><small><?php echo $text('Kelayakan utama untuk rujukan permohonan', 'Key qualification for your application'); ?></small><?php } ?></span>
                </label>
            <?php } ?>
            </div>
            <?php if (!isset($map['SPM'], $map['STPM'], $map['STAM']) && !$application['medical']) { ?><p class="application-help"><?php echo $text('Untuk pemohon antarabangsa, pilih kelayakan antarabangsa atau setara di bawah.', 'International applicants can select international or equivalent qualifications below.'); ?></p><?php } ?>
        </section>
        <section class="qualification-choices" aria-labelledby="higher-heading">
            <h2 id="higher-heading"><?php echo $application['medical'] ? $text('Kelayakan Lain / Setara', 'Other / Equivalent Qualifications') : ((string) $application['nationality'] === '2' ? $text('Kelayakan Antarabangsa / Pengajian Tinggi', 'International / Higher Education Qualifications') : $text('Kelayakan Pengajian Tinggi', 'Higher Education Qualifications')); ?></h2>
            <p class="application-help"><?php echo $text('Tambah kelayakan lain, jika ada.', 'Add other qualifications, if applicable.'); ?></p>
            <div class="higher-picker"><label class="sr-only" for="higher-level"><?php echo $text('Jenis kelayakan', 'Qualification type'); ?></label><select id="higher-level">
                <option value=""><?php echo $text('Pilih jenis kelayakan', 'Select qualification type'); ?></option>
                <?php foreach ($map as $code => $category) { if (in_array($code, array('SPM', 'STPM', 'STAM'), true)) { continue; } ?><option value="<?php echo frm_v2_e($code); ?>"><?php echo frm_v2_e($levels[$code][$english ? 'tahapBI' : 'tahapBM']); ?></option><?php } ?>
            </select><button type="button" class="academic-add" id="add-qualification"><?php echo $text('+ Tambah Kelayakan', '+ Add Qualification'); ?></button></div>
            <ol class="higher-selections higher-qualification-cards" id="higher-selections">
            <?php foreach ($higherItems as $index => $item) { ?>
                <li class="higher-qualification-card" data-level="<?php echo frm_v2_e($item['level']); ?>" data-saved="<?php echo $item['code'] !== '' ? '1' : '0'; ?>">
                    <span class="higher-selected-mark" aria-hidden="true">✓</span><span class="higher-qualification-name"><?php echo frm_v2_e($levels[$item['level']][$english ? 'tahapBI' : 'tahapBM']); ?></span>
                    <input type="hidden" name="higher[<?php echo $index; ?>][id]" value="<?php echo frm_v2_e($item['id']); ?>">
                    <input type="hidden" name="higher[<?php echo $index; ?>][level]" value="<?php echo frm_v2_e($item['level']); ?>">
                    <input type="hidden" name="higher[<?php echo $index; ?>][repeat]" value="1">
                    <button type="submit" name="deleteSelectedQualification" value="<?php echo frm_v2_e($item['id']); ?>" class="qualification-trash" data-remove formnovalidate title="<?php echo $text('Padam kelayakan', 'Delete qualification'); ?>" aria-label="<?php echo frm_v2_e($text('Padam kelayakan ', 'Delete qualification ') . $levels[$item['level']][$english ? 'tahapBI' : 'tahapBM']); ?>"<?php echo !$editable ? ' disabled' : ''; ?>><?php echo $trashIcon; ?></button>
                </li>
            <?php } ?>
            </ol>
            <template id="qualification-trash-icon"><?php echo $trashIcon; ?></template>
            <p class="application-help" id="selection-safety"><?php echo $text('Nyah tanda peperiksaan atau gunakan ikon tong sampah untuk memadam kelayakan bersama rekod subjek dan keputusan semester berkaitan. Pengesahan diperlukan.', 'Uncheck an examination or use the trash icon to delete its qualification and linked subject and semester results. Confirmation is required.'); ?></p>
        </section>
        <div class="application-footer academic-footer"><button type="submit"><?php echo frm_v2_e(frm_v2_t('Next')); ?> &rarr;</button></div>
    </form>
    <script src="assets/academic-exam-selection.js?v=<?php echo filemtime(FRM_V2_BASE_PATH . '/assets/academic-exam-selection.js'); ?>"></script>
    <script>
    (function () {
        var list = document.getElementById('higher-selections');
        var picker = document.getElementById('higher-level');
        var count = <?php echo count($higherItems); ?>;
        var removeLabel = <?php echo json_encode($text('Padam kelayakan', 'Delete qualification')); ?>;
        document.getElementById('add-qualification').addEventListener('click', function () {
            if (!picker.value || list.children.length >= 20) { return; }
            var repeated = Array.from(list.children).some(function (row) { return row.dataset.level === picker.value; });
            if (repeated && !confirm(<?php echo json_encode($text('Kelayakan ini sudah dipilih. Tambah satu lagi rekod bagi jenis kelayakan yang sama?', 'This qualification is already selected. Add another record of the same type?')); ?>)) { return; }
            var row = document.createElement('li');
            row.className = 'higher-qualification-card';
            row.dataset.level = picker.value;
            var mark = document.createElement('span'); mark.className = 'higher-selected-mark'; mark.setAttribute('aria-hidden', 'true'); mark.textContent = '✓'; row.append(mark);
            var label = document.createElement('span');
            label.className = 'higher-qualification-name';
            label.textContent = picker.options[picker.selectedIndex].textContent;
            row.append(label);
            [['id', 'new-' + Date.now().toString(36) + '-' + count], ['level', picker.value], ['repeat', repeated ? '1' : '0']].forEach(function (pair) {
                var hidden = document.createElement('input'); hidden.type = 'hidden'; hidden.name = 'higher[' + count + '][' + pair[0] + ']'; hidden.value = pair[1]; row.append(hidden);
            });
            var button = document.createElement('button'); button.type = 'button'; button.className = 'qualification-trash'; button.dataset.remove = ''; button.title = removeLabel; button.setAttribute('aria-label', removeLabel + ' ' + label.textContent); button.append(document.getElementById('qualification-trash-icon').content.cloneNode(true)); row.append(button);
            list.append(row); count++; picker.value = '';
        });
        list.addEventListener('click', function (event) {
            var button = event.target.closest('[data-remove]');
            if (!button) { return; }
            if (!confirm(<?php echo json_encode($text('Anda pasti mahu memadam kelayakan ini? Semua rekod subjek dan keputusan semester yang berkaitan juga akan dipadam.', 'Are you sure you want to delete this qualification? All linked subject and semester results will also be deleted.')); ?>)) {
                event.preventDefault(); return;
            }
            if (button.type === 'button') { button.closest('li').remove(); }
        });
    }());
    </script>
<?php } ?>
</main></body></html>

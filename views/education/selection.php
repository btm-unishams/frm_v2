<?php
$detailPage = false;
require FRM_V2_VIEWS_PATH . '/education/flow_top.php';
if ($application) {
    $selectedExams = array_column($selection['items'], 'level');
    $higherItems = array_values(array_filter($selection['items'], function ($item) { return !in_array($item['level'], array('SPM', 'STPM', 'STAM'), true); }));
?>
    <form method="post" action="index.php?route=education" id="qualification-selection">
        <?php echo frm_v2_csrf_field(); ?>
        <input type="hidden" name="siri_mohon" value="<?php echo frm_v2_e($application['sirimohon']); ?>">
        <input type="hidden" name="selectQualifications" value="1">
        <section class="qualification-choices" aria-labelledby="exam-heading">
            <h2 id="exam-heading"><?php echo $text('Peperiksaan yang Pernah Diduduki', 'Examinations Taken'); ?></h2>
            <p class="application-help"><?php echo $text('Tandakan semua yang berkenaan.', 'Select all that apply.'); ?></p>
            <div class="exam-options">
            <?php foreach (array('SPM' => 'SPM / SPM(V)', 'STPM' => 'STPM', 'STAM' => 'STAM') as $code => $label) { ?>
                <label class="exam-choice<?php echo $code === 'SPM' ? ' exam-important' : ''; ?>">
                    <input type="checkbox" name="exams[]" value="<?php echo $code; ?>"<?php echo in_array($code, $selectedExams, true) ? ' checked' : ''; ?><?php echo !isset($map[$code]) ? ' disabled' : ''; ?>>
                    <span><strong><?php echo $label; ?></strong><?php if ($code === 'SPM') { ?><small><?php echo $text('Kelayakan utama untuk rujukan permohonan', 'Key qualification for your application'); ?></small><?php } ?></span>
                </label>
            <?php } ?>
            </div>
        </section>
        <section class="qualification-choices" aria-labelledby="higher-heading">
            <h2 id="higher-heading"><?php echo $text('Kelayakan Pengajian Tinggi', 'Higher Education Qualifications'); ?></h2>
            <p class="application-help"><?php echo $text('Tambah kelayakan lain, jika ada.', 'Add other qualifications, if applicable.'); ?></p>
            <div class="higher-picker"><label class="sr-only" for="higher-level"><?php echo $text('Jenis kelayakan', 'Qualification type'); ?></label><select id="higher-level">
                <option value=""><?php echo $text('Pilih jenis kelayakan', 'Select qualification type'); ?></option>
                <?php foreach ($map as $code => $category) { if (in_array($code, array('SPM', 'STPM', 'STAM'), true)) { continue; } ?><option value="<?php echo frm_v2_e($code); ?>"><?php echo frm_v2_e($levels[$code][$english ? 'tahapBI' : 'tahapBM']); ?></option><?php } ?>
            </select><button type="button" class="academic-add" id="add-qualification"><?php echo $text('+ Tambah Kelayakan', '+ Add Qualification'); ?></button></div>
            <ol class="higher-selections" id="higher-selections">
            <?php foreach ($higherItems as $index => $item) { ?>
                <li data-level="<?php echo frm_v2_e($item['level']); ?>" data-saved="<?php echo $item['code'] !== '' ? '1' : '0'; ?>">
                    <span><?php echo frm_v2_e($levels[$item['level']][$english ? 'tahapBI' : 'tahapBM']); ?></span>
                    <input type="hidden" name="higher[<?php echo $index; ?>][id]" value="<?php echo frm_v2_e($item['id']); ?>">
                    <input type="hidden" name="higher[<?php echo $index; ?>][level]" value="<?php echo frm_v2_e($item['level']); ?>">
                    <input type="hidden" name="higher[<?php echo $index; ?>][repeat]" value="1">
                    <button type="button" class="academic-remove" data-remove><?php echo $text('Buang pilihan', 'Remove selection'); ?></button>
                </li>
            <?php } ?>
            </ol>
            <p class="application-help" id="selection-safety" role="status"><?php echo $text('Membuang pilihan tidak memadam maklumat akademik yang telah disimpan.', 'Removing a selection does not delete saved academic information.'); ?></p>
        </section>
        <div class="application-footer academic-footer"><button type="submit"><?php echo frm_v2_e(frm_v2_t('Next')); ?> &rarr;</button></div>
    </form>
    <script>
    (function () {
        var list = document.getElementById('higher-selections');
        var picker = document.getElementById('higher-level');
        var count = <?php echo count($higherItems); ?>;
        var removeLabel = <?php echo json_encode($text('Buang pilihan', 'Remove selection')); ?>;
        document.getElementById('add-qualification').addEventListener('click', function () {
            if (!picker.value || list.children.length >= 20) { return; }
            var repeated = Array.from(list.children).some(function (row) { return row.dataset.level === picker.value; });
            if (repeated && !confirm(<?php echo json_encode($text('Kelayakan ini sudah dipilih. Tambah satu lagi rekod bagi jenis kelayakan yang sama?', 'This qualification is already selected. Add another record of the same type?')); ?>)) { return; }
            var row = document.createElement('li');
            row.dataset.level = picker.value;
            var label = document.createElement('span');
            label.textContent = picker.options[picker.selectedIndex].textContent;
            row.append(label);
            [['id', 'new-' + Date.now().toString(36) + '-' + count], ['level', picker.value], ['repeat', repeated ? '1' : '0']].forEach(function (pair) {
                var hidden = document.createElement('input'); hidden.type = 'hidden'; hidden.name = 'higher[' + count + '][' + pair[0] + ']'; hidden.value = pair[1]; row.append(hidden);
            });
            var button = document.createElement('button'); button.type = 'button'; button.className = 'academic-remove'; button.dataset.remove = ''; button.textContent = removeLabel; row.append(button);
            list.append(row); count++; picker.value = '';
        });
        list.addEventListener('click', function (event) {
            if (!event.target.matches('[data-remove]')) { return; }
            event.target.closest('li').remove();
        });
    }());
    </script>
<?php } ?>
</main></body></html>

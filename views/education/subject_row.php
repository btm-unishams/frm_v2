<?php
if (!defined('FRM_V2')) { http_response_code(403); exit('Forbidden'); }
$subjectCode = $value($row, 'subjek');
$persisted = $value($row, 'id_daftar') !== '';
$compulsory = in_array($subjectCode, $requiredSubjects, true);
$subjectLabel = $subjectCode;
foreach ($subjects as $subjectOption) {
    if ((string) $subjectOption['kodsubjek'] === $subjectCode) { $subjectLabel = $subjectOption[$english ? 'subjek_bi' : 'subjek_bm']; break; }
}
?>
<div class="academic-result-row subject-action-row<?php echo $compulsory ? ' subject-compulsory' : ''; ?>" data-subject-row>
    <div class="subject-name">
        <?php if ($persisted || $compulsory) { ?>
            <span><?php echo frm_v2_e($subjectLabel); ?></span>
            <input type="hidden" name="<?php echo frm_v2_e($subjectName); ?>[<?php echo $index; ?>][subjek]" value="<?php echo frm_v2_e($subjectCode); ?>">
        <?php } else { ?>
            <select name="<?php echo frm_v2_e($subjectName); ?>[<?php echo $index; ?>][subjek]" aria-label="<?php echo $text('Mata pelajaran', 'Subject'); ?>">
                <option value=""><?php echo $text('Pilih mata pelajaran', 'Select subject'); ?></option>
                <?php $options(array_filter($subjects, function ($option) use ($savedSubjectCodes, $requiredSubjects) {
                    return !in_array($option['kodsubjek'], $savedSubjectCodes, true) && !in_array($option['kodsubjek'], $requiredSubjects, true);
                }), 'kodsubjek', $english ? 'subjek_bi' : 'subjek_bm', $subjectCode); ?>
            </select>
        <?php } ?>
        <?php if ($compulsory) { ?><span class="subject-required-label"><?php echo $text('Wajib', 'Compulsory'); ?></span><?php } ?>
        <?php if ($persisted) { ?><input type="hidden" name="<?php echo frm_v2_e($subjectName); ?>[<?php echo $index; ?>][id_daftar]" value="<?php echo frm_v2_e($value($row, 'id_daftar')); ?>"><?php } ?>
    </div>
    <?php if ($numericSubject) { ?>
        <input name="<?php echo frm_v2_e($subjectName); ?>[<?php echo $index; ?>][gred]" aria-label="<?php echo $text('Skor mata pelajaran', 'Subject score'); ?>" inputmode="decimal" value="<?php echo frm_v2_e($value($row, 'gred')); ?>">
    <?php } else { ?>
        <select name="<?php echo frm_v2_e($subjectName); ?>[<?php echo $index; ?>][gred]" aria-label="<?php echo $text('Gred', 'Grade'); ?>"><option value=""><?php echo $text('Pilih gred', 'Select grade'); ?></option><?php $options($grades, 'nilaigred', 'gred', $value($row, 'gred')); ?></select>
    <?php } ?>
    <div class="subject-row-actions">
        <button type="submit" class="subject-update" name="<?php echo $persisted ? 'subjectUpdate' : 'subjectAdd'; ?>" value="<?php echo frm_v2_e($academicSectionId . ':' . $index); ?>"<?php echo $editor['kod_edu'] === '' ? ' disabled' : ''; ?>><?php echo $persisted ? $text('Kemaskini', 'Update') : $text('Tambah', 'Add'); ?></button>
        <span aria-hidden="true">|</span>
        <?php if ($persisted) { ?><button type="submit" class="academic-remove" name="subjectDelete" value="<?php echo frm_v2_e($academicSectionId . ':' . $index); ?>"><?php echo $text('Buang', 'Delete'); ?></button>
        <?php } else { ?><button class="academic-remove" type="button" onclick="this.closest('[data-subject-row]').remove()"><?php echo $text('Buang', 'Remove'); ?></button><?php } ?>
    </div>
</div>

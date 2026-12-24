'use strict';
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const source = fs.readFileSync(require('node:path').join(__dirname, '../assets/academic-exam-selection.js'), 'utf8');
function setup(confirmed, id = 'owned-choice') {
    const boxes = ['SPM', 'STPM', 'STAM'].map(value => ({ value, checked: true, dataset: { examSelection: id }, addEventListener(name, callback) { this.change = callback; } }));
    const form = { submitted: 0, inputs: [], querySelectorAll() { return boxes; }, append(input) { this.inputs.push(input); }, requestSubmit() { this.submitted++; } };
    const prompts = [];
    vm.runInNewContext(source, { document: { documentElement: { lang: 'ms' }, getElementById() { return form; }, createElement() { return {}; } }, confirm(message) { prompts.push(message); return confirmed; } });
    return { boxes, form, prompts };
}
{
    const { boxes, form, prompts } = setup(false);
    boxes.forEach(box => { box.checked = false; box.change(); assert.equal(box.checked, true); });
    assert.equal(prompts.length, 3); assert.equal(form.submitted, 0); assert.equal(form.inputs.length, 0);
    console.log('PASS: cancelling SPM STPM or STAM deletion restores tick without submitting');
}
{
    const { boxes, form, prompts } = setup(true);
    boxes[0].checked = false; boxes[0].change();
    assert.equal(boxes[0].checked, false); assert.equal(form.submitted, 1);
    assert.equal(form.inputs[0].name, 'deleteSelectedQualification'); assert.equal(form.inputs[0].value, 'owned-choice');
    assert.ok(prompts[0].includes('subjek dan keputusan semester'));
    console.log('PASS: confirmed untick submits the specific owned selection for cascade deletion');
}
{
    const { boxes, form, prompts } = setup(true);
    boxes[1].change(); assert.equal(prompts.length, 0); assert.equal(form.submitted, 0);
    console.log('PASS: ticking an exam does not prompt for deletion');
}
{
    const { boxes, form } = setup(true, '');
    boxes[2].checked = false; boxes[2].change();
    assert.equal(boxes[2].checked, false); assert.equal(form.submitted, 0);
    console.log('PASS: confirmed removal of an unsaved local choice makes no database request');
}

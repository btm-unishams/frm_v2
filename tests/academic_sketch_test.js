'use strict';
// Run the actual picker/navigation script against focused DOM doubles.
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const source = fs.readFileSync(require('node:path').join(__dirname, '../assets/academic-sketch.js'), 'utf8');
const document = { documentElement: { lang: 'ms' }, activeElement: null };
function node(extra = {}) {
    return Object.assign({ attributes: {}, listeners: {}, children: [], value: '',
        setAttribute(key, value) { this.attributes[key] = value; this[key] = value; },
        getAttribute(key) { return this.attributes[key] ?? null; },
        hasAttribute(key) { return Object.hasOwn(this.attributes, key); },
        addEventListener(key, callback) { this.listeners[key] = callback; },
        fire(key, extra = {}) { this.listeners[key]({ preventDefault() {}, ...extra }); },
        focus() { document.activeElement = this; },
        append(...nodes) { this.children.push(...nodes); },
        replaceChildren() { this.children = []; }
    }, extra);
}
document.createElement = () => node();
const tabs = ['q1', 'q2'].map(id => node({ dataset: { qualificationChoice: id } }));
const panels = ['q1', 'q2'].map((id, index) => node({ dataset: { qualification: id }, hidden: index > 0, keptValue: 'entered grade' }));
const search = node(); const list = node(); const counter = node(); const close = node();
const dialog = node({ open: false, showModal() { this.open = true; }, close() { this.open = false; },
    querySelector(selector) { return { '[data-search-results]': list, '[data-search-count]': counter, '[data-close-picker]': close }[selector]; }
});
document.getElementById = id => ({ 'academic-subject-picker': dialog, 'subject-search': search }[id]);
document.querySelectorAll = selector => selector.includes('choice') ? tabs : panels;
const window = {};
vm.runInNewContext(source, { document, window });
tabs[1].fire('click');
assert.equal(panels[0].hidden, true); assert.equal(panels[1].hidden, false);
assert.equal(panels[0].keptValue, 'entered grade');
tabs[1].fire('keydown', { key: 'Home' });
assert.equal(panels[0].hidden, false); assert.equal(document.activeElement, tabs[0]);
console.log('PASS: qualification navigation shows one panel and retains entered values');

function rowFixture(code, labelText, saved = false) {
    let subject = node({ value: code });
    const grade = node({ value: '90', attributes: { name: 'qualifications[q1][subjects][__INDEX__][gred]' } });
    const add = node({ attributes: { value: 'q1:__INDEX__' } });
    const row = node({ label: node({ textContent: labelText }),
        querySelector(selector) {
            if (selector.includes('id_daftar')) { return saved ? node({ value: '101' }) : null; }
            if (selector.includes('subjek')) { return subject; }
            if (selector.includes('gred')) { return grade; }
            if (selector === '.subject-name > span') { return this.label; }
            throw new Error('Unexpected row selector ' + selector);
        },
        querySelectorAll() { return [subject, grade, add]; }
    });
    subject.attributes.name = 'qualifications[q1][subjects][__INDEX__][subjek]';
    subject.name = subject.attributes.name;
    subject.replaceWith = (label, hidden) => { row.label = label; subject = hidden; };
    row.addButton = add; row.grade = grade;
    return row;
}
const pending = rowFixture('SUB194', 'Bahasa Melayu');
const saved = rowFixture('SUB50', 'Matematik', true);
const disclosure = { open: false };
const rows = node({ children: [pending, saved],
    closest() { return disclosure; },
    querySelectorAll(selector) { return selector === '[data-subject-row]' ? this.children : this.children.map(row => row.querySelector('[name$="[subjek]"]')); }
});
const sourceSelect = { options: [
    { value: '', textContent: 'Pilih subjek' },
    { value: 'SUB50', textContent: 'Matematik' },
    { value: 'SUB60', textContent: 'Bahasa Arab' }
] };
const template = { content: {
    querySelector() { return sourceSelect; },
    cloneNode() { return { firstElementChild: rowFixture('', '') }; }
} };
let index = 4;
window.academicSubjectPicker.open(panels[0], template, rows, () => index++);
assert.equal(dialog.open, true); assert.equal(list.children.length, 0);
search.value = 'bahasa'; search.fire('input');
assert.equal(list.children.length, 2);
list.children.find(button => button.textContent === 'Bahasa Melayu').fire('click');
assert.equal(rows.children.length, 2); assert.equal(index, 4);
assert.equal(disclosure.open, true); assert.equal(document.activeElement, pending.grade);
console.log('PASS: text search finds compulsory pending subject without duplicating its row');

window.academicSubjectPicker.open(panels[0], template, rows, () => index++);
search.value = 'arab'; search.fire('input'); list.children[0].fire('click');
const added = rows.children[2];
assert.equal(added.querySelector('[name$="[subjek]"]').value, 'SUB60');
assert.equal(added.querySelector('[name$="[subjek]"]').name, 'qualifications[q1][subjects][4][subjek]');
assert.equal(added.addButton.value, 'q1:4');
assert.equal(dialog.open, false); assert.equal(document.activeElement, added.grade);
console.log('PASS: choosing search result creates a correctly scoped row and focuses grade');

window.academicSubjectPicker.open(panels[0], template, rows, () => index++);
search.value = 'matematik'; search.fire('input');
assert.equal(list.children.length, 1, 'Saved subject was incorrectly hidden from search.');
assert.ok(list.children[0].textContent.includes('Sudah ditambah'));
list.children[0].fire('click');
assert.equal(rows.children.length, 3, 'Choosing a saved subject created a duplicate.');
assert.equal(document.activeElement, saved.grade);
window.academicSubjectPicker.open(panels[0], template, rows, () => index++);
search.value = 'arab'; search.fire('input'); list.children[0].fire('click');
assert.equal(rows.children.length, 3, 'Pending subject duplicated.');
console.log('PASS: saved search results identify existing rows and focus grade without duplicates');

'use strict';
// Exercise the real navigation script with small DOM doubles; no browser or DB.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync(require('node:path').join(__dirname, '../assets/academic-sections.js'), 'utf8');

function setup(errors = ['', '']) {
    const document = { activeElement: null };
    function element(extra = {}) {
        return Object.assign({
            attributes: {}, listeners: {}, disabled: false,
            setAttribute(name, value) { this.attributes[name] = value; },
            addEventListener(name, callback) { this.listeners[name] = callback; },
            focus() { document.activeElement = this; },
            fire(name, properties = {}) {
                const event = { target: this, preventDefault() { this.prevented = true; }, ...properties };
                this.listeners[name](event);
                return event;
            }
        }, extra);
    }
    const sections = errors.map(error => {
        const panels = ['qualification', 'results'].map(name => element({ dataset: { academicPanel: name }, hidden: name === 'results' }));
        const tabs = ['qualification', 'results'].map(name => element({ dataset: { academicTab: name } }));
        function input(name, value, panel) {
            return element({ name, value, validity: { valid: true }, closest() { return panels[panel]; } });
        }
        const fields = { year: input('year', '2020', 0), schoolname: input('schoolname', 'Saved school', 0) };
        const resultFields = { subjek: input('subjek', 'SUB194', 1), gred: input('gred', '', 1) };
        function findField(selector, collection) {
            const match = selector.match(/name\$="\[([^\]]+)\]"/);
            return match ? collection[match[1]] || null : null;
        }
        const row = { querySelector(selector) { return findField(selector, resultFields); } };
        return element({
            dataset: { validationError: error }, open: false, tabs, panels, fields, resultFields,
            querySelectorAll(selector) {
                if (selector === '[data-academic-tab]') { return tabs; }
                if (selector === '[data-academic-panel]') { return panels; }
                if (selector.includes('subject-rows')) { return [row]; }
                if (selector.includes('semester-rows')) { return []; }
                throw new Error('Unexpected selector: ' + selector);
            },
            querySelector(selector) {
                if (selector.includes('[data-academic-panel="qualification"]')) { return fields.year; }
                return findField(selector, fields);
            }
        });
    });
    document.querySelectorAll = selector => {
        assert.equal(selector, '[data-qualification]');
        return sections;
    };
    vm.runInNewContext(source, { document, Set });
    return { document, sections };
}

{
    const { sections } = setup();
    const [first, second] = sections;
    assert.equal(first.panels[0].hidden, false);
    assert.equal(first.panels[1].hidden, true);
    first.tabs[1].fire('click');
    assert.equal(first.panels[0].hidden, true);
    assert.equal(first.panels[1].hidden, false);
    assert.equal(first.tabs[1].attributes['aria-selected'], 'true');
    assert.equal(second.panels[0].hidden, false, 'Another accordion was changed.');
    first.tabs[0].fire('click');
    assert.equal(first.fields.schoolname.value, 'Saved school', 'Switching reset a value.');
    assert.equal(first.fields.schoolname.disabled, false, 'Hidden data was disabled.');
    assert.equal(first.resultFields.gred.disabled, false, 'Hidden results were disabled.');
    console.log('PASS: independent panels switch without resetting or disabling inputs');
}
{
    const { document, sections: [first] } = setup();
    const event = first.tabs[0].fire('keydown', { key: 'ArrowRight' });
    assert.equal(event.prevented, true);
    assert.equal(document.activeElement, first.tabs[1]);
    assert.equal(first.panels[1].hidden, false);
    first.tabs[1].fire('keydown', { key: 'Home' });
    assert.equal(document.activeElement, first.tabs[0]);
    assert.equal(first.panels[0].hidden, false);
    console.log('PASS: keyboard navigation keeps tab selection and focus in sync');
}
{
    const { document, sections: [first, second] } = setup([
        'Mata pelajaran tidak sah, berulang atau tiada gred.', 'Sila isi nama sekolah / institusi.'
    ]);
    assert.equal(first.open, true);
    assert.equal(first.panels[1].hidden, false, 'Result error remained hidden.');
    assert.equal(document.activeElement, first.resultFields.gred);
    assert.equal(first.resultFields.gred.attributes['aria-invalid'], 'true');
    assert.equal(second.open, false, 'Another error stole accordion focus.');
    console.log('PASS: server result errors reveal the correct panel and focus missing grade');
}
{
    const { document, sections: [first] } = setup(['Sila isi nama sekolah / institusi.']);
    assert.equal(first.panels[0].hidden, false);
    assert.equal(document.activeElement, first.fields.schoolname);
    first.fire('invalid', { target: first.resultFields.gred });
    assert.equal(first.panels[1].hidden, false);
    assert.equal(document.activeElement, first.resultFields.gred);
    console.log('PASS: qualification and native field errors reveal their panel before focusing');
}

(function () {
    'use strict';

    function field(section, name) {
        return section.querySelector('input[name$="[' + name + ']"], select[name$="[' + name + ']"]');
    }

    function resultErrorField(section, message) {
        var semester = /semester|semesters/i.test(message);
        var rows = section.querySelectorAll('[id$="' + (semester ? 'semester' : 'subject') + '-rows"] > .academic-result-row');
        var seen = new Set();
        var firstIncomplete = null;
        var invalidScore = null;
        var maximum = message.match(/hingga (\d+)/);
        rows.forEach(function (row) {
            var name = field(row, semester ? 'sem' : 'subjek');
            var score = field(row, semester ? 'gpa' : 'gred');
            if (name.value && seen.has(name.value) && !firstIncomplete) { firstIncomplete = name; }
            if (name.value) { seen.add(name.value); }
            if (!firstIncomplete && (name.value || score.value) && (!name.value || !score.value)) {
                firstIncomplete = name.value ? score : name;
            }
            if (!invalidScore && score.value && (!score.validity.valid ||
                (maximum && (!/^\d+(?:\.\d{1,4})?$/.test(score.value) || Number(score.value) > Number(maximum[1]))))) {
                invalidScore = score;
            }
        });
        return invalidScore || firstIncomplete || (rows.length ? field(rows[0], semester ? 'sem' : 'gred') : null);
    }

    function errorField(section, message) {
        // These labels mirror the existing server messages; validation stays on the server.
        if (/mata pelajaran|subjek|semester|subjects|semesters/i.test(message)) {
            return { panel: 'results', target: resultErrorField(section, message) };
        }
        var fields = [
            [/tahun|year/i, 'year'],
            [/nama sekolah|schoolname/i, 'schoolname'],
            [/negara|ipt_loc/i, 'ipt_loc'],
            [/keputusan keseluruhan|\bgrade\b/i, 'grade'],
            [/pngk|cgpa|skor keseluruhan/i, 'cgpa'],
            [/nama program|\bprogram\b/i, 'program'],
            [/bidang|stream/i, 'stream']
        ];
        for (var i = 0; i < fields.length; i++) {
            if (fields[i][0].test(message)) { return { panel: 'qualification', target: field(section, fields[i][1]) }; }
        }
        return { panel: 'qualification', target: section.querySelector('[data-academic-panel="qualification"] input:not([type="hidden"])') };
    }

    var focusedError = false;
    document.querySelectorAll('[data-qualification]').forEach(function (section) {
        var tabs = Array.from(section.querySelectorAll('[data-academic-tab]'));
        var panels = Array.from(section.querySelectorAll('[data-academic-panel]'));
        var sketch = section.dataset.layout === 'sketch';
        if (!tabs.length && !sketch) { return; }

        function revealQualification() {
            if (sketch) { document.getElementById(section.getAttribute('aria-labelledby')).click(); }
            else { section.open = true; }
        }

        function activate(name) {
            if (sketch) {
                var results = section.querySelector('details[data-academic-panel="results"]');
                if (name === 'results' && results) { results.open = true; }
                return;
            }
            tabs.forEach(function (tab) {
                var active = tab.dataset.academicTab === name;
                tab.setAttribute('aria-selected', String(active));
                tab.tabIndex = active ? 0 : -1;
            });
            panels.forEach(function (panel) { panel.hidden = panel.dataset.academicPanel !== name; });
        }

        tabs.forEach(function (tab, index) {
            tab.addEventListener('click', function () { activate(tab.dataset.academicTab); });
            tab.addEventListener('keydown', function (event) {
                var next;
                if (event.key === 'ArrowRight') { next = (index + 1) % tabs.length; }
                else if (event.key === 'ArrowLeft') { next = (index + tabs.length - 1) % tabs.length; }
                else if (event.key === 'Home') { next = 0; }
                else if (event.key === 'End') { next = tabs.length - 1; }
                else { return; }
                event.preventDefault();
                activate(tabs[next].dataset.academicTab);
                tabs[next].focus();
            });
        });

        // Hidden panels retain their enabled inputs and participate in normal form submission.
        activate(section.dataset.activePanel === 'results' ? 'results' : 'qualification');
        section.addEventListener('invalid', function (event) {
            var panel = event.target.closest('[data-academic-panel]');
            if (!panel) { return; }
            activate(panel.dataset.academicPanel);
            revealQualification();
            event.target.focus();
        }, true);

        if (section.dataset.validationError) {
            var error = errorField(section, section.dataset.validationError);
            activate(error.panel);
            if (!focusedError) {
                focusedError = true;
                revealQualification();
                var target = error.target && !error.target.disabled && error.target.type !== 'hidden' ? error.target : (sketch ? document.getElementById(section.getAttribute('aria-labelledby')) : tabs.find(function (tab) { return tab.dataset.academicTab === error.panel; }));
                target.setAttribute('aria-invalid', 'true');
                target.focus();
            }
        }
    });
}());

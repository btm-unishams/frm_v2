(function () {
    'use strict';
    var tabs = Array.from(document.querySelectorAll('[data-qualification-choice]'));
    var panels = Array.from(document.querySelectorAll('[data-layout="sketch"][data-qualification]'));
    function select(id) {
        tabs.forEach(function (tab) {
            var active = tab.dataset.qualificationChoice === id;
            tab.setAttribute('aria-selected', String(active));
            tab.tabIndex = active ? 0 : -1;
        });
        panels.forEach(function (panel) { panel.hidden = panel.dataset.qualification !== id; });
    }
    tabs.forEach(function (tab, index) {
        tab.addEventListener('click', function () { select(tab.dataset.qualificationChoice); });
        tab.addEventListener('keydown', function (event) {
            var next;
            if (event.key === 'ArrowRight') { next = (index + 1) % tabs.length; }
            else if (event.key === 'ArrowLeft') { next = (index + tabs.length - 1) % tabs.length; }
            else if (event.key === 'Home') { next = 0; }
            else if (event.key === 'End') { next = tabs.length - 1; }
            else { return; }
            event.preventDefault();
            select(tabs[next].dataset.qualificationChoice);
            tabs[next].focus();
        });
    });

    var dialog = document.getElementById('academic-subject-picker');
    var search = document.getElementById('subject-search');
    var list = dialog.querySelector('[data-search-results]');
    var counter = dialog.querySelector('[data-search-count]');
    var english = document.documentElement.lang === 'en';
    var current = null;
    function normalise(value) { return value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase(); }

    function choose(option) {
        if (option.existingRow) {
            current.rows.closest('details').open = true;
            dialog.close();
            option.existingRow.querySelector('[name$="[gred]"]').focus();
            return;
        }
        var content = current.template.content.cloneNode(true);
        var row = content.firstElementChild;
        var index = current.nextIndex();
        row.querySelectorAll('[name], [value]').forEach(function (node) {
            ['name', 'value'].forEach(function (attribute) {
                if (node.hasAttribute(attribute)) { node.setAttribute(attribute, node.getAttribute(attribute).replaceAll('__INDEX__', String(index))); }
            });
        });
        var selectInput = row.querySelector('select[name$="[subjek]"]');
        var selectedName = selectInput.name;
        var label = document.createElement('span'); label.textContent = option.text;
        var hidden = document.createElement('input'); hidden.type = 'hidden'; hidden.name = selectedName; hidden.value = option.value;
        selectInput.replaceWith(label, hidden);
        current.rows.append(row);
        current.rows.closest('details').open = true;
        dialog.close();
        row.querySelector('[name$="[gred]"]').focus();
    }

    function results() {
        list.replaceChildren();
        var query = normalise(search.value.trim());
        if (!query) { counter.textContent = english ? 'Type a subject name or code to search.' : 'Taip nama atau kod mata pelajaran untuk mencari.'; return; }
        var matches = current.options.filter(function (option) { return normalise(option.text + ' ' + option.value).includes(query); });
        counter.textContent = matches.length ? matches.length + (english ? ' subjects found' : ' mata pelajaran ditemui') : (english ? 'No matching subjects.' : 'Tiada mata pelajaran sepadan.');
        matches.forEach(function (option) {
            var button = document.createElement('button'); button.type = 'button'; button.textContent = option.text;
            if (option.saved) { button.textContent += english ? ' — Already added · Update grade' : ' — Sudah ditambah · Kemaskini gred'; }
            button.addEventListener('click', function () { choose(option); });
            list.append(button);
        });
    }

    window.academicSubjectPicker = {
        open: function (section, template, rows, nextIndex) {
            // Derive choices from the existing year/qualification form; no new catalogue.
            var source = template.content.querySelector('select[name$="[subjek]"]');
            var used = Array.from(rows.querySelectorAll('[name$="[subjek]"]')).map(function (field) { return field.value; });
            current = { template: template, rows: rows, nextIndex: nextIndex, options: Array.from(source.options).filter(function (option) {
                return option.value && !used.includes(option.value);
            }).map(function (option) { return { value: option.value, text: option.textContent }; }) };
            // Existing subjects remain searchable; choosing one focuses its grade.
            rows.querySelectorAll('[data-subject-row]').forEach(function (row) {
                var code = row.querySelector('[name$="[subjek]"]');
                var saved = row.querySelector('[name$="[id_daftar]"]');
                var label = row.querySelector('.subject-name > span');
                if (code.value && label) { current.options.push({ value: code.value, text: label.textContent, existingRow: row, saved: !!saved }); }
            });
            search.value = '';
            results();
            dialog.showModal();
            search.focus();
        }
    };
    search.addEventListener('input', results);
    dialog.querySelector('[data-close-picker]').addEventListener('click', function () { dialog.close(); });
}());

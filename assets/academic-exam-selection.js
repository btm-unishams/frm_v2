(function () {
    'use strict';
    var form = document.getElementById('qualification-selection');
    var english = document.documentElement.lang === 'en';
    form.querySelectorAll('[data-exam-selection]').forEach(function (checkbox) {
        checkbox.addEventListener('change', function () {
            if (checkbox.checked) { return; }
            var message = english
                ? 'Are you sure you want to delete ' + checkbox.value + '? All linked qualification details, subject results and semester results will also be deleted.'
                : 'Anda pasti mahu memadam ' + checkbox.value + '? Maklumat kelayakan, subjek dan keputusan semester berkaitan juga akan dipadam.';
            if (!confirm(message)) { checkbox.checked = true; return; }
            // A choice made only on this page has no server record or draft to remove.
            if (!checkbox.dataset.examSelection) { return; }
            var action = document.createElement('input');
            action.type = 'hidden'; action.name = 'deleteSelectedQualification'; action.value = checkbox.dataset.examSelection;
            form.append(action);
            form.requestSubmit();
        });
    });
}());

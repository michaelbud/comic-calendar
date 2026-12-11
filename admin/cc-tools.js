(function () {
    'use strict';

    var preset = document.querySelector('#cc-export-preset');
    if (preset) {
        preset.addEventListener('change', function () {
            preset.closest('td').querySelector('details').open = preset.value === 'custom-export';
        });
    }

    document.querySelectorAll('[data-cc-import-map]').forEach(function (mapping) {
        var fields = mapping.closest('tr').querySelectorAll('input[type=checkbox]');
        function update() {
            var supported = mapping.value && ['comic_id', 'last_modified', 'metadata_fingerprint'].indexOf(mapping.value) === -1;
            fields[0].disabled = !supported;
            fields[1].disabled = !supported || !fields[0].checked;
        }
        mapping.addEventListener('change', update);
        fields[0].addEventListener('change', update);
        update();
    });

    var batches = document.querySelector('[data-cc-auto-batches]');
    if (batches) {
        window.setTimeout(function () {
            if (batches.checked && batches.form) {
                batches.form.querySelector('[name=run_batch]').click();
            }
        }, 1200);
    }

    var approvals = document.querySelector('[data-cc-term-approvals]');
    if (approvals) {
        approvals.form.addEventListener('submit', function () {
            var input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'approved_json';
            input.value = JSON.stringify(Array.from(approvals.querySelectorAll('input:checked'), function (term) {
                return term.value;
            }));
            approvals.form.appendChild(input);
            approvals.querySelectorAll('input').forEach(function (term) {
                term.removeAttribute('name');
            });
        });
    }
}());

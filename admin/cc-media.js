document.addEventListener('click', function (event) {
    'use strict';

    var button = event.target.closest('.cc-admin-select-image');
    if (!button || !window.wp || !wp.media) {
        return;
    }
    var input = button.parentElement.querySelector('input');
    var picker = wp.media({ library: { type: 'image' }, multiple: false });
    picker.on('select', function () {
        input.value = picker.state().get('selection').first().id;
    });
    picker.open();
});

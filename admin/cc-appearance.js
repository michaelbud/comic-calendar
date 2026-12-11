(function ($) {
    'use strict';

    var applying = false;
    var preset = $('#cc-preset');
    var fields = $('.cc-color');
    var preview = document.getElementById('cc-appearance-preview');
    var palette = preset.val() === 'monochrome' ? 'monochrome' : 'classic';

    function updateColor(field, value) {
        var property = '--cc-' + $(field).data('key').replace(/_/g, '-');
        if (/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i.test(value)) {
            preview.style.setProperty(property, value);
        } else {
            preview.style.removeProperty(property);
        }
    }

    function edit(field, value) {
        if (!applying) {
            preset.val('custom');
        }
        updateColor(field, value);
    }

    fields.wpColorPicker({
        change: function (_event, ui) { edit(this, ui.color.toString()); },
        clear: function () { edit(this, ''); }
    });

    fields.on('input change', function () { edit(this, this.value); });

    function setColor(field, value) {
        $(field).wpColorPicker('color', value || '');
        field.value = value || '';
        updateColor(field, field.value);
    }

    function apply(name) {
        if (!ccAppearancePresets[name]) {
            return;
        }
        applying = true;
        palette = name;
        fields.each(function () { setColor(this, ccAppearancePresets[name][$(this).data('key')]); });
        preset.val(name);
        applying = false;
    }

    preset.on('change', function () { apply(this.value); });

    $('.cc-reset-field').on('click', function () {
        var key = $(this).data('key');
        var field = document.getElementById('cc-color-' + key);
        setColor(field, ccAppearancePresets[palette][key]);
        preset.val('custom');
    });

    $('#cc-reset-colors').on('click', function () {
        apply('classic');
        Object.keys(ccAppearancePresets.layout).forEach(function (key) {
            var input = document.getElementById('cc-layout-' + key);
            if (input.type === 'checkbox') {
                input.checked = Boolean(ccAppearancePresets.layout[key]);
            } else {
                input.value = ccAppearancePresets.layout[key];
            }
        });
    });
}(jQuery));

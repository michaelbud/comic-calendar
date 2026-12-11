(function ($) {
    'use strict';
    var applying = false, preset = $('#cc-preset'), fields = $('.cc-color');
    function custom() { if (!applying) preset.val('custom'); }
    fields.wpColorPicker({ change: custom, clear: custom });
    fields.on('input change', custom);
    function apply(name) {
        if (!ccAppearancePresets[name]) return;
        applying = true;
        fields.each(function () {
            var field = $(this), color = ccAppearancePresets[name][field.data('key')];
            field.wpColorPicker('color', color || '');
            field.val(color || '');
        });
        preset.val(name);
        applying = false;
    }
    preset.on('change', function () { apply(this.value); });
    $('#cc-reset-colors').on('click', function () { apply('classic'); });
}(jQuery));

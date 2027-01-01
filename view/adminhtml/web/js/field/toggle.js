/**
 * Toggle fields of a rows table: Magento's yes/no switch. The hidden input next to it keeps "1" or "0".
 */
define(['jquery'], function ($) {
    'use strict';

    // rows tables whose listeners are registered, by rendering id
    var bound = {};

    return function (htmlId, id) {
        if (bound[id]) {
            return;
        }
        bound[id] = true;
        $('#' + htmlId + '_container').add('#mageos_row_editor_' + id)
            .on('change', '.mageos-toggle-field > input[type="checkbox"]', function () {
                var value = this.checked ? '1' : '0';

                $(this).siblings('.mageos-toggle-input').val(value).attr('value', value).trigger('change');
            })
            // the value set by the "Edit Row" modal
            .on('changeValue', '.mageos-toggle-input', function () {
                $(this).siblings('input[type="checkbox"]').prop('checked', $(this).val() === '1');
            });
    };
});

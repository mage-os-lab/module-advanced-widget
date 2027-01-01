/**
 * WYSIWYG fields of a rows table (see js/rows.js): a TinyMCE editor per field, in the table and in the "Edit Row"
 * modal (config: the renderer's getWysiwygConfig()).
 */
define([
    'jquery',
    'tinymce',
    'mage/translate',
    'mage/adminhtml/events',
    'mage/adminhtml/wysiwyg/tiny_mce/setup',
    'mage/adminhtml/wysiwyg/widget'
], function ($, tinyMCE) {
    'use strict';

    // the rows control of each rows table, for the window listener (registered once per table)
    var controls = {};

    return function (htmlId, id, control, parameterName, data, index, isModal) {
        var config = control.wysiwygConfig || {};

        controls[htmlId] = control;
        if (!controls[htmlId + ':bound']) {
            controls[htmlId + ':bound'] = true;
            // the "Edit Row" modal was saved: show the new text in the row's editors
            $(window).on('mageos_row_modal_update_customfields_' + htmlId, function (event, values) {
                var detail = values.detail;

                (controls[htmlId].wysiwygFields || []).forEach(function (name) {
                    var $input = controls[htmlId].getRowInput(detail.index, name),
                        editor = $input.length ? tinyMCE.get($input.attr('id')) : null;

                    if (detail[name] === undefined || !$input.length) {
                        return;
                    }
                    if (editor) {
                        editor.setContent(detail[name]);
                    }
                    $input.val(detail[name]);
                });
            });
        }
        (control.wysiwygFields || []).forEach(function (name) {
            var fieldId = (isModal ? 'edit_wysiwyg_' : 'wysiwyg_') + htmlId + '_' + name + '_' + index,
                toggleId = (isModal ? 'modal_toggle_wysiwyg_' : 'toggle_wysiwyg_') + htmlId + '_' + name + '_' + index,
                editor;

            if (!$('#' + fieldId).length) {
                return;
            }
            editor = new window.wysiwygSetup(fieldId, config);
            if (isModal ? config.turn_on_modal === true : config.turn_on === true) {
                editor.wysiwygInstance.turnOn();
            }
            $('#' + toggleId).off('click').on('click', function () {
                editor.toggle();
            });
        });
    };
});

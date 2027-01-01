/**
 * Select fields of a rows table (see js/rows.js): selects the stored option, in the table and in the "Edit Row" modal.
 * The options of a field with `depends_on` are loaded for the value of the other field (js/field/field-options.js).
 */
define([
    'jquery',
    'mage/translate',
    'MageOS_AdvancedWidget/js/field/field-options'
], function ($, $t, fieldOptions) {
    'use strict';

    // the rows control of each rows table, for the window listener (registered once per table)
    var controls = {};

    /**
     * Selects a value. One that isn't an option (any more: deleted from an attribute, for example) is added, so it is
     * kept until another one is selected.
     *
     * @param {jQuery} $select
     * @param {String} value
     * @param {String} [label] of the option that is added
     */
    function selectValue($select, value, label) {
        if (value !== '' && $select.length && !$select.find('option').filter(function () {
            return this.value === value;
        }).length) {
            $select.append(
                $('<option></option>').val(value).text(label || $t('Option "%1" not found').replace('%1', value))
            );
        }
        $select.val(value);
    }

    /**
     * Replaces the options of a select
     *
     * @param {jQuery} $select
     * @param {String} emptyLabel
     * @param {Array} options {id, name, detail: label of the group}
     */
    function setOptions($select, emptyLabel, options) {
        var $group = null;

        $select.empty().append($('<option value=""></option>').text(emptyLabel));
        options.forEach(function (option) {
            if (!option.detail) {
                $group = null;
            } else if (!$group || $group.attr('label') !== option.detail) {
                $group = $('<optgroup></optgroup>').attr('label', option.detail).appendTo($select);
            }
            ($group || $select).append($('<option></option>').val(option.id).text(option.name));
        });
    }

    /**
     * Draws a select with `depends_on` for the value of the other field
     *
     * @param {Object} control
     * @param {jQuery} $select
     * @param {String} value the option to select
     */
    function drawDependent(control, $select, value) {
        var parent = fieldOptions.parentValue(control, $select),
            missing = fieldOptions.missingParent(control, $select),
            known = fieldOptions.find(control, $select, value);

        /**
         * @returns {Boolean} whether the answer is still the one the select needs
         */
        function isCurrent() {
            return fieldOptions.parentValue(control, $select) === parent;
        }

        // the value is there before its options are loaded: saving the form meanwhile keeps it
        setOptions($select, missing ? $t('Select "%1" first.').replace('%1', missing) : parent && $t('Loading...'), []);
        selectValue($select, value, known ? known.name : parent && value);
        if (missing) {
            return;
        }
        fieldOptions.load(control, $select).done(function (options) {
            var selected = String($select.val() || '');

            if (isCurrent()) {
                setOptions($select, '', options);
                selectValue($select, selected);
            }
        }).fail(function () {
            if (isCurrent()) {
                $select.children('option').first().text($t('The options could not be loaded.'));
            }
        });
    }

    /**
     * @param {Object} control
     * @param {jQuery} $select
     * @param {String} value
     */
    function bindDependent(control, $select, value) {
        drawDependent(control, $select, value);
        $select.on('mageosParentChange', function () {
            var hadValue = !!$select.val();

            drawDependent(control, $select, '');
            if (hadValue) {
                // for the fields that depend on this one
                $select.trigger('change');
            }
        }).on('mageosParentWritten', function (event, written) {
            drawDependent(control, $select, String(written || ''));
        });
    }

    /**
     * @param {String} prefix id prefix of the selects: "select_" (table) or "edit_select_" (modal)
     * @param {String} htmlId
     * @param {Object} data the row's values
     * @param {String|Number} index
     */
    function selectValues(prefix, htmlId, data, index) {
        var control = controls[htmlId];

        (control.selectFields || []).forEach(function (name) {
            var $select = $('#' + prefix + htmlId + '_' + name + '_' + index),
                value = String(data[name] === undefined || data[name] === null ? '' : data[name]);

            if (!$select.length) {
                return;
            }
            if (fieldOptions.isDependent(control, name)) {
                fieldOptions.rememberSaved(control, name, data);
                bindDependent(control, $select, value);
            } else if (value !== '') {
                selectValue($select, value);
            }
        });
    }

    return function (htmlId, id, control, parameterName, data, index, isModal) {
        controls[htmlId] = control;
        if (!controls[htmlId + ':bound']) {
            controls[htmlId + ':bound'] = true;
            // the modal's form is rendered (before it opens, so a value chosen meanwhile is not overwritten)
            $(window).on('mageos_row_modal_edit_' + htmlId, function (event, edit) {
                selectValues('edit_select_', htmlId, edit.data, edit.index);
            });
        }
        if (!isModal) {
            selectValues('select_', htmlId, data, index);
        }
    };
});

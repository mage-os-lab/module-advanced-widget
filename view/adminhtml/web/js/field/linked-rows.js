/**
 * Row fields of a rows table: links to rows of another rows table of the same widget form. The input keeps the
 * ids of the linked rows (the `_id` every row has, see js/rows.js).
 *
 * The other table is read from the form: a row that was just added can be linked, a changed name shows at once, and
 * deleting a row removes the links to it.
 */
define([
    'jquery',
    'mage/translate',
    'MageOS_AdvancedWidget/js/field/selection-list',
    'MageOS_AdvancedWidget/js/row-selection'
], function ($, $t, selectionList, rowSelection) {
    'use strict';

    /**
     * @param {jQuery} $input input of a row field
     * @param {jQuery} $form
     * @returns {jQuery} the rows of the table the field links to
     */
    function sourceRows($input, $form) {
        return $form.find('tbody[data-rows-parameter]').filter(function () {
            return $(this).attr('data-rows-parameter') === $input.attr('data-source');
        }).children('tr');
    }

    /**
     * What is shown of a row: its "source_label" field (or the first text field), or its position when that is empty
     *
     * @param {HTMLElement} row
     * @param {Number} position
     * @param {String} field
     * @returns {{id: String, name: String, detail: String, image: String}}
     */
    function describe(row, position, field) {
        var $inputs = $(row).find('input, select, textarea'),
            $label = field ? $inputs.filter(function () {
                return $(this).attr('data-field') === field;
            }) : $inputs.filter('input[type="text"][data-field]').first(),
            name = $label.is('select') ? $label.find('option:selected').text() : $label.val();

        return {
            id: String($inputs.filter('[data-field="_id"]').val() || ''),
            name: String(name || '').trim() || $t('Row %1').replace('%1', position + 1),
            detail: '',
            image: ''
        };
    }

    /**
     * @param {jQuery} $input
     * @param {jQuery} $form
     * @returns {Array} the rows that can be linked
     */
    function choicesOf($input, $form) {
        return sourceRows($input, $form).map(function (position) {
            return describe(this, position, $input.attr('data-source-label'));
        }).get();
    }

    /**
     * @param {String} type name of the customFields item in etc/adminhtml/di.xml
     * @param {Boolean} single one row instead of several
     * @returns {Function} the component of the field type
     */
    return function (type, single) {
        return selectionList({
            type: type,
            single: single,
            buttonLabel: $t('Select Rows'),
            removeLabel: $t('Remove link'),
            notFoundLabel: $t('Row not found'),
            find: function (id, $input, $form) {
                return choicesOf($input, $form).filter(function (row) {
                    return row.id === id;
                })[0];
            },
            watch: function ($form, refresh, remove) {
                var timer = null;

                // the rows of a form are added one by one, and a name is typed letter by letter: draw once
                $form.on('mageosRowsChange input change changeValue sortupdate', 'tbody[data-rows-parameter]',
                    function (event, change) {
                        if (change && change.deleted) {
                            remove(change.deleted, $(this).attr('data-rows-parameter'));
                        }
                        clearTimeout(timer);
                        timer = setTimeout(refresh, 50);
                    });
            },
            createSelection: function (control, selection) {
                return rowSelection({
                    single: single,
                    title: function () {
                        return selection.input().attr('data-button-label');
                    },
                    choices: function () {
                        return choicesOf(selection.input(), selection.form());
                    },
                    selected: selection.selected,
                    apply: selection.apply
                });
            }
        });
    };
});

/**
 * Select fields with `searchable` or `multiple` of a rows table: the options in a slide-out with a search
 * (js/row-selection.js), the selected ones as a list.
 */
define([
    'mage/translate',
    'MageOS_AdvancedWidget/js/field/field-options',
    'MageOS_AdvancedWidget/js/field/selection-list',
    'MageOS_AdvancedWidget/js/row-selection'
], function ($t, fieldOptions, selectionList, rowSelection) {
    'use strict';

    /**
     * @param {String} type name of the customFields item in etc/adminhtml/di.xml
     * @param {Boolean} single one option instead of several
     * @returns {Function} the component of the field type
     */
    return function (type, single) {
        return selectionList({
            type: type,
            single: single,
            buttonLabel: $t('Select'),
            removeLabel: $t('Remove'),
            notFoundLabel: $t('Option "%1" not found'),
            remember: fieldOptions.rememberSaved,
            find: function (id, $input, $form, control) {
                return fieldOptions.find(control, $input, id);
            },
            createSelection: function (control, selection) {
                return rowSelection({
                    single: single,
                    title: function () {
                        return selection.input().attr('data-button-label');
                    },
                    choices: function () {
                        return fieldOptions.load(control, selection.input());
                    },
                    emptyText: function () {
                        var parent = fieldOptions.missingParent(control, selection.input());

                        return parent ? $t('Select "%1" first.').replace('%1', parent) : $t('There are no options.');
                    },
                    noMatchText: $t('No options found.'),
                    selected: selection.selected,
                    apply: selection.apply
                });
            }
        });
    };
});

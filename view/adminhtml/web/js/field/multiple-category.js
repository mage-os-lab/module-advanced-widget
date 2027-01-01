/**
 * Category fields with `multiple` of a rows table: several categories in one row, selected in the category tree with checkboxes
 */
define([
    'mage/translate',
    'MageOS_AdvancedWidget/js/field/selection-list',
    'MageOS_AdvancedWidget/js/category-selection'
], function ($t, selectionList, categorySelection) {
    'use strict';

    return selectionList({
        type: 'multipleCategoryFields',
        buttonLabel: $t('Select Categories'),
        removeLabel: $t('Delete category'),
        notFoundLabel: $t('Category ID %1 not found'),
        createSelection: function (control, selection) {
            return categorySelection({
                url: control.categoryTreeUrl,
                title: $t('Select Categories'),
                buttonLabel: $t('Apply selection (%1)'),
                single: false,
                selected: selection.selected,
                apply: selection.apply
            });
        }
    });
});

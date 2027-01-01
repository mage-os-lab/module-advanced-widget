/**
 * Category fields of a rows table: one category, selected in the category tree
 */
define([
    'mage/translate',
    'MageOS_AdvancedWidget/js/field/selection-list',
    'MageOS_AdvancedWidget/js/category-selection'
], function ($t, selectionList, categorySelection) {
    'use strict';

    return selectionList({
        type: 'categoryFields',
        single: true,
        buttonLabel: $t('Select Category'),
        removeLabel: $t('Delete category'),
        notFoundLabel: $t('Category ID %1 not found'),
        createSelection: function (control, selection) {
            return categorySelection({
                url: control.categoryTreeUrl,
                title: $t('Select Category'),
                single: true,
                selected: selection.selected,
                apply: selection.apply
            });
        }
    });
});

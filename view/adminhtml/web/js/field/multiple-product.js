/**
 * Product fields with `multiple` of a rows table: several products in one row, selected in the product grid with checkboxes
 */
define([
    'mage/translate',
    'MageOS_AdvancedWidget/js/field/selection-list',
    'MageOS_AdvancedWidget/js/product-selection'
], function ($t, selectionList, productSelection) {
    'use strict';

    return selectionList({
        type: 'multipleProductFields',
        buttonLabel: $t('Select Products'),
        removeLabel: $t('Delete product'),
        notFoundLabel: $t('Product ID %1 not found'),
        createSelection: function (control, selection) {
            return productSelection({
                url: control.productGridUrl,
                title: $t('Select Products'),
                buttonLabel: $t('Apply selection (%1)'),
                allowEmpty: true,
                selected: selection.selected,
                apply: function (products) {
                    selection.apply(products.map(function (product) {
                        // products that were selected before have their detail already
                        return {
                            id: product.id,
                            name: product.name,
                            detail: product.detail || product.sku || '',
                            image: product.image
                        };
                    }));
                }
            });
        }
    });
});

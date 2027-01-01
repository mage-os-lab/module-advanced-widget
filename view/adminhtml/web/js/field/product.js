/**
 * Product fields of a rows table (see js/rows.js): a "Select Product" button opening the product grid of the table
 * (Block\Adminhtml\Product\Widget\Chooser::getMainFormHtml()), and the chosen product's name, SKU and image.
 */
define(['jquery', 'mage/translate', 'Magento_Ui/js/modal/modal'], function ($, $t) {
    'use strict';

    // the input waiting for a product, per product grid (one grid per rows table)
    var targets = {};

    // what is shown of the products, by id
    var known = {};

    /**
     * @param {jQuery} $input
     * @returns {jQuery}
     */
    function preview($input) {
        return $input.nextAll('.file-uploader-preview');
    }

    /**
     * Shows the product a field has. Only this field: a product chosen in the "Edit Row" modal is not in the row until the
     * modal is saved.
     *
     * @param {jQuery} $input
     */
    function draw($input) {
        var id = $input.val(),
            product = known[id] || {name: id, detail: '', image: ''},
            $preview = preview($input);

        $preview.find('.preview-name').text(product.name);
        $preview.find('.preview-sku').text(product.detail);
        if (product.image) {
            $preview.find('.preview-image').attr('src', product.image).show();
        } else {
            $preview.find('.preview-image').removeAttr('src').hide();
        }
        $preview.toggle(id !== '');
    }

    /**
     * Writes the product the user chose, or '' for none
     *
     * @param {jQuery} $input
     * @param {String} id
     */
    function choose($input, id) {
        $input.val(id).attr('value', id);
        draw($input);
        $input.trigger('change');
    }

    /**
     * The product grid of a rows table, as a slide-out (created once)
     *
     * @param {String} id
     * @returns {jQuery}
     */
    function productGrid(id) {
        var $grid = $('#mageos_modal_product_selection_' + id);

        if (!$grid.data('mageosModal')) {
            $grid.data('mageosModal', true).modal({type: 'slide', responsive: true, innerScroll: true, title: $t('Select Product'), buttons: []});
            // a row of the grid was clicked (Chooser::getRowClickCallback())
            $(window).off('mageos_product_rows_selection' + id).on('mageos_product_rows_selection' + id, function (event) {
                var detail = event.originalEvent.detail;

                if (targets[id]) {
                    known[detail.id] = {name: detail.name, detail: detail.sku, image: detail.image};
                    choose(targets[id], detail.id);
                }
                $grid.modal('closeModal');
            });
        }

        return $grid;
    }

    /**
     * @param {jQuery} $input
     * @param {String} id
     */
    function bindInput($input, id) {
        $input.prev().off('click').on('click', function () {
            targets[id] = $input;
            productGrid(id).modal('openModal');
        });
        preview($input).find('button.action-remove').first().off('click').on('click', function () {
            choose($input, '');
        });
        // the value set by the "Edit Row" modal
        $input.off('changeValue.mageosProduct').on('changeValue.mageosProduct', function () {
            draw($input);
        });
    }

    return function (htmlId, id, control, parameterName, data, index, isModal) {
        (control.productFields || []).forEach(function (name) {
            var $input = $('#' + (isModal ? 'edit_' : '') + name + '_' + htmlId + '_' + name + '_' + index);

            if (!$input.length) {
                return;
            }
            // the modal shows the products of the table, which are known already
            if (!isModal) {
                (data[name + ':items'] || []).forEach(function (product) {
                    known[product.id] = product;
                });
            }
            draw($input);
            bindInput($input, id);
        });
    };
});

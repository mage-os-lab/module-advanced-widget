/**
 * The product grid with checkboxes, as a slide-out, to select several products: for "Add Products" of a rows table (a
 * row for each product, see js/rows.js), for its product fields with `multiple` (js/field/multiple-product.js) and for
 * the one product of a link (js/field/link.js). The products are given in the order they were ticked.
 *
 * The grid is requested each time the slide-out opens and removed when it closes, so the widget form loads no extra
 * grid and two rows tables on a page never have two grids with the same checkbox ids.
 */
define(['jquery', 'mage/translate', 'Magento_Ui/js/modal/modal'], function ($, $t) {
    'use strict';

    var CHECKBOX = 'tbody input[name="in_products"]';

    /**
     * @param {Object} options
     * @param {String} options.url the product grid
     * @param {String} options.title
     * @param {Boolean} [options.single] one product: a click on it applies it and closes the slide-out
     * @param {String} [options.buttonLabel] needed without `single`, with %1 for the number of ticked products
     * @param {Function} options.apply called with the list of ticked products ({id, sku, name, image})
     * @param {Function} [options.selected] gives the products that are ticked when the slide-out opens
     * @param {Function} [options.existingIds] gives the ids of the products already in the rows (they can't be ticked)
     * @param {Boolean} [options.allowEmpty] whether the button also works without a ticked product
     * @returns {Function} opens the slide-out
     */
    return function (options) {
        var $dialog = null,
            // ticked products in the order they were ticked: the grid only has the ones of its current page
            selected = [],
            existing = [],
            request = null;

        /**
         * @param {String} id
         * @returns {Number} position in the ticked products, -1 when not ticked
         */
        function position(id) {
            return selected.findIndex(function (product) {
                return product.id === id;
            });
        }

        /**
         * Shows the number of ticked products on the button
         */
        function updateButton() {
            if (options.single) {
                return;
            }
            $dialog.closest('.modal-slide').find('.mageos-product-selection-apply')
                .prop('disabled', selected.length === 0 && !options.allowEmpty)
                .find('span').text(options.buttonLabel.replace('%1', selected.length));
        }

        /**
         * Ticks the products of the current grid page that are selected or already in the rows
         */
        function showSelection() {
            if (options.single) {
                // "Select All"
                $dialog.find('thead input[type="checkbox"]').prop('disabled', true);
            }
            $dialog.find(CHECKBOX).each(function () {
                var isExisting = existing.indexOf(this.value) !== -1;

                this.checked = isExisting || position(this.value) !== -1;
                this.disabled = isExisting;
                $(this).closest('tr').attr('title', isExisting ? $t('Already in the rows') : null);
            });
        }

        /**
         * @param {String} id
         * @param {jQuery} $row
         * @returns {{id: String, sku: String, name: String, image: String}} the product of a row of the grid
         */
        function readProduct(id, $row) {
            return {
                id: id,
                sku: $row.find('td.col-sku').text().trim(),
                name: $row.find('td.col-product').text().trim(),
                image: $row.find('td.col-image img').attr('src') || ''
            };
        }

        /**
         * A checkbox changed: by a click, a click on its row or "Select All"
         */
        function onChange() {
            var $row = $(this).closest('tr'),
                index = position(this.value);

            if (this.disabled) {
                // "Select All" changes the disabled ones too
                this.checked = true;

                return;
            }
            if (options.single) {
                options.apply([readProduct(this.value, $row)]);
                $dialog.modal('closeModal');

                return;
            }
            if (this.checked && index === -1) {
                selected.push(readProduct(this.value, $row));
            } else if (!this.checked && index !== -1) {
                selected.splice(index, 1);
            }
            updateButton();
        }

        /**
         * A click anywhere on a product toggles its checkbox
         *
         * @param {jQuery.Event} event
         */
        function onRowClick(event) {
            var $checkbox = $(this).find('input[name="in_products"]');

            if (!$(event.target).closest('input, label, a, button').length && !$checkbox.prop('disabled')) {
                $checkbox.prop('checked', !$checkbox.prop('checked')).trigger('change');
            }
        }

        /**
         * Creates the slide-out once
         */
        function createDialog() {
            $dialog = $('<div class="mageos-product-selection"></div>')
                .on('change', CHECKBOX, onChange)
                .on('click', 'tbody tr', onRowClick)
                // after every load of the grid: filter, sort order, page
                .on('gridinit', showSelection);
            $dialog.modal({
                type: 'slide',
                responsive: true,
                innerScroll: true,
                title: options.title,
                closed: function () {
                    if (request) {
                        request.abort();
                    }
                    $dialog.empty();
                },
                buttons: options.single ? [] : [{
                    text: '',
                    class: 'action-primary mageos-product-selection-apply',
                    click: function () {
                        var products = selected;

                        // a double click must not add them twice
                        selected = [];
                        updateButton();
                        options.apply(products);
                        this.closeModal();
                    }
                }]
            });
        }

        return function () {
            if (!$dialog) {
                createDialog();
            }
            selected = options.selected ? options.selected() : [];
            existing = options.existingIds ? options.existingIds() : [];
            updateButton();
            $dialog.modal('openModal');
            request = $.ajax({
                url: options.url,
                method: 'POST',
                dataType: 'html',
                data: {'form_key': window.FORM_KEY},
                showLoader: true
            }).done(function (html) {
                $dialog.html(html);
                showSelection();
            }).fail(function (xhr, status) {
                if (status !== 'abort') {
                    $dialog.empty().append($('<div class="message message-error error"></div>').text(
                        $t('The products could not be loaded. Please try again.')
                    ));
                }
            }).always(function () {
                request = null;
            });
        };
    };
});

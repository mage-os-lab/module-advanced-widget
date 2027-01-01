/**
 * The rows table of a repeatable widget parameter (Block\Adminhtml\Renderer\Repeatable, renderer.phtml) and its
 * "Edit Row" modal.
 *
 * Custom field types (the "customFields" of the renderer in etc/adminhtml/di.xml) each have a component: a function
 * called with (htmlId, uniqId, control, parameterName, data, index, isModal, modal) for every row added to the table
 * (isModal false) and every time the "Edit Row" modal opens (isModal true, after the modal's form is rendered). `control`
 * is the object below; `control[<customFieldName>]` lists the names of the row fields of that type.
 *
 * Every row has an id that never changes (`_id`, saved with the row), so other rows can link to it (js/field/linked-rows.js).
 * `data-id` is the index of the row in this form only.
 *
 * The row templates get `data`, the values by field name, and `rowIndex`. The index is not part of the values, because a
 * field can be called "index" too. Templates written for 1.x use `data.index`: it is there when no field has this name.
 *
 * The event `mageosRowsChange` is triggered on the table body when a row was added, changed in the modal or deleted
 * ({deleted: its id}).
 *
 * Events on window, for custom field components:
 * - `mageos_row_modal_edit_<htmlId>` {modal, data, index}: the modal's form is rendered (before it opens), with the
 *   row's values
 * - `mageos_row_modal_update_customfields_<htmlId>` {index, detail: {<field>: value...}}: the modal was saved and the
 *   values were written to the row (`detail` also has `index` and `parameterName`, unless a field has this name)
 */
define([
    'jquery',
    'mage/template',
    'mage/translate',
    'require',
    'MageOS_AdvancedWidget/js/product-selection',
    'MageOS_AdvancedWidget/js/form-errors',
    'MageOS_AdvancedWidget/js/loader',
    'MageOS_AdvancedWidget/js/field/field-options',
    'MageOS_AdvancedWidget/js/visible-if',
    'MageOS_AdvancedWidget/js/row-validation',
    'Magento_Ui/js/modal/modal',
    'jquery-ui-modules/sortable',
    'mage/validation',
    'prototype',
    'mage/adminhtml/form',
    'mage/adminhtml/browser'
], function ($, mageTemplate, $t, require, productSelection, formErrors, loader, fieldOptions, visibleIf, rowValidation) {
    'use strict';

    /**
     * The field of a row input: "parameters[items][3][title]" gives "title"
     *
     * @param {String} name
     * @returns {String}
     */
    function fieldOf(name) {
        return name ? name.split('[').pop().split(']')[0] : '';
    }

    /**
     * @returns {String} a new row id, e.g. "r3f9a1c2b5d" (starts with a letter: also usable as an HTML id)
     */
    function createRowId() {
        return 'r' + Array.prototype.map.call(window.crypto.getRandomValues(new Uint8Array(5)), function (byte) {
            return ('0' + byte.toString(16)).slice(-2);
        }).join('');
    }

    /**
     * PHP writes a map without entries as `[]`. An array has the methods Prototype adds to all arrays ("first", "last",
     * "size"...), which would be taken for row fields with these names.
     *
     * @param {Object|Array} map
     * @returns {Object}
     */
    function toMap(map) {
        return Array.isArray(map) ? {} : map;
    }

    /**
     * @param {Object} config see Repeatable::getRowsConfig()
     */
    return function (config) {
        var htmlId = config.htmlId,
            $field = $('#repeatable_widget_' + htmlId),
            $container = $('#' + htmlId + '_container'),
            $editor = $('#' + config.editorId),
            rowTemplate = mageTemplate(config.rowTemplate),
            editTemplate = mageTemplate(config.editTemplate),
            components = [],
            showFields = visibleIf(toMap(config.visibleIf)),
            setRules = rowValidation({
                rules: toMap(config.validation.rules),
                messages: toMap(config.validation.messages)
            }),
            newRow = toMap(config.newRow),
            // the row open in the "Edit Row" modal: {data, index}
            editing = null,
            control;

        /**
         * @param {String} name
         * @param {Number|String} index
         * @param {String} field
         * @returns {jQuery} the input of a field of a table row
         */
        function rowInput(name, index, field) {
            return $container.find('[name="parameters[' + name + '][' + index + '][' + field + ']"]');
        }

        /**
         * @param {String} [id] the stored id of the row
         * @returns {String} the id, or a new one for a new row, a row saved without id, or an id used by another row
         */
        function rowId(id) {
            var isFree = /^[\w-]+$/.test(id || '') && !$container.find('input[data-field="_id"]').filter(function () {
                return $(this).val() === id;
            }).length;

            return isFree ? id : createRowId();
        }

        /**
         * @returns {Array} ids of the products in the field "Add Products" fills
         */
        function productIds() {
            return $container.find('input[data-field="' + config.addProductsField + '"]').map(function () {
                return $(this).val() || null;
            }).get();
        }

        /**
         * Adds a row for each product ticked in "Add Products"
         *
         * @param {Array} products {id, sku, name, image} of each product
         */
        function addProductRows(products) {
            var field = config.addProductsField;

            products.forEach(function (product) {
                var values = {};

                values[field] = product.id;
                values[field + ':items'] = [
                    {id: product.id, name: product.name, detail: product.sku, image: product.image}
                ];
                control.addItem($.extend({}, newRow, values));
            });
        }

        /**
         * Shows and hides the fields with `visible_if` and gives the visible ones their `validate` rules
         *
         * @param {jQuery} $scope a row of the table or the form of the modal
         */
        function refreshFields($scope) {
            showFields($scope);
            setRules($scope);
        }

        /**
         * Calls every custom field component for a row of the table or for the open modal
         */
        function callComponents(data, index, isModal, modal) {
            components.forEach(function (component) {
                component(htmlId, config.uniqId, control, config.parameterName, data, index, isModal, modal);
            });
        }

        /**
         * The "Edit Row" modal, created once: jQuery UI keeps the options of the first call, so the callbacks read the
         * row being edited from `editing`
         */
        function createModal() {
            if ($editor.data('mageModal')) {
                return;
            }
            $editor.modal({
                type: 'slide',
                responsive: true,
                innerScroll: true,
                title: $t('Edit Row'),
                modalClass: 'repeatable_widget_edit_modal',
                opened: function () {
                    callComponents(editing.data, editing.index, true, this);
                    if (editing.isInvalid) {
                        $editor.children('form').validation('isValid');
                    }
                },
                closed: function () {
                    $(this).html('');
                },
                buttons: [{
                    text: $t('Save'),
                    class: 'action-default scalable action-primary add-widget',
                    click: function () {
                        if ($editor.children('form').validation('isValid')) {
                            control.updateItem(editing.index, $editor);
                            this.closeModal();
                        }
                    }
                }]
            });
        }

        control = {
            uploadImageUrl: config.uploadImageUrl,
            mediaUrl: config.mediaUrl,
            productGridUrl: config.productGridUrl,
            categoryTreeUrl: config.categoryTreeUrl,
            // for link fields (js/field/link.js)
            cmsPages: config.cmsPages,
            optionsUrl: config.optionsUrl,
            // where the options of select fields come from (js/field/field-options.js)
            fieldOptions: toMap(config.fieldOptions),
            wysiwygConfig: config.wysiwygConfig,
            // index of the next row: never reused, a deleted row's fields are gone but other rows keep their index
            nextIndex: 0,

            /**
             * For custom field components: "Insert Widget" keeps the form of the widget type chosen before, so the page can
             * have other inputs with the same name
             *
             * @param {Number|String} index
             * @param {String} field
             * @returns {jQuery} the input of a field of a row in this table
             */
            getRowInput: function (index, field) {
                return rowInput(config.parameterName, index, field);
            },

            /**
             * @param {Object} [values] the stored values of the row
             */
            addItem: function (values) {
                var index = this.nextIndex,
                    data = $.extend({index: index}, toMap(config.emptyRow), values || {});

                data._id = rowId(data._id);
                $container.append(rowTemplate({data: data, rowIndex: index}));
                callComponents(data, index, false, null);
                refreshFields($container.children('tr').last());
                this.nextIndex++;
                $container.trigger('mageosRowsChange');

                return false;
            },

            /**
             * @param {jQuery} $row
             */
            editItem: function ($row) {
                var index = String($row.attr('data-id')),
                    data = {index: index, parameterName: config.parameterName};

                $row.find('input, select, textarea').each(function () {
                    var field = fieldOf($(this).attr('name'));

                    if (field) {
                        data[field] = $(this).val();
                    }
                });
                // the row has fields the last save refused: the modal shows them
                editing = {data: data, index: index, isInvalid: $row.find('.mageos-row-error').length > 0};
                // first: it moves the editor out of the widget form, in which the browser ignores a second <form>
                createModal();
                $editor.html(editTemplate({data: data, rowIndex: index}));
                $editor.children('form').mage('validation', {});
                formErrors($editor.children('form'));
                $(window).trigger('mageos_row_modal_edit_' + htmlId, {modal: $editor, data: data, index: index});
                refreshFields($editor.children('form'));
                $editor.modal('openModal');

                return false;
            },

            /**
             * Writes the values of the "Edit Row" modal to the row of the table
             *
             * @param {String} index
             * @param {jQuery} $form
             */
            updateItem: function (index, $form) {
                var values = {},
                    $row;

                $form.find('input, select, textarea').each(function () {
                    var field = fieldOf($(this).data('name'));

                    if (field) {
                        values[field] = $(this).val();
                    }
                });
                Object.keys(values).forEach(function (field) {
                    var $input = rowInput(config.parameterName, index, field),
                        value = values[field];

                    $input.val(value);
                    if (!$input.is('textarea')) {
                        $input.attr('value', value);
                    }
                    $input.trigger({type: 'changeValue', value: value});
                });
                $(window).trigger('mageos_row_modal_update_customfields_' + htmlId, {
                    index: index,
                    detail: $.extend({parameterName: config.parameterName, index: index}, values)
                });
                $row = $container.children('tr').filter(function () {
                    return $(this).attr('data-id') === String(index);
                });
                refreshFields($row);
                // the modal only saves valid values
                $row.find('.mageos-row-error, label.mage-error').remove().end().find('.mage-error').removeClass('mage-error');
                $container.trigger('mageosRowsChange');
            },

            /**
             * @param {jQuery} $row
             */
            deleteItem: function ($row) {
                var id = $row.find('input[data-field="_id"]').val();

                $row.remove();
                $container.trigger('mageosRowsChange', {deleted: id});

                return false;
            }
        };
        $container
            .on('click', '.action-delete', function () {
                return control.deleteItem($(this).closest('tr'));
            })
            .on('click', '.mageos-rows-edit, .mageos-rows-edit-invalid', function () {
                return control.editItem($(this).closest('tr'));
            })
            .add($editor).on('change', 'input, select, textarea', function () {
                refreshFields($(this).closest('tr[data-id], form'));
            });
        $container.sortable({handle: '.order-handle', axis: 'y'});
        formErrors($field.closest('form'));
        fieldOptions.watch(htmlId, config.editorId, control);

        require(config.components.map(function (component) {
            return component.component;
        }).concat(config.validation.scripts), function () {
            var loaded = arguments;

            config.components.forEach(function (component, i) {
                control[component.name] = component.fields;
                components.push(loaded[i]);
            });
            loader.each(config.rows, function (row) {
                control.addItem(row);
            }, function () {
                return document.contains($container[0]);
            }).done(ready).fail(function () {
                loader.fail($field);
            });
        }, function (error) {
            console.error(error);
            loader.fail($field);
        });

        /**
         * All rows are in the table: the buttons work and the form can be saved
         */
        function ready() {
            $field.find('.col-actions-add button').not('.mageos-rows-add-products').on('click', function () {
                return control.addItem(newRow);
            });
            if (config.addProductsField) {
                $field.find('.mageos-rows-add-products').on('click', productSelection({
                    url: config.productGridUrl,
                    title: $t('Add Products'),
                    buttonLabel: $t('Add selected (%1)'),
                    existingIds: productIds,
                    apply: addProductRows
                }));
            }
            loader.done($field);
            $container.trigger('mageosRowsChange');
        }

        return control;
    };
});

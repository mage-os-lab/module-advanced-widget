/**
 * Link fields of a rows table: a CMS page, a category, a product or a typed URL, and whether it opens in a new tab.
 *
 * The hidden input keeps all of it, `[blank:]<type>:<target>` ("category:12", "blank:url:https://example.com", see
 * Model\LinkParser), and the field is always drawn from it. A type without a target ("category:") can't be saved.
 */
define([
    'jquery',
    'mage/translate',
    'MageOS_AdvancedWidget/js/category-selection',
    'MageOS_AdvancedWidget/js/product-selection',
    'MageOS_AdvancedWidget/js/row-selection',
    'mage/validation'
], function ($, $t, categorySelection, productSelection, rowSelection) {
    'use strict';

    var NEW_TAB = 'blank:',
        BUTTONS = {
            page: $t('Select Page'),
            category: $t('Select Category'),
            product: $t('Select Product')
        },
        NOT_FOUND = {
            page: $t('Page ID %1 not found'),
            category: $t('Category ID %1 not found'),
            product: $t('Product ID %1 not found')
        },
        // what is shown of the pages, categories and products so far, by "<type>:<id>"
        known = {},
        // rows tables whose listeners are registered, by rendering id
        bound = {};

    // the input has the class "mageos-link", which applies the rule
    $.validator.addMethod('mageos-link', function (value) {
        return !/^(blank:)?[a-z]+:\s*$/.test(value);
    }, $t('Select or enter where the link goes.'));

    /**
     * @param {String} value
     * @returns {{type: String, target: String, newTab: Boolean}}
     */
    function parse(value) {
        var isNewTab = value.indexOf(NEW_TAB) === 0,
            link = isNewTab ? value.slice(NEW_TAB.length) : value,
            position = link.indexOf(':');

        return {
            type: position === -1 ? '' : link.slice(0, position),
            target: link.slice(position + 1),
            newTab: isNewTab
        };
    }

    /**
     * @param {jQuery} $input
     * @returns {{type: String, target: String, newTab: Boolean}}
     */
    function linkOf($input) {
        return parse(String($input.val() || ''));
    }

    /**
     * @param {HTMLElement} element
     * @returns {jQuery} the hidden input of the field an element is in
     */
    function inputOf(element) {
        return $(element).closest('.mageos-link-field').children('.mageos-link-input');
    }

    /**
     * Draws a field from the value of its input
     *
     * @param {jQuery} $input
     */
    function draw($input) {
        var $field = $input.closest('.mageos-link-field'),
            link = linkOf($input),
            isEntity = BUTTONS.hasOwnProperty(link.type),
            entity = known[link.type + ':' + link.target];

        $field.children('.mageos-link-type').val(link.type);
        $field.children('.mageos-link-url').toggle(link.type === 'url').val(link.type === 'url' ? link.target : '');
        $field.children('.mageos-link-select').toggle(isEntity).children('span').text(BUTTONS[link.type] || '');
        $field.children('.mageos-link-blank').toggle(link.type !== '')
            .children('input').prop('checked', link.newTab);
        $field.children('.mageos-selection-list').empty().append(isEntity && link.target ? $('<li></li>').append(
            entity && entity.image ? $('<img alt="" width="30" height="30"/>').attr('src', entity.image) : null,
            $('<span class="mageos-selection-name"></span>')
                .text(entity ? entity.name : NOT_FOUND[link.type].replace('%1', link.target))
                .append($('<small></small>').text(entity ? entity.detail : ''))
        ) : null);
    }

    /**
     * Changes a part of the link
     *
     * @param {jQuery} $input
     * @param {Object} changes
     */
    function update($input, changes) {
        var link = $.extend(linkOf($input), changes),
            value = link.type ? (link.newTab ? NEW_TAB : '') + link.type + ':' + link.target : '';

        $input.val(value).attr('value', value);
        if (link.target) {
            // the message of a field without a link
            $input.removeClass('mage-error').siblings('label.mage-error').remove();
        }
        $input.trigger('change');
    }

    /**
     * The slide-outs of a rows table
     *
     * @param {Object} control
     * @returns {{open: Function}}
     */
    function createPicker(control) {
        var $input = $(),
            dialogs = {};

        /**
         * @param {String} type
         * @returns {Object} the options all slide-outs have
         */
        function optionsFor(type) {
            return {
                single: true,
                title: type === 'page' ? function () {
                    return BUTTONS.page;
                } : BUTTONS[type],
                selected: function () {
                    var id = linkOf($input).target;

                    return id ? [$.extend({name: id}, known[type + ':' + id], {id: id})] : [];
                },
                apply: function (entities) {
                    var entity = entities[0];

                    if (entity) {
                        known[type + ':' + entity.id] = {
                            name: entity.name,
                            detail: entity.detail || entity.sku || '',
                            image: entity.image || ''
                        };
                        update($input, {target: String(entity.id)});
                        draw($input);
                    }
                }
            };
        }

        /**
         * @param {String} type
         * @returns {Function} opens the slide-out
         */
        function createDialog(type) {
            switch (type) {
                case 'page':
                    return rowSelection($.extend(optionsFor(type), {
                        choices: function () {
                            return control.cmsPages;
                        },
                        noMatchText: $t('No pages found.')
                    }));
                case 'category':
                    return categorySelection($.extend(optionsFor(type), {url: control.categoryTreeUrl}));
                default:
                    return productSelection($.extend(optionsFor(type), {url: control.productGridUrl}));
            }
        }

        return {
            /**
             * @param {jQuery} $target the input to select something for
             */
            open: function ($target) {
                var type = linkOf($target).type;

                $input = $target;
                dialogs[type] = dialogs[type] || createDialog(type);
                dialogs[type]();
            }
        };
    }

    /**
     * Registers the listeners of a rows table, for its rows and its "Edit Row" modal
     *
     * @param {String} htmlId
     * @param {String} id
     * @param {Object} control
     */
    function bind(htmlId, id, control) {
        var picker = createPicker(control);

        control.cmsPages.forEach(function (page) {
            known['page:' + page.id] = {name: page.name, detail: page.detail, image: ''};
        });
        $('#' + htmlId + '_container').add('#mageos_row_editor_' + id)
            .on('change', '.mageos-link-type', function () {
                update(inputOf(this), {type: this.value, target: ''});
                draw(inputOf(this));
            })
            .on('input change', '.mageos-link-url', function () {
                update(inputOf(this), {target: this.value.trim()});
            })
            .on('change', '.mageos-link-blank input', function () {
                update(inputOf(this), {newTab: this.checked});
            })
            .on('click', '.mageos-link-select', function () {
                picker.open(inputOf(this));
            })
            // the value set by the "Edit Row" modal
            .on('changeValue', '.mageos-link-input', function () {
                draw($(this));
            });
        // the modal's form is rendered
        $(window).on('mageos_row_modal_edit_' + htmlId, function (event, edit) {
            edit.modal.find('.mageos-link-input').each(function () {
                draw($(this));
            });
        });
    }

    return function (htmlId, id, control, parameterName, data, index, isModal) {
        if (isModal || !(control.linkFields || []).length) {
            return;
        }
        if (!bound[id]) {
            bound[id] = true;
            bind(htmlId, id, control);
        }
        control.linkFields.forEach(function (name) {
            (data[name + ':items'] || []).forEach(function (entity) {
                known[entity.id] = entity;
            });
        });
        $('#' + htmlId + '_container').children('tr[data-id="' + index + '"]').find('.mageos-link-input').each(function () {
            draw($(this));
        });
    };
});

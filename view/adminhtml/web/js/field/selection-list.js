/**
 * Row fields that keep the ids of selected entities (the types with `multiple`, options): a button that opens a
 * slide-out to select them, the input with their ids in order ("12,45,7"), and the list of them to reorder (drag) or
 * remove.
 *
 * Gives the component of a custom field type (see js/rows.js). The renderer adds what the list shows of the saved
 * entities as `<field>:items` ({id, name, detail, image}, see Repeatable::getValues()).
 */
define([
    'jquery',
    'mage/translate',
    'MageOS_AdvancedWidget/js/widget-fieldset',
    'jquery-ui-modules/sortable'
], function ($, $t, widgetFieldset) {
    'use strict';

    /**
     * @param {jQuery} $input
     * @param {Boolean} single the whole value is the id (that of an option can contain a comma)
     * @returns {Array} ids, in order
     */
    function readIds($input, single) {
        var value = String($input.val() || '');

        return single ? [value].filter(Boolean) : value.split(',').map(function (id) {
            return id.trim();
        }).filter(Boolean);
    }

    /**
     * @param {Object} options
     * @param {String} options.type name of the customFields item in etc/adminhtml/di.xml
     * @param {String} options.buttonLabel
     * @param {String} options.removeLabel
     * @param {String} options.notFoundLabel with %1 for the id
     * @param {Boolean} [options.single] one entity instead of several
     * @param {Function} options.createSelection called once per rows table with (control, {selected, apply, input,
     *     form}), gives the function that opens the slide-out
     * @param {Function} [options.find] gives what is shown of an entity, called with (id, $input, $form, control), for
     *     entities that are part of the form; without it they are known from the saved data and the selection
     * @param {Function} [options.remember] called with (control, field, values of the row) for every row, when `find`
     *     needs the saved data
     * @param {Function} [options.watch] called once per rows table with ($form, refresh, remove): refresh() draws the
     *     lists again, remove(id, source) removes an entity from the fields with this source
     * @returns {Function}
     */
    return function (options) {
        // what is shown of every entity so far, by id: a list is drawn from the ids of its input
        var known = {},
            // per rows table (its rendering id): {open: Function, $input: the input something is selected for, $form}
            tables = {};

        /**
         * @param {jQuery} $input
         * @returns {Array} ids, in order
         */
        function idsOf($input) {
            return readIds($input, options.single);
        }

        /**
         * @param {String} id
         * @param {jQuery} $input
         * @param {Object} table
         * @returns {{id: String, name: String, detail: String, image: String}}
         */
        function entityOf(id, $input, table) {
            var entity = options.find ? options.find(id, $input, table.$form, table.control) : known[id];

            return entity || {id: id, name: options.notFoundLabel.replace('%1', id), detail: '', image: ''};
        }

        /**
         * Draws the list of a field from the ids of its input, with their number on the button (a long list scrolls)
         *
         * @param {jQuery} $input
         * @param {Object} table
         */
        function showList($input, table) {
            var ids = idsOf($input);

            $input.prevAll('button').first().find('span').text(
                ($input.attr('data-button-label') || options.buttonLabel)
                    + (ids.length && !options.single ? ' (' + ids.length + ')' : '')
            );
            if (ids.length) {
                // the message of a required field that was empty
                $input.removeClass('mage-error').siblings('.mage-error').remove();
            }
            $input.nextAll('.mageos-selection-list').empty().append(ids.map(function (id) {
                var entity = entityOf(id, $input, table);

                return $('<li></li>').attr({
                    'data-id': id,
                    title: options.single ? null : $t('Drag to reorder')
                }).append(
                    entity.image ? $('<img alt="" width="30" height="30"/>').attr('src', entity.image) : null,
                    $('<span class="mageos-selection-name"></span>').text(entity.name)
                        .append($('<small></small>').text(entity.detail)),
                    $('<button type="button" class="mageos-selection-remove"></button>')
                        .attr('title', options.removeLabel)
                        .append($('<span></span>').text(options.removeLabel))
                );
            }));
        }

        /**
         * @param {jQuery} $input
         * @param {Array} ids
         * @param {Object} table
         */
        function setIds($input, ids, table) {
            var value = ids.join(','),
                isChanged = $input.val() !== value;

            $input.val(value).attr('value', value);
            showList($input, table);
            if (isChanged) {
                // for the fields that depend on this one (js/field/field-options.js)
                $input.trigger('change');
            }
        }

        /**
         * @param {jQuery} $input
         * @param {Object} table
         */
        function bindInput($input, table) {
            var $list = $input.nextAll('.mageos-selection-list');

            showList($input, table);
            $input.prevAll('button').first().on('click', function () {
                table.$input = $input;
                table.open();
            });
            // the "Edit Row" modal was saved: rows.js wrote its value to the input of the row
            $input.on('changeValue mageosParentWritten', function () {
                showList($input, table);
            });
            // the options belong to the value the other field had
            $input.on('mageosParentChange', function () {
                setIds($input, [], table);
            });
            $list.on('click', '.mageos-selection-remove', function () {
                var removed = $(this).closest('li').attr('data-id');

                setIds($input, idsOf($input).filter(function (id) {
                    return id !== removed;
                }), table);
            });
            if (!options.single) {
                $list.addClass('mageos-selection-sortable').sortable({
                    items: '> li',
                    tolerance: 'pointer',
                    update: function () {
                        setIds($input, $list.children('li').map(function () {
                            return $(this).attr('data-id');
                        }).get(), table);
                    }
                });
            }
        }

        /**
         * Keeps the lists of a rows table up to date with the entities of the form
         *
         * @param {String} htmlId
         * @param {Object} control
         * @param {Object} table
         */
        function watch(htmlId, control, table) {
            var $container = $('#' + htmlId + '_container');

            /**
             * @param {Function} callback called with the input of every field of this type in the table
             */
            function eachInput(callback) {
                $container.find('input[data-field]').each(function () {
                    if (control[options.type].indexOf($(this).attr('data-field')) !== -1) {
                        callback($(this));
                    }
                });
            }

            options.watch(table.$form, function () {
                eachInput(function ($input) {
                    if (idsOf($input).length) {
                        showList($input, table);
                    }
                });
            }, function (id, source) {
                eachInput(function ($input) {
                    var ids = idsOf($input);

                    if ($input.attr('data-source') === source && ids.indexOf(id) !== -1) {
                        setIds($input, ids.filter(function (other) {
                            return other !== id;
                        }), table);
                    }
                });
            });
        }

        /**
         * Prepares a rows table, once
         *
         * @param {String} htmlId
         * @param {String} id
         * @param {Object} control
         * @returns {Object}
         */
        function tableOf(htmlId, id, control) {
            var table = tables[id];

            if (table) {
                return table;
            }
            table = tables[id] = {
                control: control,
                $input: $(),
                $form: widgetFieldset($('#' + htmlId + '_container'))
            };
            table.open = options.createSelection(control, {
                selected: function () {
                    return idsOf(table.$input).map(function (entityId) {
                        return entityOf(entityId, table.$input, table);
                    });
                },
                apply: function (entities) {
                    entities.forEach(function (entity) {
                        known[entity.id] = entity;
                    });
                    setIds(table.$input, entities.map(function (entity) {
                        return entity.id;
                    }), table);
                },
                input: function () {
                    return table.$input;
                },
                form: function () {
                    return table.$form;
                }
            });
            if (options.watch) {
                watch(htmlId, control, table);
            }
            // the form of the "Edit Row" modal is rendered
            $(window).on('mageos_row_modal_edit_' + htmlId, function (event, detail) {
                if (detail.modal.attr('id') !== 'mageos_row_editor_' + id) {
                    // the same form loaded again (the editor's "Insert Widget" dialog): not the modal of this table
                    return;
                }
                control[options.type].forEach(function (name) {
                    var $input = detail.modal.find('#edit_' + name + '_' + htmlId + '_' + name + '_' + detail.index);

                    if ($input.length) {
                        bindInput($input, table);
                    }
                });
            });

            return table;
        }

        return function (htmlId, id, control, parameterName, data, index, isModal) {
            if (isModal) {
                return;
            }
            (control[options.type] || []).forEach(function (name) {
                var $input = $('#' + name + '_' + htmlId + '_' + name + '_' + index);

                if (options.remember) {
                    options.remember(control, name, data);
                } else {
                    (data[name + ':items'] || []).forEach(function (entity) {
                        known[entity.id] = entity;
                    });
                }
                if ($input.length) {
                    bindInput($input, tableOf(htmlId, id, control));
                }
            });
        };
    };
});

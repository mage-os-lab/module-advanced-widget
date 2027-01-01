/**
 * The options of select row fields that are no plain dropdown (Repeatable::getFieldOptions()): of a field with
 * `searchable` or `multiple` they are in the config of the rows table, of a field with `depends_on` they are loaded
 * for the value of the other field (the parent) and kept as long as the form is open. The parent is a field of the same
 * row; of a field that is a widget parameter of its own (js/parameter-field.js) it is another parameter of the widget.
 *
 * An option is {id, name, detail}, detail is the label of its group.
 *
 * Events on the input of a field with `depends_on`, in the table and in the "Edit Row" modal:
 * - `mageosParentChange`: another value was selected in the parent
 * - `mageosParentWritten` (value): the modal was saved, all values of the row are written
 */
define(['jquery', 'MageOS_AdvancedWidget/js/widget-fieldset'], function ($, widgetFieldset) {
    'use strict';

    /**
     * @param {Object} definition
     * @param {String} parent
     * @param {Array} options
     */
    function remember(definition, parent, options) {
        var known = definition.known[parent] = definition.known[parent] || {};

        options.forEach(function (option) {
            known[option.id] = option;
        });
    }

    /**
     * @param {Object} control
     * @param {String} field
     * @returns {Object} where the options of a field come from
     */
    function definitionOf(control, field) {
        var definition = (control.fieldOptions || {})[field] || {};

        // by value of the parent: the promise of its options, and what is known of them (by id)
        if (!definition.known) {
            definition.requests = {};
            definition.known = {};
            remember(definition, '', definition.options || []);
        }

        return definition;
    }

    /**
     * @param {jQuery} $input
     * @returns {jQuery} what the fields of its row are in: the row of the table, or the form of the modal
     */
    function scopeOf($input) {
        return $input.closest('tr[data-id], form');
    }

    /**
     * @param {jQuery} $scope
     * @param {String} field
     * @returns {jQuery}
     */
    function inputOf($scope, field) {
        return $scope.find('[data-field]').filter(function () {
            return $(this).attr('data-field') === field;
        });
    }

    /**
     * @param {String} parameter
     * @returns {String} the name of its input in the widget form
     */
    function inputName(parameter) {
        return 'parameters[' + parameter + ']';
    }

    /**
     * @param {jQuery} $input
     * @param {Object} definition of the field, with `dependsOn`
     * @returns {jQuery} the input of the field it depends on
     */
    function parentOf($input, definition) {
        if (!definition.isParameter) {
            return inputOf(scopeOf($input), definition.dependsOn);
        }

        return widgetFieldset($input).find('[name]').filter(function () {
            return $(this).attr('name') === inputName(definition.dependsOn);
        }).first();
    }

    /**
     * Tells the field of a parameter about changes of the parameter it depends on
     *
     * @param {String} htmlId
     * @param {String} field
     * @param {String} dependsOn
     */
    function watchParameter(htmlId, field, dependsOn) {
        var $container = $('#' + htmlId + '_container');

        widgetFieldset($container).on('change', '[name]', function () {
            if ($(this).attr('name') === inputName(dependsOn)) {
                inputOf($container, field).trigger('mageosParentChange');
            }
        });
    }

    return {
        /**
         * @param {Object} control
         * @param {String} field
         * @returns {Boolean}
         */
        isDependent: function (control, field) {
            return !!definitionOf(control, field).dependsOn;
        },

        /**
         * @param {Object} control
         * @param {jQuery} $input
         * @returns {String} the label of the parent when nothing is selected in it
         */
        missingParent: function (control, $input) {
            var definition = definitionOf(control, $input.attr('data-field'));

            return definition.dependsOn && !this.parentValue(control, $input) ? definition.dependsOnLabel : '';
        },

        /**
         * @param {Object} control
         * @param {jQuery} $input
         * @returns {String} the value of the field the options depend on, '' without one
         */
        parentValue: function (control, $input) {
            var definition = definitionOf(control, $input.attr('data-field')),
                $parent;

            if (!definition.dependsOn) {
                return '';
            }
            $parent = parentOf($input, definition);

            // every parameter is drawn by its own script: this one can be there before the other
            return String(($parent.length ? $parent.val() : definition.savedParent) || '');
        },

        /**
         * Keeps the names of the saved options of a row (`<field>:items`)
         *
         * @param {Object} control
         * @param {String} field
         * @param {Object} data the values of the row
         */
        rememberSaved: function (control, field, data) {
            var definition = definitionOf(control, field);

            if (definition.isParameter) {
                definition.savedParent = data[definition.dependsOn];
            }
            remember(definition, String(data[definition.dependsOn] || ''), data[field + ':items'] || []);
        },

        /**
         * @param {Object} control
         * @param {jQuery} $input
         * @param {String} id
         * @returns {Object|undefined} the option, when it is known
         */
        find: function (control, $input, id) {
            var known = definitionOf(control, $input.attr('data-field')).known;

            return (known[this.parentValue(control, $input)] || {})[id];
        },

        /**
         * @param {Object} control
         * @param {jQuery} $input
         * @returns {Promise} the options for the value of the parent now
         */
        load: function (control, $input) {
            var definition = definitionOf(control, $input.attr('data-field')),
                parent = this.parentValue(control, $input);

            if (!definition.dependsOn) {
                return $.Deferred().resolve(definition.options || []).promise();
            }
            if (!parent) {
                return $.Deferred().resolve([]).promise();
            }
            if (!definition.requests[parent]) {
                definition.requests[parent] = $.ajax({
                    url: control.optionsUrl,
                    method: 'POST',
                    dataType: 'json',
                    data: {'form_key': window.FORM_KEY, source: definition.source, parent: parent}
                }).then(function (options) {
                    // Magento answers a denied request with an object
                    if (!Array.isArray(options)) {
                        return $.Deferred().reject().promise();
                    }
                    remember(definition, parent, options);

                    return options;
                });
                definition.requests[parent].fail(function () {
                    delete definition.requests[parent];
                });
            }

            return definition.requests[parent];
        },

        /**
         * Tells the fields with `depends_on` about changes of their parent
         *
         * @param {String} htmlId
         * @param {String} editorId
         * @param {Object} control
         */
        watch: function (htmlId, editorId, control) {
            var dependents = Object.keys(control.fieldOptions || {}).filter(function (field) {
                return control.fieldOptions[field].dependsOn;
            });

            if (!dependents.length) {
                return;
            }
            if (control.fieldOptions[dependents[0]].isParameter) {
                watchParameter(htmlId, dependents[0], control.fieldOptions[dependents[0]].dependsOn);

                return;
            }
            $('#' + htmlId + '_container').add('#' + editorId).on('change', '[data-field]', function () {
                var $scope = scopeOf($(this)),
                    changed = $(this).attr('data-field');

                dependents.forEach(function (field) {
                    if (control.fieldOptions[field].dependsOn === changed) {
                        inputOf($scope, field).trigger('mageosParentChange');
                    }
                });
            });
            $(window).on('mageos_row_modal_update_customfields_' + htmlId, function (event, update) {
                var $row = $('#' + htmlId + '_container').children('tr').filter(function () {
                    return $(this).attr('data-id') === String(update.index);
                });

                dependents.forEach(function (field) {
                    inputOf($row, field).trigger('mageosParentWritten', [update.detail[field]]);
                });
            });
        }
    };
});

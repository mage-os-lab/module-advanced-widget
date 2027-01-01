/**
 * A list with a search in a slide-out, to select one row or several: the rows of another rows table of the same form
 * (js/field/linked-rows.js) or the options of a field (js/field/option-list.js). The list is asked for each time the
 * slide-out opens, so rows that are not saved yet can be selected too. Several rows are given in the order they were
 * ticked.
 */
define([
    'jquery',
    'mage/translate',
    'Magento_Ui/js/modal/modal'
], function ($, $t) {
    'use strict';

    // more rows than this are not drawn: the search finds the others
    var LIMIT = 200;

    /**
     * @param {Object} options
     * @param {Boolean} options.single a click on a row selects it and closes the slide-out
     * @param {Function} options.title
     * @param {Function} options.choices gives the rows to choose from ({id, name, detail}), or a promise of them
     * @param {Function} [options.emptyText] shown when there is nothing to choose from
     * @param {String} [options.noMatchText] shown when the search finds nothing
     * @param {Function} options.selected gives the rows that are selected when the slide-out opens
     * @param {Function} options.apply called with the list of selected rows
     * @returns {Function} opens the slide-out
     */
    return function (options) {
        var $dialog = null,
            // in the order they were ticked; also the ones that don't exist any more
            selected = [],
            // a list that is loaded after the slide-out was closed or opened again is not shown
            opened = 0;

        /**
         * Shows the number of ticked rows on the button
         */
        function updateButton() {
            $dialog.closest('.modal-slide').find('.mageos-row-selection-apply span')
                .text($t('Apply selection (%1)').replace('%1', selected.length));
        }

        /**
         * @param {Array} rows
         */
        function apply(rows) {
            options.apply(rows);
            $dialog.modal('closeModal');
        }

        /**
         * @param {Object} row
         * @returns {jQuery}
         */
        function nameOf(row) {
            return $('<span></span>').text(row.name).append(row.detail ? $('<small></small>').text(row.detail) : null);
        }

        /**
         * @param {Object} row
         * @returns {jQuery} a row to click, or to tick
         */
        function createChoice(row) {
            var isSelected = selected.some(function (other) {
                    return other.id === row.id;
                }),
                $choice = $('<li></li>').attr('data-id', row.id);

            if (options.single) {
                return $choice.append($('<button type="button" class="mageos-row-choice"></button>')
                    .toggleClass('mageos-row-choice-selected', isSelected)
                    .append(nameOf(row))
                    .on('click', function () {
                        apply([row]);
                    }));
            }

            return $choice.append($('<label class="mageos-row-choice"></label>').append(
                $('<input type="checkbox">').prop('checked', isSelected).on('change', function () {
                    selected = selected.filter(function (other) {
                        return other.id !== row.id;
                    });
                    if (this.checked) {
                        selected.push(row);
                    }
                    updateButton();
                }),
                nameOf(row)
            ));
        }

        /**
         * Draws the search and the rows
         *
         * @param {Array} choices
         */
        function showChoices(choices) {
            var $search = $('<input type="search" class="admin__control-text mageos-selection-search">')
                    .attr({placeholder: $t('Search by name'), 'aria-label': $t('Search by name')}),
                $note = $('<p></p>'),
                $list = $('<ul class="mageos-row-choices"></ul>'),
                emptyText = options.emptyText ? options.emptyText() : $t('There are no rows to select yet.');

            /**
             * Draws the rows the search finds
             */
            function showFound() {
                var text = String($search.val()).trim().toLowerCase(),
                    found = choices.filter(function (row) {
                        return (row.name + ' ' + (row.detail || '')).toLowerCase().indexOf(text) !== -1;
                    }),
                    note = '';

                if (!choices.length) {
                    note = emptyText;
                } else if (!found.length) {
                    note = options.noMatchText || $t('No rows found.');
                } else if (found.length > LIMIT) {
                    note = $t('The first %1 of %2 are shown. Search to find the others.')
                        .replace('%1', LIMIT).replace('%2', found.length);
                }
                $note.text(note).toggle(note !== '');
                $list.empty().append(found.slice(0, LIMIT).map(createChoice));
            }

            $dialog.empty().append(choices.length ? $search : null, $note, $list);
            showFound();
            $search.on('input', showFound).trigger('focus');
        }

        /**
         * Creates the slide-out once
         */
        function createDialog() {
            $dialog = $('<div class="mageos-row-selection"></div>');
            $dialog.modal({
                type: 'slide',
                // without a title now there is no header to set it in later
                title: options.title(),
                responsive: true,
                innerScroll: true,
                closed: function () {
                    opened++;
                    $dialog.empty();
                },
                buttons: options.single ? [] : [{
                    text: '',
                    class: 'action-primary mageos-row-selection-apply',
                    click: function () {
                        apply(selected);
                    }
                }]
            });
        }

        return function () {
            var current = ++opened;

            if (!$dialog) {
                createDialog();
            }
            selected = options.selected();
            $dialog.modal('setTitle', options.title());
            updateButton();
            $dialog.text($t('Loading...')).modal('openModal');
            $.when(options.choices()).done(function (choices) {
                if (current === opened) {
                    showChoices(choices);
                }
            }).fail(function () {
                if (current === opened) {
                    $dialog.empty().append($('<div class="message message-error error"></div>')
                        .text($t('The options could not be loaded.')));
                }
            });
        };
    };
});

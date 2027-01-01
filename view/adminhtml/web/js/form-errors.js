/**
 * Shows what is wrong when a form with rows tables can't be saved. A field that is only in the "Edit Row" modal has no
 * visible place for its message, and the first wrong field can be outside of the visible part of the form:
 * - a row with wrong fields in the modal gets a message that names them and opens the modal
 * - the form scrolls to the first wrong field, whatever field it is, and focuses it
 * - a rows table with wrong fields gets a message above its rows and a border
 */
define(['jquery', 'mage/translate'], function ($, $t) {
    'use strict';

    var FOCUSABLE = 'input, select, textarea, button, [tabindex]';

    /**
     * @param {HTMLElement} element
     * @returns {jQuery} the cell of a field that is not shown in the rows table
     */
    function hiddenCell(element) {
        return $(element).closest('td.repeater-column').filter(function () {
            return this.style.display === 'none';
        });
    }

    /**
     * Adds the message of a row with wrong fields in the "Edit Row" modal
     *
     * @param {jQuery} $row
     * @param {Array} labels of the fields
     */
    function addRowMessage($row, labels) {
        $row.children('.col-delete').append(
            $('<button type="button" class="mageos-row-error mageos-rows-edit-invalid"></button>')
                .text($t('Check in "Edit Row": %1').replace('%1', labels.join(', ')))
        );
    }

    /**
     * Shows or removes the border of a rows table and the message above its rows
     *
     * @param {HTMLElement} table
     * @param {Boolean} isInvalid
     */
    function markTable(table, isInvalid) {
        $(table).toggleClass('validation-error', isInvalid).children('.mageos-rows-error').remove();
        if (isInvalid) {
            $(table).prepend($('<div class="message message-error error mageos-rows-error" role="alert"></div>')
                .text($t('Some fields are empty or wrong. Check the rows with a red message.')));
        }
    }

    /**
     * @param {jQuery} $form
     * @param {Array} elements the wrong inputs, in the order of the form
     */
    function showRowMessages($form, elements) {
        $form.find('.mageos-row-error').remove();
        $form.find('.repeatable_widget').each(function () {
            var table = this;

            markTable(table, elements.some(function (element) {
                // a table that is still loading has its own message
                return $.contains(table, element) && !$(element).closest('.mageos-loader').length;
            }));
        });
        $form.find('tbody[data-rows-parameter] > tr').each(function () {
            var row = this,
                labels = elements.filter(function (element) {
                    return $.contains(row, element) && hiddenCell(element).length;
                }).map(function (element) {
                    return hiddenCell(element).attr('data-label');
                });

            if (labels.length) {
                addRowMessage($(row), labels);
            }
        });
    }

    /**
     * Scrolls to a wrong input, or to what is shown of it: the message of its row, the button of a hidden input, the
     * editor of a textarea
     *
     * @param {jQuery} $form
     * @param {HTMLElement} element
     */
    function scrollTo($form, element) {
        var $target = hiddenCell(element).length
                ? $(element).closest('tr').find('.mageos-row-error')
                : $(element),
            $focus;

        while ($target.length && !$target.is(':visible')) {
            $target = $target.parent();
        }
        if (!$target.length || !$.contains($form[0], $target[0])) {
            return;
        }
        // Magento's own handler scrolls the page behind a slide-out, or to the top for a hidden input
        $('html, body').stop();
        $target[0].scrollIntoView({block: 'center'});
        $focus = $target.is(FOCUSABLE) ? $target : $target.find(FOCUSABLE).filter(':visible').first();
        if ($focus.length) {
            $focus[0].focus({preventScroll: true});
        }
    }

    /**
     * @param {jQuery} $form
     */
    return function ($form) {
        var timer = null;

        if (!$form.length || $form.data('mageosFormErrors')) {
            return;
        }
        $form.data('mageosFormErrors', true);
        $form.on('invalid-form.validate', function (event, validator) {
            var elements = validator.errorList.map(function (error) {
                return error.element;
            });

            if (event.target !== $form[0] || !elements.length) {
                return;
            }
            showRowMessages($form, elements);
            // after the messages of the fields are drawn, and after Magento's own handler
            setTimeout(function () {
                scrollTo($form, elements[0]);
            }, 0);
        });
        // the message and the border of a rows table go when its last wrong field is corrected
        $form.on('change changeValue focusout mageosRowsChange', '.repeatable_widget.validation-error', function () {
            clearTimeout(timer);
            timer = setTimeout(function () {
                $form.find('.repeatable_widget.validation-error').each(function () {
                    if (!$(this).find('.mageos-row-error, .mage-error:not(label)').length) {
                        markTable(this, false);
                    }
                });
            }, 100);
        });
    };
});

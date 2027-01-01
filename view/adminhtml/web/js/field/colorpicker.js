/**
 * Colour fields of a rows table (see js/rows.js): Magento's colour picker (Spectrum, the one of Page Builder's colour
 * fields) per input, in the table and in the "Edit Row" modal.
 *
 * Colours are stored as CSS rgb() / rgba() strings: the rgb format keeps the transparency (a hex format would drop
 * it), so colours saved by the earlier picker, e.g. rgba(0,0,0,0.35), keep their alpha when they are saved again.
 */
define([
    'jquery',
    'mage/translate',
    'Magento_Ui/js/form/element/color-picker-palette',
    'spectrum'
], function ($, $t, palette) {
    'use strict';

    /**
     * @param {HTMLElement} element
     */
    function initPicker(element) {
        var $element = $(element);

        if ($element.data('mageosColorPicker')) {
            return;
        }
        $element.data('mageosColorPicker', true);
        // a new row comes with the default colour of the field (Repeatable::getNewRow()); a stored value stays as it is until
        // it is changed, also an empty one
        $element.spectrum({
            color: $element.val(),
            allowEmpty: true,
            preferredFormat: 'rgb',
            showAlpha: true,
            showInput: true,
            showInitial: false,
            showPalette: true,
            showSelectionPalette: true,
            palette: palette,
            maxSelectionSize: 8,
            localStorageKey: 'magento.spectrum',
            clickoutFiresChange: true,
            chooseText: $t('Apply'),
            cancelText: $t('Cancel'),
            clearText: $t('Clear Color Selection')
        });
        // Spectrum replaces the field with its swatch; keep the field visible next to it, like Page Builder's colour
        // fields, so the colour can also be typed or pasted
        $element.show();
        /**
         * Shows a colour in the picker; 'set' writes it back in the picker's own format, so the value is kept
         * exactly as given
         *
         * @param {String} value
         */
        function show(value) {
            $element.spectrum('set', value);
            $element.val(value);
        }

        // the value set by the "Edit Row" modal
        $element.on('changeValue', function (event) {
            show(event.value);
        });
        // a colour typed into the field
        $element.on('change', function () {
            show($element.val());
        });
    }

    // tables whose "Edit Row" listener is registered
    var bound = {};

    return function (htmlId, id, control, parameterName, data, index, isModal) {
        if (!bound[htmlId]) {
            bound[htmlId] = true;
            // the modal's form is rendered (before it opens, so a colour entered meanwhile is not overwritten)
            $(window).on('mageos_row_modal_edit_' + htmlId, function (event, edit) {
                $(edit.modal).find('[data-type="colorpicker"]').each(function () {
                    initPicker(this);
                });
            });
        }
        if (!isModal) {
            $('#' + htmlId + '_container tr[data-id="' + index + '"] [data-type="colorpicker"]').each(function () {
                initPicker(this);
            });
        }
    };
});

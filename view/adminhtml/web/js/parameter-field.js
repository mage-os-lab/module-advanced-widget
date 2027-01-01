/**
 * A row field as a widget parameter of its own (Block\Adminhtml\Renderer\ParameterField): a rows table with one row
 */
define(['jquery', 'MageOS_AdvancedWidget/js/rows'], function ($, rows) {
    'use strict';

    /**
     * @param {Object} config see Repeatable::getRowsConfig()
     */
    return function (config) {
        var $field = $('#repeatable_widget_' + config.htmlId),
            parameter = $field.closest('.admin__field.field')[0];

        /**
         * A parameter hidden by `<depends>` is not validated and not saved. Magento's script leaves hidden inputs as
         * they are, and it runs before the field is drawn.
         */
        function toggleInputs() {
            $field.find('input, select, textarea').prop('disabled', !!parameter && parameter.style.display === 'none');
        }

        $('#' + config.htmlId + '_container').on('mageosRowsChange', toggleInputs);
        if (parameter) {
            new MutationObserver(toggleInputs).observe(parameter, {attributes: true, attributeFilter: ['style']});
        }

        return rows(config);
    };
});

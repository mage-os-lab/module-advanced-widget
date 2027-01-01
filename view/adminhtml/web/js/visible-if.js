/**
 * Row fields with `visible_if`: shown when other fields of the row have certain values, in the rows table and in the
 * "Edit Row" modal. A hidden field keeps its value and isn't validated (js/row-validation.js).
 */
define(['jquery', 'MageOS_AdvancedWidget/js/row-inputs'], function ($, rowInputs) {
    'use strict';

    /**
     * @param {Object} conditions by field: the list of {field, values, multiple} that must all be true, see
     *     Repeatable::getVisibilityConditions()
     * @returns {Function} shows and hides the fields of a row of the table or of the form of the modal
     */
    return function (conditions) {
        var fields = Object.keys(conditions);

        return function ($scope) {
            var inputs;

            /**
             * @param {{field: String, values: Array, multiple: Boolean}} condition
             * @returns {Boolean}
             */
            function isTrue(condition) {
                var value = String(inputs[condition.field] && inputs[condition.field].val() || '');

                return (condition.multiple ? value.split(',') : [value]).some(function (part) {
                    return condition.values.indexOf(part) !== -1;
                });
            }

            /**
             * @param {String} field
             * @param {Array} path the fields that depend on this one
             * @returns {Boolean} a field that depends on a hidden one is hidden too
             */
            function isVisible(field, path) {
                return path.indexOf(field) !== -1 || (conditions[field] || []).every(function (condition) {
                    return isTrue(condition) && isVisible(condition.field, path.concat(field));
                });
            }

            if (!fields.length || !$scope.length) {
                return;
            }
            inputs = rowInputs($scope);
            fields.forEach(function (field) {
                var isShown = isVisible(field, []),
                    // the cell of the table stays, so the columns don't move
                    $content = inputs[field] ? inputs[field].closest('.repeater-column-content, .admin__field') : $();

                $content.toggleClass('mageos-field-hidden', !isShown);
                if (!isShown) {
                    $content.find('label.mage-error').remove().end().find('.mage-error').removeClass('mage-error');
                }
            });
        };
    };
});

/**
 * The `validate` rules of row fields, in the rows table and in the "Edit Row" modal
 *
 * The forms a widget is edited in start the validator with their own options, and some ignore the attribute
 * `data-validate`. The rules are given as the data `rule<Rule>` and `msg<Rule>` of the input, which it always reads.
 */
define(['jquery', 'MageOS_AdvancedWidget/js/row-inputs', 'mage/validation'], function ($, rowInputs) {
    'use strict';

    /**
     * @param {String} prefix
     * @param {String} rule
     * @returns {String} as in $.validator.dataRules()
     */
    function dataKey(prefix, rule) {
        return prefix + rule.charAt(0).toUpperCase() + rule.slice(1).toLowerCase();
    }

    /**
     * A field hidden by `visible_if` has no rules, also not those of its classes ("required-entry")
     *
     * @param {jQuery} $input
     * @param {Boolean} isHidden
     */
    function toggleRuleClasses($input, isHidden) {
        var removed = $input.data('mageosRuleClasses');

        if (isHidden && !removed) {
            removed = ($input.attr('class') || '').split(/\s+/).filter(function (name) {
                return $.validator.classRuleSettings.hasOwnProperty(name);
            }).join(' ');
            $input.data('mageosRuleClasses', removed || ' ').removeClass(removed);
        } else if (!isHidden && removed) {
            $input.addClass(removed).removeData('mageosRuleClasses');
        }
    }

    /**
     * @param {{rules: Object, messages: Object}} validation see Repeatable::getValidationConfig()
     * @returns {Function} gives the fields of a row of the table or of the form of the modal their rules; call it when
     *     the scripts of the rules are loaded
     */
    return function (validation) {
        var known = {};

        /**
         * A wrong name in `validate` would stop the whole form from being saved
         *
         * @param {String} rule
         * @returns {Boolean}
         */
        function isKnown(rule) {
            if (!known.hasOwnProperty(rule)) {
                known[rule] = $.validator.methods.hasOwnProperty(rule);
                if (!known[rule]) {
                    console.error('MageOS_AdvancedWidget: there is no validation rule "' + rule + '".');
                }
            }

            return known[rule];
        }

        return function ($scope) {
            $.each(rowInputs($scope), function (field, $input) {
                var rules = validation.rules[field] || {},
                    isHidden = $input.closest('.mageos-field-hidden').length > 0;

                toggleRuleClasses($input, isHidden);
                Object.keys(rules).filter(isKnown).forEach(function (rule) {
                    if (isHidden) {
                        $input.removeData(dataKey('rule', rule));
                    } else {
                        $input.data(dataKey('rule', rule), rules[rule]);
                    }
                    if (validation.messages[field]) {
                        $input.data(dataKey('msg', rule), validation.messages[field]);
                    }
                });
            });
        };
    };
});

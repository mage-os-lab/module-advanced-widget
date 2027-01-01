/**
 * The options of one widget. The "Insert Widget" dialog keeps those of the types chosen before in its form, hidden, so
 * another parameter of the widget must not be looked for in the whole form.
 */
define([], function () {
    'use strict';

    /**
     * @param {jQuery} $element inside of the options
     * @returns {jQuery} the fieldset of Magento's widget form, or the form when there is none
     */
    return function ($element) {
        return $element.closest('fieldset[id*="options_fieldset"], form');
    };
});

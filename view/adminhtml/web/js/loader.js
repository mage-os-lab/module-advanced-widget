/**
 * The loader of a field of a widget form (widget/loader.phtml), for every field whose script draws its inputs
 *
 * The template prints it in the field, inside an element with the class `mageos-loading`; what has this class can hide
 * its buttons until the field is ready. While the loader is there the form can't be saved.
 */
define(['jquery', 'require'], function ($, require) {
    'use strict';

    return {
        /**
         * Loads the script of a field and gives it its config. The script calls done() when the field is ready.
         *
         * @param {String} component
         * @param {Object} config
         * @param {String} selector of the element with the class `mageos-loading`
         */
        start: function (component, config, selector) {
            require([component], function (field) {
                field(config);
            }, function (error) {
                console.error(error);
                this.fail($(selector));
            }.bind(this));
        },

        /**
         * The field is ready
         *
         * @param {jQuery} $field the element with the class `mageos-loading`
         */
        done: function ($field) {
            $field.removeClass('mageos-loading').find('.mageos-loader').remove();
        },

        /**
         * The field can't be drawn: says so, and the form still can't be saved
         *
         * @param {jQuery} $field
         */
        fail: function ($field) {
            var $loader = $field.find('.mageos-loader');

            $loader.addClass('mageos-loader-failed').attr('role', 'alert');
            $loader.find('.mageos-loader-text').text($loader.attr('data-error'));
        },

        /**
         * Handles a list in short steps, so the page doesn't freeze and the loader keeps moving
         *
         * @param {Array} items
         * @param {Function} handle called with each item
         * @param {Function} isActive false when the field was removed from the page: the rest is left out
         * @returns {jQuery.Promise} resolved when all items are handled, rejected when `handle` throws an error
         */
        each: function (items, handle, isActive) {
            var deferred = $.Deferred(),
                position = 0;

            /**
             * Handles items for up to 50 ms
             */
            function step() {
                var end = Date.now() + 50;

                if (!isActive()) {
                    return;
                }
                try {
                    while (position < items.length && Date.now() < end) {
                        handle(items[position++]);
                    }
                } catch (e) {
                    console.error(e);
                    deferred.reject(e);

                    return;
                }
                if (position < items.length) {
                    setTimeout(step, 0);
                } else {
                    deferred.resolve();
                }
            }
            step();

            return deferred.promise();
        }
    };
});

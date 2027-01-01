/**
 * The inputs of a row of the rows table, or of the form of the "Edit Row" modal, by row field
 */
define(['jquery'], function ($) {
    'use strict';

    return function ($scope) {
        var inputs = {};

        $scope.find('input, select, textarea').each(function () {
            // "parameters[items][3][title]" is the field "title"; the inputs of the modal have it in data-name
            var name = $(this).attr('data-name') || $(this).attr('name') || '',
                field = name.slice(name.lastIndexOf('[') + 1).replace(']', '');

            if (field) {
                inputs[field] = $(this);
            }
        });

        return inputs;
    };
});

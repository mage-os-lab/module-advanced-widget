/**
 * Image fields with `multiple` of a rows table: several images, added one by one from the media gallery. Their paths are
 * separated by commas, so a comma in a path is written as %2C (the same file in a URL).
 */
define([
    'jquery',
    'mage/translate',
    'MageOS_AdvancedWidget/js/field/selection-list',
    'MageOS_AdvancedWidget/js/field/image-value'
], function ($, $t, selectionList, readImage) {
    'use strict';

    var tables = 0;

    return selectionList({
        type: 'multipleImageFields',
        buttonLabel: $t('Add Image'),
        removeLabel: $t('Delete image'),
        notFoundLabel: '%1',
        find: function (path, $input, $form, control) {
            return {
                id: path,
                name: decodeURIComponent(path.replace(/%(?!2C)/g, '%25').split('/').pop()),
                detail: '',
                image: readImage(path, control.mediaUrl).url
            };
        },
        createSelection: function (control, selection) {
            // the media gallery writes into an input: not into the one of the field, which keeps the other images
            var targetId = 'mageos_image_target_' + tables++;

            $('<input type="hidden">').attr('id', targetId).appendTo(document.body).on('change', function () {
                var path = $(this).val() && readImage($(this).val(), control.mediaUrl).path.replace(/,/g, '%2C'),
                    images = selection.selected();

                $(this).val('');
                if (path && !images.some(function (image) {
                    return image.id === path;
                })) {
                    selection.apply(images.concat({id: path}));
                }
            });

            return function () {
                window.MediabrowserUtility.openDialog(control.uploadImageUrl.replace('__target_element_id__', targetId));
            };
        }
    });
});

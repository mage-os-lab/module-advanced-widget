/**
 * Image fields of a rows table (see js/rows.js): an "Upload" button opening the media gallery, and a preview of the
 * chosen image, in the table and in the "Edit Row" modal.
 */
define(['jquery', 'MageOS_AdvancedWidget/js/field/image-value'], function ($, readImage) {
    'use strict';

    // the rows control of each rows table, for the window listener (registered once per table)
    var controls = {};

    /**
     * @param {jQuery} $input
     * @param {String} url
     */
    function showPreview($input, url) {
        var $preview = $input.nextAll('.file-uploader-preview');

        $preview.find('a').first().attr('href', url);
        $preview.find('img').first().attr('src', url);
        $preview.toggle(url !== '');
    }

    /**
     * @param {jQuery} $input
     * @param {Object} control
     */
    function bindInput($input, control) {
        var $button = $input.prev();

        if (!$button.hasClass('click-handler')) {
            $button.addClass('click-handler').on('click', function () {
                window.MediabrowserUtility.openDialog(control.uploadImageUrl.replace('__target_element_id__', $input.attr('id')));
            });
        }
        $input.on('change', function () {
            var image;

            if (!$input.val()) {
                showPreview($input, '');

                return;
            }
            image = readImage($input.val(), control.mediaUrl);
            $input.val(image.path);
            showPreview($input, image.url);
        });
        $input.nextAll('.file-uploader-preview').find('button.action-remove').first().on('click', function () {
            $input.val('').trigger('change');
        });
        $input.trigger('change');
    }

    return function (htmlId, id, control, parameterName, data, index, isModal) {
        controls[htmlId] = control;
        if (!controls[htmlId + ':bound']) {
            controls[htmlId + ':bound'] = true;
            // the "Edit Row" modal was saved: show the row's new images
            $(window).on('mageos_row_modal_update_customfields_' + htmlId, function (event, values) {
                var detail = values.detail;

                (controls[htmlId].imageFields || []).forEach(function (name) {
                    var $input = controls[htmlId].getRowInput(detail.index, name);

                    if (detail[name] !== undefined && $input.length) {
                        $input.val(detail[name]);
                        showPreview($input, detail[name] ? readImage(detail[name], controls[htmlId].mediaUrl).url : '');
                    }
                });
            });
        }
        (control.imageFields || []).forEach(function (name) {
            var $input = $('#' + (isModal ? 'edit_image_' : 'image_') + htmlId + '_' + name + '_' + index);

            if ($input.length) {
                bindInput($input, control);
            }
        });
    };
});

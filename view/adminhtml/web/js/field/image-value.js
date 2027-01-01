/**
 * Reads what the media gallery writes into an input
 */
define([], function () {
    'use strict';

    /**
     * @param {String} url
     * @returns {String} the URL, '' when it isn't one of an image ("javascript:...")
     */
    function safeUrl(url) {
        try {
            return /^https?:$/.test(new URL(url, window.location.href).protocol) ? url : '';
        } catch (e) {
            return '';
        }
    }

    /**
     * The path to store and the URL to show for a value the media gallery wrote into the input
     *
     * @param {String} value
     * @param {String} mediaUrl
     * @returns {{path: String, url: String}} `url` is '' for a value that can't be shown
     */
    return function (value, mediaUrl) {
        var path = value,
            directive,
            match;

        if (path.indexOf(mediaUrl) === -1 && /\/___directive\//.test(path)) {
            // a {{media url="..."}} directive in the URL of the image controller, base64 as Magento url-encodes it
            // (Magento\Framework\Url\Encoder: "-", "_" and "~" for "+", "/" and "="; "," in older versions)
            directive = path.split('/___directive/')[1].split('/')[0];
            try {
                match = /url="?([^"\s}]+)"?/.exec(window.atob(
                    directive.replace(/-/g, '+').replace(/_/g, '/').replace(/[~,]/g, '=')
                ));
            } catch (e) {
                match = null;
            }
            if (match) {
                path = match[1];
            }
        }

        return {
            path: path,
            url: safeUrl(path.indexOf(mediaUrl) === -1 && path.indexOf('/media/') === -1 ? mediaUrl + path : path)
        };
    };
});

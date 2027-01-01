/**
 * The category tree, as a slide-out, to select one category or several (js/field/category.js, js/field/categories.js).
 * Several categories are given in the order they were ticked; ticking a category doesn't tick its subcategories.
 *
 * The whole tree is requested each time the slide-out opens, so the search finds every category.
 */
define([
    'jquery',
    'mage/translate',
    'Magento_Ui/js/modal/modal',
    'jquery/jstree/jquery.jstree'
], function ($, $t) {
    'use strict';

    var SEARCH_DELAY = 250;

    /**
     * @param {Object} options
     * @param {String} options.url the tree data (Controller\Adminhtml\Category\Widget\Tree)
     * @param {String} options.title
     * @param {Boolean} options.single a click on a category selects it and closes the slide-out
     * @param {String} [options.buttonLabel] with %1 for the number of ticked categories
     * @param {Function} options.selected gives the categories that are selected when the slide-out opens
     * @param {Function} options.apply called with the list of selected categories ({id, name, detail})
     * @returns {Function} opens the slide-out
     */
    return function (options) {
        var $dialog = null,
            // in the order they were ticked; also the ones that are not in the tree any more
            selected = [],
            request = null;

        /**
         * Shows the number of ticked categories on the button
         */
        function updateButton() {
            $dialog.closest('.modal-slide').find('.mageos-category-selection-apply span')
                .text((options.buttonLabel || '').replace('%1', selected.length));
        }

        /**
         * @param {Object} tree jsTree instance
         * @param {String} id
         * @returns {{id: String, name: String, detail: String}} detail: the path to the category
         */
        function categoryOf(tree, id) {
            var path = tree.get_path(id);

            return {id: id, name: path[path.length - 1], detail: path.slice(0, -1).join(' / ')};
        }

        /**
         * @param {Array} categories
         */
        function apply(categories) {
            options.apply(categories);
            $dialog.modal('closeModal');
        }

        /**
         * Keeps the order in which the categories are ticked
         *
         * @param {Object} tree
         */
        function onChange(tree) {
            var ticked = tree.get_selected();

            selected = selected.filter(function (category) {
                return !tree.get_node(category.id) || ticked.indexOf(category.id) !== -1;
            });
            ticked.forEach(function (id) {
                var isKnown = selected.some(function (category) {
                    return category.id === id;
                });

                if (!isKnown) {
                    selected.push(categoryOf(tree, id));
                }
            });
            updateButton();
        }

        /**
         * @param {Array} nodes
         */
        function showTree(nodes) {
            var $search = $('<input type="search" class="admin__control-text mageos-selection-search">')
                    .attr({placeholder: $t('Search by name or ID'), 'aria-label': $t('Search by name or ID')}),
                $empty = $('<p></p>').text($t('No categories found.')).hide(),
                $tree = $('<div class="mageos-category-tree"></div>'),
                timer = null;

            $dialog.empty().append($search, $empty, $tree);
            $tree.on('ready.jstree', function (event, data) {
                var ids = selected.map(function (category) {
                    return category.id;
                });

                // opens the parents of the selected categories; registered after it, so it isn't a change of the user
                data.instance.select_node(ids, true);
                if (options.single) {
                    // also a click on the category that is selected already
                    $tree.on('activate_node.jstree', function (e, activated) {
                        apply([categoryOf(data.instance, activated.node.id)]);
                    });
                } else {
                    $tree.on('changed.jstree', function () {
                        onChange(data.instance);
                    });
                }
            }).on('search.jstree', function (event, data) {
                $empty.toggle(data.nodes.length === 0);
                $tree.toggle(data.nodes.length > 0);
            }).on('clear_search.jstree', function () {
                $empty.hide();
                $tree.show();
            }).jstree({
                core: {
                    data: nodes,
                    multiple: !options.single,
                    // category names are text, not HTML
                    'force_text': true,
                    // no worker from a blob: URL (Content Security Policy)
                    worker: false,
                    themes: {dots: false, icons: false}
                },
                checkbox: {'three_state': false, cascade: ''},
                search: {
                    'show_only_matches': true,
                    'show_only_matches_children': true,
                    'search_callback': function (text, node) {
                        return node.id === text || node.text.toLowerCase().indexOf(text.toLowerCase()) !== -1;
                    }
                },
                plugins: options.single ? ['search'] : ['search', 'checkbox']
            });
            $search.on('input', function () {
                clearTimeout(timer);
                timer = setTimeout(function () {
                    $tree.jstree(true).search($search.val().trim());
                }, SEARCH_DELAY);
            }).trigger('focus');
        }

        /**
         * Creates the slide-out once
         */
        function createDialog() {
            $dialog = $('<div class="mageos-category-selection"></div>');
            $dialog.modal({
                type: 'slide',
                responsive: true,
                innerScroll: true,
                title: options.title,
                closed: function () {
                    if (request) {
                        request.abort();
                    }
                    $dialog.find('.mageos-category-tree').jstree('destroy');
                    $dialog.empty();
                },
                buttons: options.single ? [] : [{
                    text: '',
                    class: 'action-primary mageos-category-selection-apply',
                    click: function () {
                        apply(selected);
                    }
                }]
            });
        }

        return function () {
            if (!$dialog) {
                createDialog();
            }
            selected = options.selected();
            updateButton();
            $dialog.modal('openModal');
            request = $.ajax({
                url: options.url,
                method: 'POST',
                dataType: 'json',
                data: {'form_key': window.FORM_KEY},
                showLoader: true
            }).done(function (nodes) {
                if (Array.isArray(nodes)) {
                    showTree(nodes);
                } else {
                    showError();
                }
            }).fail(function (xhr, status) {
                if (status !== 'abort') {
                    showError();
                }
            }).always(function () {
                request = null;
            });
        };

        /**
         * The tree could not be loaded (Magento answers a denied request with an object)
         */
        function showError() {
            $dialog.empty().append($('<div class="message message-error error"></div>').text(
                $t('The categories could not be loaded. Please try again.')
            ));
        }
    };
});

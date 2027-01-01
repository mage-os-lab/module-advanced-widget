# Row fields: how they work

For developers who change the rows table or add a field type. Using the fields in a widget is described in the
[README](../README.md#repeatable-row-fields).

## From the row class to the saved value

1. A `Rows` subclass declares the fields (`type`, `label`, `required`, `preview`...).
2. `Block\Adminhtml\Renderer\Repeatable` renders the table. `getRowsConfig()` gives `js/rows.js` its JSON config: the row
   templates, the saved rows (`getValues()`), the URLs and the components of the custom field types.
3. `js/rows.js` adds the rows, the "Edit Row" modal, "Add Row" and "Add Products", and calls the components.
4. Every field is an input named `parameters[<parameter>][<index>][<field>]`. Only these inputs are saved. Anything else
   in a row (names, SKUs, images, paths) is only for display and is looked up again when the form opens.
5. `Plugin\SaveRepeatableItems` and `Plugin\WidgetInstanceRepeatableItems` encode the rows
   (`Model\RepeatableValueEncoder`).

## Custom field types

`text` and `textarea` are part of the row templates. The other types are entries of the `customFields` argument of
`Repeatable` in `etc/adminhtml/di.xml`:

| Key | Meaning |
| --- | --- |
| item name | `control[<item name>]` lists the row fields of this type in the component |
| `type` | The `type` a row field declares |
| `component` | The RequireJS component, called for every row and for the "Edit Row" modal |
| `variant` | `multiple` or `searchable`: the entry is for fields with this key |
| `template` | The input, used in the table and in the modal (`isModal`) |
| `dataTmpl` | Suffixes of display keys the template prints (`product`: `_name`, `_sku`, `_image`; a row field with the same name keeps its own value). Use the list in `<field>:items` for a new field type |
| `mainFormHtmlBlock` | A block printed once per table (the grid of `product`) |

Rules for a component:

- The table and the modal have their own input. The modal's value is written to the row when the modal is saved:
  `rows.js` sets the input and triggers `changeValue` on it.
- Set the modal's values on `mageos_row_modal_edit_<htmlId>`, before the modal opens. The call with `isModal` comes after
  the opening animation and would overwrite what was entered meanwhile.
- Register listeners on `window` once per table.
- The index of the row is `rowIndex` in a template, the argument `index` of a component, and `index` next to `detail` in the event
  `mageos_row_modal_update_customfields_<htmlId>`. Don't read `data.index` or `detail.index`: a field called `index` has its value there.
- Find the input of a row with `control.getRowInput(index, field)`, not by its name in the whole page: "Insert Widget" keeps the
  form of the widget type chosen before, which can have a parameter with the same name.
- Trigger `change` on the input when its value changes: `visible_if` listens to it.
- Don't use the class `action-delete` inside a row: `rows.js` deletes the row on a click on it.

## The loader

`js/loader.js` shows a loader where a field will be, for any field of a widget form whose script draws its inputs:

- The template prints `$block->getLoaderHtml()` (or a block with `MageOS_AdvancedWidget::widget/loader.phtml`) in an element with the
  class `mageos-loading`, and starts its script with `loader.start(component, config, selector)`. A script that can't be loaded
  gives a message instead of the loader.
- The script calls `loader.done($field)` when the inputs are there, or `loader.fail($field)`.
- Until then an empty required input in the loader keeps the form from being saved: the field has no inputs yet, so its saved value
  would be lost.
- `loader.each(items, handle, isActive)` handles a long list in steps of 50 ms.

## A row field as a widget parameter

`Block\WidgetField\Field` shows a custom field type outside of the rows. `Block\Adminhtml\Renderer\ParameterField` (a `Repeatable`)
renders a table with one row and one field named like the parameter, without buttons, so the components, templates and
display keys are those of the rows. Two things differ:

- The input is named `parameters[<parameter>]`, not `parameters[<parameter>][<index>][<field>]`: the saved value is plain text and is
  not encoded as rows. A component must therefore find its input by id or `data-` attributes, not by the index in its name.
- `js/parameter-field.js` disables the inputs while Magento's `<depends>` hides the parameter. Magento's own script skips
  hidden inputs and runs before the field is drawn, so a hidden required field would block saving.

With `depends_on` the other field is another parameter. `Block\WidgetField\Field` reads its label, default and saved value from the
widget's configuration and form, and `js/field/field-options.js` finds its input by name (`isParameter`) in the fieldset of the widget
(`js/widget-fieldset.js`), not in the form: the "Insert Widget" dialog keeps the options of the types chosen before, hidden.

## One or several

`multiple` selects another entry of `customFields` with the same `type`: the one with `variant` `multiple` (`searchable` works
the same way). Each has its own component; `Repeatable::getVariant()` chooses it. A type without that variant ignores the key.

## Options

| | Dropdown | With `searchable` or `multiple` | With `depends_on` |
| --- | --- | --- | --- |
| Options | printed in the row template | once in the config of `js/rows.js` (`fieldOptions`) | loaded for the value of the other field |
| Component | `js/field/select.js` | `js/field/option-list.js` | the same two |

- `Model\FieldOptions` reads the `options` or the `source_model` of a field. Options are a `value => label` map; an array in it
  is a group.
- `js/field/field-options.js` keeps the options in the browser. Those of a field with `depends_on` are requested from
  `Controller\Adminhtml\Row\Options`, once for each value of the other field. The names of the saved options come with the rows
  (`<field>:items`), so nothing is requested to show them.
- The request names the source model as a token: encrypted by `FieldOptions::encodeSource()`, and only accepted for a class
  with `DependentOptionSourceInterface`. A request can't make the server create any other class.
- A change of the other field triggers `mageosParentChange` on the fields that depend on it, which clears them; that is a
  change too, so a chain of fields is cleared. When the modal is saved nothing is cleared: all values of the row are written
  first, then `mageosParentWritten` draws the fields.
- A saved value that is not in the options is added to the select, so it isn't lost when the widget is saved.
- `js/row-selection.js` draws 200 entries at most; the search looks through all of them.

## Hidden fields and validation

After a row is added or written, when the modal's form is rendered, and on every `change`, `rows.js` runs two scripts on the row
or the form:

1. `js/visible-if.js` puts the class `mageos-field-hidden` on the fields whose `visible_if` isn't true.
2. `js/row-validation.js` gives the inputs their `validate` rules, and takes the rules and the rule classes (`required-entry`)
   away from hidden ones.

The rules are jQuery data (`rule<Rule>`, `msg<Rule>`), not the attribute `data-validate`: the widget forms start the validator
with their own options, and only some of them read that attribute or skip `ignore-validate`.

`default` values are in `newRow` of the config. Only "Add Row" and "Add Products" use it.

## Links

The value is one string, `[blank:]<type>:<target>`, read by `Model\LinkParser`. `js/field/link.js` draws the field from this value
and changes it, so the table and the modal need nothing else. A type without a target (`category:`) breaks the rule
`mageos-link` and can't be saved. The names come with the rows (`<field>:items`), those of CMS pages from `cmsPages` in the config
(`Model\PageList`, only when the widget has a link field).

## Required fields

`js/form-errors.js` listens to `invalid-form.validate` of the form the rows tables are in, and of the form of the modal. The
event comes before the messages are drawn, and Magento's own handler scrolls the page behind a slide-out, so it scrolls in a
timeout. Fields with `preview` `false` are validated too, but their cell is hidden: the row gets a message instead.

The editor of the modal is moved out of the widget form (`createModal()`) before its form is rendered: the browser ignores a
`<form>` inside another one, and the modal would not be validated the first time it opens.

## Products

| | One | `multiple` |
| --- | --- | --- |
| Saved value | one id: `12` | ids in order: `12,45,7` |
| Component | `js/field/product.js` | `js/field/multiple-product.js` |
| Grid | printed with the form, a click chooses | loaded when opened, with checkboxes |
| Storefront | `ProductData::getProductById()` | `ProductData::getProductsByIds()` |

`js/product-selection.js` is the grid with checkboxes, used by fields with `multiple` and by "Add Products" (a new row for each ticked
product, filling the first `product` field):

- The grid only knows the products of its current page, so the script keeps the ticked ones itself, in the order they were
  ticked, and ticks them again after every load (`gridinit`).
- The grid is requested each time it opens and removed when it closes: no extra grid in the form, and never two grids with
  the same checkbox ids.
- The checkbox column has no filter, because the server doesn't know the ticked products
  (`Product\Widget\Chooser::addColumn()`).
- `existingIds` are shown ticked and disabled ("Add Products": no duplicates). `selected` are ticked and can be unticked
  (fields with `multiple`).

A product that was deleted keeps its id in the saved value and is shown as "Product ID ... not found". The storefront
helpers skip it.

The component for several products is built by `js/field/selection-list.js`, which is shared with the category fields.

## Categories

| | One | `multiple` |
| --- | --- | --- |
| Saved value | one id: `12` | ids in order: `12,45,7` |
| Component | `js/field/category.js` | `js/field/multiple-category.js` |
| Tree | a click chooses | checkboxes |
| Storefront | `CategoryData::getCategoryById()` | `CategoryData::getCategoriesByIds()` |

- `js/category-selection.js` is the tree (jsTree) in a slide-out. The whole tree is requested each time it opens
  (`Controller\Adminhtml\Category\Widget\Tree`, `Model\CategoryList::getTree()`), so the search finds every category.
- Magento's own category chooser isn't used: with checkboxes it disables the anchor categories and sorts the ids, it has
  no search, and it needs the catalog categories permission.
- Category names are text (`force_text`), never HTML.
- A selected category that isn't in the tree any more stays selected until it is removed from the list.

`js/field/selection-list.js` (button, list, drag, remove, "Edit Row") is the base of all of them
except the dropdown and the field with one product. For another type of entity, write a component like
`js/field/multiple-category.js` with its own slide-out, use
`field/selection.phtml` as the template (add the button label there), and give the list its data as `<field>:items`
(`{id, name, detail, image}`) in `Repeatable::getValues()`.

## Images

With `multiple` the component is `js/field/multiple-image.js`, also built by `js/field/selection-list.js`. The media gallery writes
the chosen path into an input, so it gets a hidden one of its own, and its path is added to the list. A comma in a path is stored
as `%2C`. `js/field/image-value.js` reads what the gallery writes, for one and for several images.

## Linked rows

| | One | `multiple` |
| --- | --- | --- |
| Saved value | one row id | row ids in order, separated by commas |
| Component | `js/field/row.js` | `js/field/multiple-row.js` |
| Storefront | `AbstractColumns::getLinkedRows()` | the same |

- `js/rows.js` gives every row an `_id` (a hidden input) when it is added, also a row that was saved without one or with
  an id another row of the table already has. `data-id` of the table row is only its index in the open form.
- Both components come from `js/field/linked-rows.js`. Nothing about the linked rows is saved or sent by the server: their
  names are read from the other table, found in the same form by `data-rows-parameter`. It doesn't matter which table is
  ready first.
- A table triggers `mageosRowsChange` when a row is added, changed in the modal or deleted. The lists are then drawn again,
  and links to a deleted row are removed.
- `js/row-selection.js` is the slide-out with the rows (shared with the options).

## Tests

`Test/Unit/Block/Adminhtml/Renderer/RepeatableTest.php` (values for the form), `Test/Unit/ViewModel` (storefront helpers),
`Test/Integration/RowsFieldTest.php` (the rendered table, select options and the grid), `Test/Integration/FieldOptionsTest.php`
(options and their request), `Test/Integration/CategoryListTest.php` (the tree),
`Test/Unit/Model/LinkParserTest.php` and `Test/Integration/LinkDataTest.php` (links), `Test/Unit/Block/Widgets/AbstractColumnsTest.php`
(linked rows, images). The scripts have no automated test in this repository: try a change in both forms, Content > Widgets and the CMS Widget element of Page Builder, in the table and in
"Edit Row".

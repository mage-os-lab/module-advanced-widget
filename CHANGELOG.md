# Changelog
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](http://keepachangelog.com/en/1.0.0/)
and this project adheres to [Semantic Versioning](http://semver.org/spec/v2.0.0.html).

## 2.0.0 - unreleased
A major version: widget templates and code built on 1.x may need changes (see "Upgrading from 1.x"). Content saved by
1.x keeps working, and 1.x reads rows saved by 2.0.
### Upgrading from 1.x
- **WYSIWYG fields:** with Magento's new media gallery, inserted images are stored as `{{media url="..."}}`. Templates
  that print a WYSIWYG parameter without `getHtml()` / `getRowHtml()` (for example
  `html_entity_decode($block->getData('content'))`) print the directive as text. See the README, "WYSIWYG".
- **`getRepeatableField()` returns a list** (keys `0, 1, 2` in the order shown in the admin). Code that used the stored
  keys (`$rows[2]`) may get another row.
- **Repeatable parameters** are recognised by their `Rows` block; without a widget configuration the parameter name
  must start with `repeatable_`, as documented. A parameter that only contained `repeatable_` in its name is no longer
  encoded as rows.
- **Product fields in rows** are the fields declared with type `product`. A field named `product...` with another type
  is no longer looked up as a product id.
- **Text and HTML values:** print them with `getText()`, `getTextWithBreaks()`, `getHtml()`, `getRowText()` and
  `getRowHtml()`; values arrive HTML-escaped (once or twice) and `stripTags()` is not a sanitizer.
- **`mage-os/module-page-builder-widget` is no longer required** (now a composer `suggest`). **If your project does not
  require it itself, `composer update` removes it.** Then CMS Widget elements can't be edited in Page Builder, and a
  `widget.xml` that still has the preview elements of its version 1.x (`<previewTemplates>`, `<previewBlock>`,
  `<previewBlockArguments>`, `<previewCss>`, `<previewJs>`) stops Magento from loading the configuration of all widgets.
  To keep it, require both:
  `composer require mage-os/module-advanced-widget:^2.0 mage-os/module-page-builder-widget:^2.0 -W`.
- **New dependency** `ezyang/htmlpurifier` (`^4.14`).
- **Admin script of the rows table** moved from `renderer.phtml` into `js/rows.js` (config as JSON). Gone: the globals
  `window.<htmlId>RowsControl`, `window.mageosEditRowModalIndex`, `window.mageosEditProductModalInput`,
  `window.productSelectionModal`, `window.mageos.wyiwyg_config`, the inline `onclick` handlers of the rows, the hidden
  `[delete]` input of each row, `js/imagefield.js` with its `widgetImageField` alias and the unminified
  `js/lib/jscolor.js`. Custom row field components keep their arguments; `control.<name>Fields` no longer starts with
  the type name, and the `mageos_row_modal_update_customfields_<htmlId>` listeners are no longer removed after each save
  (register them once per table). `mageos_row_modal_edit_<htmlId>` now also passes the row's `data` and `index`: set
  the modal's values there (before it opens), not when the component is called with `isModal`, which happens after the
  modal opened and would overwrite a value entered meanwhile. Templates of custom field types should use `rowIndex` instead of
  `data.index`, which still works when the rows have no field named `index`. See the README, "Field types".
- **Colour picker:** `colorpicker` row fields use Magento's own colour picker (Spectrum, as in Page Builder's colour
  fields) instead of the bundled JSColor, which is GPLv3. The RequireJS alias `jscolor` and
  `js/lib/jscolor.min.js` are gone. Colours are stored as CSS `rgb()` / `rgba()` strings (`rgb(30, 136, 229)`,
  `rgba(0, 0, 0, 0.35)`) instead of always `rgba(30,136,229,1)`; values saved before keep working and keep their
  transparency when they are saved again. Templates that print the value need no change; code that parses the exact
  string must accept both forms (with and without spaces, `rgb()` for opaque colours).
- **Constructors:** `Block\Adminhtml\Renderer\Repeatable` (no request, product repository or JSON serializer;
  `FieldValue`, `CategoryList`, `FieldOptions`, `LinkParser` and `PageList` required), `Plugin\SaveRepeatableItems` (no `Conditions`, arguments required) and
  `ViewModel\ProductData` (a `LoggerInterface` and `Model\CacheTags`) changed; subclasses or
  `di.xml` arguments that pass them must follow. `Repeatable::getWysiwygConfig()` returns an array.
- **`getPreparedUrl()`** gives an empty string for a scheme other than `http`, `https`, `mailto` and `tel` (`javascript:`,
  `data:`). Allow others (`sms`, `whatsapp`) with the `allowedSchemes` argument of `Model\FieldValue` in `di.xml`.
- **`getPreparedDescription()`** gives sanitized HTML, as documented; it returned the value as it was stored.
- **Cleared colours stay empty.** An empty colour of a saved row was replaced by the default when the widget was opened; now
  only new rows, and rows saved before the field existed, get the default; a single colour parameter gets it in a new widget
  only. Rows whose colour 1.x stored empty by mistake
  stay empty until a colour is chosen.
- **The variables button** of the WYSIWYG parameter is gone: the variables were printed as text.
- **`AbstractColumns` implements `IdentityInterface`**: a widget with its own `getIdentities()` should add those of the parent.
- **Plugins:** `WysiwygImagePlugin::aroundGetImageHtmlDeclaration()` was removed and `aroundGetOnInsertUrl()` is now
  `afterGetFilebrowserSetupObject()`; code that extended them must follow.
- Deploy the admin static content after upgrading (`setup:static-content:deploy` in production; in developer mode
  remove the compiled admin `styles.css`).
- **Requires Magento 2.4.7 or later (or the Mage-OS releases based on it) and PHP 8.2 or later**: the Magento modules
  are required with real version constraints instead of `*`, matching the versions CI tests.
- **Typed signatures** for `Block\Adminhtml\Renderer\Repeatable::getRepeaterTemplate()`,
  `getRepeaterEditModalTemplate()`, `renderRowTemplate()`, `getMainFormHtml()` and
  `Block\Adminhtml\Product\Widget\Chooser::getMainFormHtml()`; classes that override them must use compatible types.
  `Block\WidgetField\Image` takes a `SecureHtmlRenderer` as a new constructor argument.
- The CSS class `repeater-column__content` of the rows table is now `repeater-column-content`.
### Added
- **Row field types as widget parameters:** `Block\WidgetField\Field` shows a link, a colour, a switch, several images, products or
  categories, a searchable list... as a single parameter in `widget.xml`. See the README, "Row field types as a parameter".
- Frontend helpers in `Block\Widgets\AbstractColumns` for text and HTML parameters: `getText()`, `getTextWithBreaks()`, `getHtml()` (sanitized with HTMLPurifier against a configurable allow-list), and `getRowText()` / `getRowHtml()` for row values. They remove the HTML escaping a value can arrive with (the Page Builder "CMS Widget" element escapes parameters, and Page Builder escapes the stored directive again), so HTML from WYSIWYG fields renders as HTML.
- "Add Products" below a rows table with a `product` field: tick several products in the product grid (the selection is
  kept while filtering and changing page) and add a row for each. Products already in the rows can't be ticked.
- `multiple` for `product`, `select`, `category`, `row` and `image` row fields: several can be selected instead of one, in a list with
  checkboxes and a search, reordered by dragging. Stored in order (`12,45,7`); `ViewModel\ProductData::getProductsByIds()` loads
  several products.
- Row field type `category`: selected in the category tree (search by name or ID). `ViewModel\CategoryData` loads it.
- Row field type `link`: a page, category, product or URL, and whether it opens in a new tab. `ViewModel\LinkData` gives the URL.
- Row field type `toggle`: a Yes/No switch.
- `default` for row fields of every type: the value in a new row.
- `visible_if` for row fields: shown only when other fields of the row have certain values.
- `validate` and `validate_message` for row fields: Magento's validation rules, or own ones (`validationRules` in `di.xml`).
- `AbstractColumns::getImageUrls()` for `image` row fields with `multiple`.
- Row field type `row`: a link to a row of another repeatable parameter of the widget (items that belong to filter values, for
  example). `AbstractColumns::getLinkedRows()` gives the linked rows. For this, every row now has an ID that doesn't change, in
  `_id`; rows saved before get it the next time the widget is edited and saved.
- `source_model` for `select` row fields: the options come from a Magento source model (attribute options, CMS pages...).
  Options can be grouped, and a saved option that no longer exists is kept until another one is selected.
- `searchable` for `select` row fields: the options open in a list with a search.
- `depends_on` for `select` row fields: the options depend on another field of the row and are loaded when it changes
  (`Api\DependentOptionSourceInterface`). `Model\Source\ProductAttributes` and `ProductAttributeValues` give the product attributes
  and the values of the selected one.
- `depends_on` for a `select` that is a widget parameter of its own: its options depend on another parameter of the widget.
- A save that required fields block shows why: it scrolls to the first wrong field, and a row with wrong fields in the "Edit
  Row" modal gets a message that names them and opens the modal. A message above the rows says so too.
- `Model\RepeatableValueEncoder` and `Model\FieldValue`, the services behind the encoding of rows and the helpers.
- Cached pages are refreshed when a product, category or page shown through `ViewModel\ProductData`, `CategoryData` or
  `LinkData` changes (`Model\CacheTags`). See the README, "Full page cache".
- The colour picker can clear a colour.
- A loader in the rows tables and fields of a widget form until their scripts are loaded (`js/loader.js`, `widget/loader.phtml`). "Add Row"
  did nothing before that, and a widget saved meanwhile could lose its rows: now it can't be saved until they are there. Long
  lists of rows are drawn in steps, so the page doesn't freeze.
- Translations: `i18n/en_US.csv` and `i18n/it_IT.csv` (Italian) for the rows table, the Edit Row modal and the image
  and product fields.
- Composer dependency `ezyang/htmlpurifier` (`^4.14`), used by `getHtml()` / `getRowHtml()`. Recent Magento versions already install it, but older ones don't require it.
- `SECURITY.md` (report vulnerabilities to security@mage-os.org or through GitHub's private vulnerability
  reporting), `phpstan.neon` (level 8), `phpunit.xml.dist`, `phpcs.xml.dist` and `require-dev` for running the checks
  in the module folder.
- Integration tests (`Test/Integration`) for the rows of a widget instance, their storefront output and the module's
  wiring.
- README sections "Compatibility", "Troubleshooting", "Tests" and "Security".
### Changed
- README: new introduction and feature list, and new screenshots in `docs/images` (the documentation folder is now
  `docs/`, excluded from Composer archives by `.gitattributes` with `.github/`); the old screenshots are removed.
- The admin scripts of the rows table and the image field are printed with Magento's `SecureHtmlRenderer`, so
  Magento's Content Security Policy allows them (`Magento_Csp` adds their hash to the policy).
- PHPStan level 8 and the Magento coding standard report no errors or warnings; the admin LESS uses variables and
  Magento's LESS conventions (no visual change).
- The rows table loads the products of all its product fields in one query (was one per field and row), and
  `ViewModel\ProductData::getProductById()` takes the image keys to resize as an optional second argument.
- **Templates that print a WYSIWYG parameter without `getHtml()` / `getRowHtml()` may need an update.** With Magento's new media gallery, images inserted into a WYSIWYG widget field are now stored as `{{media url="..."}}` (static URLs are no longer forced in every editor). Only the helpers (or Magento's page/block filter) turn the directive into a URL; `html_entity_decode($block->getData('content'))` prints it as text. Values saved before are not affected. See the README, "WYSIWYG".
### Fixed
- "Insert Widget": saving "Edit Row" also changed the images and WYSIWYG texts of a widget type chosen before in the dialog, when
  both have a rows parameter with the same name.
- The value of a row field named `index` or `parameterName` was lost or replaced by the position of the row. Field templates now get
  the position as `rowIndex`.
- The unit tests can run on their own (`composer install`, `vendor/bin/phpunit`), as the README says.
- "Edit Row" could not be opened with the keyboard: its gear was an `<i>` that only reacted to clicks. It is a button now.
- All rows of a parameter were lost on save when one text had about 8,000 characters or more. Rows that can't be encoded now
  stop the save with an error.
- A product chosen or deleted in the "Edit Row" modal changed the row at once, also when the modal was closed without saving.
- A row field named like a display key of a product field (`product_name` next to `product`) showed and saved the name of the
  product instead of its own value.
- Choosing or deleting a product and deleting an image didn't trigger `change`, so fields with `visible_if` didn't follow.
- `select` options: of two groups with the same label (store views of two websites, for example) only the last was shown.
- Rows are also encoded when a widget is saved outside of the admin (data patches, commands, the web API).
- A repeatable parameter named `conditions` stopped the widget from being saved.
- A stored value that is JSON but no list of rows (`5`, `true`) stopped the page or the widget form.
- `Template::resolveExpression()`: expressions with a false condition were printed, and numbers or a `%` in a value stopped the
  page.
- The preview link of an image field could be a `javascript:` URL typed into the stored value.
- `composer.json` and `module.xml` list `Magento_Eav`, which the attribute options use.
- Required fields in the "Edit Row" modal were not checked the first time the modal was opened.
- An image chosen in a row with the enhanced media gallery could keep the gallery's URL instead of its path (and show no
  preview): its `{{media}}` directive is url-encoded base64, which the field didn't decode.
- `ProductData::getProductById()` (product row fields): an image that can't be built leaves that image empty (logged)
  instead of breaking the widget.
- Row field descriptions are translated, like their labels (a module's `i18n` files can translate them).
- The "Edit Row" gear of a row was smaller than the delete icon and had no pointer cursor where the rows table is not a
  direct field of the form's fieldset: it now has the delete icon's size, colour and cursor everywhere.
- Every stored row carried `"delete":""`: the hidden delete flag of each row was saved with it (rows saved before keep
  it until they are saved again).
- Opening "Edit Row" ran the modal handlers of every row of the table (each added row registered them again): colour
  pickers were created several times on the same input. The field scripts now register them once per table.
- The image and WYSIWYG row fields used `_` (underscore) without loading it.
- Product grid of the rows: the product name and image URL were printed unescaped into the admin page, and each grid
  row loaded its product (now read from the grid's collection). A product name with `&` showed as `&amp;` in the row
  after it was picked.
- The TextArea and WYSIWYG fields hid every `.control-value` of the admin page with an inline style (read-only values
  of other fields on a widget instance page, for example). The parameter's label no longer shows the value instead.
- The rows table never got its `validation-error` frame (it looked for a form that doesn't exist).
- Select row fields printed option values and labels unescaped and untranslated; the "Edit Row" modal labels are
  translated as well.
- A title section (`Renderer\Title`) printed the untranslated description.
- The media gallery URL of image fields got a second `?` when the admin URL had a query already.
- Opening the media gallery of an image field gave a script error, and the gallery did not get its start folder from the URL.
- `getConditions()` / `getRepeatableFields()` (rows of 1.0) stopped the page on a value that can't be decoded; they now
  give no rows and log a warning, like `getRepeatableField()`.
- `stripTags()` ignored its `$allowHtmlEntities` argument.
- Saving content whose widget has rows with image paths logged `There is no such media asset with path "wysiwyg/a.jpg`,`title`:..."` in `exception.log`: Magento's media content sync found `/media/` inside the encoded rows and read on to the end of the attribute. The rows encoder now writes the slash of `media/` as a unicode escape (`Conditions::decode()` reads it as before). Rows saved before log the error until they are saved again. Images in rows are not linked to the content in the media gallery (the sync's patterns can't read them).
- `ATTRIBUTION.md`: the licence of each source the module was based on (staempfli/magento2-module-widget-extra-fields is used under its AFL-3.0 option; dadolun95/magento2-repeatable-widget is by the module's author).
- Rows table: the "Add Row" footer spans every column (it was one column short when all row fields are shown in the table), and the field label sits above the table on the whole width instead of wrapping in the label column.
- README: the admin styles must be deployed after installing (developer mode keeps an admin `styles.css` compiled before the module, without the drag handle icon and the full-width rows).
- Widget instances (Content > Widgets) with a repeatable parameter could not be saved ("Array to string conversion" in `Widget\Instance::generateLayoutUpdateXml()`: Magento joins array parameters with commas). The rows are now encoded while the layout update is generated, as in a widget directive; the instance keeps them as an array (`Plugin\WidgetInstanceRepeatableItems`).
- A row added after deleting another one got the index of an existing row, so one of the two was lost on save. Rows now get an index that is never reused.
- With more than one rows field in a form, the colour pickers were initialised again ("Color picker already installed on this element"); together with the Knockout bindings of the row tooltip, which failed outside Knockout templates, this stopped a re-opened widget instance from saving. The tooltip is now plain markup.
- Rows moved in the admin table kept the index they were created with, so `getRepeatableField()` returned them with keys `2, 0, 1`: `$items[0]` was not the first row, and the order was lost when the rows were passed to JavaScript as JSON. Rows are now saved as a list in the order shown, and `getRepeatableField()` returns a list (also for rows saved before).
- Repeatable parameters are recognised by their `Rows` block instead of the text `repeatable_` anywhere in the name: a multiselect parameter whose name contained it (`show_repeatable_tags`) was stored in the rows format, and a `Rows` parameter with another name wasn't encoded. Without a widget configuration the name must start with `repeatable_`, as documented.
- Row field labels and descriptions with a backslash lost it (`C:\temp\new` showed a tab and a line break instead) in the admin rows table and edit modal: the row templates are now passed to the script as JSON, like every other value printed there. Labels and button texts are HTML-escaped; a description was printed unescaped, it now keeps only simple formatting tags and links (`<strong>`, `<em>`, `<br>`, `<a href>`, ...), and the "Edit Row" modal title and its "Save" button are translatable.
- The module changed the image insert of the media gallery in every admin editor (CMS pages and blocks, product and category descriptions, Page Builder) and forced static media URLs for all of them: images were inserted as `/media/...` paths instead of `{{media url="..."}}` (breaking CDN or moved media URLs), and as `/<img src="media/...">` in textarea mode. The change now applies only to galleries opened from the widget image fields, which pass the new `widget/1` request parameter.
- Image fields stored absolute URLs (`https://shop/media/...`) when another module's `around` plugin on the gallery's `getOnInsertUrl()` doesn't call `$proceed()` (Hyvä Widgets): the insert URL is now set by `WysiwygImagePlugin::afterGetFilebrowserSetupObject()`, which replaces `aroundGetOnInsertUrl()`.
- The widget image insert returned `/https://...` for a media URL on another host (CDN) and a document-relative `src` in textarea mode; it now keeps such URLs and makes the `src` root-relative.
- `getHtml()` / `getRowHtml()` turn `{{media url="..."}}` directives into media URLs: images inserted into a WYSIWYG field showed as broken images.
- Removed `WysiwygImagePlugin::aroundGetImageHtmlDeclaration()`, which was never called (the plugin is declared on the gallery block, the method belongs to the images helper).
- Repeatable rows lost text or could no longer be read when a value contained a backtick, `|`, `^[`, `^]` or `%`: such characters are now stored as JSON unicode escapes. The format is still read by Magento's `Conditions::decode()`, and rows saved by earlier versions are read as before.
- A repeatable value that can't be decoded no longer breaks the storefront page (empty list, warning in the log) or the admin widget form (empty field with a note).
- Text and wysiwyg row fields showed HTML-escaped text when the widget was opened again in the admin.
- A product field in a second rows field of the same form did nothing when a product was clicked in the grid, unless the first rows field also had a row: every rows field printed the product grid with the same element id, so the button always opened the first field's grid, whose selection only the first field listens to. Each rows field now has its own grid (`mageos_modal_product_selection_<id>`).
- Row values printed into the admin form script are JSON-escaped for the script context.
- Image URLs: `getImageUrl()` / `getImageUrlByPath()` gave `.../media//path` and broke absolute URLs; they now accept every form an image field holds (`wysiwyg/a.jpg`, `/media/wysiwyg/a.jpg` as the media gallery inserts it, `{{media url="..."}}`, absolute and CDN URLs).
- Links: `getPreparedUrl()` treated any value containing "http" as absolute, sent `#anchor`, `tel:` and `//host` links through the URL builder, and added a trailing slash (`gear.html/`); it now keeps those as typed and builds store URLs with the exact path.
- Product picker in rows: allowed only to full-access admins (the ACL resource `MageOS_AdvancedWidget::widget_instance` doesn't exist); it now uses `Magento_Widget::widget_instance`, like Magento's widget product chooser.
- A row whose product was deleted was removed from the widget when it was opened again; it is now kept and shows "Product ID … not found". The `<field>_sku/_name/_image` display keys are no longer looked up as product ids. Only the fields a row class declares with type `product` are looked up, so a text field such as `product_label` is no longer read as a product id (fields named `product...` still count when a renderer has no row definitions).
- A row added in the form had no colour picker until the widget was opened again: its colours were stored empty (unless set in the "Edit Row" modal) instead of their `default`, and the next save changed them. The picker now starts with the row.
- Colorpicker rows started white instead of their `default` colour when the widget was opened again.
- `module.xml` sequence and `composer.json` now list the Magento modules the code uses (Backend, Store, Catalog, Cms, framework).
- README: the title separator is `Block\Adminhtml\Renderer\Title` (`Block\WidgetField\Title` breaks the widget form); WYSIWYG and TextArea output documented with the new helpers.

## 1.2.5
### Fixed
- adminhtml css

## 1.2.4
### Added
- Colorpicker repeatable field: configurable starting color via a `default` row config key (`'default' => '#RRGGBB'` or an `rgba(...)` value). When omitted it still falls back to `#FFFFFF`.
### Fixed
- sync correctly colorpicker values sync between preview and modal
- wysiwyg field now shows a limited number of elements on the toolbar

## 1.2.3
### Fixed
- Remove debugging code

## 1.2.2
### Fixed
- Change declaration for properties

## 1.2.1
### Fixed - Added
- Add wysiwyg and color repeatable component types
- Fix fatal error on redeclaration for properties removing protected attribute from $rawResultFactory and $getInsertImageConten. Thanks to @Sental

## 1.2.0 - 2026-04-21
### Fixed
- PHP 8.5 compatibility: cast nullable values to string before passing to `str_replace`, `strpos`, `str_contains`, `preg_match`, `explode`, `urldecode` and similar string functions to avoid deprecation notices and fatal errors
- Cast nullable values to string/int before using as array index (PHP 8.5 null array key deprecation)
- Replace deprecated `strpos` / `strpos(..., 'http') === false` usages with `str_starts_with` / `str_contains`
- Add `declare(strict_types=1)` and missing return type hints to `Controller/Adminhtml/Image/Chooser`
- Clean up redundant `$this->escaper = $escaper ?: ObjectManager::getInstance()->get(...)` fallback in `Controller/Adminhtml/Product/Widget/Chooser` (constructor already enforces non-null Escaper)

### Changed
- Change remaining `private` promoted/regular properties to `protected` for consistent extensibility across all classes

## 1.1.2
### Fixed
- Fix getRowClickCallback() returning null instead of string when massaction is enabled
- Change private constructor properties to protected for extensibility

## 1.1.1
## Fixed
- Unset missing products from repeatable fields during widget configuration rendering

## 1.1.0
## Updated
- Update composer JSON making the module installable for Magento Opensource also

## 1.0.0
### Added
- First Commit, now is possible to define CMS widgets with multiple row fields!

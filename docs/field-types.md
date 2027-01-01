# Field types in pictures

Every field type as an editor sees it, with its declaration, the value it stores and how to print it. All the keys and
notes are in the [README](../README.md#-field-reference); how the fields work inside is in [row-fields.md](row-fields.md).

## Row fields

Fields of a `Rows` subclass, a [repeatable parameter](../README.md#repeatable-row-fields).

### Text: `text`

![Text: the field in the admin, its declaration and its stored value](images/field-text.webp)

### Text area: `textarea`

![Text area: the field in the admin, its declaration and its stored value](images/field-textarea.webp)

### Select: `select`

![Select: the field in the admin, its declaration and its stored value](images/field-select.webp)

### Select from a list with search: `select + searchable / multiple`

![Select from a list with search: the field in the admin, its declaration and its stored value](images/field-select-list.webp)

### Options that depend on another field: `select + depends_on`

![Options that depend on another field: the field in the admin, its declaration and its stored value](images/field-depends-on.webp)

### Toggle and conditional fields: `toggle + visible_if`

![Toggle and conditional fields: the field in the admin, its declaration and its stored value](images/field-toggle.webp)

### Image: `image`

![Image: the field in the admin, its declaration and its stored value](images/field-image.webp)

### Link: `link`

![Link: the field in the admin, its declaration and its stored value](images/field-link.webp)

### Product: `product`

![Product: the field in the admin, its declaration and its stored value](images/field-product.webp)

### Category: `category`

![Category: the field in the admin, its declaration and its stored value](images/field-category.webp)

### Linked rows: `row`

![Linked rows: the field in the admin, its declaration and its stored value](images/field-row.webp)

### Rich text: `wysiwyg`

![Rich text: the field in the admin, its declaration and its stored value](images/field-wysiwyg.webp)

### Colour picker: `colorpicker`

![Colour picker: the field in the admin, its declaration and its stored value](images/field-colorpicker.webp)

### Validation: `required + validate`

![Validation: the field in the admin, its declaration and its stored value](images/field-validation.webp)

## Widget parameters

Parameters of `etc/widget.xml`, outside of the rows.

### Image parameter: `WidgetField\Image`

![Image parameter: the field in the admin, its declaration and its stored value](images/field-param-image.webp)

### Text area parameter: `WidgetField\TextArea`

![Text area parameter: the field in the admin, its declaration and its stored value](images/field-param-textarea.webp)

### Rich text parameter: `WidgetField\Wysiwyg`

![Rich text parameter: the field in the admin, its declaration and its stored value](images/field-param-wysiwyg.webp)

### Title separator: `Renderer\Title`

![Title separator: the field in the admin, its declaration and its stored value](images/field-param-title.webp)

### Any row field type as a parameter: `WidgetField\Field`

![Any row field type as a parameter: the field in the admin, its declaration and its stored value](images/field-param-field.webp)

### Parameters that depend on each other: `depends_on` + `<depends>`

![Parameters that depend on each other: the fields in the admin, their declaration and their stored values](images/field-param-depends.webp)

# Field values

Fill each field with a value of the shape its field type stores. The helper methods on this page are static, so plugins call them as `$this->helper::staticSentence(4)`. [helper-api.md](helper-api.md) lists their arguments.

Prefer the `static*` methods. They return the same values on every run, so pages keep their URLs and content between runs, and visual regression tests can compare them. Use the `random*` methods when the user asks for random content, or when a value has no static method.

## Scalar fields

| Field type | Value |
|---|---|
| `string` | `staticSentence(4)`, or a label built from the loop index such as `sprintf('Demo venue %s', $i + 1)` |
| `string_long` | `staticPlainParagraph()` |
| `text`, `text_long` | `['value' => $this->helper::staticRichText(3), 'format' => 'basic_html']` with a format the field allows |
| `text_with_summary` | The `text_long` value plus `'summary' => $this->helper::staticSentence(12)` |
| `boolean` | `$i % 2 === 0` for an even split, or `randomBool()` |
| `integer` | A number between the field's `min` and `max` settings, such as `random_int($min, $max)` |
| `decimal`, `float` | `round($min + ($max - $min) * $i / $total, $scale)`, within the field's `min`, `max` and `scale` settings |
| `list_string` | `staticFieldAllowedValue($entity_type, $bundle, $field_name)`. Exported configuration stores `allowed_values` as a list of `value` and `label` pairs, and the method returns a `value` |
| `list_integer`, `list_float` | The first item of `staticFieldAllowedValues($entity_type, $bundle, $field_name, 1)`. The singular method returns a string, so it fails on number keys |
| `email` | `randomEmail()` |
| `telephone` | A string built from the loop index, such as `sprintf('+61 2 9000 %04d', $i)` |
| `link` | `['uri' => $this->helper::randomUrl(), 'title' => $this->helper::staticSentence(3)]`. The field's `link_type` setting decides the URI: `16` takes external URLs only, `1` takes internal links only, such as `'entity:node/' . $node->id()`, and `17` takes both. Its `title` setting is `0` for no title, `1` for an optional one and `2` for a required one |
| `datetime` with type `date` | `randomDate('-1 year', '+1 year')`, which returns `Y-m-d` |
| `datetime` with type `datetime` | `randomDate('-1 year', '+1 year', TRUE)`, which returns `Y-m-d\TH:i:00` |
| `daterange` | `randomDateRange('now', '+1 year')`, which returns `value` and `end_value`. Pass `'Y-m-d\TH:i:s'` as the 3rd argument on a range with time |
| `timestamp`, `created` | `randomTimestamp('-1 year', 'now')` |

For a date that stays the same between runs, count from a fixed date with the loop index: `date('Y-m-d', strtotime('2026-01-01 +' . $i . ' days'))`.

## File and image fields

These fields store a managed file:

| Field type | Value |
|---|---|
| `image` | `['target_id' => $file->id(), 'alt' => sprintf('Alt for %s', $label)]`, with `$file` from `staticFile('png')` or `randomFile('jpg')` |
| `file` | `['target_id' => $file->id(), 'display' => 1]`, with `$file` from `staticFile('pdf')` or `staticFile('docx')` |

Both methods pick from files the `file` plugin generated. They return `NULL` when that plugin made no file of the extension, so check the result as `modules/generated_content_example1/src/Plugin/GeneratedContent/MediaImage.php` does. When the site has no `file` plugin, create the file in place with `createFile('png', [], 'static')`.

## Media source fields

`source_configuration.source_field` in `media.type.<bundle>.yml` names the field to fill. Its value depends on the media type's `source`:

| Source | Value |
|---|---|
| `image` | The `image` value from [File and image fields](#file-and-image-fields) |
| `file` | `$file->id()`, as `modules/generated_content_example2/src/Plugin/GeneratedContent/MediaDocument.php` sets it |
| `audio_file`, `video_file` | `$file->id()`, with `$file` from `staticFile('mp3')` or `staticFile('mp4')` |
| `oembed:video` | A provider URL such as a public YouTube video. Saving fetches the provider, so the site needs network access. Skip the bundle and say so when it has none |

## Reference fields

`entity_reference`, `entity_reference_revisions` and the reference side of `image` and `file` fields depend on other plugins. [references-and-weights.md](references-and-weights.md) covers them.

## Field types from contributed modules

Read the field type's class in the module that provides it, and set the properties its `propertyDefinitions()` declares. Put the value builder in the site helper class, because every bundle with that field type needs it. For an `address` field:

```php
public static function staticAddress(): array {
  return [
    'country_code' => 'AU',
    'address_line1' => '1 Demo Street',
    'locality' => 'Sydney',
    'administrative_area' => 'NSW',
    'postal_code' => '2000',
  ];
}
```

## Multiple values

On a field with a cardinality above 1 or `-1`, pass an array of values. Fill 1-3 values, and keep within the field's cardinality. On a required field, always fill at least 1 value.

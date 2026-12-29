# Helper API

The base helper class, `GeneratedContentHelper`, has the methods on this page. All of them are `public static`, so plugins call them as `$this->helper::staticSentence(4)`. Read the method in `src/Helpers/` for its full docblock.

## Picks of generated entities

Each `random*` and `static*` pick returns entities that a plugin generated, either in this run or in an earlier run that tracked them. The `static*` picks cycle through the entities in the same order on every run. The `randomReal*` picks return entities the site already had, and skip generated ones.

| Entity type | Random pick | Static pick | Existing content |
|---|---|---|---|
| User | `randomUser()`, `randomUsers(?int $count)` | `staticUser()`, `staticUsers(?int $count)` | `randomRealUser()`, `randomRealUsers(?int $count)` |
| Node | `randomNode(?string $bundle)`, `randomNodes(?string $bundle, ?int $count)` | `staticNode(?string $bundle)`, `staticNodes(?string $bundle, ?int $count)` | `randomRealNode(?string $bundle)`, `randomRealNodes(?string $bundle, ?int $count)` |
| Term | `randomTerm(?string $vid)`, `randomTerms(?string $vid, ?int $count)` | `staticTerm(?string $vid)`, `staticTerms(?string $vid, ?int $count)` | `randomRealTerm(?string $vid)`, `randomRealTerms(?string $vid, ?int $count)` |
| Media | `randomMediaItem(?string $bundle)`, `randomMediaItems(?string $bundle, ?int $count)` | `staticMediaItem(?string $bundle)`, `staticMediaItems(?string $bundle, ?int $count)` | `randomRealMediaItem(?string $bundle)`, `randomRealMediaItems(?string $bundle, ?int $count)` |
| File | `randomFile(?string $extension)`, `randomFiles(?string $extension, ?int $count)` | `staticFile(?string $extension)`, `staticFiles(?string $extension, ?int $count)` | `randomRealFile(?string $extension)`, `randomRealFiles(?string $extension, ?int $count)` |

A singular pick returns `NULL` when it finds nothing, and a plural pick returns an empty array. The `random*` and `randomReal*` plural picks return up to 5 items when the count is omitted. `randomUsers()`, `randomRealUsers()` and the `static*` plural picks return every item.

## Field values

| Method | Returns |
|---|---|
| `randomFieldAllowedValue(string $entity_type, string $bundle, string $field_name)` | 1 random key from a list field's allowed values, as a string |
| `randomFieldAllowedValues(string $entity_type, string $bundle, string $field_name, ?int $count)` | Random keys, or every key when the count is omitted |
| `staticFieldAllowedValue(string $entity_type, string $bundle, string $field_name)` | The next key in order, as a string |
| `staticFieldAllowedValues(string $entity_type, string $bundle, string $field_name, ?int $count)` | The next keys in order, or every key when the count is omitted |

## Random values

| Method | Returns |
|---|---|
| `randomSentence(int $min_word_count, int $max_word_count)` | A sentence of 5 to 10 words by default |
| `randomString(int $length)` | Random characters |
| `randomName(int $length)` | Random letters and digits that start with a lowercase letter |
| `randomAbbreviation(int $length)` | A short `randomName()` |
| `randomPlainParagraph()` | A paragraph of plain text |
| `randomHtmlParagraph()` | A paragraph wrapped in `<p>` |
| `randomHtmlHeading(int $min_word_count, int $max_word_count, int $level, string $prefix)` | A heading tag. A `$level` of `0` picks a random level from 2 to 5 |
| `randomRichText(int $min_paragraph_count, int $max_paragraph_count, string $prefix)` | Headings and paragraphs as HTML. Only the first heading gets the prefix |
| `randomEmail(?string $domain)` | An email address |
| `randomUrl(?string $domain)` | An absolute URL |
| `randomUuid()` | A UUID |
| `randomBool(int $skew)` | `TRUE` or `FALSE`, evenly split by default |
| `randomTimestamp(string $from, string $to)` | A Unix timestamp between 2 relative dates, such as `-1 year` and `now` |
| `randomDate(string $start, string $finish, bool $with_time)` | A `Y-m-d` date between 2 dates given in any order, or `Y-m-d\TH:i:00` with time |
| `randomDateRange(string $start, string $finish, string $format)` | An array with `value` and `end_value`, a range between 2 dates given in any order. For equal dates, both values are that date |
| `randomArrayItem(array $haystack)` | 1 random item, or `FALSE` when the array is empty |
| `randomArrayItems(array $haystack, int $count)` | Random items |
| `randomDisperse(array $scope, array $fillers)` | All items of `$scope` in their original order, with each filler inserted at a random position. An array filler stays 1 item |

## Static values

| Method | Returns |
|---|---|
| `staticSentence(int $count)` | A sentence of `$count` words |
| `staticString(int $length)` | Lowercase letters and digits |
| `staticName(int $length)` | Same as `staticString()` |
| `staticAbbreviation(int $length)` | A short string |
| `staticPlainParagraph()` | A paragraph of plain text |
| `staticHtmlParagraph()` | A paragraph wrapped in `<p>` |
| `staticHtmlHeading(int $words, int $level, string $prefix)` | A heading tag |
| `staticRichText(int $paragraphs, string $prefix)` | Headings and paragraphs as HTML. Only the first heading gets the prefix |

## Files, trees and tokens

| Method | Returns |
|---|---|
| `createFile(string $type, array $options, string $generation_type)` | A managed file. When one already exists at the destination, the method returns that file, unless `$options` sets `use_existing` to `FALSE`. `$type` is an `ASSET_TYPE_*` constant of `GeneratedContentAssetGenerator`, and `$generation_type` is `random` or `static`. Random files support `png`, `jpg`, `jpeg` and `txt`. Static files support `doc`, `docx`, `gif`, `jpeg`, `jpg`, `mp3`, `mp4`, `pdf`, `png`, `svg`, `xls` and `xlsx` |
| `saveTermTree(string $vid, array $tree)` | Saved terms, keyed by ID. Keys with array values become parent terms |
| `getTermsAtDepth(string $vid, int $depth, bool $load_entities)` | Terms at 1 depth of a vocabulary |
| `saveMenuTree(string $menu_name, array $tree)` | IDs of the saved menu links |
| `replaceTokens(string $string, array $replacements, ?callable $cb, string $begin_token, string $end_token)` | `$string` with each `{key}` replaced by its value. `$cb` processes each value first, and the last 2 arguments set boundaries other than `{` and `}` |

## Variations

A variation is an array of field values for 1 entity. `modules/generated_content_example2/src/Plugin/GeneratedContent/NodePage.php` shows a plugin built on variations.

| Method | Returns |
|---|---|
| `variationRandomValue(array $variation)` | The variation with each `NULL` turned into a random boolean and each array turned into 1 of its items |
| `variationFormatInfo(array $variation, int $name_length)` | A short summary of the variation, for titles and revision logs. Each key is cut to 3 characters by default |
| `variationCreateNode(string $bundle, array $variation, int $variation_idx, ?callable $postprocess_callback)` | An unsaved node, filled by the callback. The variation needs a `status` key. The title is a placeholder until the callback sets one |
| `variationFetchAll(string $callback_prefix, ?string $path)` | Variations returned by functions whose names start with the prefix, from the `*.inc` files in `$path`. Write the prefix in lowercase. A function named `<prefix>post_process` receives all the variations and returns the final list |

## Repository and logging

| Method | Returns |
|---|---|
| `addToRepository($entities)` | Nothing. It adds entities to this run's picks before `generate()` returns |
| `log(string $format, ...$args)` | Nothing. It fills `$format` with the arguments and sends the message to the status messages, the log and the Drush output |

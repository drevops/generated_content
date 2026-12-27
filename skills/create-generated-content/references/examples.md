# Shipped examples

Generated Content ships 2 example modules whose plugins show each pattern this skill uses. Paths are relative to the Generated Content module directory that Step 1 of `SKILL.md` finds. Read an example before you write a plugin of the same kind, and copy its structure: the attribute, the loop, the `log()` call and the return value.

## Example module 1: core entity types

| File | Shows |
|---|---|
| `modules/generated_content_example1/src/Plugin/GeneratedContent/User.php` | Users per role, skipping `anonymous`, `authenticated` and `administrator`. It keeps an existing account with the same name as it is, and returns it only when the account has the role. `tracking: FALSE` keeps accounts in place when **Delete** runs, and `weight: -100` runs it first. |
| `modules/generated_content_example1/src/Plugin/GeneratedContent/File.php` | Managed files of several types through `createFile()`, both random and static. `weight: -10` creates the files before any media. |
| `modules/generated_content_example1/src/Plugin/GeneratedContent/MediaImage.php` | Image media. It picks a file with `randomFile()` or `staticFile()`, skips the item when no file comes back and fills the source field with `target_id` and `alt`. |
| `modules/generated_content_example1/src/Plugin/GeneratedContent/TaxonomyTermTags.php` | A plugin that returns no entities, because the example 2 plugin for the same entity type and bundle replaces it. Write 1 plugin per entity type and bundle. |

## Example module 2: nodes, a site helper and a custom asset type

| File | Shows |
|---|---|
| `modules/generated_content_example2/src/Plugin/GeneratedContent/TaxonomyTermTags.php` | Terms with `configurable_total: TRUE` and `$this->getTotal(10)`. Every counted plugin follows this pattern. |
| `modules/generated_content_example2/src/Plugin/GeneratedContent/NodeArticle.php` | Nodes that reference generated terms through the site helper method `GeneratedContentExample2Helper::randomTags()`. Random variations decide which fields each node fills, and the revision log holds the variation summary. |
| `modules/generated_content_example2/src/Plugin/GeneratedContent/NodePage.php` | A fixed list of variations in place of a count. `postProcessVariations()` adds defaults, `replaceTokens()` builds the path alias, and `variationCreateNode()` takes a callback that copies variation values into fields. |
| `modules/generated_content_example2/src/Plugin/GeneratedContent/MediaDocument.php` | Document media with files from the built-in asset types and from a custom one. |
| `modules/generated_content_example2/src/GeneratedContentExample2Helper.php` | A site helper class. It extends `GeneratedContentHelper` and adds a site-specific picker. Plugins name it in the `helper:` attribute parameter. |
| `modules/generated_content_example2/src/GeneratedContentExample2AssetGenerator.php` | Extends `GeneratedContentAssetGenerator` to add an RTF asset type and an extra assets directory. |
| `modules/generated_content_example2/src/GeneratedContentExample2ServiceProvider.php` | Replaces the class of the `generated_content.asset_generator` service, so plugins can create the custom asset type. |

## Module code to read

| File | Read it for |
|---|---|
| `src/Attribute/GeneratedContent.php` | Every attribute parameter and its default |
| `src/Plugin/GeneratedContent/GeneratedContentPluginBase.php` | `$this->helper`, `$this->entityTypeManager` and `getTotal()` |
| `src/Helpers/GeneratedContentHelper.php` | Picks of generated and existing entities, files, allowed values, term trees, menu trees and tokens |
| `src/Helpers/GeneratedContentRandomTrait.php` | Random scalar values |
| `src/Helpers/GeneratedContentStaticTrait.php` | Static scalar values |
| `src/Helpers/GeneratedContentVariationTrait.php` | Variations |

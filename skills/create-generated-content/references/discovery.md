# Discover the content model

Read the content model from the exported configuration first. It needs no running site, and it's the version the site deploys. Use Drush to fill gaps, or when the site has no exported configuration.

## Find the configuration directory

Look in these places, in order:

1. `$settings['config_sync_directory']` in the site's `settings.php` files and the files they include. The main file is usually `web/sites/default/settings.php`.
2. A directory that holds `core.extension.yml`, usually `config/sync` or `config/default`:

   ```bash
   find . -name core.extension.yml -not -path '*/vendor/*' -not -path '*/node_modules/*'
   ```

A site with configuration splits keeps more files in other directories, such as `config/<split>`. Read those directories too, and note each bundle that exists only in a split.

`core.extension.yml` lists the enabled modules. A bundle whose module is missing from that list exists only when a split enables the module. Record that bundle as split-only.

## Files that describe the model

Each bundle has 1 file that names it:

| Entity type | Bundle file | Keys to read |
|---|---|---|
| `node` | `node.type.<bundle>.yml` | `name` |
| `taxonomy_term` | `taxonomy.vocabulary.<vid>.yml` | `name` |
| `media` | `media.type.<bundle>.yml` | `source`, the media source plugin such as `image` or `oembed:video`. `source_configuration.source_field` names the field that holds the media |
| `paragraph` | `paragraphs.paragraphs_type.<bundle>.yml` | `label` |
| `block_content` | `block_content.type.<bundle>.yml` | `label` |
| `menu_link_content` | `system.menu.<menu>.yml` | `label`. Menu links belong to a menu, and every menu link has the `menu_link_content` bundle |
| `user` | `user.role.<role>.yml` | The roles to create accounts for |

The fields of a bundle live in 2 files:

- `field.field.<entity_type>.<bundle>.<field>.yml` holds the bundle's field: `field_type`, `required`, `default_value` and `settings`. On an `entity_reference` field, `settings.handler_settings.target_bundles` lists the bundles the field accepts.
- `field.storage.<entity_type>.<field>.yml` holds the storage that every bundle with the field shares: `cardinality`, where `-1` is unlimited, `settings.target_type` for references and `settings.allowed_values` for list fields.

Base fields such as `title`, `status`, `uid`, `created` and `path` have no field files. Set the label field and `status` on every entity. The label field is `title` on nodes, `name` on terms and media, and `info` on blocks. Set `path` when the site shows aliases and the bundle has no `pathauto.pattern.*.yml`.

These files change what a plugin writes:

- `workflows.workflow.<id>.yml` defines a content moderation workflow. Each bundle under its `type_settings.entity_types` needs a `moderation_state` value, such as `published` or `draft`, on top of `status`. The file exists only when its module is enabled, because configuration of a disabled module can't be exported, so it alone proves the bundle is moderated.
- `filter.format.<format>.yml` defines a text format. Use a format the site has, usually `basic_html` or `full_html`. Check that the field's `settings.allowed_formats` permits it.
- `core.entity_form_display.<entity_type>.<bundle>.default.yml` lists the fields an editor sees, in order. A field with no widget is usually filled by its `default_value` or by a module on save. Check both before you skip the field, and fill a required field that neither sets.

## Discover with Drush

On a running site, these commands give the same facts. Run Drush through the project's wrapper.

```bash
drush field:info node article
drush config:get node.type.article
drush config:get field.storage.node.field_tags
drush php:eval "print_r(array_keys(\Drupal::service('entity_type.bundle.info')->getBundleInfo('node')));"
```

When the configuration directory and the running site disagree, trust the configuration directory and list the bundles that differ. In a manual build, ask the user which one to follow.

## What to skip

List each skipped bundle and field in the report:

- Bundles with no field an editor fills and no page of their own, such as a vocabulary that only a module uses.
- Fields that a module fills on save, such as `path` on a bundle with a Pathauto pattern, `metatag` and `comment` fields.
- Content entity types with no editing form and no page, such as `shortcut` or `path_alias`.

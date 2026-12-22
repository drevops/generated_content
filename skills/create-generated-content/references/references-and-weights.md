# References and weights

A reference field can only point to entities that exist when its plugin runs. Plugins run in `weight` order, lowest first, so every plugin gets a higher weight than the plugins whose entities it references. This page covers building that order and filling each kind of reference.

## Build the reference graph

Draw 1 edge from a bundle to each bundle that 1 of its fields references:

| Field type | Target entity type | Target bundles |
|---|---|---|
| `entity_reference` | `settings.target_type` in the field storage | `settings.handler_settings.target_bundles` in the field. An empty list accepts every bundle of the target type |
| `entity_reference_revisions` | `settings.target_type`, usually `paragraph` | `settings.handler_settings.target_bundles` |
| `image`, `file` | `file` | The file extensions in `settings.file_extensions` |
| Base field `uid` | `user` | Every role |

A field whose `settings.handler` is `views` takes its targets from a view. Read the view's filters for the target bundles.

## Weight bands

Give each entity type a band, and leave gaps so a later plugin fits without renumbering:

| Entity type | Weight band |
|---|---|
| `user` | `-100` |
| `file` | `-10` |
| `media` | `0` to `9` |
| `taxonomy_term` | `10` to `29` |
| `node` | `30` to `69` |
| `block_content` | `70` to `79` |
| `menu_link_content` | `90` |

Inside a band, sort the bundles so each bundle comes after the bundles it references, and step the weight by 1 per level. For example, `venue` gets `30` and `event` gets `31` when events reference venues. A reference can point to a band with a higher weight, such as a media field that references a vocabulary. Give the referencing bundle a weight above its target, and say so in the report.

## Fill a reference to a generated bundle

Pick from the entities that earlier plugins generated:

```php
$node->set('field_venue', $this->helper::staticNode('venue'));
$node->set('field_topics', $this->helper::staticTerms('topics', 2));
$node->set('field_image', $this->helper::staticMediaItem('image'));
$node->set('uid', $this->helper::staticUser());
```

The `static*` methods cycle through the generated entities in a fixed order, so each run gives the same pairs. Each pick method returns `NULL` or an empty array when the target bundle has no generated entities. Leave the field empty in that case, unless it's required.

A plugin with `tracking: FALSE`, such as the users example, keeps its entities in memory for the current run only. Picks of those entities work only when both plugins run in the same run. For an author field, fall back to an existing account: `$this->helper::staticUser() ?? $this->helper::randomRealUser()`.

## Fill a reference to a bundle outside the selection

In a manual build, a selected bundle can reference a bundle the user left out. Fill the field with the site's existing content through the `randomReal*` methods, such as `randomRealNode('venue')` or `randomRealTerms('topics', 2)`. These methods skip generated entities.

When the field is required and the site has no entities of the target bundle, the plugin can't save valid entities. Tell the user, and add the target bundle to the selection.

## Self-references

A field that references its own bundle, such as related articles on an article, can't pick from the generated entities while its plugin runs. The module adds a plugin's entities to the pool after `generate()` returns. Fill the field in a 2nd pass inside the same plugin:

```php
$count = count($nodes);

foreach ($nodes as $i => $node) {
  $related = [];
  for ($offset = 1; $offset <= min(2, $count - 1); $offset++) {
    $related[] = $nodes[($i + $offset) % $count];
  }

  $node->set('field_related', $related);
  $node->save();
}
```

`$nodes` is a list keyed from 0. Each node gets up to 2 other nodes and never itself, and a single node gets none.

When a helper method has to pick from these entities before `generate()` returns, call `$this->helper::addToRepository($nodes)` first.

## Cycles between bundles

When 2 bundles reference each other, 1 of them runs first and can't fill its side. Break the cycle at a field that isn't required:

1. Give the bundle whose reference is optional the lower weight, and leave that field empty in its plugin.
2. In the plugin with the higher weight, fill its own field and save its own entities.
3. When the empty side has to show content, such as a venue that lists its events, fill it in a 2nd pass of the plugin with the higher weight. Pick the earlier bundle's entities with the `static*` methods, set the field and save them. Return only the plugin's own entities, because the earlier plugin already returned the others.

When both sides are required, take the 2nd-pass route for whichever side is filled last, and say so in the report.

## Paragraphs

Paragraphs belong to the entity that holds them, so they never get a plugin. The host's plugin builds them, through 1 site helper method per paragraph type, and sets them on its `entity_reference_revisions` field. The field saves new paragraphs when the host saves:

```php
$node->set('field_components', [
  MysiteGeneratedContentHelper::paragraphText(),
  MysiteGeneratedContentHelper::paragraphImage(),
]);
$node->save();
```

A paragraph type that holds other paragraphs builds its children the same way, inside its own helper method. Fill the references inside a paragraph, such as a media field, with the same pick methods as any other field. The plugin returns only the host entities.

## Menus

Menu links reference the pages they link to, so they run last. Build them with `saveMenuTree()`, which takes link titles as keys and paths that start with `/` as values. Nest a `children` array under a `link` to build a deeper level. It returns the IDs of the links it saves. Load those links and return them, so **Delete** removes them:

```php
$tree = [];
foreach ($this->helper::staticNodes('event', 3) as $node) {
  $tree[$node->label()] = '/node/' . $node->id();
}

$mlids = $this->helper::saveMenuTree('main', $tree);

return $this->entityTypeManager->getStorage('menu_link_content')->loadMultiple($mlids);
```

Give the plugin `entity_type: 'menu_link_content'` and `bundle: 'menu_link_content'`. Every menu shares that bundle, so 1 plugin builds every menu.

<?php

declare(strict_types=1);

namespace Drupal\generated_content\Helpers;

use Drupal\node\Entity\Node;

/**
 * Handle all variation helpers in one place.
 *
 * Variations allow to provide sets of data to be then passed to field converter
 * for bulk content creation.
 *
 * @package Drupal\generated_content
 *
 * @SuppressWarnings(PHPMD.CyclomaticComplexity)
 */
trait GeneratedContentVariationTrait {

  /**
   * Generate random variation structure.
   *
   * @param array<mixed> $variation
   *   Variation.
   *
   * @return array<mixed>
   *   Variation structure.
   */
  public static function variationRandomValue(array $variation): array {
    foreach ($variation as $name => $value) {
      // NULL values are considered random bool.
      if (is_null($value)) {
        // Skew random results to generate more content.
        $variation[$name] = mt_rand(0, 100) > 33;
      }
      elseif (is_array($value)) {
        shuffle($value);
        $variation[$name] = reset($value);
      }
    }

    return $variation;
  }

  /**
   * Format variation as a string.
   *
   * @param array<mixed> $variation
   *   Variation.
   * @param int $name_length
   *   Name length.
   *
   * @return string
   *   Variation format info.
   */
  public static function variationFormatInfo(array $variation, int $name_length = 3): string {
    $output = [];

    foreach ($variation as $name => $value) {
      $value_string = 'N';

      if (is_array($value)) {
        $value_string = count($value);
      }
      elseif (is_int($value)) {
        $value_string = $value === 0 ? 'N' : $value;
      }
      elseif (is_string($value)) {
        $value = strip_tags($value);
        $value_string = trim(substr($value, 0, 3));
      }
      elseif ($value) {
        $value_string = 'Y';
      }

      $name = str_replace([' ', '-', '_'], '', $name);
      $name = substr($name, 0, $name_length);
      $name = ucfirst($name);

      $output[] = sprintf('%s: %s', $name, $value_string);
    }

    return implode(', ', $output);
  }

  /**
   * Collect and return variations.
   *
   * @param string $callback_prefix
   *   Variations callback prefix. Used to distinguish between variations
   *   used in different generation cases.
   * @param string|null $path
   *   Optional path to the directory with variation files to include. If not
   *   provided, variation callbacks will be used from the currently available
   *   user-defined functions.
   *
   * @return array<mixed>
   *   Array of variations.
   *
   * @throws \Exception
   *   If $path is not a directory or not readable.
   */
  public static function variationFetchAll(string $callback_prefix, ?string $path = NULL): array {
    $variations = [];

    if ($path) {
      if (!file_exists($path) || !is_dir($path)) {
        throw new \Exception(sprintf('Variation directory path "%s" does not exist.', $path));
      }

      // Sequential number prefixes on files make the loading order
      // predictable.
      $files = glob($path . DIRECTORY_SEPARATOR . '*.inc');
      if ($files) {
        foreach ($files as $filename) {
          require_once $filename;
        }
      }
    }

    $postprocess_callback = $callback_prefix . 'post_process';
    $functions = get_defined_functions();
    $functions = $functions['user'];
    $callbacks = array_filter($functions, fn(string $value): bool => str_starts_with($value, $callback_prefix) && $value !== $postprocess_callback);

    foreach ($callbacks as $function) {
      if (is_callable($function)) {
        $return = call_user_func($function);
        if (!empty($return) && is_array($return)) {
          $variations = array_merge($variations, $return);
        }
      }
    }

    // The post-process callback belongs in a helper file that loads first,
    // such as 01.helper.inc.
    if (is_callable($postprocess_callback)) {
      $variations = call_user_func($postprocess_callback, $variations);
    }

    return $variations;
  }

  /**
   * Create a node object from the variation.
   *
   * @param string $bundle
   *   Node bundle.
   * @param array<mixed> $variation
   *   Variation value.
   * @param int $variation_idx
   *   Variation index.
   * @param callable $postprocess_callback
   *   Optional post-process callback. Used to additionally enhance created node
   *   with field values.
   *
   * @return \Drupal\Core\Entity\EntityInterface|\Drupal\node\Entity\Node
   *   Created unsaved node object.
   */
  public static function variationCreateNode($bundle, array $variation, $variation_idx, ?callable $postprocess_callback = NULL) {
    $node = Node::create([
      'type' => $bundle,
      'title' => 'Node title from variation',
      'status' => $variation['status'],
      'moderation_state' => $variation['status'] ? 'published' : 'draft',
    ]);

    // Post-processors check, for every field, that the variation provides it
    // and that the field exists on the entity.
    if ($postprocess_callback && is_callable($postprocess_callback)) {
      call_user_func($postprocess_callback, $node, $variation, $variation_idx);
    }

    return $node;
  }

}

<?php

declare(strict_types=1);

namespace Drupal\riverside_generated_content;

use Drupal\generated_content\Helpers\GeneratedContentHelper;

/**
 * Builds values and entities for the Riverside content generators.
 */
class RiversideGeneratedContentHelper extends GeneratedContentHelper {

  /**
   * Picks static terms from the 'topics' vocabulary.
   *
   * @param int|null $count
   *   Number of terms, or NULL for all of them.
   *
   * @return \Drupal\taxonomy\TermInterface[]
   *   Terms.
   */
  public static function staticTopics(?int $count = NULL): array {
    /** @var \Drupal\taxonomy\TermInterface[] $terms */
    $terms = static::staticTerms('topics', $count);

    return $terms;
  }

}

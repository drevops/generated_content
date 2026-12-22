<?php

declare(strict_types=1);

namespace Drupal\Tests\generated_content\Unit;

use Drupal\Component\Serialization\Yaml;
use Drupal\generated_content\Helpers\GeneratedContentHelper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the agent skills shipped in the 'skills' directory.
 *
 * The skills name module files and helper methods in prose, so a rename in
 * the code leaves them stale without a failing test.
 *
 * @group generated_content
 */
#[Group('generated_content')]
class GeneratedContentSkillsTest extends GeneratedContentUnitTestBase {

  /**
   * Base helper methods the skills call outside the helper API reference.
   */
  const HELPER_METHODS_WITHOUT_PREFIX = [
    'addToRepository',
    'createFile',
    'getTermsAtDepth',
    'log',
    'replaceTokens',
    'saveMenuTree',
    'saveTermTree',
  ];

  /**
   * Test that the skill frontmatter follows the Agent Skills format.
   *
   * @dataProvider dataProviderFrontmatter
   */
  #[DataProvider('dataProviderFrontmatter')]
  public function testFrontmatter(string $skill_dir): void {
    $frontmatter = static::parseFrontmatter($skill_dir . '/SKILL.md');

    $this->assertSame(basename($skill_dir), $frontmatter['name'] ?? NULL, 'The skill name matches its directory.');
    $this->assertMatchesRegularExpression('/^[a-z0-9]+(-[a-z0-9]+)*$/', $frontmatter['name']);
    $this->assertLessThanOrEqual(64, strlen((string) $frontmatter['name']));

    $this->assertIsString($frontmatter['description'] ?? NULL);
    $this->assertNotEmpty(trim((string) $frontmatter['description']));
    $this->assertLessThanOrEqual(1024, strlen((string) $frontmatter['description']));
  }

  /**
   * Data provider for testFrontmatter().
   *
   * @return array<string, array{string}>
   *   Skill directories, keyed by skill name.
   */
  public static function dataProviderFrontmatter(): array {
    return static::skillDirectories();
  }

  /**
   * Test that the module files and documents a skill names exist.
   *
   * @dataProvider dataProviderPathsExist
   */
  #[DataProvider('dataProviderPathsExist')]
  public function testPathsExist(string $file): void {
    $this->assertFileIsReadable($file);
    $content = (string) file_get_contents($file);

    preg_match_all('/`((?:modules|src)\/[\w\/.-]+\.(?:php|yml))`/', $content, $matches);
    foreach (array_unique($matches[1]) as $path) {
      $this->assertFileExists(static::moduleRoot() . '/' . $path, sprintf('%s names %s.', basename($file), $path));
    }

    preg_match_all('/\]\(([\w\/.-]+\.md)\)/', $content, $matches);
    foreach (array_unique($matches[1]) as $path) {
      $this->assertFileExists(dirname($file) . '/' . $path, sprintf('%s links to %s.', basename($file), $path));
    }
  }

  /**
   * Data provider for testPathsExist().
   *
   * @return array<string, array{string}>
   *   Markdown files of every skill, keyed by their path in the skill.
   */
  public static function dataProviderPathsExist(): array {
    return static::skillDocuments();
  }

  /**
   * Test that the helper methods a skill calls exist on the base helper.
   *
   * @dataProvider dataProviderHelperMethodsExist
   */
  #[DataProvider('dataProviderHelperMethodsExist')]
  public function testHelperMethodsExist(string $file): void {
    $this->assertFileIsReadable($file);
    $content = (string) file_get_contents($file);

    $methods = static::extractHelperMethods($content);

    // The first column of the API reference tables lists base helper methods,
    // so every method there is checked, whatever its prefix.
    if (basename($file) === 'helper-api.md') {
      preg_match_all('/^\| `(\w+)\(/m', $content, $matches);
      $methods = array_merge($methods, $matches[1]);
      $this->assertNotEmpty($matches[1], 'The helper API reference lists methods.');
    }

    foreach (array_unique($methods) as $method) {
      $this->assertTrue(method_exists(GeneratedContentHelper::class, $method), sprintf('%s calls %s(), which GeneratedContentHelper defines.', basename($file), $method));
    }

    // Site helper classes in examples are not shipped, so only calls on a
    // shipped helper class are checked.
    $shipped_helpers = static::shippedHelperSources();
    preg_match_all('/\b(\w+Helper)::(\w+)\(/', $content, $matches, PREG_SET_ORDER);
    foreach ($matches as [, $class, $method]) {
      if (isset($shipped_helpers[$class])) {
        $this->assertMatchesRegularExpression('/\bfunction ' . $method . '\(/', $shipped_helpers[$class], sprintf('%s calls %s::%s(), which the class defines.', basename($file), $class, $method));
      }
    }
  }

  /**
   * Data provider for testHelperMethodsExist().
   *
   * @return array<string, array{string}>
   *   Markdown files of every skill, keyed by their path in the skill.
   */
  public static function dataProviderHelperMethodsExist(): array {
    return static::skillDocuments();
  }

  /**
   * Test that the skill evals are complete and their fixtures exist.
   *
   * @dataProvider dataProviderEvals
   */
  #[DataProvider('dataProviderEvals')]
  public function testEvals(string $skill_dir): void {
    $evals_file = $skill_dir . '/evals/evals.json';
    $this->assertFileExists($evals_file);

    $evals = json_decode((string) file_get_contents($evals_file), TRUE, 512, JSON_THROW_ON_ERROR);
    $this->assertIsArray($evals);
    $this->assertSame(basename($skill_dir), $evals['skill_name'] ?? NULL);
    $this->assertNotEmpty($evals['evals'] ?? NULL);

    $ids = [];
    foreach ($evals['evals'] as $eval) {
      $this->assertIsInt($eval['id'] ?? NULL);
      $ids[] = $eval['id'];

      foreach (['name', 'prompt', 'expected_output'] as $key) {
        $this->assertIsString($eval[$key] ?? NULL, sprintf('Eval %s has "%s".', $eval['id'], $key));
        $this->assertNotEmpty(trim((string) $eval[$key]), sprintf('Eval %s has "%s".', $eval['id'], $key));
      }

      $this->assertNotEmpty($eval['expectations'] ?? NULL, sprintf('Eval %s has expectations.', $eval['id']));
      $this->assertContainsOnlyString($eval['expectations']);

      foreach ($eval['files'] ?? [] as $path) {
        $this->assertFileExists($skill_dir . '/' . $path, sprintf('Eval %s names fixture %s.', $eval['id'], $path));
      }
    }

    $this->assertSame(array_unique($ids), $ids, 'Eval IDs are unique.');
  }

  /**
   * Data provider for testEvals().
   *
   * @return array<string, array{string}>
   *   Skill directories, keyed by skill name.
   */
  public static function dataProviderEvals(): array {
    return static::skillDirectories();
  }

  /**
   * Test that the shipped helper classes are found for the method check.
   */
  public function testShippedHelperSources(): void {
    $sources = static::shippedHelperSources();

    $this->assertArrayHasKey('GeneratedContentHelper', $sources);
    $this->assertArrayHasKey('GeneratedContentExample2Helper', $sources);
    $this->assertStringContainsString('function randomTags(', $sources['GeneratedContentExample2Helper']);
  }

  /**
   * Test that the method extraction finds base helper calls only.
   *
   * @param string $content
   *   Markdown content.
   * @param string[] $expected
   *   Expected method names.
   *
   * @dataProvider dataProviderExtractHelperMethods
   */
  #[DataProvider('dataProviderExtractHelperMethods')]
  public function testExtractHelperMethods(string $content, array $expected): void {
    $this->assertSame($expected, static::extractHelperMethods($content));
  }

  /**
   * Data provider for testExtractHelperMethods().
   *
   * @return array<string, array{string, string[]}>
   *   Markdown content and the method names expected from it.
   */
  public static function dataProviderExtractHelperMethods(): array {
    return [
      'no calls' => ['Plain text.', []],
      'helper call' => ['$this->helper::staticNode(\'venue\')', ['staticNode']],
      'static call' => ['return static::staticTerms(\'topics\', $count);', ['staticTerms']],
      'inline code with prefix' => ['Use `randomEmail()`.', ['randomEmail']],
      'inline code without prefix' => ['Use `saveTermTree($vid, $tree)`.', ['saveTermTree']],
      'inline code of other function' => ['Use `sprintf(\'%s\', $i)` or `date(\'Y\')`.', []],
      'wildcard' => ['Use the `randomReal*()` methods.', []],
      'site helper call' => ['MysiteGeneratedContentHelper::paragraphText()', []],
      'definition' => ['public static function staticAddress(): array {', []],
      'several' => ['`staticSentence(4)` and $this->helper::log(\'%s\', $x)', ['log', 'staticSentence']],
    ];
  }

  /**
   * Extracts the base helper method names that Markdown content calls.
   *
   * @param string $content
   *   Markdown content.
   *
   * @return string[]
   *   Sorted unique method names.
   */
  protected static function extractHelperMethods(string $content): array {
    $methods = [];

    preg_match_all('/(?:\$this->helper::|\bstatic::)(\w+)\(/', $content, $matches);
    $methods = array_merge($methods, $matches[1]);

    preg_match_all('/`(\w+)\(/', $content, $matches);
    foreach ($matches[1] as $method) {
      if (preg_match('/^(random|static|variation)[A-Z]/', $method) || in_array($method, static::HELPER_METHODS_WITHOUT_PREFIX, TRUE)) {
        $methods[] = $method;
      }
    }

    $methods = array_unique($methods);
    sort($methods);

    return $methods;
  }

  /**
   * Returns the directory of every skill.
   *
   * @return array<string, array{string}>
   *   Skill directories, keyed by skill name.
   */
  protected static function skillDirectories(): array {
    $data = [];

    foreach (glob(static::moduleRoot() . '/skills/*', GLOB_ONLYDIR) ?: [] as $skill_dir) {
      $data[basename($skill_dir)] = [$skill_dir];
    }

    return $data;
  }

  /**
   * Returns the Markdown files of every skill.
   *
   * @return array<string, array{string}>
   *   Markdown files, keyed by skill name and their path in the skill.
   */
  protected static function skillDocuments(): array {
    $data = [];

    foreach (static::skillDirectories() as [$skill_dir]) {
      $files = array_merge(glob($skill_dir . '/*.md') ?: [], glob($skill_dir . '/references/*.md') ?: [], glob($skill_dir . '/evals/*.md') ?: []);
      foreach ($files as $file) {
        $data[basename($skill_dir) . '/' . substr($file, strlen($skill_dir) + 1)] = [$file];
      }
    }

    return $data;
  }

  /**
   * Returns the source of every helper class the module ships.
   *
   * @return array<string, string>
   *   Source code, keyed by class short name.
   */
  protected static function shippedHelperSources(): array {
    $root = static::moduleRoot();
    $files = array_merge(glob($root . '/src/Helpers/*Helper.php') ?: [], glob($root . '/modules/*/src/*Helper.php') ?: []);

    $sources = [];
    foreach ($files as $file) {
      $sources[basename($file, '.php')] = (string) file_get_contents($file);
    }

    return $sources;
  }

  /**
   * Parses the YAML frontmatter of a Markdown file.
   *
   * @return array<string, mixed>
   *   Frontmatter values.
   */
  protected static function parseFrontmatter(string $file): array {
    $content = (string) file_get_contents($file);

    if (!preg_match('/\A---\n(.*?)\n---\n/s', $content, $matches)) {
      return [];
    }

    $frontmatter = Yaml::decode($matches[1]);

    return is_array($frontmatter) ? $frontmatter : [];
  }

  /**
   * Returns the module root directory.
   */
  protected static function moduleRoot(): string {
    return dirname(__DIR__, 3);
  }

}

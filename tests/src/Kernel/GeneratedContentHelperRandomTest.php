<?php

declare(strict_types=1);

namespace Drupal\Tests\generated_content\Kernel;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\Group;
use Drupal\generated_content\Helpers\GeneratedContentHelper;

/**
 * Tests random content generation.
 *
 * @group generated_content
 */
#[Group('generated_content')]
#[RunTestsInSeparateProcesses]
class GeneratedContentHelperRandomTest extends GeneratedContentKernelTestBase {

  /**
   * Test randomSentence().
   */
  public function testRandomSentence(): void {
    $helper = GeneratedContentHelper::getInstance();

    $content = $helper::randomSentence();
    $word_count = count(explode(' ', $content));
    $this->assertGreaterThanOrEqual(5, $word_count);
    $this->assertLessThanOrEqual(10, $word_count);
    $this->assertSame('.', substr($content, -1));

    $content = $helper::randomSentence(4, 4);
    $word_count = count(explode(' ', $content));
    $this->assertSame(4, $word_count);
    $this->assertSame('.', substr($content, -1));

    $content1 = $helper::randomSentence();
    $content2 = $helper::randomSentence();
    $this->assertNotSame($content1, $content2);
  }

  /**
   * Test randomString().
   */
  public function testRandomString(): void {
    $helper = GeneratedContentHelper::getInstance();

    $content = $helper::randomString();
    $this->assertSame(32, strlen($content));

    $content = $helper::randomString(5);
    $this->assertSame(5, strlen($content));

    $content1 = $helper::randomString();
    $content2 = $helper::randomString();
    $this->assertNotSame($content1, $content2);
  }

  /**
   * Test randomName().
   */
  public function testRandomName(): void {
    $helper = GeneratedContentHelper::getInstance();

    $content = $helper::randomName();
    $this->assertSame(16, strlen($content));

    $content = $helper::randomName(5);
    $this->assertSame(5, strlen($content));

    $content1 = $helper::randomName();
    $content2 = $helper::randomName();
    $this->assertNotSame($content1, $content2);
  }

  /**
   * Test randomAbbreviation().
   */
  public function testRandomAbbreviation(): void {
    $helper = GeneratedContentHelper::getInstance();

    $content = $helper::randomAbbreviation();
    $this->assertSame(2, strlen($content));

    $content = $helper::randomAbbreviation(5);
    $this->assertSame(5, strlen($content));

    $samples = [];
    for ($i = 0; $i < 20; $i++) {
      $samples[] = $helper::randomAbbreviation();
    }
    $this->assertGreaterThan(1, count(array_unique($samples)));
  }

  /**
   * Test randomPlainParagraph().
   */
  public function testRandomPlainParagraph(): void {
    $helper = GeneratedContentHelper::getInstance();

    $content = $helper::randomPlainParagraph();
    $this->assertStringNotContainsString("\n", $content);
    $this->assertStringNotContainsString("\r", $content);

    $content1 = $helper::randomPlainParagraph();
    $content2 = $helper::randomPlainParagraph();
    $this->assertNotSame($content1, $content2);
  }

  /**
   * Test randomHtmlParagraph().
   */
  public function testRandomHtmlParagraph(): void {
    $helper = GeneratedContentHelper::getInstance();

    $content = $helper::randomHtmlParagraph();
    $this->assertStringNotContainsString("\n", $content);
    $this->assertStringNotContainsString("\r", $content);
    $this->assertStringContainsString("<p>", $content);
    $this->assertStringContainsString("</p>", $content);

    $content1 = $helper::randomHtmlParagraph();
    $content2 = $helper::randomHtmlParagraph();
    $this->assertNotSame($content1, $content2);
  }

  /**
   * Test randomHtmlHeading().
   */
  public function testRandomHtmlHeading(): void {
    $helper = GeneratedContentHelper::getInstance();

    $content = $helper::randomHtmlHeading();
    $this->assertStringNotContainsString("\n", $content);
    $this->assertStringNotContainsString("\r", $content);
    $this->assertStringContainsString("<h1>", $content);
    $this->assertStringContainsString("</h1>", $content);
    $word_count = count(explode(' ', $content));
    $this->assertGreaterThanOrEqual(5, $word_count);
    $this->assertLessThanOrEqual(10, $word_count);

    $content = $helper::randomHtmlHeading(4, 4, 3);
    $this->assertStringNotContainsString("\n", $content);
    $this->assertStringNotContainsString("\r", $content);
    $this->assertStringContainsString("<h3>", $content);
    $this->assertStringContainsString("</h3>", $content);
    $word_count = count(explode(' ', $content));
    $this->assertSame(4, $word_count);

    $content = $helper::randomHtmlHeading(4, 4, 3, 'custom_prefix');
    $this->assertStringNotContainsString("\n", $content);
    $this->assertStringNotContainsString("\r", $content);
    $this->assertStringContainsString("<h3>custom_prefix", $content);
    $this->assertStringContainsString("</h3>", $content);
    $word_count = count(explode(' ', $content));
    $this->assertSame(4, $word_count);

    $content1 = $helper::randomHtmlHeading();
    $content2 = $helper::randomHtmlHeading();
    $this->assertNotSame($content1, $content2);
  }

  /**
   * Test randomRichText().
   */
  public function testRandomRichText(): void {
    $helper = GeneratedContentHelper::getInstance();

    $content = $helper::randomRichText();
    $this->assertStringNotContainsString("\n", $content);
    $this->assertStringNotContainsString("\r", $content);
    $this->assertStringContainsString("<h2>", $content);
    $this->assertStringContainsString("</h2>", $content);
    $this->assertStringContainsString("<p>", $content);
    $this->assertStringContainsString("</p>", $content);
    $paragraphs_count = substr_count($content, '<p>');
    $this->assertGreaterThanOrEqual(4, $paragraphs_count);
    $this->assertLessThanOrEqual(12, $paragraphs_count);
    $headings_count = substr_count($content, '<h');
    $this->assertSame((int) ceil($paragraphs_count / 2), $headings_count);

    $content = $helper::randomRichText(4, 4);
    $this->assertStringNotContainsString("\n", $content);
    $this->assertStringNotContainsString("\r", $content);
    $this->assertStringContainsString("<h2>", $content);
    $this->assertStringContainsString("</h2>", $content);
    $this->assertStringContainsString("<p>", $content);
    $this->assertStringContainsString("</p>", $content);
    $paragraphs_count = substr_count($content, '<p>');
    $this->assertSame(4, $paragraphs_count);
    $headings_count = substr_count($content, '<h');
    $this->assertSame(2, $headings_count);

    $content1 = $helper::randomRichText();
    $content2 = $helper::randomRichText();
    $this->assertNotSame($content1, $content2);
  }

  /**
   * Test that randomRichText() adds the prefix to the first heading only.
   */
  public function testRandomRichTextPrefix(): void {
    $helper = GeneratedContentHelper::getInstance();

    $content = $helper::randomRichText(5, 5, 'custom_prefix');
    $this->assertSame(3, substr_count($content, '<h'));
    $this->assertStringStartsWith('<h2>custom_prefix', $content);
    $this->assertSame(1, substr_count($content, 'custom_prefix'));
  }

  /**
   * Test randomEmail().
   */
  public function testRandomEmail(): void {
    $helper = GeneratedContentHelper::getInstance();

    $content = $helper::randomEmail();
    $this->assertStringContainsString('@', $content);
    $this->assertStringContainsString('.com', $content);

    $content = $helper::randomEmail('example.org');
    $this->assertStringContainsString('@example.org', $content);
    $this->assertStringNotContainsString('.com', $content);

    $content1 = $helper::randomEmail();
    $content2 = $helper::randomEmail();
    $this->assertNotSame($content1, $content2);
  }

  /**
   * Test randomUrl().
   */
  public function testRandomUrl(): void {
    $helper = GeneratedContentHelper::getInstance();

    $content = $helper::randomUrl();
    $this->assertStringContainsString('https://www.example.com/', $content);
    $this->assertGreaterThan(strlen('https://www.example.com/') + 1, strlen($content));

    $content = $helper::randomUrl('www.example.org');
    $this->assertStringContainsString('https://www.example.org/', $content);
    $this->assertGreaterThan(strlen('https://www.example.org/') + 1, strlen($content));
    $this->assertStringNotContainsString('www.example.com', $content);

    $content = $helper::randomUrl('www.example.org/');
    $this->assertStringContainsString('https://www.example.org/', $content);
    $this->assertGreaterThan(strlen('https://www.example.org/') + 1, strlen($content));
    $this->assertStringNotContainsString('www.example.com', $content);

    $content1 = $helper::randomUrl();
    $content2 = $helper::randomUrl();
    $this->assertNotSame($content1, $content2);
  }

  /**
   * Test randomUuid().
   */
  public function testRandomUuid(): void {
    $helper = GeneratedContentHelper::getInstance();

    $content = $helper::randomUuid();
    $parts = explode('-', $content);
    $this->assertCount(5, $parts);
    $this->assertMatchesRegularExpression('/[0-9a-f-]/', $content);

    $content1 = $helper::randomUuid();
    $content2 = $helper::randomUuid();
    $this->assertNotSame($content1, $content2);
  }

  /**
   * Test randomBool().
   */
  public function testRandomBool(): void {
    $helper = GeneratedContentHelper::getInstance();

    // A skew above 100 clamps to 100, so no roll exceeds it.
    for ($i = 0; $i < 20; $i++) {
      $this->assertFalse($helper::randomBool(1000));
    }

    // A skew below 0 clamps to 0, so only a roll of 0 returns FALSE.
    $trues = 0;
    for ($i = 0; $i < 200; $i++) {
      $trues += (int) $helper::randomBool(-1000);
    }
    $this->assertGreaterThan(150, $trues);
  }

  /**
   * Test randomArrayItems().
   */
  public function testRandomArrayItems(): void {
    $helper = GeneratedContentHelper::getInstance();

    $array = [
      'k1' => 'v1',
      'k2' => 'v2',
      'k3' => 'v3',
    ];

    $values = $helper::randomArrayItems($array, 1);
    $this->assertCount(1, array_intersect($values, $array));
    $this->assertCount(1, array_intersect_key($values, $array));

    $values = $helper::randomArrayItems($array, 2);
    $this->assertCount(2, array_intersect($values, $array));
    $this->assertCount(2, array_intersect_key($values, $array));
  }

  /**
   * Test randomArrayItem().
   */
  public function testRandomArrayItem(): void {
    $helper = GeneratedContentHelper::getInstance();

    $array = [
      'k1' => 'v1',
      'k2' => 'v2',
      'k3' => 'v3',
    ];

    $value = $helper::randomArrayItem($array);
    $this->assertIsNotArray($value);
    $this->assertTrue(in_array($value, $array));
  }

  /**
   * Test randomArrayItem() with an empty haystack.
   */
  public function testRandomArrayItemEmpty(): void {
    $helper = GeneratedContentHelper::getInstance();

    $this->assertFalse($helper::randomArrayItem([]));
  }

  /**
   * Test randomArrayItems() with zero count.
   */
  public function testRandomArrayItemsZero(): void {
    $helper = GeneratedContentHelper::getInstance();

    $this->assertSame([], $helper::randomArrayItems(['a', 'b', 'c'], 0));
  }

  /**
   * Test randomTimestamp() default and explicit ranges.
   */
  public function testRandomTimestamp(): void {
    $helper = GeneratedContentHelper::getInstance();

    $default = $helper::randomTimestamp();
    $now = time();
    $one_year = 60 * 60 * 24 * 366;
    $this->assertGreaterThanOrEqual($now - $one_year, $default);
    $this->assertLessThanOrEqual($now + $one_year, $default);

    $explicit = $helper::randomTimestamp('-1day', '+1day');
    $this->assertGreaterThanOrEqual($now - 60 * 60 * 24 - 1, $explicit);
    $this->assertLessThanOrEqual($now + 60 * 60 * 24 + 1, $explicit);
  }

  /**
   * Test randomTimestamp() rejects invalid "from".
   */
  public function testRandomTimestampInvalidFrom(): void {
    $helper = GeneratedContentHelper::getInstance();

    $this->expectException(\Exception::class);
    $this->expectExceptionMessage('From value is not valid.');
    $helper::randomTimestamp('not-a-date');
  }

  /**
   * Test randomTimestamp() rejects invalid "to".
   */
  public function testRandomTimestampInvalidTo(): void {
    $helper = GeneratedContentHelper::getInstance();

    $this->expectException(\Exception::class);
    $this->expectExceptionMessage('To value is not valid.');
    $helper::randomTimestamp('-1year', 'also-not-a-date');
  }

  /**
   * Test randomDate() default behaviour and explicit format.
   */
  public function testRandomDate(): void {
    $helper = GeneratedContentHelper::getInstance();

    $date = $helper::randomDate();
    $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $date);

    $date_with_time = $helper::randomDate('now', 'now', TRUE);
    $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:00$/', $date_with_time);

    $explicit_range = $helper::randomDate('2020-01-01', '2020-12-31');
    $this->assertGreaterThanOrEqual('2020-01-01', $explicit_range);
    $this->assertLessThanOrEqual('2020-12-31', $explicit_range);
  }

  /**
   * Test randomDate() returns every date between the 2 given ones.
   *
   * @param string $start
   *   Start date.
   * @param string $finish
   *   Finish date.
   * @param bool $with_time
   *   Whether to include time.
   * @param array<string> $expected
   *   All dates that the method can return.
   */
  #[DataProvider('dataProviderRandomDateOrder')]
  public function testRandomDateOrder(string $start, string $finish, bool $with_time, array $expected): void {
    $helper = GeneratedContentHelper::getInstance();

    // The expected dates of a case are equally likely, and there are at most 3
    // of them. The chance that 100 fair draws miss any is below 1 in
    // 1,000,000,000,000.
    $results = [];
    for ($i = 0; $i < 100; $i++) {
      $results[] = $helper::randomDate($start, $finish, $with_time);
    }

    $this->assertEqualsCanonicalizing($expected, array_values(array_unique($results)));
  }

  /**
   * Data provider for testRandomDateOrder().
   *
   * @return array<string, array{string, string, bool, array<string>}>
   *   Start date, finish date, whether to include time, and expected dates.
   */
  public static function dataProviderRandomDateOrder(): array {
    $days = ['2020-01-01', '2020-01-02', '2020-01-03'];
    $minutes = ['2020-01-01T10:00:00', '2020-01-01T10:01:00'];

    return [
      'dates in order' => ['2020-01-01 00:00:00', '2020-01-03 23:59:59', FALSE, $days],
      'reversed dates' => ['2020-01-03 23:59:59', '2020-01-01 00:00:00', FALSE, $days],
      'equal dates' => ['2020-01-01', '2020-01-01', FALSE, ['2020-01-01']],
      'dates 1 second apart with time' => ['2020-01-01 10:00:59', '2020-01-01 10:01:00', TRUE, $minutes],
      'reversed dates 1 second apart with time' => ['2020-01-01 10:01:00', '2020-01-01 10:00:59', TRUE, $minutes],
      'equal dates with time' => ['2020-01-01 10:01:00', '2020-01-01 10:01:00', TRUE, ['2020-01-01T10:01:00']],
    ];
  }

  /**
   * Test randomDate() rejects invalid "start".
   */
  public function testRandomDateInvalidStart(): void {
    $helper = GeneratedContentHelper::getInstance();

    $this->expectException(\Exception::class);
    $this->expectExceptionMessage('Start value is not valid.');
    $helper::randomDate('garbage', 'now');
  }

  /**
   * Test randomDate() rejects invalid "finish".
   */
  public function testRandomDateInvalidFinish(): void {
    $helper = GeneratedContentHelper::getInstance();

    $this->expectException(\Exception::class);
    $this->expectExceptionMessage('Finish value is not valid.');
    $helper::randomDate('now', 'garbage');
  }

  /**
   * Test randomDateRange() default format and value/end_value ordering.
   */
  public function testRandomDateRange(): void {
    $helper = GeneratedContentHelper::getInstance();

    $range = $helper::randomDateRange('2020-01-01', '2020-12-31');
    $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $range['value']);
    $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $range['end_value']);
    $this->assertLessThanOrEqual($range['end_value'], $range['value']);

    $custom = $helper::randomDateRange('2020-01-01', '2020-12-31', 'Y');
    $this->assertSame('2020', $custom['value']);
    $this->assertSame('2020', $custom['end_value']);
  }

  /**
   * Test randomDateRange() returns every range between the 2 given dates.
   *
   * @param string $start
   *   Start date.
   * @param string $finish
   *   Finish date.
   * @param array<string> $expected
   *   All ranges that the method can return, as "value - end_value".
   */
  #[DataProvider('dataProviderRandomDateRangeOrder')]
  public function testRandomDateRangeOrder(string $start, string $finish, array $expected): void {
    $helper = GeneratedContentHelper::getInstance();

    // Each expected range of a case has a chance of at least 1 in 4, and there
    // are at most 3 of them. The chance that 200 draws miss any is below 1 in
    // 1,000,000,000,000.
    $results = [];
    for ($i = 0; $i < 200; $i++) {
      $range = $helper::randomDateRange($start, $finish, 'H:i:s');
      $results[] = $range['value'] . ' - ' . $range['end_value'];
    }

    $this->assertEqualsCanonicalizing($expected, array_values(array_unique($results)));
  }

  /**
   * Data provider for testRandomDateRangeOrder().
   *
   * @return array<string, array{string, string, array<string>}>
   *   Start date, finish date and expected ranges.
   */
  public static function dataProviderRandomDateRangeOrder(): array {
    $ranges = ['10:00:00 - 10:00:01', '10:00:00 - 10:00:02', '10:00:01 - 10:00:02'];

    return [
      'dates in order' => ['2020-01-01 10:00:00', '2020-01-01 10:00:02', $ranges],
      'reversed dates' => ['2020-01-01 10:00:02', '2020-01-01 10:00:00', $ranges],
      'dates 1 second apart' => ['2020-01-01 10:00:00', '2020-01-01 10:00:01', ['10:00:00 - 10:00:01']],
      'reversed dates 1 second apart' => ['2020-01-01 10:00:01', '2020-01-01 10:00:00', ['10:00:00 - 10:00:01']],
      'equal dates' => ['2020-01-01 10:00:00', '2020-01-01 10:00:00', ['10:00:00 - 10:00:00']],
    ];
  }

  /**
   * Test randomDateRange() rejects invalid "start".
   */
  public function testRandomDateRangeInvalidStart(): void {
    $helper = GeneratedContentHelper::getInstance();

    $this->expectException(\Exception::class);
    $this->expectExceptionMessage('Start value is not valid.');
    $helper::randomDateRange('garbage', '2020-12-31');
  }

  /**
   * Test randomDateRange() rejects invalid "finish".
   */
  public function testRandomDateRangeInvalidFinish(): void {
    $helper = GeneratedContentHelper::getInstance();

    $this->expectException(\Exception::class);
    $this->expectExceptionMessage('Finish value is not valid.');
    $helper::randomDateRange('2020-01-01', 'garbage');
  }

  /**
   * Test randomDisperse() keeps every scope item and every filler.
   *
   * @param array<mixed> $scope
   *   Scope.
   * @param array<mixed> $fillers
   *   Fillers. None of them is identical to a scope item.
   */
  #[DataProvider('dataProviderRandomDisperse')]
  public function testRandomDisperse(array $scope, array $fillers): void {
    $helper = GeneratedContentHelper::getInstance();

    // The assertions hold for every draw. The repeats cover the positions.
    for ($i = 0; $i < 100; $i++) {
      $result = $helper::randomDisperse($scope, $fillers);

      $this->assertCount(count($scope) + count($fillers), $result);
      $this->assertSame($scope, array_values(array_filter($result, static fn(mixed $item): bool => !in_array($item, $fillers, TRUE))));

      foreach ($fillers as $filler) {
        $this->assertCount(1, array_keys($result, $filler, TRUE));
      }
    }
  }

  /**
   * Data provider for testRandomDisperse().
   *
   * @return array<string, array{array<mixed>, array<mixed>}>
   *   Scope and fillers.
   */
  public static function dataProviderRandomDisperse(): array {
    return [
      'no fillers' => [['a', 'b', 'c'], []],
      'single filler' => [['a', 'b', 'c'], ['Z']],
      'several fillers' => [['a', 'b', 'c', 'd'], ['X', 'Y']],
      'more fillers than scope items' => [['a'], ['W', 'X', 'Y', 'Z']],
      'empty scope' => [[], ['X', 'Y']],
      'array fillers' => [['a', ['b', 'c']], [['X', 'Y'], ['key' => 'Z'], []]],
      'NULL and object fillers' => [['a', 'b'], [NULL, (object) ['x' => 1, 'y' => 2]]],
    ];
  }

  /**
   * Test randomDisperse() can insert a filler at every position.
   */
  public function testRandomDispersePositions(): void {
    $helper = GeneratedContentHelper::getInstance();

    // The chance that 300 fair draws miss any of 4 positions is below 1 in
    // 1,000,000,000,000.
    $results = [];
    for ($i = 0; $i < 300; $i++) {
      $results[] = implode('-', $helper::randomDisperse(['a', 'b', 'c'], ['Z']));
    }

    $this->assertEqualsCanonicalizing(['Z-a-b-c', 'a-Z-b-c', 'a-b-Z-c', 'a-b-c-Z'], array_values(array_unique($results)));
  }

  /**
   * Test randomBool() with default skew returns both values.
   */
  public function testRandomBoolDistribution(): void {
    $helper = GeneratedContentHelper::getInstance();

    $values = [];
    for ($i = 0; $i < 50; $i++) {
      $values[] = $helper::randomBool();
    }

    $this->assertContains(TRUE, $values);
    $this->assertContains(FALSE, $values);
  }

}

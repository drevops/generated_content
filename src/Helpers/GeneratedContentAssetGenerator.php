<?php

declare(strict_types=1);

namespace Drupal\generated_content\Helpers;

use Drupal\Component\Utility\Random;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\File\FileExists;
use Drupal\Core\File\FileSystemInterface;
use Drupal\file\FileInterface;
use Drupal\file\FileRepositoryInterface;

/**
 * The utility class for generating data.
 *
 * @package Drupal\generated_content
 */
class GeneratedContentAssetGenerator {

  /**
   * Defines random generation types.
   */
  const GENERATE_TYPE_RANDOM = 'random';

  /**
   * Defines static generation types.
   */
  const GENERATE_TYPE_STATIC = 'static';

  /**
   * Asset types.
   */
  const ASSET_TYPE_DOC = 'doc';

  const ASSET_TYPE_DOCX = 'docx';

  const ASSET_TYPE_GIF = 'gif';

  const ASSET_TYPE_JPEG = 'jpeg';

  const ASSET_TYPE_JPG = 'jpg';

  const ASSET_TYPE_MP3 = 'mp3';

  const ASSET_TYPE_MP4 = 'mp4';

  const ASSET_TYPE_PDF = 'pdf';

  const ASSET_TYPE_PNG = 'png';

  const ASSET_TYPE_SVG = 'svg';

  const ASSET_TYPE_XLS = 'xls';

  const ASSET_TYPE_XLSX = 'xlsx';

  const ASSET_TYPE_TXT = 'txt';

  /**
   * Defines assets directory.
   */
  const ASSETS_DIRECTORY = 'assets';

  /**
   * The utility class for creating random data.
   */
  protected Random $random;

  /**
   * Array of available assets.
   *
   * Keys are extensions without a leading dot and values are an array of paths
   * to assets of the same type.
   *
   * @var array<string, string[]>
   */
  protected array $assets;

  /**
   * IDs of the files that generate() created in this process.
   *
   * Static, because the service is instantiated again when the container is
   * rebuilt.
   *
   * @var array<int|string, bool>
   */
  protected static array $createdFileIds = [];

  /**
   * IDs of the files that generate() returned but did not create.
   *
   * @var array<int|string, bool>
   */
  protected static array $reusedFileIds = [];

  /**
   * Constructor.
   */
  public function __construct(
    /**
     * The file system.
     */
    protected FileSystemInterface $fileSystem,
    /**
     * The entity type manager.
     */
    protected EntityTypeManagerInterface $entityTypeManager,
    /**
     * The file repository.
     */
    protected FileRepositoryInterface $fileRepository,
    /**
     * The module extension list.
     */
    protected ModuleExtensionList $moduleExtensionList,
  ) {
    $this->random = new Random();
    $this->assets = $this->loadAssets();
  }

  /**
   * Generate an asset of specified type with provided options.
   *
   * @param string $type
   *   Asset type. One of the pre-defined ASSET_TYPE_* constants.
   * @param array<mixed> $options
   *   Array of options to pass to the generator. May differ based on the
   *   generator, but always have these options available in every generator:
   *   - filename: (optional) Optional filename without an extension.
   *     Defaults to a randomly-generated name.
   *   - extension: (optional) Extension without leading dot.
   *     Defaults to the value of $type.
   *   - directory: (optional) Destination directory of the generated asset.
   *     Defaults to 'public://generated_content'.
   *   - use_existing: (optional) Use existing asset instead of re-generating.
   *     Defaults to TRUE. Delete and Regenerate keep a reused file unless it
   *     is already tracked.
   * @param string $generation_type
   *   Generation type as defined in generatorMap(). New generation types may
   *   be used in descendant classes, if required to define a custom generation
   *   type.
   *   Defaults to GENERATE_TYPE_RANDOM.
   *
   * @return \Drupal\file\FileInterface
   *   Object of saved managed Drupal file.
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   * @throws \Exception
   */
  public function generate(string $type, array $options = [], string $generation_type = self::GENERATE_TYPE_RANDOM): FileInterface {
    $default_options = [
      'filename' => $this->random->word(random_int(4, 12)),
      'extension' => $type,
      'directory' => 'public://generated_content',
      'use_existing' => TRUE,
    ];

    $options += $default_options;

    $extension = '.' . ltrim((string) $options['extension'], '.');
    $filename = $options['filename'] . $extension;
    $directory = ltrim((string) $options['directory'], DIRECTORY_SEPARATOR);
    $uri = static::buildUri($directory, $filename);

    if ($options['use_existing']) {
      $file = $this->findFileByUri($uri);
      if ($file instanceof FileInterface) {
        static::recordFile($file, TRUE);

        return $file;
      }
    }

    if ($directory === '' || $directory === '0') {
      throw new \Exception('Provided destination directory is empty.');
    }

    $generator = static::generatorMap()[$generation_type][$type] ?? NULL;

    // Fall back to the default generator with a notice. Custom generation
    // types extend generatorMap() with their own definitions.
    //
    // A different file extension for $type, such as .log instead of .txt,
    // needs only $options['extension'], not a generatorMap() entry.
    if (is_null($generator)) {
      $generator = static::getDefaultGenerator();
      trigger_error(sprintf('Generator is not defined for "%s" generation of "%s" type in %s. Using default generator %s.',
        $generation_type,
        $type,
        static::class . '::generatorMap()',
        // @phpstan-ignore-next-line
        (is_array($generator) ? $generator[0] . '::' . $generator[1] : $generator) . '()',
      ), E_USER_NOTICE);
    }

    if (is_callable($generator)) {
      $generated_filepath = call_user_func($generator, $type, $options);
    }
    elseif (count($generator) === 2 && static::class == $generator[0] && method_exists($this, $generator[1])) {
      $generated_filepath = $this->{$generator[1]}($type, $options);
    }
    else {
      throw new \RuntimeException(sprintf('Error while trying to use generator "%s".', print_r($generator, TRUE)));
    }

    if (!is_readable($generated_filepath)) {
      throw new \Exception(sprintf('Unable to read generated file "%s".', $generated_filepath));
    }

    $this->fileSystem->prepareDirectory($directory, FileSystemInterface::CREATE_DIRECTORY);
    $file_content = file_get_contents($generated_filepath);

    if (!$file_content) {
      throw new \Exception('Failed get content of file ' . $generated_filepath);
    }

    // The file repository updates the managed file at the destination when
    // that file is missing from the disk.
    $destination = $this->fileSystem->getDestinationFilename($uri, FileExists::Rename);
    $existing = $this->findFileByUri((string) $destination);

    $file = $this->fileRepository->writeData($file_content, $uri);
    static::recordFile($file, $existing instanceof FileInterface);

    return $file;
  }

  /**
   * Check if a file existed before generate() returned it.
   *
   * @param \Drupal\file\FileInterface $file
   *   Managed file.
   *
   * @return bool
   *   TRUE if generate() returned the file without creating it.
   */
  public static function isReusedFile(FileInterface $file): bool {
    return isset(self::$reusedFileIds[$file->id()]);
  }

  /**
   * Record a file that generate() returns as created or reused.
   *
   * A file created in this process stays recorded as created.
   *
   * @param \Drupal\file\FileInterface $file
   *   Managed file.
   * @param bool $is_existing
   *   Whether the file existed before the call.
   */
  protected static function recordFile(FileInterface $file, bool $is_existing): void {
    if (!$is_existing) {
      self::$createdFileIds[$file->id()] = TRUE;
    }
    elseif (!isset(self::$createdFileIds[$file->id()])) {
      self::$reusedFileIds[$file->id()] = TRUE;
    }
  }

  /**
   * Shorthand to generate a random asset.
   *
   * @param string $type
   *   Type.
   * @param array<mixed> $options
   *   Options.
   *
   * @return \Drupal\file\FileInterface
   *   File.
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function generateRandom(string $type, array $options = []): FileInterface {
    return $this->generate($type, $options, self::GENERATE_TYPE_RANDOM);
  }

  /**
   * Shorthand to generate a static asset.
   *
   * @param string $type
   *   Type.
   * @param array<mixed> $options
   *   Options.
   *
   * @return \Drupal\file\FileInterface
   *   File.
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function generateStatic(string $type, array $options = []): FileInterface {
    return $this->generate($type, $options, self::GENERATE_TYPE_STATIC);
  }

  /**
   * Map generators to generation and asset types.
   *
   * @return array<mixed>
   *   Multidimensional array of generation types as keys and an array of
   *   asset type to callable generators.
   */
  protected static function generatorMap(): array {
    return [
      // Random assets change content on each generation.
      self::GENERATE_TYPE_RANDOM => [
        self::ASSET_TYPE_PNG => [static::class, 'generatorRandomImage'],
        self::ASSET_TYPE_JPEG => [static::class, 'generatorRandomImage'],
        self::ASSET_TYPE_JPG => [static::class, 'generatorRandomImage'],
        self::ASSET_TYPE_TXT => [static::class, 'generatorContentFile'],
      ],
      // Static assets keep the same content on each generation.
      self::GENERATE_TYPE_STATIC => [
        self::ASSET_TYPE_DOC => [static::class, 'generatorStaticFile'],
        self::ASSET_TYPE_DOCX => [static::class, 'generatorStaticFile'],
        self::ASSET_TYPE_GIF => [static::class, 'generatorStaticFile'],
        self::ASSET_TYPE_JPEG => [static::class, 'generatorStaticFile'],
        self::ASSET_TYPE_JPG => [static::class, 'generatorStaticFile'],
        self::ASSET_TYPE_MP3 => [static::class, 'generatorStaticFile'],
        self::ASSET_TYPE_MP4 => [static::class, 'generatorStaticFile'],
        self::ASSET_TYPE_PDF => [static::class, 'generatorStaticFile'],
        self::ASSET_TYPE_PNG => [static::class, 'generatorStaticFile'],
        self::ASSET_TYPE_SVG => [static::class, 'generatorStaticFile'],
        self::ASSET_TYPE_XLS => [static::class, 'generatorStaticFile'],
        self::ASSET_TYPE_XLSX => [static::class, 'generatorStaticFile'],
      ],
    ];
  }

  /**
   * Default generator for any undefined types.
   *
   * @return array{0: class-string<static>, 1: string}
   *   Method reference as a [class, method] tuple. The target is an instance
   *   method and not a static callable, so the return type is a tuple.
   */
  protected static function getDefaultGenerator(): array {
    return [static::class, 'generatorContentFile'];
  }

  /**
   * Generate a file with content.
   *
   * @param string $type
   *   File type.
   * @param array<mixed> $options
   *   Array of options for this generator:
   *   - content: (string) The content of the file.
   *
   * @return string
   *   Real path to generated file.
   */
  protected function generatorContentFile(string $type, array $options = []): string {
    $options += [
      'content' => 'Placeholder text',
    ];

    $filepath = $this->createTempFile();

    file_put_contents($filepath, $options['content']);

    return $filepath;
  }

  /**
   * Generate a random image.
   *
   * @param string $type
   *   File type.
   * @param array<mixed> $options
   *   Array of options for this generator:
   *   - width: (int) Image width.
   *   - height: (int) Image height.
   *
   * @return string
   *   Real path to generated file.
   */
  protected function generatorRandomImage(string $type, array $options = []): string {
    $options += [
      'width' => 350,
      'height' => 200,
    ];

    $function = 'image' . ($type === 'jpg' ? 'jpeg' : $type);
    if (!is_callable($function)) {
      throw new \RuntimeException(sprintf('Unable to create a random image asset: function "%s" does not exist.', $function));
    }

    $width = empty($options['width']) ? 350 : $options['width'];
    $height = empty($options['height']) ? 200 : $options['height'];

    $filepath = $this->createTempFile();

    // Make an image split into 4 sections with random colors.
    $image = imagecreate($width, $height);
    for ($n = 0; $n < 4; $n++) {
      // @phpstan-ignore-next-line
      $color = imagecolorallocate($image, random_int(0, 255), random_int(0, 255), random_int(0, 255));
      $x = $width / 2 * ($n % 2);
      $y = $height / 2 * (int) ($n >= 2);
      // @phpstan-ignore-next-line
      imagefilledrectangle($image, $x, $y, $x + $width / 2, $y + $height / 2, $color);
    }

    // @phpstan-ignore-next-line
    $color = imagecolorallocate($image, random_int(0, 255), random_int(0, 255), random_int(0, 255));
    $smaller_dimension = min($width, $height);
    // @phpstan-ignore-next-line
    imageellipse($image, $width / 2, $height / 2, $smaller_dimension, $smaller_dimension, $color);

    $function($image, $filepath);

    return $filepath;
  }

  /**
   * Generate a static file.
   *
   * This generator creates no file. It provides a path to one of the available
   * static files.
   *
   * @param string $type
   *   File type.
   * @param array<mixed> $options
   *   Array of options for this generator:
   *   - index: (int) Position of the file in the list of available files,
   *     starting from 0. A negative index selects the first file, and an index
   *     past the end selects the last one. Defaults to 0.
   *
   * @return string
   *   Real path to generated file.
   */
  protected function generatorStaticFile(string $type, array $options = []): string {
    $options += [
      'index' => 0,
    ];

    $files = $this->assets[$type] ?? NULL;

    if (empty($files)) {
      throw new \RuntimeException(sprintf('Unable to create a static asset: "%s" source asset type is not available.', $type));
    }

    $index = max(0, min($options['index'], count($files) - 1));

    return $files[$index];
  }

  /**
   * Build a file URI from a directory and a filename.
   *
   * Trailing slashes are trimmed from the directory target and the scheme
   * delimiter is kept, so 'public:///' and 'public://' build the same URI.
   *
   * @param string $directory
   *   Directory, with or without a stream wrapper scheme.
   * @param string $filename
   *   Filename with an extension.
   *
   * @return string
   *   File URI.
   */
  protected static function buildUri(string $directory, string $filename): string {
    [$scheme, $target] = str_contains($directory, '://') ? explode('://', $directory, 2) : ['', $directory];

    $target = rtrim($target, '/');
    $prefix = $scheme === '' ? '' : $scheme . '://';

    return $prefix . ($target === '' ? '' : $target . '/') . $filename;
  }

  /**
   * Find a managed file by its URI.
   *
   * @param string $uri
   *   File URI to search for.
   *
   * @return \Drupal\file\FileInterface|null
   *   File object or NULL if not found.
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   */
  protected function findFileByUri(string $uri): ?FileInterface {
    $file = NULL;

    $storage = $this->entityTypeManager->getStorage('file');
    $query = $storage
      ->getQuery('AND')
      ->accessCheck(FALSE)
      ->condition('uri', $uri);
    $ids = $query->execute();

    if (!empty($ids)) {
      $id = reset($ids);
      /** @var \Drupal\file\FileInterface $file */
      $file = $storage->load($id);
    }

    return $file;
  }

  /**
   * Create a temporary file with an optional prefix.
   *
   * @param string $prefix
   *   Prefix.
   *
   * @return string
   *   Real path to the temporary file.
   *
   * @throws \RuntimeException
   *   When the file cannot be created or its real path cannot be resolved.
   */
  protected function createTempFile(string $prefix = 'generated_content_asset') {
    $tmp_file = $this->fileSystem->tempnam('temporary://', $prefix);
    if (!$tmp_file) {
      throw new \RuntimeException('Unable to create a temporary file to generate a random image.');
    }

    $path = $this->fileSystem->realpath((string) $tmp_file);
    if ($path === FALSE) {
      throw new \RuntimeException('Unable to get a real path of random image.');
    }

    return $path;
  }

  /**
   * Get a list of available assets.
   *
   * @param string|null $extension
   *   Optional asset extension.
   *
   * @return array<mixed>
   *   Array of available assets. If $extension is provided - limited to assets
   *   with this extension. Otherwise - an array of arrays per extension.
   *
   * @throws \Exception
   *   If an asset with a requested type is not available.
   */
  public function getAssets(?string $extension = NULL): array {
    if ($extension) {
      if (empty($this->assets[$extension])) {
        throw new \Exception(sprintf('Assets of type %s do not exist.', $extension));
      }

      return $this->assets[$extension];
    }

    return $this->assets;
  }

  /**
   * Load assets.
   *
   * @return array<mixed>
   *   Array with extensions (without leading dot) as keys and paths to dummy
   *   asset files as values.
   */
  protected function loadAssets(): array {
    $extensions = $this->getAssetsExtensions();

    $assets = [];

    $dirs = $this->getAssetsDirs();
    foreach ($dirs as $dir) {
      if (file_exists($dir)) {
        foreach ($extensions as $extension) {
          $files = glob($dir . '/*.' . $extension);
          if ($files) {
            $assets[$extension] ??= [];
            $assets[$extension] = array_merge($assets[$extension], $files);
          }
        }
      }
    }

    return $assets;
  }

  /**
   * Get a list of assets directories.
   *
   * Descendant classes can extend or replace this list to limit available
   * assets.
   *
   * @return string[]
   *   Array of real directory paths where assets are stored.
   */
  protected function getAssetsDirs(): array {
    $module_path = $this->moduleExtensionList->getPath('generated_content');

    return [
      $module_path . DIRECTORY_SEPARATOR . rtrim((string) static::ASSETS_DIRECTORY, DIRECTORY_SEPARATOR),
    ];
  }

  /**
   * Get supported assets extensions.
   *
   * Descendant classes can extend or replace this list to limit available
   * assets.
   *
   * @return string[]
   *   Array of asset extensions to discover.
   */
  protected function getAssetsExtensions(): array {
    return [
      static::ASSET_TYPE_DOC,
      static::ASSET_TYPE_DOCX,
      static::ASSET_TYPE_GIF,
      static::ASSET_TYPE_JPEG,
      static::ASSET_TYPE_JPG,
      static::ASSET_TYPE_MP3,
      static::ASSET_TYPE_MP4,
      static::ASSET_TYPE_PDF,
      static::ASSET_TYPE_PNG,
      static::ASSET_TYPE_SVG,
      static::ASSET_TYPE_XLS,
      static::ASSET_TYPE_XLSX,
    ];
  }

}

<?php

declare(strict_types=1);

namespace Drupal\generated_content;

use Drupal\Component\Render\FormattableMarkup;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drush\Drush;

/**
 * Logs generated content progress to every available output channel.
 */
class GeneratedContentLogger {

  /**
   * Logger channel.
   */
  protected LoggerChannelInterface $logger;

  /**
   * Constructs a GeneratedContentLogger object.
   */
  public function __construct(
    protected MessengerInterface $messenger,
    LoggerChannelFactoryInterface $logger_channel_factory,
  ) {
    $this->logger = $logger_channel_factory->get('generated_content');
  }

  /**
   * Logs a progress message.
   *
   * Adds the message to the messenger, which feeds the web UI and the Drush
   * batch runner. Under Drush, the message also goes to the console, so it
   * shows without a verbosity flag where messenger output is suppressed.
   *
   * The message is also logged to the generated_content channel, so watchdog
   * and syslog keep a record of the run.
   *
   * @param string|\Stringable $message
   *   The pre-formatted message. May contain HTML markup, which is rendered
   *   for the messenger and stripped for the console and the log.
   */
  public function log(string|\Stringable $message): void {
    $message = (string) $message;

    $this->messenger->addMessage(new FormattableMarkup($message, []));

    if (class_exists(Drush::class) && Drush::hasContainer()) {
      // Console output needs a bootstrapped Drush runtime, which PHPUnit runs
      // lack.
      // @codeCoverageIgnoreStart
      Drush::output()->writeln(html_entity_decode(strip_tags($message)));
      // @codeCoverageIgnoreEnd
    }

    $this->logger->info(strip_tags($message));
  }

}

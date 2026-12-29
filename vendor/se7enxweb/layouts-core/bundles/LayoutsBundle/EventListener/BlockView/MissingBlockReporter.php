<?php

declare(strict_types=1);

namespace Netgen\Bundle\LayoutsBundle\EventListener\BlockView;

use Netgen\Layouts\API\Values\Block\Block;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

use function htmlspecialchars;
use function sprintf;

use const ENT_QUOTES;

/**
 * Tells about a block which is left out of the page because the application has nothing to show it with: in the log,
 * and in debug mode with a note in its place.
 */
final class MissingBlockReporter
{
    private LoggerInterface $logger;

    private bool $debug;

    public function __construct(?LoggerInterface $logger = null, bool $debug = false)
    {
        $this->logger = $logger ?? new NullLogger();
        $this->debug = $debug;
    }

    /**
     * Returns the HTML to show instead of the block, which is empty if debug mode is off.
     */
    public function report(Block $block, string $reason): string
    {
        $message = sprintf('The block "%s" is not shown: %s', $block->getDefinition()->getIdentifier(), $reason);

        // The usual configuration of the log in production drops everything below an error
        $this->logger->error(
            $message,
            [
                'block' => $block->getId()->toString(),
                'layout' => $block->getLayoutId()->toString(),
                'view_type' => $block->getViewType(),
            ],
        );

        return $this->debug ?
            sprintf('<p class="ngl-missing-block">%s</p>', htmlspecialchars($message, ENT_QUOTES)) :
            '';
    }
}

<?php

declare(strict_types=1);

namespace Netgen\Bundle\LayoutsBundle\EventListener\HttpCache;

use Netgen\Layouts\Persistence\Storage\StorageSelector;
use Netgen\Layouts\Utils\BackwardsCompatibility\MainRequestEventTrait;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Tags every page whose layout was selected with the rules of Exponential, also if no layout was found for it.
 *
 * A changed rule can give any of these pages another layout, so the tag of the layout they have now is not enough
 * to purge them. Exponential purges this tag when its rules change.
 */
final class ExponentialRulesListener implements EventSubscriberInterface
{
    use MainRequestEventTrait;

    public const TAG = 'ngl-rules';

    private const LAYOUT_ATTRIBUTES = ['nglLayoutView', 'nglOverrideLayoutView', 'nglExceptionLayoutView'];

    private StorageSelector $storageSelector;

    /**
     * @var \FOS\HttpCache\ResponseTagger|null
     */
    private $responseTagger;

    /**
     * Typehint is not specified to support FOS HTTP Cache Bundle 1.x, which uses a different class.
     *
     * @param \FOS\HttpCache\ResponseTagger|null $responseTagger
     */
    public function __construct(StorageSelector $storageSelector, /* ResponseTagger */ $responseTagger = null)
    {
        $this->storageSelector = $storageSelector;
        $this->responseTagger = $responseTagger;
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::RESPONSE => ['onKernelResponse', 10]];
    }

    /**
     * @param \Symfony\Component\HttpKernel\Event\ResponseEvent $event
     */
    public function onKernelResponse($event): void
    {
        if ($this->responseTagger === null || !$this->isMainRequest($event)) {
            return;
        }

        $attributes = $event->getRequest()->attributes;

        foreach (self::LAYOUT_ATTRIBUTES as $attributeName) {
            // The attribute is set to false if there is no layout for the page
            if ($attributes->has($attributeName)) {
                if ($this->storageSelector->useExponential()) {
                    $this->responseTagger->addTags([self::TAG]);
                }

                return;
            }
        }
    }
}

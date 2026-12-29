<?php

declare(strict_types=1);

namespace Netgen\Bundle\LayoutsBundle\EventListener;

use Netgen\Layouts\Persistence\Exponential\LayoutVersions;
use Symfony\Component\Console\ConsoleEvents;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Removes the oldest versions of the layouts of Exponential which were published here, after everything else is done.
 */
final class ExponentialVersionsListener implements EventSubscriberInterface
{
    private LayoutVersions $layoutVersions;

    public function __construct(LayoutVersions $layoutVersions)
    {
        $this->layoutVersions = $layoutVersions;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::TERMINATE => 'onTerminate',
            ConsoleEvents::TERMINATE => 'onTerminate',
        ];
    }

    public function onTerminate(): void
    {
        $this->layoutVersions->removeOldest();
    }
}

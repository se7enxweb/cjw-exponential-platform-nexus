<?php

declare(strict_types=1);

namespace Netgen\Bundle\LayoutsBundle\EventListener\BlockView;

use Netgen\Layouts\Block\NullBlockDefinition;
use Netgen\Layouts\Event\CollectViewParametersEvent;
use Netgen\Layouts\Event\LayoutsEvents;
use Netgen\Layouts\View\View\BlockViewInterface;
use Netgen\Layouts\View\ViewInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

use function in_array;
use function sprintf;

/**
 * Reports blocks whose definition does not exist in the application.
 */
final class MissingBlockListener implements EventSubscriberInterface
{
    private MissingBlockReporter $reporter;

    public function __construct(MissingBlockReporter $reporter)
    {
        $this->reporter = $reporter;
    }

    public static function getSubscribedEvents(): array
    {
        return [sprintf('%s.%s', LayoutsEvents::RENDER_VIEW, 'block') => 'onRenderView'];
    }

    public function onRenderView(CollectViewParametersEvent $event): void
    {
        $view = $event->getView();

        // The administration interface has its own message
        if (
            !$view instanceof BlockViewInterface
            || !in_array($view->getContext(), [ViewInterface::CONTEXT_DEFAULT, ViewInterface::CONTEXT_AJAX], true)
            || !$view->getBlock()->getDefinition() instanceof NullBlockDefinition
        ) {
            return;
        }

        $event->addParameter(
            'missing_block_note',
            $this->reporter->report($view->getBlock(), 'the application has no block definition with this identifier.'),
        );
    }
}

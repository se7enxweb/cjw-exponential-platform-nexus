<?php

declare(strict_types=1);

namespace Netgen\Bundle\LayoutsAdminBundle\EventListener;

use Netgen\Layouts\Exception\Persistence\ReadOnlyStorageException;
use Netgen\Layouts\Utils\BackwardsCompatibility\ExceptionEventThrowableTrait;
use Netgen\Layouts\Utils\BackwardsCompatibility\MainRequestEventTrait;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Answers with the reason when the storage of the layouts refuses a change made in the administration interface.
 */
final class RefusedChangeListener implements EventSubscriberInterface
{
    use ExceptionEventThrowableTrait;
    use MainRequestEventTrait;

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::EXCEPTION => ['onException', 10]];
    }

    /**
     * @param \Symfony\Component\HttpKernel\Event\ExceptionEvent $event
     */
    public function onException($event): void
    {
        if (!$this->isMainRequest($event) || $event->getRequest()->attributes->get(SetIsAdminRequestListener::ADMIN_FLAG_NAME) !== true) {
            return;
        }

        $exception = $this->getThrowable($event);
        if ($exception instanceof ReadOnlyStorageException) {
            $event->setResponse(new JsonResponse(['message' => $exception->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY));
        }
    }
}

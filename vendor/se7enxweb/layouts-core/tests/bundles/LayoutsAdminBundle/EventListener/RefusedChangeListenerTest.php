<?php

declare(strict_types=1);

namespace Netgen\Bundle\LayoutsAdminBundle\Tests\EventListener;

use Exception;
use Netgen\Bundle\LayoutsAdminBundle\EventListener\RefusedChangeListener;
use Netgen\Bundle\LayoutsAdminBundle\EventListener\SetIsAdminRequestListener;
use Netgen\Layouts\Exception\Persistence\ReadOnlyStorageException;
use Netgen\Layouts\Tests\Utils\BackwardsCompatibility\CreateEventTrait;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * @covers \Netgen\Bundle\LayoutsAdminBundle\EventListener\RefusedChangeListener
 */
final class RefusedChangeListenerTest extends TestCase
{
    use CreateEventTrait;

    public function testGetSubscribedEvents(): void
    {
        self::assertSame([KernelEvents::EXCEPTION => ['onException', 10]], RefusedChangeListener::getSubscribedEvents());
    }

    public function testReasonIsReturned(): void
    {
        $response = $this->getResponse(ReadOnlyStorageException::notSaved('the reason'), true);

        self::assertNotNull($response);
        self::assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $response->getStatusCode());
        self::assertSame('{"message":"The change is not saved: the reason."}', $response->getContent());
    }

    public function testOtherExceptionsAndRequestsAreLeftAlone(): void
    {
        self::assertNull($this->getResponse(new Exception('error'), true));
        self::assertNull($this->getResponse(ReadOnlyStorageException::notSaved('the reason'), false));
    }

    private function getResponse(Exception $exception, bool $isAdminRequest): ?Response
    {
        $request = Request::create('/');
        $request->attributes->set(SetIsAdminRequestListener::ADMIN_FLAG_NAME, $isAdminRequest);

        $event = $this->createExceptionEvent(
            $this->createMock(HttpKernelInterface::class),
            $request,
            HttpKernelInterface::MASTER_REQUEST,
            $exception,
        );

        (new RefusedChangeListener())->onException($event);

        return $event->getResponse();
    }
}

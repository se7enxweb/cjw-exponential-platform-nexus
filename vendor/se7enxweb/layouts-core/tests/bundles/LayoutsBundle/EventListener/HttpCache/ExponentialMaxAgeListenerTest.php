<?php

declare(strict_types=1);

namespace Netgen\Bundle\LayoutsBundle\Tests\EventListener\HttpCache;

use Doctrine\DBAL\Connection;
use Netgen\Bundle\LayoutsBundle\EventListener\HttpCache\ExponentialMaxAgeListener;
use Netgen\Layouts\API\Values\Block\Block;
use Netgen\Layouts\API\Values\Layout\Layout;
use Netgen\Layouts\Persistence\Exponential\Gateway;
use Netgen\Layouts\Persistence\Exponential\LayoutTypeFilter;
use Netgen\Layouts\Persistence\Storage\StorageSelector;
use Netgen\Layouts\Tests\Utils\BackwardsCompatibility\CreateEventTrait;
use Netgen\Layouts\View\View\BlockView;
use Netgen\Layouts\View\View\LayoutView;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * @covers \Netgen\Bundle\LayoutsBundle\EventListener\HttpCache\ExponentialMaxAgeListener
 */
final class ExponentialMaxAgeListenerTest extends TestCase
{
    use CreateEventTrait;

    public function testGetSubscribedEvents(): void
    {
        self::assertSame(
            [KernelEvents::RESPONSE => ['onKernelResponse', -20]],
            ExponentialMaxAgeListener::getSubscribedEvents(),
        );
    }

    /**
     * @param array<string, mixed> $attributes
     *
     * @dataProvider responseDataProvider
     */
    public function testOnKernelResponse(
        ?string $cacheControl,
        ?string $expected,
        array $attributes = ['nglLayoutView' => false],
        string $storage = StorageSelector::STORAGE_EXPONENTIAL,
        ?int $maxAge = 60,
        int $requestType = HttpKernelInterface::MASTER_REQUEST
    ): void {
        $request = Request::create('/');
        $request->attributes->add($attributes);

        $response = new Response();
        if ($cacheControl !== null) {
            $response->headers->set('Cache-Control', $cacheControl);
        }

        $listener = new ExponentialMaxAgeListener(
            new StorageSelector(new Gateway($this->createMock(Connection::class), new LayoutTypeFilter([])), $storage),
            $maxAge,
        );

        $listener->onKernelResponse(
            $this->createResponseEvent($this->createMock(HttpKernelInterface::class), $request, $requestType, $response),
        );

        self::assertSame($expected, $response->headers->get('Cache-Control'));
    }

    public static function responseDataProvider(): iterable
    {
        $long = 'public, s-maxage=86400';
        $short = 'public, s-maxage=60';

        yield 'layout' => [$long, $short, ['nglLayoutView' => new LayoutView(new Layout())]];

        yield 'page without a layout' => [$long, $short];

        yield 'override layout' => [$long, $short, ['nglOverrideLayoutView' => new LayoutView(new Layout())]];

        yield 'exception layout' => [$long, $short, ['nglExceptionLayoutView' => new LayoutView(new Layout())]];

        yield 'block' => [$long, $short, ['nglView' => new BlockView(new Block())]];

        yield 'lifetime for browsers stays' => ['max-age=600, public', 'max-age=600, public, s-maxage=60'];

        yield 'shorter lifetime stays' => ['public, s-maxage=30', 'public, s-maxage=30'];

        yield 'private page' => ['max-age=600, private', 'max-age=600, private'];

        yield 'page without lifetime' => [null, 'no-cache, private'];

        yield 'page which does not use layouts' => [$long, $long, []];

        yield 'other view' => [$long, $long, ['nglView' => new LayoutView(new Layout())]];

        yield 'platform storage' => [$long, $long, ['nglLayoutView' => false], StorageSelector::STORAGE_PLATFORM];

        yield 'turned off' => [$long, $long, ['nglLayoutView' => false], StorageSelector::STORAGE_EXPONENTIAL, null];

        yield 'not cached at all' => [$long, 'public, s-maxage=0', ['nglLayoutView' => false], StorageSelector::STORAGE_EXPONENTIAL, 0];

        yield 'subrequest' => [$long, $long, ['nglLayoutView' => false], StorageSelector::STORAGE_EXPONENTIAL, 60, HttpKernelInterface::SUB_REQUEST];
    }
}

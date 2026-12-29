<?php

declare(strict_types=1);

namespace Netgen\Bundle\LayoutsBundle\Tests\EventListener\HttpCache;

use Doctrine\DBAL\Connection;
use FOS\HttpCacheBundle\Http\SymfonyResponseTagger;
use Netgen\Bundle\LayoutsBundle\EventListener\HttpCache\ExponentialRulesListener;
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

use function class_exists;

/**
 * @covers \Netgen\Bundle\LayoutsBundle\EventListener\HttpCache\ExponentialRulesListener
 */
final class ExponentialRulesListenerTest extends TestCase
{
    use CreateEventTrait;

    public function testGetSubscribedEvents(): void
    {
        self::assertSame(
            [KernelEvents::RESPONSE => ['onKernelResponse', 10]],
            ExponentialRulesListener::getSubscribedEvents(),
        );
    }

    /**
     * @param array<string, mixed> $attributes
     *
     * @dataProvider responseDataProvider
     */
    public function testOnKernelResponse(
        bool $tagged,
        array $attributes,
        string $storage = StorageSelector::STORAGE_EXPONENTIAL,
        int $requestType = HttpKernelInterface::MASTER_REQUEST
    ): void {
        if (!class_exists(SymfonyResponseTagger::class)) {
            self::markTestSkipped('Test requires friendsofsymfony/http-cache-bundle 2.x to run');
        }

        $responseTagger = new SymfonyResponseTagger();

        $this->sendResponse($responseTagger, $attributes, $storage, $requestType);

        self::assertSame($tagged, $responseTagger->hasTags());

        if ($tagged) {
            self::assertSame('ngl-rules', $responseTagger->getTagsHeaderValue());
        }
    }

    /**
     * @doesNotPerformAssertions
     */
    public function testOnKernelResponseWithoutTagger(): void
    {
        $this->sendResponse(null, ['nglLayoutView' => false]);
    }

    public static function responseDataProvider(): iterable
    {
        yield 'layout' => [true, ['nglLayoutView' => new LayoutView(new Layout())]];

        yield 'page without a layout' => [true, ['nglLayoutView' => false]];

        yield 'override layout' => [true, ['nglLayoutView' => false, 'nglOverrideLayoutView' => new LayoutView(new Layout())]];

        yield 'exception layout' => [true, ['nglExceptionLayoutView' => new LayoutView(new Layout())]];

        yield 'block' => [false, ['nglView' => new BlockView(new Block())]];

        yield 'page which does not use layouts' => [false, []];

        yield 'platform storage' => [false, ['nglLayoutView' => false], StorageSelector::STORAGE_PLATFORM];

        yield 'subrequest' => [false, ['nglLayoutView' => false], StorageSelector::STORAGE_EXPONENTIAL, HttpKernelInterface::SUB_REQUEST];
    }

    /**
     * @param \FOS\HttpCacheBundle\Http\SymfonyResponseTagger|null $responseTagger
     * @param array<string, mixed> $attributes
     */
    private function sendResponse(
        $responseTagger,
        array $attributes,
        string $storage = StorageSelector::STORAGE_EXPONENTIAL,
        int $requestType = HttpKernelInterface::MASTER_REQUEST
    ): void {
        $request = Request::create('/');
        $request->attributes->add($attributes);

        $listener = new ExponentialRulesListener(
            new StorageSelector(new Gateway($this->createMock(Connection::class), new LayoutTypeFilter([])), $storage),
            $responseTagger,
        );

        $listener->onKernelResponse(
            $this->createResponseEvent($this->createMock(HttpKernelInterface::class), $request, $requestType, new Response()),
        );
    }
}

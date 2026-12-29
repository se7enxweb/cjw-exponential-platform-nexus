<?php

declare(strict_types=1);

namespace Netgen\Layouts\Tests\Collection\Result;

use Doctrine\DBAL\Connection;
use Netgen\Layouts\API\Values\Collection\Collection;
use Netgen\Layouts\API\Values\Collection\Query;
use Netgen\Layouts\Collection\Item\VisibilityResolver;
use Netgen\Layouts\Collection\Result\CollectionRunnerFactory;
use Netgen\Layouts\Collection\Result\DynamicCollectionRunner;
use Netgen\Layouts\Collection\Result\ExponentialCollectionRunner;
use Netgen\Layouts\Collection\Result\ManualCollectionRunner;
use Netgen\Layouts\Item\CmsItemBuilderInterface;
use Netgen\Layouts\Persistence\Exponential\Gateway;
use Netgen\Layouts\Persistence\Exponential\LayoutTypeFilter;
use Netgen\Layouts\Persistence\Storage\StorageSelector;
use Netgen\Layouts\Tests\Collection\Stubs\QueryType;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

use const PHP_INT_MAX;

final class CollectionRunnerFactoryTest extends TestCase
{
    private MockObject $cmsItemBuilderMock;

    private CollectionRunnerFactory $factory;

    protected function setUp(): void
    {
        $this->cmsItemBuilderMock = $this->createMock(CmsItemBuilderInterface::class);

        $this->factory = new CollectionRunnerFactory($this->cmsItemBuilderMock, new VisibilityResolver([]));
    }

    /**
     * @covers \Netgen\Layouts\Collection\Result\CollectionRunnerFactory::__construct
     * @covers \Netgen\Layouts\Collection\Result\CollectionRunnerFactory::getCollectionRunner
     * @covers \Netgen\Layouts\Collection\Result\CollectionRunnerFactory::getQueryRunner
     */
    public function testGetCollectionRunnerWithManualCollection(): void
    {
        $runner = $this->factory->getCollectionRunner(new Collection());

        self::assertInstanceOf(ManualCollectionRunner::class, $runner);
    }

    /**
     * @covers \Netgen\Layouts\Collection\Result\CollectionRunnerFactory::__construct
     * @covers \Netgen\Layouts\Collection\Result\CollectionRunnerFactory::getCollectionRunner
     *
     * @param class-string $runnerClass
     *
     * @dataProvider storageDataProvider
     */
    public function testGetCollectionRunnerDependsOnTheStorage(string $storage, string $runnerClass): void
    {
        $factory = new CollectionRunnerFactory(
            $this->createMock(CmsItemBuilderInterface::class),
            new VisibilityResolver([]),
            new StorageSelector(new Gateway($this->createMock(Connection::class), new LayoutTypeFilter([])), $storage),
        );

        $query = Query::fromArray(['queryType' => new QueryType('type')]);

        self::assertInstanceOf($runnerClass, $factory->getCollectionRunner(Collection::fromArray(['query' => $query])));
        self::assertInstanceOf(ManualCollectionRunner::class, $factory->getCollectionRunner(new Collection()));
    }

    /**
     * @return iterable<string, array{string, class-string}>
     */
    public static function storageDataProvider(): iterable
    {
        yield 'layouts of the platform' => [StorageSelector::STORAGE_PLATFORM, DynamicCollectionRunner::class];

        yield 'layouts of Exponential' => [StorageSelector::STORAGE_EXPONENTIAL, ExponentialCollectionRunner::class];
    }

    /**
     * @covers \Netgen\Layouts\Collection\Result\CollectionRunnerFactory::__construct
     * @covers \Netgen\Layouts\Collection\Result\CollectionRunnerFactory::getCollectionRunner
     * @covers \Netgen\Layouts\Collection\Result\CollectionRunnerFactory::getQueryRunner
     */
    public function testGetCollectionRunnerWithDynamicCollection(): void
    {
        $runner = $this->factory->getCollectionRunner(
            Collection::fromArray(
                [
                    'query' => Query::fromArray(
                        [
                            'queryType' => new QueryType('type'),
                        ],
                    ),
                ],
            ),
        );

        self::assertInstanceOf(DynamicCollectionRunner::class, $runner);
    }

    /**
     * @covers \Netgen\Layouts\Collection\Result\CollectionRunnerFactory::__construct
     * @covers \Netgen\Layouts\Collection\Result\CollectionRunnerFactory::getCollectionRunner
     * @covers \Netgen\Layouts\Collection\Result\CollectionRunnerFactory::getQueryRunner
     */
    public function testGetCollectionRunnerWithDynamicContextualCollection(): void
    {
        $runner = $this->factory->getCollectionRunner(
            Collection::fromArray(
                [
                    'query' => Query::fromArray(
                        [
                            'queryType' => new QueryType('type', [], null, true),
                        ],
                    ),
                ],
            ),
            PHP_INT_MAX,
        );

        self::assertInstanceOf(DynamicCollectionRunner::class, $runner);
    }
}

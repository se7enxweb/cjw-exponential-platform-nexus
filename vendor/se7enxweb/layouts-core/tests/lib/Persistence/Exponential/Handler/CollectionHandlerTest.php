<?php

declare(strict_types=1);

namespace Netgen\Layouts\Tests\Persistence\Exponential\Handler;

use Netgen\Layouts\Exception\NotFoundException;
use Netgen\Layouts\Persistence\Handler\CollectionHandlerInterface;
use Netgen\Layouts\Persistence\Values\Collection\Collection;
use Netgen\Layouts\Persistence\Values\Collection\Item;
use Netgen\Layouts\Persistence\Values\Value;
use Netgen\Layouts\Tests\Persistence\Exponential\ReadOnlyTestTrait;
use Netgen\Layouts\Tests\Persistence\Exponential\TestCaseTrait;
use PHPUnit\Framework\TestCase;
use Ramsey\Uuid\Uuid;

use function array_map;

/**
 * @covers \Netgen\Layouts\Exception\Persistence\ReadOnlyStorageException
 * @covers \Netgen\Layouts\Persistence\Exponential\Definitions
 * @covers \Netgen\Layouts\Persistence\Exponential\Gateway
 * @covers \Netgen\Layouts\Persistence\Exponential\Handler\BlockHandler
 * @covers \Netgen\Layouts\Persistence\Exponential\Handler\CollectionHandler
 * @covers \Netgen\Layouts\Persistence\Exponential\IdentifierMap
 * @covers \Netgen\Layouts\Persistence\Exponential\LayoutLoader
 * @covers \Netgen\Layouts\Persistence\Exponential\LayoutTypeFilter
 * @covers \Netgen\Layouts\Persistence\Exponential\LocaleMapper
 * @covers \Netgen\Layouts\Persistence\Exponential\ParameterNormalizer
 * @covers \Netgen\Layouts\Persistence\Exponential\ReferenceResolver
 * @covers \Netgen\Layouts\Persistence\Exponential\UuidFactory
 */
final class CollectionHandlerTest extends TestCase
{
    use ReadOnlyTestTrait;
    use TestCaseTrait;

    private CollectionHandlerInterface $collectionHandler;

    protected function setUp(): void
    {
        $this->createExponentialDatabase();
        $this->collectionHandler = $this->createCollectionHandler();
    }

    protected function tearDown(): void
    {
        $this->closeExponentialDatabase();
    }

    public function testDynamicCollection(): void
    {
        $collection = $this->loadBlockCollection(205);

        self::assertSame(1, $collection->id);
        self::assertSame(0, $collection->offset);
        self::assertSame(6, $collection->limit);
        self::assertSame('en_GB', $collection->mainLocale);
        // The picked item stays at its position between the results
        self::assertSame([[2, 160]], $this->getItems($collection));

        $query = $this->collectionHandler->loadCollectionQuery($collection);

        self::assertSame('ibexa_content_search', $query->type);
        self::assertSame(
            [
                'use_current_location' => false,
                'parent_location_id' => 152,
                'sort_type' => 'date_published',
                'sort_direction' => 'descending',
                'query_type' => 'list',
                'content_types' => ['ng_video'],
            ],
            $query->parameters['en_GB'],
        );
        self::assertSame(1, $this->collectionHandler->loadQuery(Uuid::fromString($query->uuid), Value::STATUS_PUBLISHED)->id);
    }

    public function testManualCollection(): void
    {
        $collection = $this->loadBlockCollection(206);

        self::assertSame(1, $collection->offset);
        self::assertNull($collection->limit);
        // Its own status is not used by Exponential
        self::assertSame(Value::STATUS_PUBLISHED, $collection->status);
        // Ordered, without gaps and without the item which has no location
        self::assertSame([[0, 162], [1, 161]], $this->getItems($collection));

        $this->expectException(NotFoundException::class);
        $this->collectionHandler->loadCollectionQuery($collection);
    }

    public function testManualCollectionOfBlockWithoutQueryType(): void
    {
        self::assertSame([[0, 164]], $this->getItems($this->loadBlockCollection(210)));
    }

    public function testQueryInBlockParameters(): void
    {
        $collection = $this->loadBlockCollection(207);

        self::assertSame(5, $collection->limit);
        self::assertSame([], $this->getItems($collection));

        $query = $this->collectionHandler->loadCollectionQuery($collection);

        self::assertSame(-207, $query->id);
        self::assertSame('ibexa_content_search', $query->type);
        self::assertSame(152, $query->parameters['en_GB']['parent_location_id']);
        self::assertSame('content_name', $query->parameters['en_GB']['sort_type']);
        self::assertSame('ascending', $query->parameters['en_GB']['sort_direction']);
        self::assertSame(['ng_article', 'ng_news'], $query->parameters['en_GB']['content_types']);
        self::assertSame(-207, $this->collectionHandler->loadQuery(-207, Value::STATUS_PUBLISHED)->id);
        self::assertSame(-207, $this->collectionHandler->loadQuery(Uuid::fromString($query->uuid), Value::STATUS_PUBLISHED)->id);
    }

    public function testBlockWithoutCollectionRow(): void
    {
        $collection = $this->loadBlockCollection(211);

        self::assertSame(-211, $collection->id);
        self::assertSame(10, $collection->limit);
        self::assertSame([], $this->getItems($collection));
        self::assertSame('siblings', $this->collectionHandler->loadCollectionQuery($collection)->type);
        self::assertSame(-211, $this->collectionHandler->loadCollection(Uuid::fromString($collection->uuid), Value::STATUS_PUBLISHED)->id);
    }

    public function testBlockWhichHasNoCollections(): void
    {
        $block = $this->createBlockHandler()->loadBlock(201, Value::STATUS_PUBLISHED);

        self::assertSame([], $this->collectionHandler->loadCollections($block));
        self::assertSame([], $this->collectionHandler->loadCollectionReferences($block));

        $this->expectException(NotFoundException::class);
        $this->collectionHandler->loadCollectionReference($block, 'default');
    }

    public function testCollectionReference(): void
    {
        $block = $this->createBlockHandler()->loadBlock(205, Value::STATUS_PUBLISHED);
        $reference = $this->collectionHandler->loadCollectionReference($block, 'default');

        self::assertSame(1, $reference->collectionId);
        self::assertSame(205, $reference->blockId);
    }

    public function testLoadCollectionAndItem(): void
    {
        $collection = $this->loadBlockCollection(206);

        self::assertSame(2, $this->collectionHandler->loadCollection(2, Value::STATUS_PUBLISHED)->id);
        self::assertSame(2, $this->collectionHandler->loadCollection(Uuid::fromString($collection->uuid), Value::STATUS_PUBLISHED)->id);
        self::assertTrue($this->collectionHandler->collectionExists(2, Value::STATUS_PUBLISHED));
        self::assertFalse($this->collectionHandler->collectionExists(2, Value::STATUS_DRAFT));
        // Its block does not exist
        self::assertFalse($this->collectionHandler->collectionExists(5, Value::STATUS_PUBLISHED));

        $item = $this->collectionHandler->loadItem(3, Value::STATUS_PUBLISHED);
        self::assertSame(162, $item->value);
        self::assertSame('ibexa_location', $item->valueType);
        self::assertSame(3, $this->collectionHandler->loadItem(Uuid::fromString($item->uuid), Value::STATUS_PUBLISHED)->id);
        self::assertSame(2, $this->collectionHandler->loadItemWithPosition($collection, 1)->id);

        $this->expectException(NotFoundException::class);
        $this->collectionHandler->loadItem(4, Value::STATUS_PUBLISHED);
    }

    public function testSlotsDoNotExist(): void
    {
        $collection = $this->loadBlockCollection(205);

        self::assertSame([], $this->collectionHandler->loadCollectionSlots($collection));
        self::assertFalse($this->collectionHandler->slotWithPositionExists($collection, 0));

        $this->expectException(NotFoundException::class);
        $this->collectionHandler->loadSlot(1, Value::STATUS_PUBLISHED);
    }

    public function testWritesAreRefused(): void
    {
        $supportedMethods = [
            'createCollection',
            'updateCollection',
            'addItem',
            'updateItem',
            'moveItem',
            'deleteItem',
            'deleteItems',
            'createQuery',
            'updateQueryTranslation',
            'deleteCollectionQuery',
        ];

        self::assertGreaterThan(12, $this->assertAllWritesAreRefused($this->collectionHandler, $supportedMethods));
    }

    private function loadBlockCollection(int $blockId): Collection
    {
        return $this->collectionHandler->loadCollections($this->createBlockHandler()->loadBlock($blockId, Value::STATUS_PUBLISHED))['default'];
    }

    /**
     * @return array<int, array{int, int|string|null}>
     */
    private function getItems(Collection $collection): array
    {
        return array_map(static fn (Item $item): array => [$item->position, $item->value], $this->collectionHandler->loadCollectionItems($collection));
    }
}

<?php

declare(strict_types=1);

namespace Netgen\Bundle\LayoutsAdminBundle\Tests\Controller\API\Exponential;

use Doctrine\DBAL\Connection;
use Netgen\Bundle\LayoutsAdminBundle\Tests\Controller\API\JsonApiTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

use function array_keys;
use function json_decode;

/**
 * Edits a layout stored by Exponential in the way in which the administration app does it.
 *
 * @coversNothing
 */
final class LayoutEditingTest extends JsonApiTestCase
{
    private const LAYOUT_UUID = 'aaaaaaaa-1111-5111-8000-1111111111aa';

    private const LAYOUT_URL = '/nglayouts/app/api/layouts/' . self::LAYOUT_UUID;

    private const BLOCKS_URL = '/nglayouts/app/api/en_GB/blocks';

    private Connection $connection;

    protected function setUp(): void
    {
        parent::setUp();

        $this->connection = $this->createExponentialDatabase();
    }

    protected function tearDown(): void
    {
        foreach (array_keys(require __DIR__ . '/../../../../../_fixtures/exponential/data.php') as $tableName) {
            $this->connection->executeStatement('DROP TABLE IF EXISTS ' . $tableName);
        }

        parent::tearDown();
    }

    public function testCreateAndPublishDraft(): void
    {
        $draft = $this->send(Request::METHOD_POST, '/draft?html=false', Response::HTTP_CREATED);
        self::assertSame('aaaaaaaa-1111-5111-8000-1111111111aa', $draft['id']);
        self::assertSame(1, $this->countDrafts());

        $this->send(Request::METHOD_POST, '/publish', Response::HTTP_NO_CONTENT);
        self::assertSame(0, $this->countDrafts());
    }

    public function testDiscardDraft(): void
    {
        $this->send(Request::METHOD_POST, '/draft?html=false', Response::HTTP_CREATED);
        $this->send(Request::METHOD_DELETE, '/draft', Response::HTTP_NO_CONTENT);
        self::assertSame(0, $this->countDrafts());
    }

    public function testEditBlocks(): void
    {
        $this->send(Request::METHOD_POST, '/draft?html=false', Response::HTTP_CREATED);
        $zone = ['layout_id' => self::LAYOUT_UUID, 'zone_identifier' => 'main'];

        $list = $this->sendBlock(Request::METHOD_POST, '?html=false', Response::HTTP_CREATED, ['block_type' => 'list', 'parent_position' => 0] + $zone);
        $title = $this->sendBlock(Request::METHOD_POST, '?html=false', Response::HTTP_CREATED, ['block_type' => 'title', 'parent_position' => 0] + $zone);
        self::assertSame([$title['id'], $list['id']], $this->getBlockIds());

        $this->sendBlock(Request::METHOD_POST, '/' . $title['id'] . '/move/zone', Response::HTTP_NO_CONTENT, ['parent_position' => 1] + $zone);
        self::assertSame([$list['id'], $title['id']], $this->getBlockIds());

        $copy = $this->sendBlock(Request::METHOD_POST, '/' . $list['id'] . '/copy/zone?html=false', Response::HTTP_CREATED, ['parent_position' => 1] + $zone);
        self::assertSame([$list['id'], $copy['id'], $title['id']], $this->getBlockIds());

        $this->sendBlock(Request::METHOD_DELETE, '/' . $list['id'], Response::HTTP_NO_CONTENT, []);
        self::assertSame([$copy['id'], $title['id']], $this->getBlockIds());

        // The zone is linked
        $refusal = $this->sendBlock(
            Request::METHOD_POST,
            '?html=false',
            Response::HTTP_UNPROCESSABLE_ENTITY,
            ['block_type' => 'title', 'zone_identifier' => 'footer'] + $zone,
        );
        self::assertStringContainsString('shows the blocks of a shared layout', $refusal['message']);
    }

    public function testRefusedItemIsExplained(): void
    {
        $this->send(Request::METHOD_POST, '/draft?html=false', Response::HTTP_CREATED);
        $list = $this->sendBlock(
            Request::METHOD_POST,
            '?html=false',
            Response::HTTP_CREATED,
            ['block_type' => 'list', 'parent_position' => 0, 'layout_id' => self::LAYOUT_UUID, 'zone_identifier' => 'main'],
        );

        $url = '/' . $list['id'] . '/collections/default';
        $refusal = $this->sendBlock(
            Request::METHOD_POST,
            $url . '/items',
            Response::HTTP_UNPROCESSABLE_ENTITY,
            ['items' => [['value' => 72, 'value_type' => 'my_value_type', 'position' => 0]]],
        );
        self::assertStringContainsString('items of the "my_value_type" type cannot be picked there', $refusal['message']);
        self::assertSame(0, (int) $this->connection->fetchOne('SELECT count(*) FROM explayouts_collection_item WHERE value_id = 72'));
    }

    public function testRefusedChangeIsExplained(): void
    {
        $this->send(Request::METHOD_DELETE, '', Response::HTTP_UNPROCESSABLE_ENTITY);

        $this->assertException(
            $this->client->getResponse(),
            Response::HTTP_UNPROCESSABLE_ENTITY,
            '/a published layout can be used by mappings/',
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function send(string $method, string $path, int $statusCode): array
    {
        return $this->sendData($method, self::LAYOUT_URL . $path, $statusCode, []);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function sendBlock(string $method, string $path, int $statusCode, array $data): array
    {
        return $this->sendData($method, self::BLOCKS_URL . $path, $statusCode, $data);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function sendData(string $method, string $url, int $statusCode, array $data): array
    {
        // The session of the previous request would need a CSRF token
        $this->client->getCookieJar()->clear();
        $this->client->request($method, $url, [], [], [], $this->jsonEncode($data));

        $response = $this->client->getResponse();
        self::assertSame($statusCode, $response->getStatusCode(), (string) $response->getContent());

        return (array) json_decode((string) $response->getContent(), true);
    }

    private function countDrafts(): int
    {
        return (int) $this->connection->fetchOne(
            "SELECT COUNT(*) FROM explayouts_layout WHERE identifier = 'aaaaaaaa1111511180001111111111aa' AND status = 1",
        );
    }

    /**
     * @return string[]
     */
    private function getBlockIds(): array
    {
        return $this->connection->fetchFirstColumn(
            'SELECT b.uuid FROM explayouts_block b INNER JOIN explayouts_zone z ON z.id = b.zone_id'
            . " WHERE z.identifier = 'main' AND z.status = 1 AND z.layout_id IN (SELECT id FROM explayouts_layout WHERE identifier = 'aaaaaaaa1111511180001111111111aa') ORDER BY b.position ASC",
        );
    }
}

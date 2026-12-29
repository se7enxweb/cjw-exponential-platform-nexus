<?php

declare(strict_types=1);

namespace Netgen\Bundle\LayoutsBundle\Tests\DependencyInjection\ConfigurationNode;

use Matthias\SymfonyConfigTest\PhpUnit\ConfigurationTestCaseTrait;
use Netgen\Bundle\LayoutsBundle\DependencyInjection\Configuration;
use Netgen\Bundle\LayoutsBundle\DependencyInjection\NetgenLayoutsExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\ConfigurationInterface;

final class StorageNodeTest extends TestCase
{
    use ConfigurationTestCaseTrait;

    /**
     * @covers \Netgen\Bundle\LayoutsBundle\DependencyInjection\Configuration::getNodes
     * @covers \Netgen\Bundle\LayoutsBundle\DependencyInjection\ConfigurationNode\StorageNode::getConfigurationNode
     *
     * @dataProvider storageDataProvider
     */
    public function testStorageSettings(string $storage): void
    {
        $this->assertProcessedConfigurationEquals([['storage' => $storage]], ['storage' => $storage], 'storage');
    }

    /**
     * @return iterable<array{string}>
     */
    public static function storageDataProvider(): iterable
    {
        yield ['auto'];

        yield ['exponential'];

        yield ['platform'];
    }

    /**
     * @covers \Netgen\Bundle\LayoutsBundle\DependencyInjection\Configuration::getNodes
     * @covers \Netgen\Bundle\LayoutsBundle\DependencyInjection\ConfigurationNode\StorageNode::getConfigurationNode
     */
    public function testDefaultStorageSettings(): void
    {
        $this->assertProcessedConfigurationEquals([[]], ['storage' => 'auto'], 'storage');
    }

    /**
     * @covers \Netgen\Bundle\LayoutsBundle\DependencyInjection\Configuration::getNodes
     * @covers \Netgen\Bundle\LayoutsBundle\DependencyInjection\ConfigurationNode\StorageNode::getConfigurationNode
     */
    public function testUnknownStorageIsRefused(): void
    {
        $this->assertConfigurationIsInvalid([['storage' => 'unknown']], '/netgen_layouts.storage/', true);
    }

    protected function getConfiguration(): ConfigurationInterface
    {
        return new Configuration(new NetgenLayoutsExtension());
    }
}

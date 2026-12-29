<?php

declare(strict_types=1);

namespace Netgen\Bundle\LayoutsBundle\Tests\DependencyInjection\ConfigurationNode;

use Matthias\SymfonyConfigTest\PhpUnit\ConfigurationTestCaseTrait;
use Netgen\Bundle\LayoutsBundle\DependencyInjection\Configuration;
use Netgen\Bundle\LayoutsBundle\DependencyInjection\NetgenLayoutsExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * @covers \Netgen\Bundle\LayoutsBundle\DependencyInjection\Configuration::getNodes
 * @covers \Netgen\Bundle\LayoutsBundle\DependencyInjection\ConfigurationNode\ExponentialChangeCheckUrlsNode::getConfigurationNode
 */
final class ExponentialChangeCheckUrlsNodeTest extends TestCase
{
    use ConfigurationTestCaseTrait;

    private const KEY = 'exponential_change_check_urls';

    public function testAddresses(): void
    {
        $urls = ['https://www.example.com/explayouts/check_changes'];
        $this->assertProcessedConfigurationEquals([[self::KEY => $urls]], [self::KEY => $urls], self::KEY);
    }

    public function testNoAddressByDefault(): void
    {
        $this->assertProcessedConfigurationEquals([[]], [self::KEY => []], self::KEY);
    }

    public function testEmptyAddressIsRefused(): void
    {
        $this->assertConfigurationIsInvalid([[self::KEY => ['']]], '/' . self::KEY . '/', true);
    }

    protected function getConfiguration(): ConfigurationInterface
    {
        return new Configuration(new NetgenLayoutsExtension());
    }
}

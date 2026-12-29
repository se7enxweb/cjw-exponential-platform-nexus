<?php

declare(strict_types=1);

namespace Netgen\Bundle\LayoutsBundle\DependencyInjection\ConfigurationNode;

use Netgen\Bundle\LayoutsBundle\DependencyInjection\ConfigurationNodeInterface;
use Netgen\Layouts\Persistence\Storage\StorageSelector;
use Netgen\Layouts\Utils\BackwardsCompatibility\TreeBuilder;
use Symfony\Component\Config\Definition\Builder\NodeDefinition;

final class StorageNode implements ConfigurationNodeInterface
{
    public function getConfigurationNode(): NodeDefinition
    {
        $treeBuilder = new TreeBuilder('storage', 'enum');

        /** @var \Symfony\Component\Config\Definition\Builder\EnumNodeDefinition $node */
        $node = $treeBuilder->getRootNode();

        $node
            ->info('Tables which hold the layouts. "platform" are the tables of this package, "exponential" are the tables of Exponential Layouts, which are only read. "auto" reads the tables of Exponential Layouts only if the platform has no layouts of its own.')
            ->values([StorageSelector::STORAGE_AUTO, StorageSelector::STORAGE_EXPONENTIAL, StorageSelector::STORAGE_PLATFORM])
            ->defaultValue(StorageSelector::STORAGE_AUTO);

        return $node;
    }
}

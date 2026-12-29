<?php

declare(strict_types=1);

namespace Netgen\Bundle\LayoutsBundle\DependencyInjection\ConfigurationNode;

use Netgen\Bundle\LayoutsBundle\DependencyInjection\ConfigurationNodeInterface;
use Netgen\Layouts\Utils\BackwardsCompatibility\TreeBuilder;
use Symfony\Component\Config\Definition\Builder\NodeDefinition;

use function is_int;

final class HttpCacheNode implements ConfigurationNodeInterface
{
    public function getConfigurationNode(): NodeDefinition
    {
        $treeBuilder = new TreeBuilder('http_cache');
        $node = $treeBuilder->getRootNode();

        $node
            ->addDefaultsIfNotSet()
            ->children()
                ->arrayNode('invalidation')
                    ->canBeDisabled()
                    ->addDefaultsIfNotSet()
                ->end()
                ->scalarNode('exponential_max_age')
                    ->info('Longest time in seconds for which a shared cache can keep a page if its layout is read from the tables of Exponential Layouts, as a change made in Exponential does not purge the cache by default. Set to null to keep the lifetime of the page.')
                    ->defaultValue(60)
                    ->validate()
                        ->ifTrue(static fn ($value): bool => $value !== null && (!is_int($value) || $value < 0))
                        ->thenInvalid('The value should be null or a number of seconds, %s given.')
                    ->end()
                ->end()
            ->end();

        return $node;
    }
}

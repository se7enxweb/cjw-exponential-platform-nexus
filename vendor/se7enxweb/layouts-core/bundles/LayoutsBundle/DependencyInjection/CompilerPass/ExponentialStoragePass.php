<?php

declare(strict_types=1);

namespace Netgen\Bundle\LayoutsBundle\DependencyInjection\CompilerPass;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Provides the locales configured in the CMS to the storage which reads the tables of Exponential Layouts.
 */
final class ExponentialStoragePass implements CompilerPassInterface
{
    private const SERVICE_NAME = 'netgen_layouts.persistence.exponential.locale_mapper';

    private const CONVERSION_MAPS = ['ibexa.locale.conversion_map', 'ezpublish.locale.conversion_map'];

    public function process(ContainerBuilder $container): void
    {
        if (!$container->has(self::SERVICE_NAME)) {
            return;
        }

        foreach (self::CONVERSION_MAPS as $parameterName) {
            if ($container->hasParameter($parameterName)) {
                $container->findDefinition(self::SERVICE_NAME)->replaceArgument(2, '%' . $parameterName . '%');

                return;
            }
        }
    }
}

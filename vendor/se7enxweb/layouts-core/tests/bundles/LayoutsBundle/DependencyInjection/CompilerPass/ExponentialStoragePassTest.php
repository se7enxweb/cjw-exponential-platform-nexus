<?php

declare(strict_types=1);

namespace Netgen\Bundle\LayoutsBundle\Tests\DependencyInjection\CompilerPass;

use Matthias\SymfonyDependencyInjectionTest\PhpUnit\AbstractContainerBuilderTestCase;
use Netgen\Bundle\LayoutsBundle\DependencyInjection\CompilerPass\ExponentialStoragePass;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\ParameterBag\FrozenParameterBag;

/**
 * @covers \Netgen\Bundle\LayoutsBundle\DependencyInjection\CompilerPass\ExponentialStoragePass::process
 */
final class ExponentialStoragePassTest extends AbstractContainerBuilderTestCase
{
    private const SERVICE_NAME = 'netgen_layouts.persistence.exponential.locale_mapper';

    protected function setUp(): void
    {
        parent::setUp();

        $this->container->addCompilerPass(new ExponentialStoragePass());
    }

    /**
     * @dataProvider conversionMapDataProvider
     */
    public function testProcess(string $parameterName): void
    {
        $this->setDefinition(self::SERVICE_NAME, (new Definition(null, [null, 'en', []]))->setPublic(true));
        $this->setParameter($parameterName, ['ger-DE' => 'de_DE']);

        $this->compile();

        $this->assertContainerBuilderHasServiceDefinitionWithArgument(self::SERVICE_NAME, 2, '%' . $parameterName . '%');
    }

    /**
     * @return iterable<array{string}>
     */
    public static function conversionMapDataProvider(): iterable
    {
        yield ['ibexa.locale.conversion_map'];

        yield ['ezpublish.locale.conversion_map'];
    }

    public function testProcessWithoutConversionMap(): void
    {
        $this->setDefinition(self::SERVICE_NAME, (new Definition(null, [null, 'en', []]))->setPublic(true));

        $this->compile();

        $this->assertContainerBuilderHasServiceDefinitionWithArgument(self::SERVICE_NAME, 2, []);
    }

    public function testProcessWithEmptyContainer(): void
    {
        $this->compile();

        self::assertInstanceOf(FrozenParameterBag::class, $this->container->getParameterBag());
    }
}

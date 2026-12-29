<?php

declare(strict_types=1);

namespace Netgen\Layouts\Tests\Persistence\Exponential\Handler;

use Netgen\Layouts\Exception\NotFoundException;
use Netgen\Layouts\Exception\Persistence\ReadOnlyStorageException;
use Netgen\Layouts\Persistence\Exponential\Handler\LayoutResolverHandler;
use Netgen\Layouts\Persistence\Exponential\IdentifierMap;
use Netgen\Layouts\Persistence\Exponential\RuleMatcher;
use Netgen\Layouts\Persistence\Handler\LayoutResolverHandlerInterface;
use Netgen\Layouts\Persistence\Values\LayoutResolver\Rule;
use Netgen\Layouts\Persistence\Values\LayoutResolver\RuleGroup;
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
 * @covers \Netgen\Layouts\Persistence\Exponential\Handler\LayoutHandler
 * @covers \Netgen\Layouts\Persistence\Exponential\Handler\LayoutResolverHandler
 * @covers \Netgen\Layouts\Persistence\Exponential\IdentifierMap
 * @covers \Netgen\Layouts\Persistence\Exponential\LayoutLoader
 * @covers \Netgen\Layouts\Persistence\Exponential\LayoutTypeFilter
 * @covers \Netgen\Layouts\Persistence\Exponential\LocaleMapper
 * @covers \Netgen\Layouts\Persistence\Exponential\ParameterNormalizer
 * @covers \Netgen\Layouts\Persistence\Exponential\ReferenceResolver
 * @covers \Netgen\Layouts\Persistence\Exponential\RuleMatcher
 * @covers \Netgen\Layouts\Persistence\Exponential\UuidFactory
 */
final class LayoutResolverHandlerTest extends TestCase
{
    use ReadOnlyTestTrait;
    use TestCaseTrait;

    private LayoutResolverHandlerInterface $handler;

    private RuleGroup $rootGroup;

    protected function setUp(): void
    {
        $this->createExponentialDatabase();
        $this->handler = $this->createLayoutResolverHandler();
        $this->rootGroup = $this->handler->loadRuleGroup(Uuid::fromString(RuleGroup::ROOT_UUID), Value::STATUS_PUBLISHED);
    }

    protected function tearDown(): void
    {
        $this->closeExponentialDatabase();
    }

    public function testRootRuleGroup(): void
    {
        self::assertSame(RuleGroup::ROOT_UUID, $this->rootGroup->uuid);
        self::assertNull($this->rootGroup->parentId);
        self::assertTrue($this->rootGroup->enabled);
        self::assertSame([], $this->handler->loadRuleGroups($this->rootGroup));
        self::assertSame(0, $this->handler->getRuleGroupCount($this->rootGroup));
        self::assertSame([], $this->handler->loadRuleGroupConditions($this->rootGroup));
        self::assertTrue($this->handler->ruleGroupExists($this->rootGroup->id));
        self::assertFalse($this->handler->ruleGroupExists($this->rootGroup->id, Value::STATUS_DRAFT));

        $this->expectException(NotFoundException::class);
        $this->handler->loadRuleGroup(2, Value::STATUS_PUBLISHED);
    }

    public function testRulesKeepTheOrderOfExponential(): void
    {
        $rules = $this->handler->loadRulesFromGroup($this->rootGroup);

        // Without the rule of the administration layout
        self::assertSame([3, 2, 1, 7, 6, 5, 8], $this->getIds($rules));
        self::assertSame(7, $this->handler->getRuleCountFromGroup($this->rootGroup));

        // Two rules have the same priority, which the platform does not know, so the first of them gets a higher one
        $priorities = array_map(static fn (Rule $rule): int => $rule->priority, $rules);
        self::assertSame([90, 51, 50, 30, 20, 10, 5], $priorities);

        self::assertSame([8, 5], $this->getIds($this->handler->loadRulesFromGroup($this->rootGroup, 0, 2, true)));
    }

    public function testUniquePrioritiesAreKept(): void
    {
        $this->databaseConnection->executeStatement('UPDATE explayouts_rule SET priority = 45 WHERE id = 1');

        self::assertSame(45, $this->handler->loadRule(1, Value::STATUS_PUBLISHED)->priority);
    }

    public function testRule(): void
    {
        $rule = $this->handler->loadRule(3, Value::STATUS_PUBLISHED);

        self::assertFalse($rule->enabled);
        self::assertSame('bbbbbbbb-2222-5222-8000-2222222222bb', $rule->layoutUuid);
        self::assertSame('Exponential enables this rule when the layout "Home" is published.', $rule->description);
        self::assertSame(3, $this->handler->loadRule(Uuid::fromString($rule->uuid), Value::STATUS_PUBLISHED)->id);
        self::assertNull($this->handler->loadRule(8, Value::STATUS_PUBLISHED)->layoutUuid);

        self::assertTrue($this->handler->ruleExists(3));
        self::assertFalse($this->handler->ruleExists(3, Value::STATUS_DRAFT));
        self::assertFalse($this->handler->ruleExists(4));
    }

    public function testRulesForLayout(): void
    {
        $layout = $this->createLayoutHandler()->loadLayout(4, Value::STATUS_PUBLISHED);

        self::assertSame([2, 6], $this->getIds($this->handler->loadRulesForLayout($layout)));
        self::assertSame(2, $this->handler->getRuleCountForLayout($layout));
    }

    public function testTargets(): void
    {
        $rule = $this->handler->loadRule(2, Value::STATUS_PUBLISHED);
        $targets = $this->handler->loadRuleTargets($rule);

        self::assertSame(2, $this->handler->getRuleTargetCount($rule));
        self::assertSame('ibexa_subtree', $targets[0]->type);
        self::assertSame(97, $targets[0]->value);
        self::assertSame(2, $this->handler->loadTarget(Uuid::fromString($targets[0]->uuid), Value::STATUS_PUBLISHED)->id);
        self::assertSame('exponential_route', $this->handler->loadTarget(9, Value::STATUS_PUBLISHED)->type);

        $this->expectException(NotFoundException::class);
        $this->handler->loadTarget(2, Value::STATUS_DRAFT);
    }

    public function testConditions(): void
    {
        $conditions = $this->handler->loadRuleConditions($this->handler->loadRule(2, Value::STATUS_PUBLISHED));

        self::assertCount(1, $conditions);
        self::assertSame('ibexa_content_type', $conditions[0]->type);
        self::assertSame(['ng_article', 'ng_news'], $conditions[0]->value);
        self::assertSame(1, $this->handler->loadRuleCondition(Uuid::fromString($conditions[0]->uuid), Value::STATUS_PUBLISHED)->id);
        self::assertSame(['site'], $this->handler->loadRuleCondition(2, Value::STATUS_PUBLISHED)->value);

        $this->expectException(NotFoundException::class);
        $this->handler->loadRuleGroupCondition(1, Value::STATUS_PUBLISHED);
    }

    /**
     * @param mixed $value
     * @param int[] $ruleIds
     *
     * @dataProvider matchDataProvider
     */
    public function testMatchRules(string $targetType, $value, array $ruleIds): void
    {
        self::assertSame($ruleIds, $this->getIds($this->handler->matchRules($this->rootGroup, $targetType, $value)));
    }

    /**
     * @return iterable<string, array{string, mixed, int[]}>
     */
    public static function matchDataProvider(): iterable
    {
        // The disabled rule 3 is left out
        yield 'location' => ['ibexa_location', 152, [1]];

        yield 'other location' => ['ibexa_location', 153, []];

        yield 'subtree' => ['ibexa_subtree', [1, 2, 97, 400], [2]];

        yield 'two targets of one rule' => ['ibexa_subtree', [1, 2, 97, 152], [2]];

        yield 'expression' => ['ibexa_semantic_path_info', '/recipes/12', [6]];

        yield 'expression which does not match' => ['ibexa_semantic_path_info', '/recipes/pasta', []];

        // Rule 7 has a condition which cannot be evaluated, so it must not apply
        yield 'unknown condition' => ['ibexa_semantic_path_info', '/', []];

        yield 'prefix' => ['ibexa_semantic_path_info_prefix', '/recipes/12', [5, 8]];

        yield 'short prefix' => ['ibexa_semantic_path_info_prefix', '/', [5]];

        yield 'route' => ['route', 'content/search', []];

        yield 'unknown type' => ['exponential_route', 'content/search', []];
    }

    public function testMatchRulesWithoutTheIntegration(): void
    {
        $handler = new LayoutResolverHandler($this->gateway, new IdentifierMap($this->createDefinitions(false)), new RuleMatcher());

        self::assertSame([5, 8], $this->getIds($handler->matchRules($this->rootGroup, 'path_info_prefix', '/recipes/12')));
        // Its conditions are known without the integration
        self::assertSame([6], $this->getIds($handler->matchRules($this->rootGroup, 'path_info', '/recipes/12')));
        self::assertSame([], $handler->matchRules($this->rootGroup, 'ibexa_location', 152));
    }

    public function testWritesAreRefusedWithoutTheWriter(): void
    {
        $handler = new LayoutResolverHandler($this->gateway, $this->identifierMap, new RuleMatcher());

        $this->expectException(ReadOnlyStorageException::class);
        $handler->deleteRule(1);
    }

    public function testGroupsAreRefused(): void
    {
        $supportedMethods = [
            'createRule', 'updateRule', 'updateRuleMetadata', 'copyRule', 'createRuleStatus', 'publishRule', 'deleteRule',
            'addTarget', 'updateTarget', 'deleteTarget', 'addRuleCondition', 'updateCondition', 'deleteCondition',
        ];

        self::assertGreaterThan(7, $this->assertAllWritesAreRefused($this->handler, $supportedMethods));
    }

    /**
     * @param \Netgen\Layouts\Persistence\Values\LayoutResolver\Rule[] $rules
     *
     * @return int[]
     */
    private function getIds(array $rules): array
    {
        return array_map(static fn (Rule $rule): int => $rule->id, $rules);
    }
}

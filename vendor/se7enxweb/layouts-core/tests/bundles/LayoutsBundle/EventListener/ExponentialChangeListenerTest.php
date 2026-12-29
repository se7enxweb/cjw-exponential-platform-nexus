<?php

declare(strict_types=1);

namespace Netgen\Bundle\LayoutsBundle\Tests\EventListener;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Netgen\Bundle\LayoutsBundle\EventListener\ExponentialChangeListener;
use Netgen\Layouts\Persistence\Exponential\ChangeNotifier;
use Netgen\Layouts\Persistence\Exponential\Gateway;
use Netgen\Layouts\Persistence\Exponential\LayoutTypeFilter;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\ConsoleEvents;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\HttpKernel\KernelEvents;

use function count;

/**
 * @covers \Netgen\Bundle\LayoutsBundle\EventListener\ExponentialChangeListener
 */
final class ExponentialChangeListenerTest extends TestCase
{
    private Connection $connection;

    private ChangeNotifier $changeNotifier;

    /**
     * @var string[]
     */
    private array $requests = [];

    protected function setUp(): void
    {
        $this->connection = DriverManager::getConnection(['url' => 'sqlite://:memory:']);
        $this->connection->executeStatement('CREATE TABLE ezsite_data (name text, value text)');
        $this->connection->executeStatement('CREATE TABLE ezpending_actions (id integer PRIMARY KEY, action text, created integer, param text)');
        $this->connection->insert('ezsite_data', ['name' => 'explayouts_server_sync', 'value' => '1']);
        $this->changeNotifier = new ChangeNotifier($this->connection, new Gateway($this->connection, new LayoutTypeFilter([])));
    }

    public function testGetSubscribedEvents(): void
    {
        self::assertSame(
            [KernelEvents::TERMINATE => 'onTerminate', ConsoleEvents::TERMINATE => 'onTerminate'],
            ExponentialChangeListener::getSubscribedEvents(),
        );
    }

    public function testEveryServerIsCalledOnceAfterAChange(): void
    {
        $listener = $this->createListener(['https://one.example/check', 'https://two.example/check'], [204, 204]);

        $listener->onTerminate();
        self::assertSame([], $this->requests);

        $this->changeNotifier->layoutPublished('home');
        $this->changeNotifier->layoutPublished('other');
        $listener->onTerminate();
        $listener->onTerminate();

        self::assertSame(['GET https://one.example/check', 'GET https://two.example/check'], $this->requests);
    }

    public function testNobodyIsCalledWithoutAnAddress(): void
    {
        $this->changeNotifier->layoutPublished('home');
        $this->createListener([], [])->onTerminate();

        self::assertSame([], $this->requests);
    }

    public function testServersWhichDoNotAnswerAreLogged(): void
    {
        $messages = [];
        $logger = $this->createMock(LoggerInterface::class);
        $logger->method('warning')->willReturnCallback(
            static function (string $message) use (&$messages): void {
                $messages[] = $message;
            },
        );

        $this->changeNotifier->layoutPublished('home');
        $this->createListener(['https://one.example/check', 'https://two.example/check', 'https://three.example/check'], [0, 404, 204], $logger)->onTerminate();

        self::assertCount(3, $this->requests);
        self::assertCount(2, $messages);
        self::assertStringContainsString('"https://one.example/check"', $messages[0]);
        self::assertStringContainsString('the status code is 404', $messages[1]);
    }

    /**
     * @param string[] $urls
     * @param int[] $statusCodes 0 for a server which is not there
     */
    private function createListener(array $urls, array $statusCodes, ?LoggerInterface $logger = null): ExponentialChangeListener
    {
        $httpClient = new MockHttpClient(
            function (string $method, string $url) use ($statusCodes): MockResponse {
                $statusCode = $statusCodes[count($this->requests)];
                $this->requests[] = $method . ' ' . $url;

                if ($statusCode === 0) {
                    throw new TransportException('No connection');
                }

                return new MockResponse('', ['http_code' => $statusCode]);
            },
        );

        return new ExponentialChangeListener($this->changeNotifier, $urls, $httpClient, $logger);
    }
}

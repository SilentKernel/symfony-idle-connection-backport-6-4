<?php

namespace App\Tests\Bridge\Doctrine\Middleware\IdleConnection;

use App\Bridge\Doctrine\Middleware\IdleConnection\Listener;
use ArrayObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelEvents;

class ListenerTest extends TestCase
{
    /**
     * Test that the listener subscribes to the correct event
     */
    public function testGetSubscribedEvents(): void
    {
        $events = Listener::getSubscribedEvents();

        $this->assertArrayHasKey(KernelEvents::REQUEST, $events);
        $this->assertEquals(['onKernelRequest', 192], $events[KernelEvents::REQUEST]);
    }

    /**
     * Test that listener does NOT close connection on subrequest (fix from Symfony 7.3.2)
     */
    public function testDoesNotCloseConnectionOnSubrequest(): void
    {
        $connectionExpiries = new ArrayObject(['default' => time() - 100]); // Expired

        $container = $this->createMock(ContainerInterface::class);
        // Container should NOT be called for subrequest
        $container->expects($this->never())
            ->method('get');

        $listener = new Listener($connectionExpiries, $container);

        $kernel = $this->createMock(HttpKernelInterface::class);
        $request = new Request();

        // Create a subrequest event
        $event = new RequestEvent(
            $kernel,
            $request,
            HttpKernelInterface::SUB_REQUEST
        );

        $listener->onKernelRequest($event);

        // Connection expiry should still be there (not cleaned up)
        $this->assertArrayHasKey('default', $connectionExpiries);
    }

    /**
     * Test that listener DOES close expired connection on main request
     */
    public function testClosesExpiredConnectionOnMainRequest(): void
    {
        $connectionExpiries = new ArrayObject(['default' => time() - 100]); // Expired

        $connection = $this->createMock(\Doctrine\DBAL\Connection::class);
        $connection->expects($this->once())
            ->method('close');

        $container = $this->createMock(ContainerInterface::class);
        $container->expects($this->once())
            ->method('get')
            ->with('doctrine.dbal.default_connection')
            ->willReturn($connection);

        $listener = new Listener($connectionExpiries, $container);

        $kernel = $this->createMock(HttpKernelInterface::class);
        $request = new Request();

        // Create a main request event
        $event = new RequestEvent(
            $kernel,
            $request,
            HttpKernelInterface::MAIN_REQUEST
        );

        $listener->onKernelRequest($event);

        // Connection expiry should be removed after closing
        $this->assertArrayNotHasKey('default', $connectionExpiries);
    }

    /**
     * Test that listener does NOT close non-expired connection
     */
    public function testDoesNotCloseNonExpiredConnection(): void
    {
        $connectionExpiries = new ArrayObject(['default' => time() + 600]); // Not expired

        $container = $this->createMock(ContainerInterface::class);
        // Container should NOT be called for non-expired connection
        $container->expects($this->never())
            ->method('get');

        $listener = new Listener($connectionExpiries, $container);

        $kernel = $this->createMock(HttpKernelInterface::class);
        $request = new Request();

        $event = new RequestEvent(
            $kernel,
            $request,
            HttpKernelInterface::MAIN_REQUEST
        );

        $listener->onKernelRequest($event);

        // Connection expiry should still be there
        $this->assertArrayHasKey('default', $connectionExpiries);
    }

    /**
     * Test that listener handles multiple connections
     */
    public function testHandlesMultipleConnections(): void
    {
        $connectionExpiries = new ArrayObject([
            'default' => time() - 100,  // Expired
            'customer' => time() + 600, // Not expired
            'legacy' => time() - 50,    // Expired
        ]);

        $defaultConnection = $this->createMock(\Doctrine\DBAL\Connection::class);
        $defaultConnection->expects($this->once())->method('close');

        $legacyConnection = $this->createMock(\Doctrine\DBAL\Connection::class);
        $legacyConnection->expects($this->once())->method('close');

        $container = $this->createMock(ContainerInterface::class);
        $container->expects($this->exactly(2))
            ->method('get')
            ->willReturnCallback(function ($id) use ($defaultConnection, $legacyConnection) {
                return match ($id) {
                    'doctrine.dbal.default_connection' => $defaultConnection,
                    'doctrine.dbal.legacy_connection' => $legacyConnection,
                    default => throw new \RuntimeException("Unexpected service: $id"),
                };
            });

        $listener = new Listener($connectionExpiries, $container);

        $kernel = $this->createMock(HttpKernelInterface::class);
        $request = new Request();

        $event = new RequestEvent(
            $kernel,
            $request,
            HttpKernelInterface::MAIN_REQUEST
        );

        $listener->onKernelRequest($event);

        // Only non-expired connection should remain
        $this->assertArrayNotHasKey('default', $connectionExpiries);
        $this->assertArrayHasKey('customer', $connectionExpiries);
        $this->assertArrayNotHasKey('legacy', $connectionExpiries);
    }

    /**
     * Test that listener is fail-safe and ignores exceptions
     */
    public function testIsFailSafeOnException(): void
    {
        $connectionExpiries = new ArrayObject(['default' => time() - 100]); // Expired

        $container = $this->createMock(ContainerInterface::class);
        $container->expects($this->once())
            ->method('get')
            ->willThrowException(new \Exception('Service not found'));

        $listener = new Listener($connectionExpiries, $container);

        $kernel = $this->createMock(HttpKernelInterface::class);
        $request = new Request();

        $event = new RequestEvent(
            $kernel,
            $request,
            HttpKernelInterface::MAIN_REQUEST
        );

        // Should not throw exception
        $listener->onKernelRequest($event);

        // Connection expiry should still be removed even if closing failed
        $this->assertArrayNotHasKey('default', $connectionExpiries);
    }
}

<?php

namespace App\Tests\Integration;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Integration test to verify the idle connection middleware is properly
 * integrated with Symfony and Doctrine.
 */
class IdleConnectionIntegrationTest extends KernelTestCase
{
    /**
     * Test that the idle connection listener is registered as an event subscriber
     */
    public function testIdleConnectionListenerIsRegistered(): void
    {
        self::bootKernel();
        $container = static::getContainer();

        $this->assertTrue(
            $container->has('doctrine.dbal.idle_connection_listener'),
            'Idle connection listener should be registered'
        );

        $listener = $container->get('doctrine.dbal.idle_connection_listener');
        $this->assertInstanceOf(
            \App\Bridge\Doctrine\Middleware\IdleConnection\Listener::class,
            $listener
        );
    }

    /**
     * Test that the connection expiries ArrayObject is shared
     */
    public function testConnectionExpiriesIsShared(): void
    {
        self::bootKernel();
        $container = static::getContainer();

        $this->assertTrue(
            $container->has('doctrine.dbal.connection_expiries'),
            'Connection expiries ArrayObject should be registered'
        );

        $expiries = $container->get('doctrine.dbal.connection_expiries');
        $this->assertInstanceOf(\ArrayObject::class, $expiries);
    }

    /**
     * Test that we can get a database connection service
     */
    public function testCanGetDatabaseConnectionService(): void
    {
        self::bootKernel();
        $container = static::getContainer();

        $this->assertTrue(
            $container->has('doctrine.dbal.default_connection'),
            'Database connection service should be registered'
        );

        $connection = $container->get('doctrine.dbal.default_connection');
        $this->assertInstanceOf(\Doctrine\DBAL\Connection::class, $connection);
    }

    /**
     * Test that idle_connection_ttl configuration is applied
     */
    public function testIdleConnectionTTLConfigurationIsApplied(): void
    {
        self::bootKernel();
        $container = static::getContainer();

        // The middleware should be registered for the default connection
        $this->assertTrue(
            $container->has('doctrine.dbal.idle_connection_middleware.default'),
            'Idle connection middleware should be instantiated for default connection'
        );
    }

    /**
     * Test that the listener subscribes to kernel.request
     */
    public function testListenerSubscribesToKernelRequest(): void
    {
        self::bootKernel();

        $listener = new \App\Bridge\Doctrine\Middleware\IdleConnection\Listener(
            new \ArrayObject(),
            static::getContainer()
        );

        $subscribedEvents = $listener::getSubscribedEvents();

        $this->assertArrayHasKey(\Symfony\Component\HttpKernel\KernelEvents::REQUEST, $subscribedEvents);
        $this->assertEquals(['onKernelRequest', 192], $subscribedEvents[\Symfony\Component\HttpKernel\KernelEvents::REQUEST]);
    }
}

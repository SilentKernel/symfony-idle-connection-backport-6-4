<?php

namespace App\Tests\Bridge\Doctrine\Middleware\IdleConnection;

use App\Bridge\Doctrine\Middleware\IdleConnection\Driver;
use ArrayObject;
use Doctrine\DBAL\Driver as DriverInterface;
use Doctrine\DBAL\Driver\Connection;
use PHPUnit\Framework\TestCase;

class DriverTest extends TestCase
{
    /**
     * Test that Driver records connection expiry time when connecting
     */
    public function testRecordsConnectionExpiryOnConnect(): void
    {
        $connectionExpiries = new ArrayObject();
        $ttl = 600;
        $connectionName = 'default';
        $beforeTime = time();

        $wrappedDriver = $this->createMock(DriverInterface::class);
        $connection = $this->createMock(Connection::class);

        $wrappedDriver->expects($this->once())
            ->method('connect')
            ->with(['host' => 'localhost'])
            ->willReturn($connection);

        $driver = new Driver(
            $wrappedDriver,
            $connectionExpiries,
            $ttl,
            $connectionName
        );

        $result = $driver->connect(['host' => 'localhost']);
        $afterTime = time();

        // Verify connection is returned
        $this->assertSame($connection, $result);

        // Verify expiry time is recorded
        $this->assertArrayHasKey($connectionName, $connectionExpiries);

        $expiryTime = $connectionExpiries[$connectionName];

        // Expiry should be roughly timestamp + TTL (allow 1 second margin)
        $this->assertGreaterThanOrEqual($beforeTime + $ttl, $expiryTime);
        $this->assertLessThanOrEqual($afterTime + $ttl + 1, $expiryTime);
    }

    /**
     * Test that each connection has its own expiry tracking
     */
    public function testTracksMultipleConnections(): void
    {
        $connectionExpiries = new ArrayObject();
        $ttl = 600;

        $wrappedDriver = $this->createMock(DriverInterface::class);
        $connection = $this->createMock(Connection::class);

        $wrappedDriver->expects($this->exactly(2))
            ->method('connect')
            ->willReturn($connection);

        // Create driver for "default" connection
        $defaultDriver = new Driver(
            $wrappedDriver,
            $connectionExpiries,
            $ttl,
            'default'
        );
        $defaultDriver->connect([]);

        // Create driver for "customer" connection
        $customerDriver = new Driver(
            $wrappedDriver,
            $connectionExpiries,
            $ttl,
            'customer'
        );
        $customerDriver->connect([]);

        // Both connections should be tracked
        $this->assertArrayHasKey('default', $connectionExpiries);
        $this->assertArrayHasKey('customer', $connectionExpiries);
    }

    /**
     * Test that connection expiry updates on reconnect
     */
    public function testUpdatesExpiryOnReconnect(): void
    {
        $connectionExpiries = new ArrayObject();
        $ttl = 600;
        $connectionName = 'default';

        $wrappedDriver = $this->createMock(DriverInterface::class);
        $connection = $this->createMock(Connection::class);

        $wrappedDriver->expects($this->exactly(2))
            ->method('connect')
            ->willReturn($connection);

        $driver = new Driver(
            $wrappedDriver,
            $connectionExpiries,
            $ttl,
            $connectionName
        );

        // First connection
        $driver->connect([]);
        $firstExpiry = $connectionExpiries[$connectionName];

        // Wait a moment
        sleep(1);

        // Second connection
        $driver->connect([]);
        $secondExpiry = $connectionExpiries[$connectionName];

        // Second expiry should be later than first
        $this->assertGreaterThan($firstExpiry, $secondExpiry);
    }

    /**
     * Test that different TTLs are respected
     */
    public function testRespectsCustomTTL(): void
    {
        $connectionExpiries = new ArrayObject();
        $shortTTL = 60;
        $longTTL = 3600;

        $wrappedDriver = $this->createMock(DriverInterface::class);
        $connection = $this->createMock(Connection::class);

        $wrappedDriver->expects($this->exactly(2))
            ->method('connect')
            ->willReturn($connection);

        $beforeTime = time();

        // Connection with short TTL
        $shortDriver = new Driver(
            $wrappedDriver,
            $connectionExpiries,
            $shortTTL,
            'short'
        );
        $shortDriver->connect([]);

        // Connection with long TTL
        $longDriver = new Driver(
            $wrappedDriver,
            $connectionExpiries,
            $longTTL,
            'long'
        );
        $longDriver->connect([]);

        $afterTime = time();

        // Verify both have different expiry times
        $shortExpiry = $connectionExpiries['short'];
        $longExpiry = $connectionExpiries['long'];

        $this->assertGreaterThanOrEqual($beforeTime + $shortTTL, $shortExpiry);
        $this->assertLessThanOrEqual($afterTime + $shortTTL + 1, $shortExpiry);

        $this->assertGreaterThanOrEqual($beforeTime + $longTTL, $longExpiry);
        $this->assertLessThanOrEqual($afterTime + $longTTL + 1, $longExpiry);

        // Long expiry should be much later
        $this->assertGreaterThan($shortExpiry, $longExpiry);
    }
}

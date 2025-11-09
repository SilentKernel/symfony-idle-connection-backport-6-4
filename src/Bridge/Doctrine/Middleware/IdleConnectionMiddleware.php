<?php

namespace App\Bridge\Doctrine\Middleware;

use App\Bridge\Doctrine\Middleware\IdleConnection\Driver as IdleConnectionDriver;
use ArrayObject;
use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Middleware;
use Doctrine\Bundle\DoctrineBundle\Middleware\ConnectionNameAwareInterface;

/**
 * Backported from DoctrineBundle for compatibility with Symfony 6.4.
 *
 * This middleware wraps the DBAL driver to enable idle connection tracking
 * for long-running PHP processes like FrankenPHP worker mode.
 */
class IdleConnectionMiddleware implements Middleware, ConnectionNameAwareInterface
{
    private string $connectionName;

    /**
     * @param ArrayObject<string, int> $connectionExpiries
     * @param array<string, int>       $ttlByConnection
     */
    public function __construct(
        private readonly ArrayObject $connectionExpiries,
        private readonly array $ttlByConnection,
    ) {
    }

    public function setConnectionName(string $name): void
    {
        $this->connectionName = $name;
    }

    public function wrap(Driver $driver): IdleConnectionDriver
    {
        // TTL might not be set if idle_connection_ttl is 0 or not configured
        // In that case, use a default of 600 seconds
        $ttl = $this->ttlByConnection[$this->connectionName] ?? 600;

        return new IdleConnectionDriver(
            $driver,
            $this->connectionExpiries,
            $ttl,
            $this->connectionName,
        );
    }
}

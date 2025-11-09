# Symfony 6.4 Idle Connection Middleware Backport

> **Backport of Symfony 7.1 IdleConnection middleware for Symfony 6.4 applications running in long-running PHP processes (FrankenPHP, RoadRunner, Swoole)**

[![PHP Version](https://img.shields.io/badge/php-%3E%3D8.2-blue)](https://php.net)
[![Symfony Version](https://img.shields.io/badge/symfony-6.4-green)](https://symfony.com)
[![License](https://img.shields.io/badge/license-MIT-brightgreen)](LICENSE)

## The Problem

When running Symfony 6.4 applications with **FrankenPHP worker mode**, **RoadRunner**, or **Swoole**, you may encounter this error:

```
SQLSTATE[HY000]: General error: 2006 MySQL server has gone away
```

This happens because:
1. The PHP process stays alive between requests (worker mode)
2. Database connections become idle and exceed MySQL's `wait_timeout` (default: 8 hours)
3. The application tries to reuse a stale connection → error

## The Solution

This package backports the **IdleConnection middleware** from [Symfony 7.1](https://github.com/symfony/symfony/pull/53214) to Symfony 6.4, including the critical [subrequest fix from Symfony 7.3.2](https://github.com/symfony/symfony/pull/61120).

**How it works:**
1. Tracks when database connections are established
2. Automatically closes connections that have been idle longer than configured TTL
3. Doctrine automatically reconnects on the next query
4. Handles subrequests correctly to avoid closing active connections

## Installation

### Step 1: Copy the Files

Copy the middleware classes to your Symfony project:

```bash
# Create directory structure
mkdir -p src/Bridge/Doctrine/Middleware/IdleConnection

# Copy the files
cp src/Bridge/Doctrine/Middleware/IdleConnection/Driver.php YOUR_PROJECT/src/Bridge/Doctrine/Middleware/IdleConnection/
cp src/Bridge/Doctrine/Middleware/IdleConnection/Listener.php YOUR_PROJECT/src/Bridge/Doctrine/Middleware/IdleConnection/
cp src/Bridge/Doctrine/Middleware/IdleConnectionMiddleware.php YOUR_PROJECT/src/Bridge/Doctrine/Middleware/
```

### Step 2: Configure Doctrine

Add the `idle_connection_ttl` setting to `config/packages/doctrine.yaml`:

```yaml
doctrine:
    dbal:
        url: '%env(resolve:DATABASE_URL)%'

        # Idle connection TTL for long-running processes (in seconds)
        # Connections idle longer than this will be closed on the next request
        # Default: 600 (10 minutes)
        idle_connection_ttl: 600
```

**Recommended values:**
- Development: `600` (10 minutes)
- Production: `600-3600` (10-60 minutes)
- Must be **less than** MySQL's `wait_timeout` (default: 28800 seconds / 8 hours)

### Step 3: Register Services

Add these service definitions to `config/services.yaml`:

```yaml
services:
    # ... your existing services ...

    # Exclude Bridge classes from autoconfiguration
    App\:
        resource: '../src/'
        exclude:
            - '../src/Bridge/' # Add this line

    # Backported Symfony 7.1 IdleConnection middleware
    doctrine.dbal.connection_expiries:
        class: ArrayObject
        arguments:
            - []

    doctrine.dbal.idle_connection_listener:
        class: App\Bridge\Doctrine\Middleware\IdleConnection\Listener
        arguments:
            - '@doctrine.dbal.connection_expiries'
            - '@service_container'
        tags:
            - { name: kernel.event_subscriber }

    doctrine.dbal.idle_connection_middleware:
        class: App\Bridge\Doctrine\Middleware\IdleConnectionMiddleware
        abstract: true
        arguments:
            - '@doctrine.dbal.connection_expiries'
            - []
```

### Step 4: Verify Installation

```bash
# Clear cache
php bin/console cache:clear

# Verify listener is registered
php bin/console debug:event-dispatcher kernel.request | grep -i idle

# Expected output:
# #4  App\Bridge\Doctrine\Middleware\IdleConnection\Listener::onKernelRequest()  192

# Verify middleware is registered
php bin/console debug:container | grep idle

# Expected output:
# doctrine.dbal.idle_connection_listener
# doctrine.dbal.idle_connection_middleware
# doctrine.dbal.idle_connection_middleware.default
```

## Testing

Copy the test files to your project:

```bash
# Copy tests
mkdir -p tests/Bridge/Doctrine/Middleware/IdleConnection
cp tests/Bridge/Doctrine/Middleware/IdleConnection/* YOUR_PROJECT/tests/Bridge/Doctrine/Middleware/IdleConnection/
cp tests/IdleConnectionIntegrationTest.php YOUR_PROJECT/tests/Integration/
```

Run tests:

```bash
vendor/bin/phpunit tests/Bridge/Doctrine/Middleware/IdleConnection/
vendor/bin/phpunit tests/IdleConnectionIntegrationTest.php
```

Expected result: **All tests passing** ✅

## How It Works

### Connection Lifecycle

```
┌─────────────────────────────────────────────────────────────┐
│ 1. Application starts (FrankenPHP worker mode)              │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────┐
│ 2. First request → Doctrine connects to database            │
│    Driver middleware records: expiry = time() + TTL         │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────┐
│ 3. Connection used for queries → Works normally             │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────┐
│ 4. Time passes... (10 minutes with default TTL=600)         │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────┐
│ 5. Next request arrives                                      │
│    Listener checks: current_time >= expiry?                 │
│    YES → Close connection                                    │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────┐
│ 6. Application queries database                              │
│    Doctrine detects closed connection → Auto-reconnects     │
│    Driver records new expiry time                           │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
                        (Loop continues)
```

### Subrequest Protection

The listener includes a critical fix from [Symfony PR #61120](https://github.com/symfony/symfony/pull/61120):

```php
public function onKernelRequest(RequestEvent $event): void
{
    // Fix from Symfony 7.3.2: Prevent running on subrequests
    if (HttpKernelInterface::MAIN_REQUEST !== $event->getRequestType()) {
        return;
    }

    // ... close expired connections ...
}
```

**Why this matters:**
- Main request begins a database transaction
- Subrequest executes (e.g., for rendering a fragment)
- Without fix: Listener closes connection during subrequest
- Main request fails: "NoActiveTransaction" error ❌
- With fix: Listener only runs on main requests ✅

## Compatibility

| Component | Version | Status |
|-----------|---------|--------|
| PHP | ≥8.2 | ✅ Required |
| Symfony | 6.4.x | ✅ Tested |
| DoctrineBundle | 2.13+ | ✅ Required |
| FrankenPHP | Any | ✅ Tested |
| RoadRunner | Any | ✅ Compatible |
| Swoole | Any | ✅ Compatible |

**Database Support:**
- ✅ MySQL / MariaDB
- ✅ PostgreSQL
- ✅ Any database supported by Doctrine DBAL

## Symfony References

This backport is based on official Symfony code:

### Original Implementation (Symfony 7.1)
- **PR #53214**: [DoctrineBridge] Idle connection listener for long running runtime
  - https://github.com/symfony/symfony/pull/53214
  - Merged: April 2024
  - Introduces the IdleConnection middleware and listener

### Subrequest Fix (Symfony 7.3.2)
- **PR #61120**: [DoctrineBridge] Prevent idle connection listener from running on subrequest
  - https://github.com/symfony/symfony/pull/61120
  - Merged: July 2024
  - Critical fix to prevent closing connections during subrequests

### Related Issues
- **Issue #51661**: Doctrine left in non-operable state when used with Swoole/FrankenPHP
  - https://github.com/symfony/symfony/issues/51661

### Documentation
- **Symfony 7.1 CHANGELOG**:
  - https://github.com/symfony/doctrine-bridge/blob/7.1/CHANGELOG.md
  - "Add support for auto-closing idle connections"

## Troubleshooting

### Issue: "MySQL server has gone away" still occurs

**Solutions:**

1. **Verify TTL configuration:**
   ```bash
   php bin/console debug:config doctrine dbal
   ```
   Should show `idle_connection_ttl: 600`

2. **Check MySQL wait_timeout:**
   ```sql
   SHOW VARIABLES LIKE 'wait_timeout';
   ```
   Ensure `idle_connection_ttl` < `wait_timeout`

3. **Verify middleware is active:**
   ```bash
   php bin/console debug:container doctrine.dbal.idle_connection_middleware.default
   ```

### Issue: Connections close too frequently

**Solution:** Increase the TTL value in `doctrine.yaml`:
```yaml
idle_connection_ttl: 1800  # 30 minutes
```

### Issue: Cache clearing fails

**Solution:**
```bash
php bin/console cache:clear --no-warmup
php bin/console cache:warmup
```

## Contributing

This is a backport of official Symfony code. For issues with the underlying logic, please refer to the [Symfony repository](https://github.com/symfony/symfony).

For issues specific to this backport:
1. Open an issue
2. Include your Symfony version, PHP version, and runtime (FrankenPHP/RoadRunner/Swoole)
3. Include error messages and logs

## License

This backport contains code from the Symfony project, which is licensed under the MIT License.

```
Copyright (c) 2004-present Fabien Potencier

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in
all copies or substantial portions of the Software.
```

See [LICENSE](LICENSE) for full license text.

## Credits

- **Original Implementation**: Symfony Core Team
  - Driver and Listener classes from Symfony 7.1
  - Subrequest fix from Symfony 7.3.2
- **Backport**: Adapted for Symfony 6.4 compatibility
- **Testing**: Comprehensive test suite included

## Upgrade Path

When you upgrade to Symfony 7.1+:

1. **Remove the backported files**:
   ```bash
   rm -rf src/Bridge/Doctrine/Middleware/IdleConnection
   rm src/Bridge/Doctrine/Middleware/IdleConnectionMiddleware.php
   ```

2. **Remove service definitions** from `config/services.yaml`:
   - `doctrine.dbal.connection_expiries`
   - `doctrine.dbal.idle_connection_listener`
   - `doctrine.dbal.idle_connection_middleware`

3. **Keep the configuration** in `config/packages/doctrine.yaml`:
   ```yaml
   idle_connection_ttl: 600  # This is standard Symfony 7.1+ config
   ```

4. **Clear cache**:
   ```bash
   php bin/console cache:clear
   ```

Symfony 7.1+ will use the native implementation automatically! 🎉

## FAQ

**Q: Why not just upgrade to Symfony 7.1?**
A: Upgrading major Symfony versions requires significant testing and may not be feasible for production applications in the short term.

**Q: Is this production-ready?**
A: Yes! This is a direct backport of battle-tested Symfony 7.1 code with comprehensive tests.

**Q: Does this work with multiple database connections?**
A: Yes! The middleware supports multiple connections, each with its own TTL.

**Q: What's the performance impact?**
A: Minimal. The listener runs at priority 192 (before session handling) and only closes connections when they've expired.

**Q: Can I use a different namespace than `App\Bridge`?**
A: Yes, but you'll need to update all class namespaces and service definitions accordingly.

## See Also

- [FrankenPHP Documentation](https://frankenphp.dev/docs/)
- [FrankenPHP Worker Mode](https://frankenphp.dev/docs/worker/)
- [Symfony Runtime Component](https://symfony.com/doc/current/components/runtime.html)
- [Doctrine DBAL Middleware](https://www.doctrine-project.org/projects/doctrine-dbal/en/latest/reference/architecture.html#middlewares)

---

**Found this helpful?** ⭐ Star this repository and share it with others facing the same issue!

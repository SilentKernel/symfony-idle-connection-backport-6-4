# Quick Start Guide

Get up and running in **5 minutes**! ⚡

## TL;DR

This backport fixes "MySQL server has gone away" errors in Symfony 6.4 applications running with FrankenPHP worker mode (or RoadRunner/Swoole).

## Step 1: Copy Files (2 minutes)

```bash
# From this repository
cd /path/to/symfony-idle-connection-backport

# To your project
mkdir -p YOUR_PROJECT/src/Bridge/Doctrine/Middleware/IdleConnection

cp src/Bridge/Doctrine/Middleware/IdleConnection/Driver.php \
   YOUR_PROJECT/src/Bridge/Doctrine/Middleware/IdleConnection/

cp src/Bridge/Doctrine/Middleware/IdleConnection/Listener.php \
   YOUR_PROJECT/src/Bridge/Doctrine/Middleware/IdleConnection/

cp src/Bridge/Doctrine/Middleware/IdleConnectionMiddleware.php \
   YOUR_PROJECT/src/Bridge/Doctrine/Middleware/
```

## Step 2: Configure (2 minutes)

### Edit `config/packages/doctrine.yaml`:

Add one line:

```yaml
doctrine:
    dbal:
        url: '%env(resolve:DATABASE_URL)%'
        idle_connection_ttl: 600  # ← Add this line (10 minutes)
```

### Edit `config/services.yaml`:

Add to the `exclude` section:

```yaml
App\:
    resource: '../src/'
    exclude:
        # ... your existing excludes ...
        - '../src/Bridge/'  # ← Add this line
```

Add at the **end** of the file:

```yaml
    # Backported Symfony 7.1 IdleConnection middleware
    doctrine.dbal.connection_expiries:
        class: ArrayObject
        arguments: [[]]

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

## Step 3: Verify (1 minute)

```bash
# Clear cache
php bin/console cache:clear

# Verify it's working
php bin/console debug:event-dispatcher kernel.request | grep -i idle

# You should see:
# #4  App\Bridge\Doctrine\Middleware\IdleConnection\Listener::onKernelRequest()  192
```

## Done! ✅

Your application now automatically handles idle database connections in FrankenPHP worker mode.

**No more "MySQL server has gone away" errors!** 🎉

## What Just Happened?

- **Driver** tracks when connections are established
- **Listener** closes connections idle > 10 minutes (configurable)
- **Doctrine** automatically reconnects when needed
- **Your app** keeps running smoothly 24/7

## Need Help?

- 📖 Full docs: [README.md](README.md)
- 🔧 Detailed install: [INSTALL.md](INSTALL.md)
- 🐛 Issues: Open a GitHub issue
- 💬 Questions: Start a GitHub discussion

## Troubleshooting

**Cache won't clear?**
```bash
php bin/console cache:clear --no-warmup
rm -rf var/cache/*
php bin/console cache:warmup
```

**Service not found?**
- Check that you added `- '../src/Bridge/'` to excludes
- Make sure file paths are correct

**Still getting "MySQL server has gone away"?**
- Verify configuration: `php bin/console debug:config doctrine dbal`
- Check MySQL timeout: `SHOW VARIABLES LIKE 'wait_timeout';`
- Ensure `idle_connection_ttl` < `wait_timeout`

## What's Next?

1. **Test** in development
2. **Deploy** to production
3. **Monitor** - errors should disappear!
4. **Adjust TTL** if needed (default: 600 seconds)

---

**Welcome to stable FrankenPHP worker mode!** 🚀

Based on official Symfony 7.1 code:
- PR #53214: https://github.com/symfony/symfony/pull/53214
- PR #61120: https://github.com/symfony/symfony/pull/61120

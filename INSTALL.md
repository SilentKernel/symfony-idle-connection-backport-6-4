# Installation Guide

## Quick Start (5 minutes)

### 1. Copy Files

```bash
# Create directory structure
mkdir -p src/Bridge/Doctrine/Middleware/IdleConnection

# Copy middleware files
cp symfony-idle-connection-backport/src/Bridge/Doctrine/Middleware/IdleConnection/Driver.php \
   YOUR_PROJECT/src/Bridge/Doctrine/Middleware/IdleConnection/

cp symfony-idle-connection-backport/src/Bridge/Doctrine/Middleware/IdleConnection/Listener.php \
   YOUR_PROJECT/src/Bridge/Doctrine/Middleware/IdleConnection/

cp symfony-idle-connection-backport/src/Bridge/Doctrine/Middleware/IdleConnectionMiddleware.php \
   YOUR_PROJECT/src/Bridge/Doctrine/Middleware/
```

### 2. Configure Doctrine

Edit `config/packages/doctrine.yaml`:

```yaml
doctrine:
    dbal:
        url: '%env(resolve:DATABASE_URL)%'

        # Add this line:
        idle_connection_ttl: 600  # 10 minutes
```

### 3. Register Services

Edit `config/services.yaml` and add:

```yaml
services:
    # Your existing services configuration...

    # Add this to the exclude section:
    App\:
        resource: '../src/'
        exclude:
            # ... existing excludes ...
            - '../src/Bridge/'  # Add this line

    # Add these service definitions at the end:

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

### 4. Clear Cache

```bash
php bin/console cache:clear
```

### 5. Verify Installation

```bash
# Check that the listener is registered
php bin/console debug:event-dispatcher kernel.request | grep -i idle

# Expected output:
# #4  App\Bridge\Doctrine\Middleware\IdleConnection\Listener::onKernelRequest()  192

# Check that middleware is registered
php bin/console debug:container | grep idle

# Expected output:
# doctrine.dbal.idle_connection_listener
# doctrine.dbal.idle_connection_middleware
# doctrine.dbal.idle_connection_middleware.default
```

**✅ Installation complete!** Your application now automatically handles idle connections.

---

## Detailed Installation

### Prerequisites

Before installing, ensure you have:

- **PHP 8.2 or higher**
  ```bash
  php -v
  ```

- **Symfony 6.4.x**
  ```bash
  php bin/console --version
  ```

- **DoctrineBundle 2.13 or higher**
  ```bash
  composer show doctrine/doctrine-bundle
  ```

- **Long-running PHP runtime** (FrankenPHP, RoadRunner, or Swoole)

### Step-by-Step Installation

#### Step 1: Prepare Your Project

Create a backup of your configuration files:

```bash
cp config/packages/doctrine.yaml config/packages/doctrine.yaml.backup
cp config/services.yaml config/services.yaml.backup
```

#### Step 2: Copy Middleware Files

**Option A: Manual Copy**

```bash
# Create directory
mkdir -p src/Bridge/Doctrine/Middleware/IdleConnection

# Copy files one by one
cp symfony-idle-connection-backport/src/Bridge/Doctrine/Middleware/IdleConnection/Driver.php \
   src/Bridge/Doctrine/Middleware/IdleConnection/Driver.php

cp symfony-idle-connection-backport/src/Bridge/Doctrine/Middleware/IdleConnection/Listener.php \
   src/Bridge/Doctrine/Middleware/IdleConnection/Listener.php

cp symfony-idle-connection-backport/src/Bridge/Doctrine/Middleware/IdleConnectionMiddleware.php \
   src/Bridge/Doctrine/Middleware/IdleConnectionMiddleware.php
```

**Option B: Using Git**

If this backport is in a Git repository:

```bash
# Clone the repository
git clone https://github.com/YOUR-USERNAME/symfony-idle-connection-backport.git /tmp/idle-backport

# Copy files
mkdir -p src/Bridge/Doctrine/Middleware/IdleConnection
cp -r /tmp/idle-backport/src/Bridge/Doctrine/Middleware/IdleConnection/* \
   src/Bridge/Doctrine/Middleware/IdleConnection/
cp /tmp/idle-backport/src/Bridge/Doctrine/Middleware/IdleConnectionMiddleware.php \
   src/Bridge/Doctrine/Middleware/

# Clean up
rm -rf /tmp/idle-backport
```

#### Step 3: Configure Doctrine DBAL

Edit `config/packages/doctrine.yaml`:

**Before:**
```yaml
doctrine:
    dbal:
        url: '%env(resolve:DATABASE_URL)%'
```

**After:**
```yaml
doctrine:
    dbal:
        url: '%env(resolve:DATABASE_URL)%'

        # Idle connection TTL for FrankenPHP worker mode (in seconds)
        # Connections idle longer than this will be closed on the next request
        idle_connection_ttl: 600  # 10 minutes (recommended for most use cases)
```

**TTL Recommendations:**
- **Development**: `300` (5 minutes) - shorter for faster feedback
- **Production**: `600` (10 minutes) - balance between reconnections and stale connections
- **Low-traffic sites**: `1800` (30 minutes) - reduce reconnection overhead
- **High-traffic sites**: `300-600` (5-10 minutes) - more frequent cleanup

**Important:** The TTL must be **less than** your MySQL `wait_timeout`:
```sql
-- Check MySQL timeout
SHOW VARIABLES LIKE 'wait_timeout';
-- Default is usually 28800 (8 hours)
```

#### Step 4: Register Services

Edit `config/services.yaml`. Find the `App\:` section and update the `exclude` list:

**Before:**
```yaml
services:
    App\:
        resource: '../src/'
        exclude:
            - '../src/DependencyInjection/'
            - '../src/Entity/'
            - '../src/Kernel.php'
```

**After:**
```yaml
services:
    App\:
        resource: '../src/'
        exclude:
            - '../src/DependencyInjection/'
            - '../src/Entity/'
            - '../src/Kernel.php'
            - '../src/Bridge/'  # Add this line
```

Then add these service definitions at the **end** of `config/services.yaml`:

```yaml
    # Backported Symfony 7.1 IdleConnection middleware for FrankenPHP worker mode
    # This fixes "MySQL server has gone away" errors in long-running processes
    doctrine.dbal.connection_expiries:
        class: ArrayObject
        arguments:
            - []

    # Override DoctrineBundle's idle connection listener to use our backported version
    doctrine.dbal.idle_connection_listener:
        class: App\Bridge\Doctrine\Middleware\IdleConnection\Listener
        arguments:
            - '@doctrine.dbal.connection_expiries'
            - '@service_container'
        tags:
            - { name: kernel.event_subscriber }

    # Override DoctrineBundle's idle connection middleware to use our backported version
    doctrine.dbal.idle_connection_middleware:
        class: App\Bridge\Doctrine\Middleware\IdleConnectionMiddleware
        abstract: true
        arguments:
            - '@doctrine.dbal.connection_expiries'
            - [] # ttlByConnection - will be populated by DoctrineExtension
```

#### Step 5: Clear and Warm Up Cache

```bash
# Clear cache (both dev and prod)
php bin/console cache:clear
php bin/console cache:clear --env=prod

# Warm up cache
php bin/console cache:warmup
php bin/console cache:warmup --env=prod
```

#### Step 6: Verification

Run these commands to verify the installation:

1. **Check event subscription:**
   ```bash
   php bin/console debug:event-dispatcher kernel.request | grep -i idle
   ```

   Expected output:
   ```
   #4  App\Bridge\Doctrine\Middleware\IdleConnection\Listener::onKernelRequest()  192
   ```

2. **Check service registration:**
   ```bash
   php bin/console debug:container doctrine.dbal.idle_connection_listener --show-arguments
   ```

   Should show the service with correct arguments.

3. **Check middleware:**
   ```bash
   php bin/console debug:container | grep idle
   ```

   Expected output:
   ```
   doctrine.dbal.idle_connection_listener
   doctrine.dbal.idle_connection_middleware
   doctrine.dbal.idle_connection_middleware.default
   ```

4. **Verify Doctrine config:**
   ```bash
   php bin/console debug:config doctrine dbal
   ```

   Should show `idle_connection_ttl: 600` in the output.

---

## Optional: Install Tests

If you want to run the test suite:

```bash
# Copy tests
mkdir -p tests/Bridge/Doctrine/Middleware/IdleConnection
cp symfony-idle-connection-backport/tests/Bridge/Doctrine/Middleware/IdleConnection/* \
   tests/Bridge/Doctrine/Middleware/IdleConnection/

mkdir -p tests/Integration
cp symfony-idle-connection-backport/tests/IdleConnectionIntegrationTest.php \
   tests/Integration/
```

Run tests:

```bash
vendor/bin/phpunit tests/Bridge/Doctrine/Middleware/IdleConnection/
vendor/bin/phpunit tests/Integration/IdleConnectionIntegrationTest.php
```

All tests should pass ✅

---

## Advanced Configuration

### Multiple Database Connections

If you have multiple database connections:

```yaml
doctrine:
    dbal:
        default_connection: default
        connections:
            default:
                url: '%env(resolve:DATABASE_URL)%'
                idle_connection_ttl: 600

            secondary:
                url: '%env(resolve:SECONDARY_DATABASE_URL)%'
                idle_connection_ttl: 1200  # Different TTL for this connection
```

The middleware will handle each connection independently with its own TTL.

### Custom Namespace

If you want to use a different namespace than `App\Bridge`:

1. Change the namespace in all three PHP files
2. Update the `exclude` path in `services.yaml`
3. Update all service class names in `services.yaml`

---

## Troubleshooting Installation

### Error: "Cannot autowire service"

**Cause:** The `App\Bridge` directory wasn't excluded from autoconfiguration.

**Solution:** Ensure you added `- '../src/Bridge/'` to the exclude list in `services.yaml`.

### Error: "Class not found"

**Cause:** Files were not copied to the correct location.

**Solution:** Verify file paths:
```bash
ls -la src/Bridge/Doctrine/Middleware/IdleConnection/
# Should show: Driver.php, Listener.php

ls -la src/Bridge/Doctrine/Middleware/
# Should show: IdleConnectionMiddleware.php
```

### Error: "The service is unused"

**Cause:** DoctrineBundle version is too old.

**Solution:** Update DoctrineBundle:
```bash
composer require doctrine/doctrine-bundle:^2.13
```

### Cache Clear Fails

**Solution:**
```bash
php bin/console cache:clear --no-warmup
rm -rf var/cache/*
php bin/console cache:warmup
```

---

## Uninstallation

To remove the idle connection middleware:

1. **Remove files:**
   ```bash
   rm -rf src/Bridge/Doctrine/Middleware/IdleConnection
   rm src/Bridge/Doctrine/Middleware/IdleConnectionMiddleware.php
   ```

2. **Remove configuration** from `config/packages/doctrine.yaml`:
   ```yaml
   # Remove this line:
   idle_connection_ttl: 600
   ```

3. **Remove service definitions** from `config/services.yaml`:
   - Remove the three service definitions
   - Remove `- '../src/Bridge/'` from exclude list

4. **Clear cache:**
   ```bash
   php bin/console cache:clear
   ```

---

## Next Steps

After installation:

1. **Monitor your logs** for "MySQL server has gone away" errors (should be gone!)
2. **Test in development** before deploying to production
3. **Adjust TTL** based on your traffic patterns
4. **Set up monitoring** to track connection behavior

For more information, see the main [README.md](README.md).

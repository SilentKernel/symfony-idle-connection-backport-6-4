# Repository Summary

**Symfony 6.4 IdleConnection Middleware Backport**

## Overview

This repository contains a backport of the Symfony 7.1 IdleConnection middleware to Symfony 6.4, allowing applications running in long-running PHP processes (FrankenPHP, RoadRunner, Swoole) to automatically handle stale database connections.

## Problem Solved

In worker mode, PHP processes stay alive between requests, but database connections can become stale after MySQL's `wait_timeout` (default: 8 hours), causing "MySQL server has gone away" errors.

## Solution Provided

This backport includes:
- Automatic idle connection detection
- Configurable TTL (default: 10 minutes)
- Automatic reconnection via Doctrine
- Subrequest protection (critical fix from Symfony 7.3.2)

## Repository Structure

```
symfony-idle-connection-backport/
├── README.md                          # Main documentation
├── INSTALL.md                         # Detailed installation guide
├── CHANGELOG.md                       # Version history
├── LICENSE                            # MIT License
├── CONTRIBUTING.md                    # Contribution guidelines
├── .gitignore                         # Git ignore rules
│
├── src/
│   └── Bridge/
│       └── Doctrine/
│           └── Middleware/
│               ├── IdleConnection/
│               │   ├── Driver.php     # Tracks connection expiry
│               │   └── Listener.php   # Closes expired connections
│               └── IdleConnectionMiddleware.php  # Middleware wrapper
│
├── tests/
│   ├── Bridge/
│   │   └── Doctrine/
│   │       └── Middleware/
│   │           └── IdleConnection/
│   │               ├── DriverTest.php    # Unit tests for Driver
│   │               └── ListenerTest.php  # Unit tests for Listener
│   └── IdleConnectionIntegrationTest.php # Integration tests
│
└── config/
    ├── doctrine.yaml.example              # Example Doctrine config
    ├── services.yaml.example              # Example service definitions
    └── multiple-connections.yaml.example  # Multi-connection example
```

## Quick Facts

- **Based on**: Symfony 7.1 (PR #53214) + 7.3.2 (PR #61120)
- **Compatible with**: Symfony 6.4.x, PHP 8.2+
- **Tested with**: FrankenPHP, RoadRunner, Swoole
- **License**: MIT (same as Symfony)
- **Test Coverage**: 15 tests, 48+ assertions

## Symfony References

- **Original PR #53214**: https://github.com/symfony/symfony/pull/53214
- **Subrequest Fix PR #61120**: https://github.com/symfony/symfony/pull/61120
- **Related Issue #51661**: https://github.com/symfony/symfony/issues/51661

## Installation Summary

1. Copy 3 PHP files to `src/Bridge/Doctrine/Middleware/`
2. Add `idle_connection_ttl: 600` to `doctrine.yaml`
3. Register 3 services in `services.yaml`
4. Clear cache and verify

Detailed instructions in [INSTALL.md](INSTALL.md).

## Upgrade Path

When upgrading to Symfony 7.1+:
1. Remove the backported files
2. Remove service definitions
3. Keep the `idle_connection_ttl` configuration

Symfony 7.1+ includes this functionality natively.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md) for guidelines.

## Support

- **Issues**: For bugs specific to this backport
- **Discussions**: For questions and usage help
- **Upstream**: For core logic issues, report to Symfony repository

## Acknowledgments

- **Symfony Core Team**: Original implementation
- **Fabien Potencier**: Symfony project creator
- **Community**: Bug reports and testing

---

**Ready to share with the world!** 🚀

This backport helps Symfony 6.4 applications avoid "MySQL server has gone away" errors in production with FrankenPHP worker mode.

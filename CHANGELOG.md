# Changelog

All notable changes to this backport will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/).

## [1.0.0] - 2024-11-09

### Added
- Initial release of Symfony 6.4 IdleConnection middleware backport
- Backported `Driver` class from Symfony 7.1 (PR #53214)
- Backported `Listener` class from Symfony 7.1 (PR #53214)
- Backported `IdleConnectionMiddleware` wrapper class
- **Critical Fix**: Included subrequest fix from Symfony 7.3.2 (PR #61120)
- Comprehensive test suite:
  - 10 unit tests for Driver and Listener
  - 5 integration tests for Symfony container integration
  - All tests passing with 48+ assertions
- Complete documentation:
  - Installation guide
  - Configuration examples
  - Troubleshooting guide
  - Upgrade path to Symfony 7.1+
- MIT License (matching Symfony project)

### Features
- **Automatic idle connection detection** for long-running PHP processes
- **Configurable TTL** (default: 600 seconds / 10 minutes)
- **Multi-connection support** with per-connection TTL
- **Fail-safe design** - exceptions are caught to prevent breaking the application
- **Subrequest protection** - prevents closing connections during nested requests
- **Zero-configuration** - works automatically after installation
- **Production-ready** - based on battle-tested Symfony 7.1 code

### Compatibility
- PHP 8.2 or higher
- Symfony 6.4.x
- DoctrineBundle 2.13 or higher
- MySQL, MariaDB, PostgreSQL (any Doctrine DBAL supported database)
- FrankenPHP (tested)
- RoadRunner (compatible)
- Swoole (compatible)

### References
- Original Symfony PR #53214: https://github.com/symfony/symfony/pull/53214
- Subrequest fix PR #61120: https://github.com/symfony/symfony/pull/61120
- Related issue #51661: https://github.com/symfony/symfony/issues/51661

### Known Issues
None at this time.

### Upgrade Notes
When upgrading to Symfony 7.1+, this backport should be removed as Symfony includes native support. See README.md "Upgrade Path" section for detailed instructions.

---

## Future Versions

This is a backport of stable Symfony code. Future updates will only include:
- Bug fixes for the backport process
- Documentation improvements
- Additional tests

The core logic will remain unchanged as it matches Symfony 7.1/7.3.2.

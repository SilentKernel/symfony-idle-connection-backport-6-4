# Contributing

Thank you for your interest in contributing to this Symfony 6.4 IdleConnection backport!

## About This Project

This is a **backport** of official Symfony code from version 7.1 to version 6.4. The core logic is from the Symfony project and should not be modified without corresponding changes in upstream Symfony.

## What Can You Contribute?

### ✅ Welcome Contributions

- **Bug reports** specific to the backport (not the core Symfony logic)
- **Documentation improvements**
- **Installation guide clarifications**
- **Example configurations** for different setups
- **Test improvements** (additional test cases, better assertions)
- **Compatibility reports** (which runtimes/versions work)

### ⚠️ Upstream Issues

If you find issues with the **core middleware logic** (Driver, Listener behavior), please:

1. Verify the issue exists in Symfony 7.1+
2. Report it to the official Symfony repository: https://github.com/symfony/symfony/issues
3. If confirmed as a Symfony bug, we'll backport the fix when it's merged

## How to Contribute

### Reporting Bugs

When reporting a bug, please include:

1. **Your environment:**
   - PHP version
   - Symfony version (should be 6.4.x)
   - DoctrineBundle version
   - Runtime (FrankenPHP, RoadRunner, Swoole)
   - Database (MySQL version, etc.)

2. **Steps to reproduce**
3. **Expected behavior**
4. **Actual behavior**
5. **Error messages / logs**

### Submitting Pull Requests

1. **Fork the repository**

2. **Create a feature branch:**
   ```bash
   git checkout -b feature/your-feature-name
   ```

3. **Make your changes**
   - Follow PSR-12 coding standards
   - Add tests if applicable
   - Update documentation

4. **Test your changes:**
   ```bash
   vendor/bin/phpunit
   ```

5. **Commit with clear messages:**
   ```bash
   git commit -m "Add: Clear description of what you added/fixed"
   ```

6. **Push and create a PR:**
   ```bash
   git push origin feature/your-feature-name
   ```

## Code Style

This project follows Symfony coding standards:

- PSR-12 for PHP code
- Use type hints where possible
- Add PHPDoc blocks for clarity
- Keep backward compatibility with PHP 8.2+

## Testing

Before submitting a PR:

```bash
# Run all tests
vendor/bin/phpunit

# Ensure all tests pass
# Expected: OK (15 tests, 48 assertions)
```

## Documentation

When updating documentation:

- Use clear, concise language
- Include code examples where helpful
- Test all commands/examples
- Update the table of contents if adding new sections

## Questions?

If you're unsure about a contribution:

1. Open an issue to discuss it first
2. Ask questions in the issue before submitting a PR
3. We're happy to help guide you!

## Code of Conduct

Be respectful, helpful, and constructive. This is a community project to help others solve a real problem.

## License

By contributing, you agree that your contributions will be licensed under the MIT License, the same as this project.

## Credits

All contributors will be acknowledged in the README and release notes.

Thank you for helping make this backport better! 🎉

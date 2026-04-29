# InvoicePlane Tests

This directory contains PHPUnit tests for InvoicePlane.

## Running Tests

### Locally

```bash
# Install dependencies (including PHPUnit)
composer install

# Run all tests
vendor/bin/phpunit

# Run specific test suite
vendor/bin/phpunit --testsuite Security
vendor/bin/phpunit --testsuite Helpers

# Run specific test file
vendor/bin/phpunit tests/Security/TemplateValidationTest.php

# Run with code coverage (requires Xdebug)
vendor/bin/phpunit --coverage-html coverage
```

### GitHub Actions

Tests can be run via the PHPUnit workflow:
1. Go to Actions → PHPUnit
2. Click "Run workflow"
3. Select PHP version and MySQL/MariaDB version
4. Run

## Test Structure

```
tests/
├── bootstrap.php           # Test bootstrap with CodeIgniter mocks
├── Security/              # Security-focused tests
│   ├── TemplateValidationTest.php    # Template path traversal prevention
│   ├── XmlConfigValidationTest.php   # XML config ID validation
│   └── FileSecurityTest.php          # File security helper tests
└── Helpers/               # Helper function tests
```

## Test Suites

### Security Suite

Tests for security-critical validation functions that prevent path traversal, LFI, and other vulnerabilities.

**TemplateValidationTest** (21 tests)
- Tests `validate_template_name()` and `validate_pdf_template()`
- Validates rejection of path traversal sequences
- Ensures only whitelisted templates are accepted
- Tests null byte, absolute path, and drive letter rejection

**XmlConfigValidationTest** (14 tests)
- Tests `is_valid_xml_config_id()`
- Validates XML config ID format restrictions
- Ensures directory confinement
- Tests character validation and file existence checks

**FileSecurityTest** (19 tests)
- Tests `sanitize_for_logging()`, `sanitize_filename_for_header()`
- Tests `validate_safe_filename()`, `validate_file_in_directory()`
- Validates log injection prevention
- Tests directory traversal and symlink escape prevention

## Writing Tests

### Naming Convention

- Test methods: `it_<snake_case>` (e.g., `it_rejects_path_traversal_with_dot_dot_slash`)
- Use `#[Test]` attribute instead of `test` prefix
- Make test names grammatically readable

### Test Structure

Follow the Arrange / Act / Assert pattern:

```php
#[Test]
public function it_rejects_malicious_input()
{
    // Arrange
    $malicious_input = '../../../etc/passwd';
    
    // Act
    $result = validate_function($malicious_input);
    
    // Assert
    $this->assertFalse($result, 'Should reject path traversal');
}
```

### PHPUnit Attributes

InvoicePlane uses PHPUnit 10.5 attributes:

```php
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Depends;

class MyTest extends TestCase
{
    #[Test]
    public function it_does_something() { }
    
    #[Test]
    #[DataProvider('invalidInputProvider')]
    public function it_rejects_invalid_input($input) { }
    
    public static function invalidInputProvider(): array
    {
        return [
            ['../traversal'],
            ['/absolute/path'],
        ];
    }
}
```

## Test Coverage

Current test coverage focuses on security-critical validation functions:

- ✅ Template validation (`validate_template_name`, `validate_pdf_template`)
- ✅ XML config validation (`is_valid_xml_config_id`)
- ✅ File security helpers (`sanitize_for_logging`, `validate_safe_filename`, etc.)

## Adding New Tests

1. Create test file in appropriate suite directory
2. Extend `PHPUnit\Framework\TestCase`
3. Use namespace matching directory structure (e.g., `Tests\Security`)
4. Follow naming conventions
5. Add `#[Test]` attribute to test methods
6. Update this README if adding new test suites

## Continuous Integration

The PHPUnit workflow runs tests with:
- PHP 8.2 (default) and 8.3
- MySQL 8.0 (default) and MariaDB 10.11
- Database: `invoiceplane_test`

Tests are run on workflow dispatch (manual trigger).

## Troubleshooting

### Missing Helper Functions

If you get "undefined function" errors, ensure the helper is loaded in `tests/bootstrap.php`.

### CodeIgniter Dependencies

The test bootstrap provides mocks for CodeIgniter functions like `get_instance()`, `log_message()`, etc. If you need additional CI functions, add them to `tests/bootstrap.php`.

### Database Tests

Currently, tests focus on unit testing validation functions without database dependencies. For integration tests that need a database, you'll need to:
1. Set up a test database connection
2. Use database fixtures or factories
3. Clean up test data after each test

## Resources

- [PHPUnit Documentation](https://phpunit.de/documentation.html)
- [PHPUnit Attributes](https://docs.phpunit.de/en/10.5/attributes.html)
- [InvoicePlane Contributing Guide](../CONTRIBUTING.md)

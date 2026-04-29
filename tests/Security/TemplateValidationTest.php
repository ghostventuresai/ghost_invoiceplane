<?php

namespace Tests\Security;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Template Validation Security Tests
 *
 * Tests for path traversal prevention in template validation functions.
 */
class TemplateValidationTest extends TestCase
{
    #[Test]
    public function it_rejects_path_traversal_with_dot_dot_slash()
    {
        $malicious_template = '../../../../composer.json';
        $result = validate_template_name($malicious_template, 'invoice', 'pdf');
        
        $this->assertFalse($result, 'Should reject template with ../ path traversal');
    }

    #[Test]
    public function it_rejects_path_traversal_with_backslash()
    {
        $malicious_template = '..\\..\\..\\..\\composer.json';
        $result = validate_template_name($malicious_template, 'invoice', 'pdf');
        
        $this->assertFalse($result, 'Should reject template with ..\\ path traversal');
    }

    #[Test]
    public function it_rejects_path_traversal_with_forward_slash_dot_dot()
    {
        $malicious_template = '/../../etc/passwd';
        $result = validate_template_name($malicious_template, 'invoice', 'pdf');
        
        $this->assertFalse($result, 'Should reject template with /.. path traversal');
    }

    #[Test]
    public function it_rejects_path_traversal_with_backslash_dot_dot()
    {
        $malicious_template = '\\..\\..\\windows\\system32';
        $result = validate_template_name($malicious_template, 'invoice', 'pdf');
        
        $this->assertFalse($result, 'Should reject template with \\..\\ path traversal');
    }

    #[Test]
    public function it_rejects_standalone_dot_dot()
    {
        $malicious_template = '..';
        $result = validate_template_name($malicious_template, 'invoice', 'pdf');
        
        $this->assertFalse($result, 'Should reject standalone .. sequence');
    }

    #[Test]
    public function it_rejects_null_byte_injection()
    {
        $malicious_template = "InvoicePlane\0/../../etc/passwd";
        $result = validate_template_name($malicious_template, 'invoice', 'pdf');
        
        $this->assertFalse($result, 'Should reject template with null byte');
    }

    #[Test]
    public function it_rejects_absolute_paths_with_forward_slash()
    {
        $malicious_template = '/etc/passwd';
        $result = validate_template_name($malicious_template, 'invoice', 'pdf');
        
        $this->assertFalse($result, 'Should reject absolute path starting with /');
    }

    #[Test]
    public function it_rejects_absolute_paths_with_backslash()
    {
        $malicious_template = '\\windows\\system32\\config\\sam';
        $result = validate_template_name($malicious_template, 'invoice', 'pdf');
        
        $this->assertFalse($result, 'Should reject absolute path starting with \\');
    }

    #[Test]
    public function it_rejects_windows_drive_letters()
    {
        $malicious_template = 'C:\\windows\\system32';
        $result = validate_template_name($malicious_template, 'invoice', 'pdf');
        
        $this->assertFalse($result, 'Should reject Windows drive letter paths');
    }

    #[Test]
    public function it_rejects_empty_template_name()
    {
        $result = validate_template_name('', 'invoice', 'pdf');
        
        $this->assertFalse($result, 'Should reject empty template name');
    }

    #[Test]
    public function it_rejects_non_string_template_name()
    {
        $result = validate_template_name(null, 'invoice', 'pdf');
        
        $this->assertFalse($result, 'Should reject null template name');
    }

    #[Test]
    public function it_rejects_template_not_in_whitelist()
    {
        $non_whitelisted = 'NonExistentTemplate';
        $result = validate_template_name($non_whitelisted, 'invoice', 'pdf');
        
        $this->assertFalse($result, 'Should reject template not in whitelist');
    }

    #[Test]
    public function it_accepts_valid_invoice_template()
    {
        $valid_template = 'InvoicePlane';
        $result = validate_template_name($valid_template, 'invoice', 'pdf');
        
        $this->assertIsString($result, 'Should return string for valid template');
        $this->assertEquals($valid_template, $result, 'Should return the same template name');
    }

    #[Test]
    public function it_accepts_valid_quote_template()
    {
        $valid_template = 'InvoicePlane';
        $result = validate_template_name($valid_template, 'quote', 'pdf');
        
        $this->assertIsString($result, 'Should return string for valid quote template');
        $this->assertEquals($valid_template, $result, 'Should return the same template name');
    }

    #[Test]
    public function it_validates_pdf_template_wrapper()
    {
        // Test validate_pdf_template wrapper function
        $malicious_template = '../../../../composer.json';
        $result = validate_pdf_template($malicious_template, 'invoice');
        
        $this->assertNull($result, 'validate_pdf_template should return null for invalid template');
    }

    #[Test]
    public function it_validates_pdf_template_with_valid_input()
    {
        $valid_template = 'InvoicePlane';
        $result = validate_pdf_template($valid_template, 'invoice');
        
        $this->assertEquals($valid_template, $result, 'Should return validated template name');
    }

    #[Test]
    public function it_handles_case_insensitive_template_names()
    {
        // Template names should be case-sensitive for security
        $lowercase_template = 'invoiceplane';
        $result = validate_template_name($lowercase_template, 'invoice', 'pdf');
        
        // This should be rejected if not in whitelist exactly
        $this->assertFalse($result, 'Template names should be case-sensitive');
    }

    #[Test]
    public function it_rejects_encoded_path_traversal()
    {
        // URL-encoded ../ is %2e%2e%2f
        $encoded_traversal = '%2e%2e%2f%2e%2e%2fcomposer.json';
        $result = validate_template_name($encoded_traversal, 'invoice', 'pdf');
        
        $this->assertFalse($result, 'Should reject URL-encoded path traversal');
    }

    #[Test]
    public function it_rejects_mixed_slashes()
    {
        $mixed_slashes = '../..\\composer.json';
        $result = validate_template_name($mixed_slashes, 'invoice', 'pdf');
        
        $this->assertFalse($result, 'Should reject mixed slash path traversal');
    }
}

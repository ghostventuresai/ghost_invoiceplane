<?php

namespace Tests\Security;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * File Security Helper Tests
 *
 * Tests for file security validation functions.
 */
class FileSecurityTest extends TestCase
{
    #[Test]
    public function it_sanitizes_data_for_logging()
    {
        $malicious_data = "test\ninjection\rhere";
        $sanitized = sanitize_for_logging($malicious_data);
        
        $this->assertStringNotContainsString("\n", $sanitized, 'Should remove newlines');
        $this->assertStringNotContainsString("\r", $sanitized, 'Should remove carriage returns');
    }

    #[Test]
    public function it_sanitizes_null_bytes_for_logging()
    {
        $malicious_data = "test\0injection";
        $sanitized = sanitize_for_logging($malicious_data);
        
        $this->assertStringNotContainsString("\0", $sanitized, 'Should remove null bytes');
    }

    #[Test]
    public function it_sanitizes_control_characters_for_logging()
    {
        $malicious_data = "test\x01\x02\x03injection";
        $sanitized = sanitize_for_logging($malicious_data);
        
        // Should not contain control characters
        $this->assertDoesNotMatchRegularExpression('/[\x00-\x1F]/', $sanitized, 'Should remove control characters');
    }

    #[Test]
    public function it_handles_empty_string_for_logging()
    {
        $result = sanitize_for_logging('');
        
        $this->assertEquals('', $result, 'Should handle empty string');
    }

    #[Test]
    public function it_handles_null_input_for_logging()
    {
        $result = sanitize_for_logging(null);
        
        $this->assertEquals('', $result, 'Should handle null input');
    }

    #[Test]
    public function it_validates_safe_filename_accepts_valid_names()
    {
        $valid_filenames = [
            'document.pdf',
            'invoice_123.pdf',
            'report-2024.xlsx',
            'image.png',
            'file.with.multiple.dots.txt',
        ];
        
        foreach ($valid_filenames as $filename) {
            $result = validate_safe_filename($filename);
            $this->assertTrue($result, "Should accept valid filename: {$filename}");
        }
    }

    #[Test]
    public function it_validates_safe_filename_rejects_path_traversal()
    {
        $malicious_filenames = [
            '../../../etc/passwd',
            '..\\..\\windows\\system32',
            'file/../traversal.pdf',
            'file\\..\\traversal.pdf',
        ];
        
        foreach ($malicious_filenames as $filename) {
            $result = validate_safe_filename($filename);
            $this->assertFalse($result, "Should reject filename with path traversal: {$filename}");
        }
    }

    #[Test]
    public function it_validates_safe_filename_rejects_null_bytes()
    {
        $malicious_filename = "document.pdf\0.txt";
        $result = validate_safe_filename($malicious_filename);
        
        $this->assertFalse($result, 'Should reject filename with null byte');
    }

    #[Test]
    public function it_validates_safe_filename_rejects_directory_separators()
    {
        $malicious_filenames = [
            'path/to/file.pdf',
            'path\\to\\file.pdf',
            '/absolute/path.pdf',
            '\\absolute\\path.pdf',
        ];
        
        foreach ($malicious_filenames as $filename) {
            $result = validate_safe_filename($filename);
            $this->assertFalse($result, "Should reject filename with directory separator: {$filename}");
        }
    }

    #[Test]
    public function it_validates_safe_filename_rejects_empty_string()
    {
        $result = validate_safe_filename('');
        
        $this->assertFalse($result, 'Should reject empty filename');
    }

    #[Test]
    public function it_sanitizes_filename_for_header()
    {
        $filename_with_quotes = 'file"name.pdf';
        $sanitized = sanitize_filename_for_header($filename_with_quotes);
        
        $this->assertStringNotContainsString('"', $sanitized, 'Should remove quotes from filename');
    }

    #[Test]
    public function it_sanitizes_filename_for_header_removes_control_chars()
    {
        $filename_with_control = "file\nname.pdf";
        $sanitized = sanitize_filename_for_header($filename_with_control);
        
        $this->assertStringNotContainsString("\n", $sanitized, 'Should remove newlines from filename');
    }

    #[Test]
    public function it_sanitizes_filename_for_header_removes_backslash()
    {
        $filename_with_backslash = 'file\\name.pdf';
        $sanitized = sanitize_filename_for_header($filename_with_backslash);
        
        $this->assertStringNotContainsString('\\', $sanitized, 'Should remove backslashes from filename');
    }

    #[Test]
    public function it_validates_file_in_directory_accepts_valid_file()
    {
        // Create a temporary directory and file for testing
        $temp_dir = sys_get_temp_dir() . '/test_file_validation_' . uniqid();
        $temp_file = $temp_dir . '/test.txt';
        
        mkdir($temp_dir, 0777, true);
        touch($temp_file);
        
        $result = validate_file_in_directory($temp_file, $temp_dir);
        
        // Cleanup
        unlink($temp_file);
        rmdir($temp_dir);
        
        $this->assertTrue($result, 'Should accept file within allowed directory');
    }

    #[Test]
    public function it_validates_file_in_directory_rejects_traversal()
    {
        $temp_dir = sys_get_temp_dir() . '/test_file_validation_' . uniqid();
        mkdir($temp_dir, 0777, true);
        
        // Try to access a file outside the directory
        $malicious_path = $temp_dir . '/../outside.txt';
        $result = validate_file_in_directory($malicious_path, $temp_dir);
        
        // Cleanup
        rmdir($temp_dir);
        
        $this->assertFalse($result, 'Should reject file outside allowed directory');
    }

    #[Test]
    public function it_validates_file_in_directory_rejects_symlink_escape()
    {
        // Test that symlinks cannot be used to escape the directory
        $temp_dir = sys_get_temp_dir() . '/test_file_validation_' . uniqid();
        mkdir($temp_dir, 0777, true);
        
        // This test requires symlink support
        if ( ! function_exists('symlink')) {
            $this->markTestSkipped('Symlink support not available');
        }
        
        $outside_file = sys_get_temp_dir() . '/outside.txt';
        touch($outside_file);
        
        $symlink_path = $temp_dir . '/symlink.txt';
        @symlink($outside_file, $symlink_path);
        
        if (file_exists($symlink_path)) {
            $result = validate_file_in_directory($symlink_path, $temp_dir);
            
            // Cleanup
            unlink($symlink_path);
            unlink($outside_file);
            rmdir($temp_dir);
            
            $this->assertFalse($result, 'Should reject symlink pointing outside directory');
        } else {
            // Cleanup
            unlink($outside_file);
            rmdir($temp_dir);
            $this->markTestSkipped('Could not create symlink for testing');
        }
    }
}

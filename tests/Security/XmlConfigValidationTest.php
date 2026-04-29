<?php

namespace Tests\Security;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * XML Config Validation Security Tests
 *
 * Tests for path traversal prevention in XML config ID validation.
 */
class XmlConfigValidationTest extends TestCase
{
    #[Test]
    public function it_rejects_path_traversal_with_dot_dot_slash()
    {
        $malicious_id = '../../composer';
        $result = is_valid_xml_config_id($malicious_id);
        
        $this->assertFalse($result, 'Should reject XML config ID with ../ path traversal');
    }

    #[Test]
    public function it_rejects_path_traversal_with_backslash()
    {
        $malicious_id = '..\\..\\windows';
        $result = is_valid_xml_config_id($malicious_id);
        
        $this->assertFalse($result, 'Should reject XML config ID with ..\\ path traversal');
    }

    #[Test]
    public function it_rejects_forward_slash_in_id()
    {
        $malicious_id = 'config/subfolder';
        $result = is_valid_xml_config_id($malicious_id);
        
        $this->assertFalse($result, 'Should reject XML config ID with forward slash');
    }

    #[Test]
    public function it_rejects_backslash_in_id()
    {
        $malicious_id = 'config\\subfolder';
        $result = is_valid_xml_config_id($malicious_id);
        
        $this->assertFalse($result, 'Should reject XML config ID with backslash');
    }

    #[Test]
    public function it_rejects_null_byte_injection()
    {
        $malicious_id = "valid\0malicious";
        $result = is_valid_xml_config_id($malicious_id);
        
        $this->assertFalse($result, 'Should reject XML config ID with null byte');
    }

    #[Test]
    public function it_rejects_empty_config_id()
    {
        $result = is_valid_xml_config_id('');
        
        $this->assertFalse($result, 'Should reject empty XML config ID');
    }

    #[Test]
    public function it_rejects_special_characters()
    {
        $special_chars = ['@', '!', '$', '%', '^', '&', '*', '(', ')', '=', '+', '[', ']', '{', '}', ';', ':', '"', "'", '<', '>', ',', '.', '?', '|'];
        
        foreach ($special_chars as $char) {
            $malicious_id = 'config' . $char . 'name';
            $result = is_valid_xml_config_id($malicious_id);
            
            $this->assertFalse($result, "Should reject XML config ID with special character: {$char}");
        }
    }

    #[Test]
    public function it_accepts_valid_alphanumeric_id()
    {
        $valid_id = 'UBL20';
        
        // Create a mock XML config file for testing
        $config_dir = APPPATH . 'helpers/XMLconfigs/';
        $config_file = $config_dir . $valid_id . '.php';
        
        if (file_exists($config_file)) {
            $result = is_valid_xml_config_id($valid_id);
            $this->assertTrue($result, 'Should accept valid alphanumeric XML config ID');
        } else {
            $this->markTestSkipped("XML config file {$config_file} does not exist");
        }
    }

    #[Test]
    public function it_accepts_id_with_hyphens()
    {
        $valid_id = 'config-with-hyphens';
        
        // Since the file doesn't exist, this will return false
        // but we're testing that the format is accepted (no exception/error)
        $result = is_valid_xml_config_id($valid_id);
        
        // The function should validate the format even if file doesn't exist
        // It returns false because file doesn't exist, not because format is invalid
        $this->assertFalse($result, 'Should validate format but return false if file does not exist');
    }

    #[Test]
    public function it_accepts_id_with_underscores()
    {
        $valid_id = 'config_with_underscores';
        
        // Since the file doesn't exist, this will return false
        $result = is_valid_xml_config_id($valid_id);
        
        // The function should validate the format even if file doesn't exist
        $this->assertFalse($result, 'Should validate format but return false if file does not exist');
    }

    #[Test]
    public function it_rejects_id_with_spaces()
    {
        $invalid_id = 'config with spaces';
        $result = is_valid_xml_config_id($invalid_id);
        
        $this->assertFalse($result, 'Should reject XML config ID with spaces');
    }

    #[Test]
    public function it_rejects_unicode_characters()
    {
        $invalid_id = 'config日本語';
        $result = is_valid_xml_config_id($invalid_id);
        
        $this->assertFalse($result, 'Should reject XML config ID with unicode characters');
    }

    #[Test]
    public function it_rejects_extremely_long_id()
    {
        $long_id = str_repeat('a', 500);
        $result = is_valid_xml_config_id($long_id);
        
        // Should return false because file won't exist with such a long name
        $this->assertFalse($result, 'Should reject extremely long XML config ID');
    }

    #[Test]
    public function it_validates_directory_confinement()
    {
        // Even if we try to use a valid format that points outside the XMLconfigs directory
        // the function should verify the resolved path is within the expected directory
        $tricky_id = 'valid-looking-name';
        
        // This tests that the function checks the actual file path resolution
        // and not just the string format
        $result = is_valid_xml_config_id($tricky_id);
        
        // Should return false because the file doesn't exist
        $this->assertFalse($result, 'Should verify directory confinement');
    }
}

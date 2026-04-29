# Security Fix: SUMEX Invoice Path Traversal Vulnerability

## Vulnerability Summary

**Type:** Path Traversal / Local File Inclusion (LFI) - Read Capability  
**Severity:** Medium to High  
**Affected Components:** 
- SUMEX Invoice PDF Generation
- Guest controller SUMEX PDF generation methods
- XML config file inclusion in invoice generation
**Status:** Fixed

## Vulnerability Description

Multiple path traversal vulnerabilities existed in the invoice/quote mailer paths that could allow authenticated admin or guest users to include arbitrary local files when generating PDFs or XML documents.

### Root Causes

1. **Sumex::pdf()** did not perform validation when a template parameter was passed to it
2. **Guest controller SUMEX methods** did not validate template parameters before passing them to PDF generation functions
3. **XML config inclusion** in the Invoices controller did not validate the XML config ID before including files

### Attack Vectors

An authenticated user could:
1. Send a SUMEX invoice via the normal Send Invoice workflow with a crafted `pdf_template` parameter
2. Access guest SUMEX PDF generation endpoints with malicious template parameters
3. Trigger XML config inclusion with path traversal sequences to include arbitrary PHP files

## The Fixes

### 1. Sumex::pdf() - Defense-in-Depth Validation

**File:** `application/libraries/Sumex.php`  
**Method:** `Sumex::pdf()`  
**Lines:** 265-279

Added defense-in-depth validation that:
- Always validates incoming `$invoice_template` parameter using `validate_template_name()`
- Rejects templates containing path traversal sequences (`../`, `..\`, etc.)
- Falls back to safe default template from settings if validation fails
- Logs security events for invalid template attempts

### 2. Guest Controllers - Template Validation

**Files:** 
- `application/modules/guest/controllers/Invoices.php`
- `application/modules/guest/controllers/View.php`

**Fixed Methods:**
- `Invoices::generate_sumex_pdf()` - Added template validation before calling `generate_invoice_sumex()`
- `View::generate_sumex_pdf()` - Added template validation and fixed to properly pass validated template parameter

Both methods now:
- Load the template helper
- Validate the template parameter using `validate_pdf_template()`
- Pass the validated template to the PDF generation function
- Properly pass all required parameters including `$stream` and `$invoice_template`

### 3. XML Config Validation

**File:** `application/modules/invoices/controllers/Invoices.php`  
**Method:** `generate_xml()`  
**Lines:** 287-301

Added validation using `is_valid_xml_config_id()` that:
- Prevents path traversal attacks with `../`, `/`, `\`, null bytes
- Only allows alphanumeric characters, hyphens, and underscores
- Verifies the resolved path is within the expected directory
- Logs security events when invalid XML config IDs are detected

## All Fixed Locations

1. ✅ **application/libraries/Sumex.php** - Line 265-279
   - Added template validation in `pdf()` method

2. ✅ **application/modules/guest/controllers/Invoices.php** - Line 144-161
   - Added template validation in `generate_sumex_pdf()` method

3. ✅ **application/modules/guest/controllers/View.php** - Line 137-160
   - Added template validation in `generate_sumex_pdf()` method
   - Fixed to properly pass validated template parameter

4. ✅ **application/modules/invoices/controllers/Invoices.php** - Line 287-301
   - Added XML config ID validation in `generate_xml()` method

## Already Secure Locations (Verified)

The following locations were reviewed and confirmed to already have proper validation:

1. ✅ **application/modules/invoices/controllers/Invoices.php** - `generate_pdf()` - Has template validation
2. ✅ **application/modules/quotes/controllers/Quotes.php** - `generate_pdf()` - Has template validation
3. ✅ **application/modules/guest/controllers/Invoices.php** - `generate_pdf()` - Has template validation
4. ✅ **application/modules/guest/controllers/View.php** - `generate_invoice_pdf()` - Has template validation
5. ✅ **application/modules/guest/controllers/View.php** - `generate_quote_pdf()` - Has template validation
6. ✅ **application/modules/guest/controllers/Quotes.php** - `generate_pdf()` - Has template validation
7. ✅ **application/helpers/pdf_helper.php** - `generate_invoice_pdf()` - Has template validation
8. ✅ **application/helpers/pdf_helper.php** - `generate_quote_pdf()` - Has template validation
9. ✅ **application/helpers/pdf_helper.php** - `generate_invoice_sumex()` - Has template validation
10. ✅ **application/modules/upload/controllers/Upload.php** - Uses `validate_file_in_directory()`
11. ✅ **application/modules/guest/controllers/Get.php** - Uses `validate_file_access()`
12. ✅ **application/helpers/e-invoice_helper.php** - Uses `is_valid_xml_config_id()`

## Security Benefits

### Defense-in-Depth

These fixes implement the principle of defense-in-depth by:
- Adding validation at multiple layers (controllers, libraries, helpers)
- Not relying solely on upstream validation
- Ensuring all code paths are protected
- Providing safe fallbacks when validation fails

### Consistency

The fixes bring all PDF generation methods in line with the same validation approach:
- All invoice PDF methods validate templates
- All quote PDF methods validate templates
- All SUMEX PDF methods validate templates
- All XML config inclusions validate config IDs

### Validation Layers

Each fix implements multiple validation layers:
1. **Empty or non-string values** - Rejects invalid input types
2. **Path traversal sequences** - Blocks `../`, `..\`, `/..`, `\..`, standalone `..`
3. **Null bytes** - Prevents null byte injection attacks
4. **Absolute paths** - Rejects paths starting with `/` or `\`
5. **Windows drive letters** - Blocks `C:`, `D:`, etc.
6. **Static whitelist** - Only allows items in hardcoded whitelists
7. **Character validation** - Ensures only safe characters in names

## Testing Recommendations

### Manual Testing

For each fixed endpoint, test:

1. **Path Traversal Attempt**
   - Provide `template=../../../../composer.json`
   - Verify the request is rejected and logged
   - Verify default template is used instead

2. **Null Byte Injection**
   - Provide `template=InvoicePlane%00/../../etc/passwd`
   - Verify the request is rejected

3. **Valid Template**
   - Provide a valid template name
   - Verify it works correctly

### Automated Tests (When PHPUnit is Available)

```php
#[Test]
public function it_rejects_path_traversal_in_guest_sumex_invoice()
{
    // Test guest/Invoices::generate_sumex_pdf()
    // Verify path traversal is blocked
}

#[Test]
public function it_rejects_path_traversal_in_guest_view_sumex()
{
    // Test guest/View::generate_sumex_pdf()
    // Verify path traversal is blocked
}

#[Test]
public function it_rejects_path_traversal_in_xml_config()
{
    // Test invoices/Invoices::generate_xml()
    // Verify XML config ID validation works
}

#[Test]
public function it_validates_xml_config_id_format()
{
    // Test is_valid_xml_config_id()
    // Verify it blocks ../,  /, \, null bytes
}
```

## Verification

### Security Checklist

- [x] Template validation added to `Sumex::pdf()`
- [x] Template validation added to guest SUMEX PDF methods
- [x] XML config ID validation added to `generate_xml()`
- [x] Path traversal patterns are blocked in all locations
- [x] Null byte injection is prevented
- [x] Absolute paths are rejected
- [x] Safe fallback to default templates
- [x] Security events are logged
- [x] Consistent with other PDF generation methods
- [x] No syntax errors in modified code
- [x] All file operations reviewed for security

### Code Review

- [x] Follows existing validation patterns
- [x] Uses existing validation functions (`validate_template_name()`, `validate_pdf_template()`, `is_valid_xml_config_id()`)
- [x] Uses existing `sanitize_for_logging()` for log safety
- [x] Uses existing `select_pdf_invoice_template()` for fallback
- [x] Maintains backward compatibility
- [x] Follows PSR-12 coding standards

## Related Security Fixes

This comprehensive fix addresses path traversal vulnerabilities across:
- Template validation in SUMEX invoice PDF generation
- Template validation in guest controller methods
- XML config file inclusion validation
- File security helper functions

All fixes work together to provide defense-in-depth protection against local file inclusion attacks.

## References

- Original vulnerability report in problem statement
- `validate_template_name()` in `application/helpers/template_helper.php`
- `validate_pdf_template()` in `application/helpers/template_helper.php`
- `validate_safe_filename()` in `application/helpers/file_security_helper.php`
- `is_valid_xml_config_id()` in `application/helpers/e-invoice_helper.php`
- `generate_invoice_pdf()` in `application/helpers/pdf_helper.php` (reference implementation)


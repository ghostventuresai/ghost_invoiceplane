# Security Fix: SUMEX Invoice Path Traversal Vulnerability

## Vulnerability Summary

**Type:** Path Traversal / Local File Inclusion (LFI) - Read Capability  
**Severity:** Medium to High  
**Affected Component:** SUMEX Invoice PDF Generation  
**Status:** Fixed

## Vulnerability Description

A path traversal vulnerability existed in the SUMEX invoice mailer path that could allow an authenticated admin user to include arbitrary local files when generating SUMEX invoice PDFs.

### Root Cause

While the regular invoice PDF generation path properly validated template names through `validate_template_name()`, the `Sumex::pdf()` method did not perform validation when a template parameter was passed to it. This created a defense-in-depth gap where:

1. If `Sumex::pdf()` was called directly from any code path without prior validation
2. If there was a bug in upstream validation logic
3. The application would pass unsanitized template names to `render_template_view()`

### Attack Vector

An authenticated admin could:
1. Send a SUMEX invoice via the normal Send Invoice workflow
2. Provide a crafted `pdf_template` parameter such as `../../../../composer.json`
3. When `SUMEX_URL` is unset (using internal rendering), the malicious template path would be passed to `render_template_view()`
4. This would cause the PDF generator to include content from outside the intended template directory

## The Fix

### Changes Made

**File:** `application/libraries/Sumex.php`  
**Method:** `Sumex::pdf()`  
**Lines:** 265-279

Added defense-in-depth validation that:
- Always validates incoming `$invoice_template` parameter using `validate_template_name()`
- Rejects templates containing path traversal sequences (`../`, `..\`, etc.)
- Falls back to safe default template from settings if validation fails
- Logs security events for invalid template attempts

### Code Changes

```php
// Security: Always validate the invoice template to prevent path traversal attacks
$CI->load->helper('template');
if ( ! $invoice_template) {
    $invoice_template = select_pdf_invoice_template($this->invoice);
} else {
    // Defense-in-depth: Validate incoming template parameter even if caller validated it
    // This prevents LFI/path traversal if Sumex::pdf() is called from other code paths
    $validated = validate_template_name($invoice_template, 'invoice', 'pdf');
    if ($validated === false) {
        log_message('error', 'Invalid PDF invoice template parameter in Sumex::pdf(): ' . sanitize_for_logging($invoice_template) . ', using default');
        $invoice_template = select_pdf_invoice_template($this->invoice);
    } else {
        $invoice_template = $validated;
    }
}
```

### Validation Layers

The fix adds validation that checks for:
1. **Empty or non-string values** - Rejects invalid input types
2. **Path traversal sequences** - Blocks `../`, `..\`, `/..`, `\..`, standalone `..`
3. **Null bytes** - Prevents null byte injection attacks
4. **Absolute paths** - Rejects paths starting with `/` or `\`
5. **Windows drive letters** - Blocks `C:`, `D:`, etc.
6. **Static whitelist** - Only allows templates in the hardcoded whitelist
7. **Character validation** - Ensures only safe characters in template names

## Security Benefits

### Defense-in-Depth

This fix implements the principle of defense-in-depth by:
- Adding validation at the point of use (`Sumex::pdf()`)
- Not relying solely on upstream validation in `generate_invoice_sumex()`
- Ensuring all code paths that call `Sumex::pdf()` are protected
- Providing a safe fallback when validation fails

### Consistency

The fix brings `Sumex::pdf()` in line with:
- `generate_invoice_pdf()` - Regular invoice PDF generation (already validates)
- `generate_quote_pdf()` - Quote PDF generation (already validates)
- `Guest\View` controller methods - Public template rendering (already validates)

## Testing Recommendations

### Manual Testing

1. **Path Traversal Attempt**
   - Send a SUMEX invoice with `pdf_template=../../../../composer.json`
   - Verify the request is rejected and logged
   - Verify default template is used instead

2. **Null Byte Injection**
   - Send a SUMEX invoice with `pdf_template=InvoicePlane%00/../../etc/passwd`
   - Verify the request is rejected

3. **Valid Template**
   - Send a SUMEX invoice with a valid template name
   - Verify it works correctly

### Automated Tests (When PHPUnit is Available)

```php
#[Test]
public function it_rejects_path_traversal_in_sumex_template()
{
    // Arrange
    $malicious_template = '../../../../composer.json';
    
    // Act & Assert
    // Call Sumex::pdf() with malicious template
    // Verify it falls back to default template
    // Verify security log message is written
}

#[Test]
public function it_rejects_null_byte_injection_in_sumex_template()
{
    // Arrange
    $malicious_template = "InvoicePlane\0/../../etc/passwd";
    
    // Act & Assert
    // Call Sumex::pdf() with malicious template
    // Verify it falls back to default template
}

#[Test]
public function it_accepts_valid_sumex_template()
{
    // Arrange
    $valid_template = 'InvoicePlane';
    
    // Act & Assert
    // Call Sumex::pdf() with valid template
    // Verify the correct template is used
}

#[Test]
public function it_uses_default_when_sumex_template_is_null()
{
    // Act & Assert
    // Call Sumex::pdf() with null template
    // Verify select_pdf_invoice_template() is used
}
```

## Verification

### Security Checklist

- [x] Template validation added to `Sumex::pdf()`
- [x] Path traversal patterns are blocked
- [x] Null byte injection is prevented
- [x] Absolute paths are rejected
- [x] Safe fallback to default template
- [x] Security events are logged
- [x] Consistent with other PDF generation methods
- [x] No syntax errors in modified code

### Code Review

- [x] Follows existing validation patterns
- [x] Uses existing `validate_template_name()` function
- [x] Uses existing `sanitize_for_logging()` for log safety
- [x] Uses existing `select_pdf_invoice_template()` for fallback
- [x] Maintains backward compatibility
- [x] Follows PSR-12 coding standards

## Related Security Fixes

This fix is part of a broader security initiative that includes:
- Template validation in regular invoice PDF generation
- Template validation in quote PDF generation
- Template validation in guest/public view rendering
- XML config ID validation for e-invoicing
- File security helper functions

## References

- Original vulnerability report in problem statement
- `validate_template_name()` in `application/helpers/template_helper.php`
- `validate_safe_filename()` in `application/helpers/file_security_helper.php`
- `generate_invoice_pdf()` in `application/helpers/pdf_helper.php` (reference implementation)

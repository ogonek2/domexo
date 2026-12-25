<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class DescriptionSanitizerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        
        // Load the helper file
        require_once __DIR__ . '/../../app/Helpers/helpers.php';
    }

    /**
     * Test that the sample string from the task spec is correctly sanitized.
     */
    public function test_sanitizes_sample_string_from_spec(): void
    {
        $input = "<p><strong>Секатор</strong> — надійний інструмент. \\n \\nОсобливості: \\n</p>\n\\n\n<p><strong>Міцний матеріал:</strong> сплав.</p>\n\\n\n<p>\\nЗастосування: \\n</p>";
        
        $result = sanitize_product_description($input);
        
        // Verify no literal \n, \r, or \t remain in the output
        $this->assertStringNotContainsString('\\n', $result);
        $this->assertStringNotContainsString('\\r', $result);
        $this->assertStringNotContainsString('\\t', $result);
        
        // Verify HTML tags are preserved
        $this->assertStringContainsString('<p>', $result);
        $this->assertStringContainsString('</p>', $result);
        $this->assertStringContainsString('<strong>', $result);
        $this->assertStringContainsString('</strong>', $result);
        
        // Verify Cyrillic text is preserved
        $this->assertStringContainsString('Секатор', $result);
        $this->assertStringContainsString('надійний інструмент', $result);
        $this->assertStringContainsString('Особливості', $result);
        $this->assertStringContainsString('Міцний матеріал', $result);
        $this->assertStringContainsString('сплав', $result);
        $this->assertStringContainsString('Застосування', $result);
    }

    /**
     * Test various literal escape sequences are removed.
     */
    public function test_removes_literal_escape_sequences(): void
    {
        // Test \n
        $this->assertStringNotContainsString('\\n', sanitize_product_description('Текст\\nновий рядок'));
        
        // Test \r\n
        $this->assertStringNotContainsString('\\r\\n', sanitize_product_description('Текст\\r\\nновий рядок'));
        
        // Test \r
        $this->assertStringNotContainsString('\\r', sanitize_product_description('Текст\\rповернення'));
        
        // Test \t
        $this->assertStringNotContainsString('\\t', sanitize_product_description('Текст\\tтабуляція'));
    }

    /**
     * Test that null and empty strings are handled gracefully.
     */
    public function test_handles_null_and_empty_strings(): void
    {
        $this->assertEquals('', sanitize_product_description(null));
        $this->assertEquals('', sanitize_product_description(''));
    }

    /**
     * Test that valid HTML is preserved.
     */
    public function test_preserves_valid_html(): void
    {
        $html = '<p>Опис товару</p><ul><li>Пункт 1</li><li>Пункт 2</li></ul><strong>Важливо</strong>';
        $result = sanitize_product_description($html);
        
        $this->assertStringContainsString('<p>', $result);
        $this->assertStringContainsString('</p>', $result);
        $this->assertStringContainsString('<ul>', $result);
        $this->assertStringContainsString('</ul>', $result);
        $this->assertStringContainsString('<li>', $result);
        $this->assertStringContainsString('</li>', $result);
        $this->assertStringContainsString('<strong>', $result);
        $this->assertStringContainsString('</strong>', $result);
    }

    /**
     * Test that multiple consecutive escape sequences are cleaned up.
     */
    public function test_cleans_multiple_consecutive_escapes(): void
    {
        $input = 'Опис\\n\\n\\nпродукту';
        $result = sanitize_product_description($input);
        
        $this->assertStringNotContainsString('\\n', $result);
        $this->assertStringContainsString('Опис', $result);
        $this->assertStringContainsString('продукту', $result);
    }

    /**
     * Test that real description patterns from the database are handled.
     */
    public function test_handles_real_world_description_patterns(): void
    {
        // Pattern with \n between HTML tags
        $input1 = '<p>Опис</p>\\n\\n<p>Характеристики</p>';
        $result1 = sanitize_product_description($input1);
        $this->assertStringNotContainsString('\\n', $result1);
        $this->assertStringContainsString('<p>Опис</p>', $result1);
        
        // Pattern with \n inside text
        $input2 = 'Використовуйте цей товар. \\n \\nОсобливості: \\n';
        $result2 = sanitize_product_description($input2);
        $this->assertStringNotContainsString('\\n', $result2);
        $this->assertStringContainsString('Використовуйте цей товар', $result2);
        $this->assertStringContainsString('Особливості', $result2);
    }
}

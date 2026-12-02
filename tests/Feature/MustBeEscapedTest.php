<?php

namespace Tests\Feature;

use Tests\TestCase;

class MustBeEscapedTest extends TestCase
{
    public function testDangerousMimeTypesMustBeEscaped(): void
    {
        foreach (['text/html', 'text/htm', 'image/svg+xml',
                  'text/xml', 'application/xml', 'application/xhtml+xml'] as $mime) {
            $this->assertTrue(must_be_escaped($mime), "$mime must be escaped");
        }
    }

    public function testSafeMimeTypesAreNotEscaped(): void
    {
        foreach (['image/png', 'image/jpeg', 'video/mp4', 'application/pdf',
                  'text/plain', 'application/octet-stream'] as $mime) {
            $this->assertFalse(must_be_escaped($mime), "$mime must not be escaped");
        }
    }
}

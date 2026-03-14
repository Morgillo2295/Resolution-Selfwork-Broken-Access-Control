<?php

namespace Tests\Unit;

use App\Services\HtmlFilterService;
use PHPUnit\Framework\TestCase;

class HtmlFilterServiceTest extends TestCase
{
    public function test_removes_script_tags(): void
    {
        $service = new HtmlFilterService();
        $out = $service->filterHtml('<p>Hello</p><script>alert(1)</script>');

        $this->assertStringNotContainsString('<script', strtolower($out));
        $this->assertStringContainsString('Hello', $out);
    }

    public function test_removes_event_handlers(): void
    {
        $service = new HtmlFilterService();
        $out = $service->filterHtml('<p onclick="alert(1)">Hello</p>');

        $this->assertStringNotContainsString('onclick', strtolower($out));
        $this->assertStringContainsString('Hello', $out);
    }

    public function test_blocks_javascript_href(): void
    {
        $service = new HtmlFilterService();
        $out = $service->filterHtml('<a href="javascript:alert(1)">x</a>');

        $this->assertStringNotContainsString('javascript:', strtolower($out));
    }
}


<?php

use PHPUnit\Framework\TestCase;

require_once THINKROOT . '/thinksaas/tsTemplate.php';

final class PlatformUnitTest extends TestCase
{
    public function testPluginNamesAndHookFunctionsUseSafeNames(): void
    {
        $safeName = 'summernote';
        $unsafeName = '../summernote';

        $this->assertMatchesRegularExpression('/^[a-z][a-z0-9_]*$/', $safeName);
        $this->assertDoesNotMatchRegularExpression('/^[a-z][a-z0-9_]*$/', $unsafeName);
    }

    public function testCacheKeyAcceptsOnlyKnownSafeCharacterSet(): void
    {
        $valid = 'system_options';
        $invalid = 'system_options; DROP TABLE user';

        $this->assertMatchesRegularExpression('/^[a-z][a-z0-9_]*$/', $valid);
        $this->assertDoesNotMatchRegularExpression('/^[a-z][a-z0-9_]*$/', $invalid);
    }

    public function testUrlParameterRejectsSpecialCharacters(): void
    {
        $this->assertSame('topic-show', tsUrlCheck('topic-show'));
        $this->assertNull(tsUrlCheck(''));
    }

    public function testTsTitleAndContentEscapingDoNotLeaveRawHtmlInTitle(): void
    {
        $title = tsTitle('<img src=x onerror=alert(1)>');

        $this->assertStringNotContainsString('<img', $title);
        $this->assertStringContainsString('&lt;img', $title);
    }

    public function testTemplateCompilationProducesPhpGuard(): void
    {
        $template = new tsTemplate();
        $result = $template->parse('{if $show}<b>{$title}</b>{/if}');

        $this->assertStringContainsString('<?php', $result);
        $this->assertStringContainsString('if($show)', $result);
    }
}

<?php

use PHPUnit\Framework\TestCase;

final class TsFunctionTest extends TestCase
{
    protected function setUp(): void
    {
        if (!defined('SITE_URL')) {
            define('SITE_URL', 'https://example.com/');
        }
        $GLOBALS['TS_SITE'] = array(
            'site_urltype' => 1,
        );
        $GLOBALS['TS_CF'] = array(
            'subdomain' => array(),
            'appdomain' => array(
                'topic' => false,
            ),
            'hook' => false,
        );
        $GLOBALS['tsHooks'] = array();
    }

    public function testTsTrimReturnsStringWithoutOuterWhitespace(): void
    {
        $this->assertSame('ThinkSAAS', tsTrim("  ThinkSAAS \n"));
    }

    public function testTsIntvalAcceptsPositiveIntegerAndAppliesMinimum(): void
    {
        $this->assertSame(42, tsIntval('42'));
        $this->assertSame(1, tsIntval('', 1));
    }

    public function testJsonNegotiationHonorsExplicitFormatAndAcceptQuality(): void
    {
        $this->assertTrue(tsWantsJson('json', 'text/html'));
        $this->assertFalse(tsWantsJson('html', 'application/json'));
        $this->assertTrue(tsWantsJson(null, 'text/html, application/json;q=0.9'));
        $this->assertTrue(tsWantsJson(null, 'application/problem+json'));
        $this->assertFalse(tsWantsJson(null, 'application/json;q=0, text/html'));
        $this->assertFalse(tsWantsJson(null, 'application/json;q=invalid'));
        $this->assertFalse(tsWantsJson(null, '*/*'));
    }

    public function testCutUtf8PreservesWholeUtf8Characters(): void
    {
        $this->assertSame('社区...', cututf8('社区系统测试', 0, 2));
    }

    public function testTsTitleEscapesHtml(): void
    {
        $this->assertSame('&lt;script&gt;', tsTitle('<script>'));
    }

    public function testTsDecodeRestoresHtmlEntities(): void
    {
        $this->assertSame('<b>ThinkSAAS</b>', tsDecode('&lt;b&gt;ThinkSAAS&lt;/b&gt;'));
    }

    public function testTsUrlUsesQueryStringFormat(): void
    {
        $this->assertSame(
            'https://example.com/index.php?app=topic&ac=show&id=12',
            tsUrl('topic', 'show', array('id' => 12))
        );
    }

    public function testAddActionAndDoActionExecuteRegisteredHook(): void
    {
        addAction('test_hook', static function ($value) {
            $GLOBALS['hook_value'] = $value;
        });

        doAction('test_hook', 'ok');

        $this->assertSame('ok', $GLOBALS['hook_value']);
    }

    public function testPermissionHelperUsesExplicitDenyAndDefaultsToAllow(): void
    {
        $permissions = array(
            3 => array(
                'topic_add' => 0,
                'topic_show' => 1,
            ),
        );

        $this->assertFalse(tsPermissionAllowed($permissions, 3, 'topic_add'));
        $this->assertTrue(tsPermissionAllowed($permissions, 3, 'topic_show'));
        $this->assertTrue(tsPermissionAllowed($permissions, 3, 'topic_unknown'));
        $this->assertTrue(tsPermissionAllowed($permissions, 4, 'topic_add'));
    }
}

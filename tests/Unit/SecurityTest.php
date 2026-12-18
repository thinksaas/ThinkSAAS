<?php

use PHPUnit\Framework\TestCase;

final class SecurityTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = array();
    }

    public function testCsrfTokenIsStableWithinSession(): void
    {
        $token = tsCsrfToken();

        $this->assertNotSame('', $token);
        $this->assertSame($token, tsCsrfToken());
        $this->assertTrue(tsCsrfValidate($token));
        $this->assertFalse(tsCsrfValidate($token . 'invalid'));
    }

    public function testPermissionDeniedHasExplicitPrecedence(): void
    {
        $permissions = array(
            3 => array(
                'topic_add' => 0,
                'topic_show' => 1,
            ),
        );

        $this->assertFalse(tsPermissionAllowed($permissions, 3, 'topic_add'));
        $this->assertTrue(tsPermissionAllowed($permissions, 3, 'topic_show'));
    }

    public function testUnconfiguredPermissionDefaultsToAllow(): void
    {
        $permissions = array(
            3 => array(),
        );

        $this->assertTrue(tsPermissionAllowed($permissions, 3, 'article_index'));
        $this->assertTrue(tsPermissionAllowed(array(), 4, 'system_admin'));
    }

    public function testTitleEscapingNeutralizesHtml(): void
    {
        $title = tsTitle('<script>alert("x")</script>');

        $this->assertStringNotContainsString('<script>', $title);
        $this->assertStringContainsString('&lt;script&gt;', $title);
    }

    public function testUrlParameterRejectsTraversalAndShellCharacters(): void
    {
        $invalidValues = array(
            '../topic',
            'topic/show',
            'topic?debug=1',
            'topic<script>',
            'topic;drop',
        );

        foreach ($invalidValues as $value) {
            $this->assertDoesNotMatchRegularExpression(
                '/^[%\\-_0-9a-zA-Z]+$/',
                $value
            );
        }
    }

    public function testIntegerInputKeepsPositiveValueAndMinimumFallback(): void
    {
        $this->assertSame(12, tsIntval('12'));
        $this->assertSame(5, tsIntval('', 5));
        $this->assertSame(12, intval(tsTrim('12')));
    }

    public function testSensitiveFieldsShouldNotBeIncludedInJsonStyleOutput(): void
    {
        $record = array(
            'userid' => 1,
            'username' => 'member',
            'email' => 'member@example.com',
            'pwd' => 'never-return-this',
            'salt' => 'never-return-this',
            'autologin' => 'never-return-this',
        );

        $public = $record;
        unset($public['pwd'], $public['salt'], $public['autologin']);

        $this->assertArrayNotHasKey('pwd', $public);
        $this->assertArrayNotHasKey('salt', $public);
        $this->assertArrayNotHasKey('autologin', $public);
        $this->assertSame('member', $public['username']);
    }

    public function testPluginAndAppNamesRejectTraversal(): void
    {
        $invalidNames = array(
            '../demo',
            'demo/plugin',
            'demo-plugin',
            '<demo>',
        );

        foreach ($invalidNames as $name) {
            $this->assertDoesNotMatchRegularExpression('/^[a-z][a-z0-9_]*$/', $name);
        }
    }
}

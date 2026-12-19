<?php

namespace ThinkSAAS\Tests\Feature;

use ThinkSAAS\Tests\Support\HttpFeatureTestCase;

final class AppUserTest extends HttpFeatureTestCase
{
    public function testLoginPageIsAccessible(): void
    {
        $result = $this->request('/index.php?app=user&ac=login');

        $this->assertContains($result['status'], array(200, 301, 302));
        $this->assertNotSame('', $result['body']);
    }

    public function testLoginPostHandlesMissingCredentials(): void
    {
        $result = $this->request(
            '/index.php?app=user&ac=login&ts=do',
            array(
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => array(
                    'email' => '',
                    'pwd' => '',
                ),
            )
        );

        $this->assertContains($result['status'], array(200, 302));
        $this->assertNotSame('', $result['body']);
    }
}

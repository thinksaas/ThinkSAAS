<?php

namespace ThinkSAAS\Tests\Feature;

use ThinkSAAS\Tests\Support\HttpFeatureTestCase;

final class AppHomeTest extends HttpFeatureTestCase
{
    public function testHomePageReturnsSuccessfulHttpResponse(): void
    {
        $result = $this->request('/index.php?app=home&ac=index');

        $this->assertContains($result['status'], array(200, 301, 302));
        $this->assertNotSame('', $result['body']);
    }

    public function testUnknownAppDoesNotReturnAnEmptyResponse(): void
    {
        $result = $this->request('/index.php?app=missing&ac=index');

        $this->assertContains($result['status'], array(404, 200));
        $this->assertNotSame('', $result['body']);
    }
}

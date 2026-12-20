<?php

namespace ThinkSAAS\Tests\Feature;

use ThinkSAAS\Tests\Support\HttpFeatureTestCase;

final class AppArticleIndexTest extends HttpFeatureTestCase
{
    public function testIndexCanReturnJsonByExplicitFormat(): void
    {
        $result = $this->request('/index.php?app=article&ac=index&format=json');
        $payload = json_decode($result['body'], true);

        $this->assertSame(200, $result['status']);
        $this->assertIsArray($payload, substr($result['body'], 0, 500));
        $this->assertSame(0, $payload['code']);
        $this->assertTrue($payload['status']);
        $this->assertSame('Success', $payload['message']);
        $this->assertSame(1, $payload['data']['page']);
        $this->assertSame(10, $payload['data']['per_page']);
        $this->assertIsArray($payload['data']['list']);
        $this->assertArrayHasKey('timestamp', $payload);
    }

    public function testIndexCanNegotiateJsonAndExplicitlyPreferHtml(): void
    {
        $acceptJson = $this->request(
            '/index.php?app=article&ac=index',
            array(CURLOPT_HTTPHEADER => array('Accept: application/json'))
        );
        $forceHtml = $this->request(
            '/index.php?app=article&ac=index&format=html',
            array(CURLOPT_HTTPHEADER => array('Accept: application/json'))
        );

        $this->assertIsArray(json_decode($acceptJson['body'], true), substr($acceptJson['body'], 0, 500));
        $this->assertSame(200, $acceptJson['status']);
        $this->assertSame(200, $forceHtml['status']);
        $this->assertNull(json_decode($forceHtml['body'], true));
        $this->assertNotSame('', $forceHtml['body']);
    }

    public function testIndexRejectsUnsupportedRepresentationFormat(): void
    {
        $result = $this->request('/index.php?app=article&ac=index&format=xml');
        $payload = json_decode($result['body'], true);

        $this->assertSame(406, $result['status'], substr($result['body'], 0, 500));
        $this->assertIsArray($payload);
        $this->assertSame(406, $payload['code']);
        $this->assertFalse($payload['status']);
    }
}

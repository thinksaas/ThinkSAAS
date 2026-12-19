<?php

namespace ThinkSAAS\Tests\Integration;

use ThinkSAAS\Tests\Support\AppDatabaseTestCase;

final class AppArticleTest extends AppDatabaseTestCase
{
    public function testArticleOwnershipMatchesTheStoredAuthor(): void
    {
        $articleModel = new \article($this->db);
        $articleid = $articleModel->create('article', array(
            'userid' => 17,
            'title' => '集成测试文章',
        ));

        $this->assertTrue($articleModel->isArticleUser($articleid, 17));
        $this->assertFalse($articleModel->isArticleUser($articleid, 18));
    }
}

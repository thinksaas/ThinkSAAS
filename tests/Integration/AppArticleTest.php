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

    public function testPublicArticlePageFiltersAuditAndCategoryAndCanPinTopArticles(): void
    {
        $articleModel = new \article($this->db);
        $this->createArticle($articleModel, '置顶文章', 4, 1, 0, '2026-03-01 10:00:00');
        $this->createArticle($articleModel, '最新文章', 4, 0, 0, '2026-03-02 10:00:00');
        $this->createArticle($articleModel, '待审核文章', 4, 1, 1, '2026-03-03 10:00:00');
        $this->createArticle($articleModel, '其他分类', 5, 0, 0, '2026-03-04 10:00:00');

        $page = $articleModel->getPublicArticlePage(1, 10, 4, true);

        $this->assertSame(2, $page['total']);
        $this->assertSame(array('置顶文章', '最新文章'), array_column($page['list'], 'title'));
    }

    public function testPublicArticlePageUsesRecentOrderAndPaginates(): void
    {
        $articleModel = new \article($this->db);
        $this->createArticle($articleModel, '较早文章', 4, 0, 0, '2026-03-01 10:00:00');
        $this->createArticle($articleModel, '较新文章', 4, 0, 0, '2026-03-03 10:00:00');
        $this->createArticle($articleModel, '中间文章', 4, 0, 0, '2026-03-02 10:00:00');

        $firstPage = $articleModel->getPublicArticlePage(1, 2, 4);
        $secondPage = $articleModel->getPublicArticlePage(2, 2, 4);

        $this->assertSame(3, $firstPage['total']);
        $this->assertSame(array('较新文章', '中间文章'), array_column($firstPage['list'], 'title'));
        $this->assertSame(array('较早文章'), array_column($secondPage['list'], 'title'));
    }

    private function createArticle($articleModel, $title, $cateid, $istop, $isaudit, $addtime): void
    {
        $articleModel->create('article', array(
            'userid' => 17,
            'cateid' => $cateid,
            'title' => $title,
            'istop' => $istop,
            'isaudit' => $isaudit,
            'addtime' => $addtime,
        ));
    }
}

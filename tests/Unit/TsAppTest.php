<?php

use PHPUnit\Framework\TestCase;

final class FakeTsAppDb
{
    public $insertId = 88;
    public $queries = array();
    public $inTransaction = false;

    public function escape($value)
    {
        if (is_int($value) || is_float($value)) {
            return $value;
        }
        return "'" . str_replace("'", "''", (string) $value) . "'";
    }

    public function query($sql)
    {
        $this->queries[] = $sql;
        return true;
    }

    public function insert_id()
    {
        return $this->insertId;
    }

    public function setlimit($sql, $limit)
    {
        return $sql . ' LIMIT ' . $limit;
    }

    public function fetch_all_assoc($sql)
    {
        $this->queries[] = $sql;
        return array();
    }

    public function once_fetch_assoc($sql)
    {
        $this->queries[] = $sql;
        return array('ts_counter' => 3);
    }

    public function affected_rows()
    {
        return 1;
    }

    public function beginTransaction()
    {
        $this->inTransaction = true;
        return true;
    }

    public function commit()
    {
        $this->inTransaction = false;
        return true;
    }

    public function rollback()
    {
        $this->inTransaction = false;
        return true;
    }
}

final class TsAppTest extends TestCase
{
    private $db;
    private $app;

    protected function setUp(): void
    {
        $GLOBALS['dbprefix'] = null;
        $this->db = new FakeTsAppDb();
        $this->app = new tsApp($this->db);
    }

    public function testCreateUsesTablePrefixAndEscapedValues(): void
    {
        $id = $this->app->create('demo', array(
            'title' => "A 'title'",
            'userid' => 12,
        ));

        $this->assertSame(88, $id);
        $this->assertStringContainsString('INSERT INTO ' . dbprefix . 'demo', $this->db->queries[0]);
        $this->assertStringContainsString("A ''title''", $this->db->queries[0]);
    }

    public function testFindCountBuildsCountQuery(): void
    {
        $this->assertSame(3, $this->app->findCount('demo', array('userid' => 12)));
        $this->assertStringContainsString('COUNT(*) AS ts_counter', $this->db->queries[0]);
    }

    public function testFindAllAddsLimit(): void
    {
        $this->app->findAll('demo', array('isaudit' => 0), 'demoid desc', 'demoid,title', '10,20');

        $this->assertStringContainsString('LIMIT 10,20', $this->db->queries[0]);
    }

    public function testPublicArticlePageAppliesPublicFiltersAndCapsLimit(): void
    {
        $article = new article($this->db);

        $page = $article->getPublicArticlePage(2, 80, 7, true);

        $this->assertSame(array(), $page['list']);
        $this->assertSame(3, $page['total']);
        $this->assertStringContainsString("WHERE `isaudit` = '0' AND `cateid` = 7", $this->db->queries[0]);
        $this->assertStringContainsString('ORDER BY istop desc,addtime desc', $this->db->queries[0]);
        $this->assertStringContainsString('LIMIT 50,50', $this->db->queries[0]);
        $this->assertStringContainsString("WHERE `isaudit` = '0' AND `cateid` = 7", $this->db->queries[1]);
    }

    public function testPublicArticlePageCanUseLatestFirstWithoutCategoryFilter(): void
    {
        $article = new article($this->db);

        $article->getPublicArticlePage(2, 10);

        $this->assertStringContainsString("WHERE `isaudit` = '0'", $this->db->queries[0]);
        $this->assertStringContainsString('ORDER BY addtime desc', $this->db->queries[0]);
        $this->assertStringContainsString('LIMIT 10,10', $this->db->queries[0]);
    }

    public function testIncrFieldBuildsSafeNumericUpdate(): void
    {
        $this->app->incrField('demo', array('demoid' => 5), 'count_view', 1);

        $this->assertStringContainsString('count_view = count_view + 1', $this->db->queries[0]);
    }

    public function testTransactionLifecycle(): void
    {
        $this->assertTrue($this->app->beginTransaction());
        $this->assertTrue($this->db->inTransaction);
        $this->assertTrue($this->app->rollback());
        $this->assertFalse($this->db->inTransaction);
    }

    public function testRunTransactionRollsBackCallbackException(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('business failure');

        $this->app->runTransaction(function () {
            throw new RuntimeException('business failure');
        });
    }
}

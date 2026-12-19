<?php

use PHPUnit\Framework\TestCase;

final class DatabaseIntegrationTest extends TestCase
{
    private $connection;
    private $prefix;
    private $dropDatabase;

    protected function setUp(): void
    {
        $host = getenv('THINKSAAS_TEST_DB_HOST');
        $name = getenv('THINKSAAS_TEST_DB_NAME');

        if (!$host || !$name) {
            $this->markTestSkipped(
                'Set THINKSAAS_TEST_DB_* variables to run integration tests.'
            );
        }

        $port = intval(getenv('THINKSAAS_TEST_DB_PORT') ?: '3306');
        $user = getenv('THINKSAAS_TEST_DB_USER') ?: 'root';
        $password = getenv('THINKSAAS_TEST_DB_PASSWORD') ?: '';
        $this->prefix = getenv('THINKSAAS_TEST_DB_PREFIX') ?: 'ts_test_';
        $this->dropDatabase = getenv('THINKSAAS_TEST_DB_DROP_DATABASE') === '1';

        if ($this->dropDatabase) {
            $bootstrap = @mysqli_connect($host, $user, $password, '', $port);
            if (!$bootstrap) {
                $this->fail('Test database bootstrap connection failed: ' . mysqli_connect_error());
            }
            mysqli_set_charset($bootstrap, 'utf8mb4');
            mysqli_query(
                $bootstrap,
                'CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '', $name) .
                '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
            );
            mysqli_close($bootstrap);
        }

        $this->connection = @mysqli_connect($host, $user, $password, $name, $port);
        if (!$this->connection) {
            $this->fail('Test database connection failed: ' . mysqli_connect_error());
        }

        mysqli_set_charset($this->connection, 'utf8mb4');

        mysqli_query(
            $this->connection,
            'DROP TABLE IF EXISTS `' . $this->prefix . 'integration_demo`'
        );
        mysqli_query(
            $this->connection,
            'CREATE TABLE `' . $this->prefix . 'integration_demo` (
                `demoid` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `title` VARCHAR(255) NOT NULL,
                `count_view` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`demoid`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );

        if (!defined('dbprefix')) {
            define('dbprefix', $this->prefix);
        }
    }

    protected function tearDown(): void
    {
        if ($this->connection) {
            mysqli_query(
                $this->connection,
                'DROP TABLE IF EXISTS `' . $this->prefix . 'integration_demo`'
            );
            mysqli_query(
                $this->connection,
                'DROP TABLE IF EXISTS `' . $this->prefix . 'transaction_demo`'
            );
            mysqli_close($this->connection);
        }
    }

    public function testCreateFindUpdateAndCount(): void
    {
        $db = new IntegrationMySql($this->connection);
        $app = new tsApp($db);

        $id = $app->create('integration_demo', array(
            'title' => '数据库集成测试',
            'count_view' => 0,
        ));

        $this->assertIsInt($id);
        $this->assertGreaterThan(0, $id);

        $record = $app->find('integration_demo', array('demoid' => $id));
        $this->assertSame('数据库集成测试', $record['title']);

        $app->incrField('integration_demo', array('demoid' => $id), 'count_view', 3);
        $record = $app->find('integration_demo', array('demoid' => $id));
        $this->assertSame('3', $record['count_view']);

        $this->assertSame(
            1,
            intval($app->findCount('integration_demo', array('demoid' => $id)))
        );
    }

    public function testDeleteRemovesRecord(): void
    {
        $db = new IntegrationMySql($this->connection);
        $app = new tsApp($db);

        $id = $app->create('integration_demo', array(
            'title' => '待删除记录',
        ));

        $this->assertTrue($app->delete('integration_demo', array('demoid' => $id)));
        $this->assertFalse($app->find('integration_demo', array('demoid' => $id)));
    }

    public function testUtf8AndEscaping(): void
    {
        $db = new IntegrationMySql($this->connection);
        $app = new tsApp($db);

        $title = "测试'引号\"和中文🙂";
        $id = $app->create('integration_demo', array('title' => $title));
        $record = $app->find('integration_demo', array('demoid' => $id));

        $this->assertSame($title, $record['title']);
    }

    public function testRollbackRemovesCreatedRecord(): void
    {
        mysqli_query(
            $this->connection,
            'CREATE TABLE `' . $this->prefix . 'transaction_demo` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `title` VARCHAR(64) NOT NULL,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );

        $db = new IntegrationMySql($this->connection);
        $app = new tsApp($db);
        $this->assertTrue($db->beginTransaction());
        $app->create('transaction_demo', array('title' => '应回滚'));
        $this->assertTrue($db->rollback());

        $this->assertSame(0, intval($app->findCount('transaction_demo')));
    }
}

final class IntegrationMySql
{
    private $connection;
    public $arrSql = array();

    public function __construct($connection)
    {
        $this->connection = $connection;
    }

    public function escape($value)
    {
        if (is_null($value)) {
            return 'NULL';
        }
        if (is_bool($value)) {
            return $value ? 1 : 0;
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }
        return "'" . mysqli_real_escape_string($this->connection, (string) $value) . "'";
    }

    public function query($sql)
    {
        $this->arrSql[] = $sql;
        return mysqli_query($this->connection, $sql);
    }

    public function insert_id()
    {
        return intval(mysqli_insert_id($this->connection));
    }

    public function setlimit($sql, $limit)
    {
        return $sql . ' LIMIT ' . $limit;
    }

    public function fetch_all_assoc($sql)
    {
        $this->arrSql[] = $sql;
        $result = mysqli_query($this->connection, $sql);
        if (!$result) {
            return array();
        }

        $rows = array();
        while ($row = mysqli_fetch_assoc($result)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function once_fetch_assoc($sql)
    {
        $this->arrSql[] = $sql;
        $result = mysqli_query($this->connection, $sql);
        if (!$result) {
            return array();
        }
        return mysqli_fetch_assoc($result);
    }

    public function affected_rows()
    {
        return mysqli_affected_rows($this->connection);
    }

    public function beginTransaction()
    {
        return mysqli_begin_transaction($this->connection);
    }

    public function rollback()
    {
        return mysqli_rollback($this->connection);
    }
}

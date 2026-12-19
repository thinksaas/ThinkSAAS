<?php

namespace ThinkSAAS\Tests\Support;

use PHPUnit\Framework\TestCase;

abstract class AppDatabaseTestCase extends TestCase
{
    protected $connection;
    protected $prefix;
    protected $db;
    private $originalSite;
    private $originalTsUser;

    protected function setUp(): void
    {
        $host = getenv('THINKSAAS_TEST_DB_HOST');
        $name = getenv('THINKSAAS_TEST_DB_NAME');
        if (!$host || !$name) {
            $this->markTestSkipped('Set THINKSAAS_TEST_DB_* variables to run APP integration tests.');
        }

        $port = intval(getenv('THINKSAAS_TEST_DB_PORT') ?: '3306');
        $user = getenv('THINKSAAS_TEST_DB_USER') ?: 'root';
        $password = getenv('THINKSAAS_TEST_DB_PASSWORD') ?: '';
        $this->prefix = getenv('THINKSAAS_TEST_DB_PREFIX') ?: 'ts_test_';
        $this->originalSite = isset($GLOBALS['TS_SITE']) ? $GLOBALS['TS_SITE'] : null;
        $this->originalTsUser = isset($_SESSION['tsuser']) ? $_SESSION['tsuser'] : null;

        $this->connection = @mysqli_connect($host, $user, $password, $name, $port);
        if (!$this->connection) {
            $this->fail('Test database connection failed: ' . mysqli_connect_error());
        }
        mysqli_set_charset($this->connection, 'utf8mb4');
        $this->db = new AppTestDatabase($this->connection);

        foreach (
            array(
                'comment',
                'topic',
                'article',
                'group_user',
                'group',
                'user_score_log',
                'user_score',
                'user_info',
                'user',
            ) as $table
        ) {
            $this->query('DROP TABLE IF EXISTS `' . $this->prefix . $table . '`');
        }

        $this->query('CREATE TABLE `' . $this->prefix . 'user` (
            `userid` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `pwd` CHAR(32) NOT NULL DEFAULT "",
            `salt` CHAR(32) NOT NULL DEFAULT "",
            `email` VARCHAR(64) NOT NULL DEFAULT "",
            PRIMARY KEY (`userid`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        $this->query('CREATE TABLE `' . $this->prefix . 'user_info` (
            `userid` INT UNSIGNED NOT NULL,
            `ugid` INT NOT NULL DEFAULT 3,
            `username` VARCHAR(32) NOT NULL DEFAULT "",
            `email` VARCHAR(64) NOT NULL DEFAULT "",
            `isadmin` TINYINT(1) NOT NULL DEFAULT 0,
            `isverify` TINYINT(1) NOT NULL DEFAULT 0,
            `signin` INT NOT NULL DEFAULT 0,
            `uptime` INT NOT NULL DEFAULT 0,
            `allscore` INT NOT NULL DEFAULT 0,
            `count_score` INT NOT NULL DEFAULT 0,
            `count_topic` INT NOT NULL DEFAULT 0,
            PRIMARY KEY (`userid`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        $this->query('CREATE TABLE `' . $this->prefix . 'user_score` (
            `scoreid` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `scorename` VARCHAR(64) NOT NULL DEFAULT "",
            `app` VARCHAR(32) NOT NULL DEFAULT "",
            `action` VARCHAR(32) NOT NULL DEFAULT "",
            `mg` VARCHAR(32) NOT NULL DEFAULT "",
            `api` VARCHAR(32) NOT NULL DEFAULT "",
            `ts` VARCHAR(32) NOT NULL DEFAULT "",
            `score` INT NOT NULL DEFAULT 0,
            `status` TINYINT(1) NOT NULL DEFAULT 0,
            PRIMARY KEY (`scoreid`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        $this->query('CREATE TABLE `' . $this->prefix . 'user_score_log` (
            `logid` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `userid` INT UNSIGNED NOT NULL,
            `scorename` VARCHAR(64) NOT NULL DEFAULT "",
            `score` INT NOT NULL DEFAULT 0,
            `status` TINYINT(1) NOT NULL DEFAULT 0,
            `addtime` INT NOT NULL DEFAULT 0,
            PRIMARY KEY (`logid`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        $this->query('CREATE TABLE `' . $this->prefix . 'topic` (
            `topicid` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `userid` INT UNSIGNED NOT NULL,
            `title` VARCHAR(64) NOT NULL DEFAULT "",
            `content` TEXT NOT NULL,
            `count_comment` INT NOT NULL DEFAULT 0,
            `isaudit` TINYINT(1) NOT NULL DEFAULT 0,
            `addtime` INT NOT NULL DEFAULT 0,
            `uptime` INT NOT NULL DEFAULT 0,
            PRIMARY KEY (`topicid`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        $this->query('CREATE TABLE `' . $this->prefix . 'article` (
            `articleid` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `userid` INT UNSIGNED NOT NULL DEFAULT 0,
            `cateid` INT NOT NULL DEFAULT 0,
            `title` VARCHAR(64) NOT NULL DEFAULT "",
            `gaiyao` VARCHAR(128) NOT NULL DEFAULT "",
            `score` INT NOT NULL DEFAULT 0,
            `path` CHAR(32) NOT NULL DEFAULT "",
            `photo` CHAR(32) NOT NULL DEFAULT "",
            `istop` TINYINT(1) NOT NULL DEFAULT 0,
            `isaudit` TINYINT(1) NOT NULL DEFAULT 0,
            `count_comment` INT NOT NULL DEFAULT 0,
            `count_love` INT NOT NULL DEFAULT 0,
            `count_view` INT NOT NULL DEFAULT 0,
            `addtime` DATETIME NOT NULL DEFAULT "1970-01-01 00:00:01",
            `uptime` INT NOT NULL DEFAULT 0,
            PRIMARY KEY (`articleid`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        $this->query('CREATE TABLE `' . $this->prefix . 'group` (
            `groupid` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `userid` INT UNSIGNED NOT NULL DEFAULT 0,
            `groupname` VARCHAR(32) NOT NULL DEFAULT "",
            PRIMARY KEY (`groupid`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        $this->query('CREATE TABLE `' . $this->prefix . 'group_user` (
            `userid` INT UNSIGNED NOT NULL DEFAULT 0,
            `groupid` INT UNSIGNED NOT NULL DEFAULT 0,
            `isadmin` TINYINT(1) NOT NULL DEFAULT 0,
            PRIMARY KEY (`userid`, `groupid`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        $this->query('CREATE TABLE `' . $this->prefix . 'comment` (
            `commentid` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `ptable` VARCHAR(64) NOT NULL DEFAULT "",
            `pkey` VARCHAR(64) NOT NULL DEFAULT "",
            `pid` VARCHAR(64) NOT NULL DEFAULT "",
            `referid` INT NOT NULL DEFAULT 0,
            `userid` INT UNSIGNED NOT NULL,
            `touserid` INT UNSIGNED NOT NULL DEFAULT 0,
            `content` TEXT NOT NULL,
            `ispublic` TINYINT(1) NOT NULL DEFAULT 0,
            `isaudit` TINYINT(1) NOT NULL DEFAULT 0,
            `addtime` INT NOT NULL DEFAULT 0,
            PRIMARY KEY (`commentid`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        $GLOBALS['TS_SITE'] = array(
            'dayscoretop' => 100,
            'publisher' => '',
        );
        $_SESSION['tsuser'] = array('userid' => 1);
    }

    protected function tearDown(): void
    {
        if ($this->connection) {
            foreach (
                array(
                    'comment',
                    'topic',
                    'article',
                    'group_user',
                    'group',
                    'user_score_log',
                    'user_score',
                    'user_info',
                    'user',
                ) as $table
            ) {
                mysqli_query($this->connection, 'DROP TABLE IF EXISTS `' . $this->prefix . $table . '`');
            }
            mysqli_close($this->connection);
        }

        if ($this->originalSite === null) {
            unset($GLOBALS['TS_SITE']);
        } else {
            $GLOBALS['TS_SITE'] = $this->originalSite;
        }

        if ($this->originalTsUser === null) {
            unset($_SESSION['tsuser']);
        } else {
            $_SESSION['tsuser'] = $this->originalTsUser;
        }
    }

    protected function createUser($salt, $password)
    {
        $userModel = new \user($this->db);
        $userid = $userModel->create('user', array(
            'salt' => $salt,
            'pwd' => md5($salt . $password),
            'email' => 'member@example.com',
        ));
        $userModel->create('user_info', array(
            'userid' => $userid,
            'ugid' => 3,
            'username' => 'member',
            'email' => 'member@example.com',
            'count_score' => 20,
        ));
        return $userid;
    }

    private function query($sql): void
    {
        if (!mysqli_query($this->connection, $sql)) {
            $this->fail('Failed to prepare APP integration fixture: ' . mysqli_error($this->connection));
        }
    }
}

final class AppTestDatabase
{
    private $connection;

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

    public function commit()
    {
        return mysqli_commit($this->connection);
    }

    public function rollback()
    {
        return mysqli_rollback($this->connection);
    }
}

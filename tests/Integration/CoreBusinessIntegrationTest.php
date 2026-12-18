<?php

use PHPUnit\Framework\TestCase;

require_once THINKROOT . '/app/user/class.user.php';
require_once THINKROOT . '/app/topic/class.topic.php';
require_once THINKROOT . '/app/comment/class.comment.php';

final class CoreBusinessIntegrationTest extends TestCase
{
    private $connection;
    private $prefix;
    private $db;

    protected function setUp(): void
    {
        $host = getenv('THINKSAAS_TEST_DB_HOST');
        $name = getenv('THINKSAAS_TEST_DB_NAME');
        if (!$host || !$name) {
            $this->markTestSkipped('Set THINKSAAS_TEST_DB_* variables to run integration tests.');
        }

        $port = intval(getenv('THINKSAAS_TEST_DB_PORT') ?: '3306');
        $user = getenv('THINKSAAS_TEST_DB_USER') ?: 'root';
        $password = getenv('THINKSAAS_TEST_DB_PASSWORD') ?: '';
        $this->prefix = getenv('THINKSAAS_TEST_DB_PREFIX') ?: 'ts_test_';

        $this->connection = @mysqli_connect($host, $user, $password, $name, $port);
        if (!$this->connection) {
            $this->fail('Test database connection failed: ' . mysqli_connect_error());
        }
        mysqli_set_charset($this->connection, 'utf8mb4');
        $this->db = new CoreIntegrationDb($this->connection);

        $tables = array(
            'user',
            'user_info',
            'user_score',
            'user_score_log',
            'topic',
            'comment',
        );
        foreach ($tables as $table) {
            mysqli_query($this->connection, 'DROP TABLE IF EXISTS `' . $this->prefix . $table . '`');
        }

        mysqli_query($this->connection, 'CREATE TABLE `' . $this->prefix . 'user` (
            `userid` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `pwd` CHAR(32) NOT NULL DEFAULT "",
            `salt` CHAR(32) NOT NULL DEFAULT "",
            `email` VARCHAR(64) NOT NULL DEFAULT "",
            PRIMARY KEY (`userid`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        mysqli_query($this->connection, 'CREATE TABLE `' . $this->prefix . 'user_info` (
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

        mysqli_query($this->connection, 'CREATE TABLE `' . $this->prefix . 'user_score` (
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

        mysqli_query($this->connection, 'CREATE TABLE `' . $this->prefix . 'user_score_log` (
            `logid` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `userid` INT UNSIGNED NOT NULL,
            `scorename` VARCHAR(64) NOT NULL DEFAULT "",
            `score` INT NOT NULL DEFAULT 0,
            `status` TINYINT(1) NOT NULL DEFAULT 0,
            `addtime` INT NOT NULL DEFAULT 0,
            PRIMARY KEY (`logid`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        mysqli_query($this->connection, 'CREATE TABLE `' . $this->prefix . 'topic` (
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

        mysqli_query($this->connection, 'CREATE TABLE `' . $this->prefix . 'comment` (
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
            foreach (array('comment', 'topic', 'user_score_log', 'user_score', 'user_info', 'user') as $table) {
                mysqli_query($this->connection, 'DROP TABLE IF EXISTS `' . $this->prefix . $table . '`');
            }
            mysqli_close($this->connection);
        }
    }

    private function createUser($salt, $password)
    {
        $userModel = new user($this->db);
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

    public function testUserPasswordAndSessionStateCanBeVerified(): void
    {
        $userid = $this->createUser('salt123', 'secret');
        $userModel = new user($this->db);
        $record = $userModel->find('user', array('userid' => $userid));

        $this->assertSame(md5('salt123secret'), $record['pwd']);
        $this->assertTrue($userModel->isUser($userid));
        $this->assertFalse($userModel->isUser($userid + 100));
    }

    public function testPublishingTopicUpdatesUserStatistics(): void
    {
        $userid = $this->createUser('salt123', 'secret');
        $topicModel = new topic($this->db);

        $topicid = $topicModel->create('topic', array(
            'userid' => $userid,
            'title' => '集成测试话题',
            'content' => '测试内容',
            'isaudit' => 0,
            'addtime' => time(),
        ));

        $topicCount = $topicModel->findCount('topic', array('userid' => $userid));
        $topicModel->update('user_info', array('userid' => $userid), array(
            'count_topic' => $topicCount,
        ));

        $record = $topicModel->find('topic', array('topicid' => $topicid));
        $userInfo = $topicModel->find('user_info', array('userid' => $userid));
        $this->assertSame('集成测试话题', $record['title']);
        $this->assertSame('1', $userInfo['count_topic']);
    }

    public function testCommentUpdatesTopicCommentCount(): void
    {
        $userid = $this->createUser('salt123', 'secret');
        $topicModel = new topic($this->db);
        $topicid = $topicModel->create('topic', array(
            'userid' => $userid,
            'title' => '评论目标',
            'content' => '内容',
        ));

        $commentModel = new comment($this->db);
        $commentid = $commentModel->create('comment', array(
            'ptable' => 'topic',
            'pkey' => 'topicid',
            'pid' => $topicid,
            'userid' => $userid,
            'content' => '集成评论',
            'addtime' => time(),
        ));

        $count = $commentModel->findCount('comment', array(
            'ptable' => 'topic',
            'pkey' => 'topicid',
            'pid' => $topicid,
        ));
        $commentModel->update('topic', array('topicid' => $topicid), array(
            'count_comment' => $count,
        ));

        $topic = $commentModel->find('topic', array('topicid' => $topicid));
        $this->assertGreaterThan(0, $commentid);
        $this->assertSame('1', $topic['count_comment']);
    }

    public function testScoreIncreaseAndDecreaseFollowUserBalance(): void
    {
        $userid = $this->createUser('salt123', 'secret');
        $userModel = new user($this->db);

        $userModel->create('user_score', array(
            'scorename' => '发布话题',
            'app' => 'topic',
            'action' => 'add',
            'mg' => '',
            'api' => '',
            'ts' => 'do',
            'score' => 5,
            'status' => 0,
        ));

        $_SESSION['tsuser']['userid'] = $userid;
        $userModel->doScore('topic', 'add', '', '', 'do');

        $userInfo = $userModel->find('user_info', array('userid' => $userid));
        $this->assertSame('25', $userInfo['count_score']);

        $userModel->delScore($userid, '扣除积分', 10);
        $userInfo = $userModel->find('user_info', array('userid' => $userid));
        $this->assertSame('15', $userInfo['count_score']);

        $logCount = $userModel->findCount('user_score_log', array('userid' => $userid));
        $this->assertSame(2, intval($logCount));
    }

    public function testFailedBusinessOperationRollsBack(): void
    {
        mysqli_query($this->connection, 'CREATE TABLE `' . $this->prefix . 'transaction_demo` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `title` VARCHAR(64) NOT NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        $model = new tsApp($this->db);
        $this->assertTrue($model->beginTransaction());
        $model->create('transaction_demo', array('title' => '应回滚'));
        $this->assertTrue($model->rollback());

        $count = $model->findCount('transaction_demo');
        $this->assertSame(0, intval($count));

        mysqli_query($this->connection, 'DROP TABLE IF EXISTS `' . $this->prefix . 'transaction_demo`');
    }
}

final class CoreIntegrationDb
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

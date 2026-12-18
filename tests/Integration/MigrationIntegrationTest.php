<?php

use PHPUnit\Framework\TestCase;

require_once THINKROOT . '/thinksaas/tsMigrator.php';

final class MigrationIntegrationTest extends TestCase
{
    private $connection;
    private $prefix;

    protected function setUp(): void
    {
        $host = getenv('THINKSAAS_TEST_DB_HOST');
        $name = getenv('THINKSAAS_TEST_DB_NAME');
        if (!$host || !$name) {
            $this->markTestSkipped('Set THINKSAAS_TEST_DB_* variables to run migration tests.');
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
    }

    protected function tearDown(): void
    {
        if ($this->connection) {
            mysqli_query($this->connection, 'DROP TABLE IF EXISTS `' . $this->prefix . 'migrations`');
            mysqli_query($this->connection, 'DROP TABLE IF EXISTS `' . $this->prefix . 'migration_example`');
            mysqli_close($this->connection);
        }
    }

    public function testMigrationStatusUpAndRollback(): void
    {
        $db = new MigrationIntegrationDb($this->connection);
        $directory = sys_get_temp_dir() . '/thinksaas_migrations_' . uniqid();
        mkdir($directory);

        file_put_contents(
            $directory . '/20261219_0001_test.sql',
            "-- @up\n"
            . "CREATE TABLE `ts_migration_example` "
            . "(`id` int NOT NULL AUTO_INCREMENT, `name` varchar(64) NOT NULL DEFAULT '', "
            . "PRIMARY KEY (`id`)) ENGINE=InnoDB;\n"
            . "-- @down\n"
            . "DROP TABLE IF EXISTS `ts_migration_example`;\n"
        );

        $migrator = new tsMigrator($db, $this->prefix, $directory);
        $status = $migrator->status();
        $this->assertSame('20261219_0001_test', $status[0]['version']);
        $this->assertFalse($status[0]['applied']);

        $executed = $migrator->migrate();
        $this->assertSame(array('20261219_0001_test'), $executed);

        $result = mysqli_query(
            $this->connection,
            "SHOW TABLES LIKE '" .
            mysqli_real_escape_string($this->connection, $this->prefix . 'migration_example') .
            "'"
        );
        $this->assertSame(1, mysqli_num_rows($result));

        $rolledBack = $migrator->rollback('20261218_9999');
        $this->assertSame(array('20261219_0001_test'), $rolledBack);

        $result = mysqli_query(
            $this->connection,
            "SHOW TABLES LIKE '" .
            mysqli_real_escape_string($this->connection, $this->prefix . 'migration_example') .
            "'"
        );
        $this->assertSame(0, mysqli_num_rows($result));

        unlink($directory . '/20261219_0001_test.sql');
        rmdir($directory);
    }
}

final class MigrationIntegrationDb
{
    private $connection;

    public function __construct($connection)
    {
        $this->connection = $connection;
    }

    public function escape($value)
    {
        return "'" . mysqli_real_escape_string($this->connection, (string) $value) . "'";
    }

    public function query($sql)
    {
        return mysqli_query($this->connection, $sql);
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

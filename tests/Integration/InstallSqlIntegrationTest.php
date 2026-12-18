<?php

use PHPUnit\Framework\TestCase;

final class InstallSqlIntegrationTest extends TestCase
{
    private $connection;
    private $prefix;

    protected function setUp(): void
    {
        $host = getenv('THINKSAAS_TEST_DB_HOST');
        $name = getenv('THINKSAAS_TEST_DB_NAME');
        if (!$host || !$name) {
            $this->markTestSkipped('Set THINKSAAS_TEST_DB_* variables to run install SQL tests.');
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
            $result = mysqli_query(
                $this->connection,
                "SELECT table_name AS name
                 FROM information_schema.tables
                 WHERE table_schema = DATABASE()
                   AND table_name LIKE '" . mysqli_real_escape_string($this->connection, $this->prefix) . "%'"
            );

            if ($result) {
                while ($row = mysqli_fetch_assoc($result)) {
                    mysqli_query(
                        $this->connection,
                        'DROP TABLE IF EXISTS `' . str_replace('`', '', $row['name']) . '`'
                    );
                }
            }
            mysqli_close($this->connection);
        }
    }

    public function testInstallSqlCreatesCoreTables(): void
    {
        $sql = file_get_contents(THINKROOT . '/install/install.sql');
        $sql = str_replace('ts_', $this->prefix, $sql);

        foreach (preg_split('/;[\r\n]+/', $sql) as $statement) {
            $statement = trim($statement);
            if ($statement === '') {
                continue;
            }
            $this->assertTrue(
                (bool) mysqli_query($this->connection, $statement),
                'Install SQL failed: ' . mysqli_error($this->connection)
            );
        }

        foreach (array('user', 'user_info', 'topic', 'comment', 'system_options', 'cache') as $table) {
            $result = mysqli_query(
                $this->connection,
                "SHOW TABLES LIKE '" . mysqli_real_escape_string($this->connection, $this->prefix . $table) . "'"
            );
            $this->assertSame(1, mysqli_num_rows($result), 'Missing table: ' . $table);
        }
    }
}

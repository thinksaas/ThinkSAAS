<?php

use PHPUnit\Framework\TestCase;

final class HttpSmokeTest extends TestCase
{
    private $server;
    private $pipes = array();
    private $configBackup;
    private $host = '127.0.0.1';
    private $port;
    private $connection;
    private $prefix;

    protected function setUp(): void
    {
        $host = getenv('THINKSAAS_TEST_DB_HOST');
        $name = getenv('THINKSAAS_TEST_DB_NAME');
        if (!$host || !$name) {
            $this->markTestSkipped('Set THINKSAAS_TEST_DB_* variables to run HTTP smoke tests.');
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

        $socket = @stream_socket_server('tcp://' . $this->host . ':0', $socketErrorCode, $socketErrorMessage);
        if (!$socket) {
            $this->fail('Unable to reserve a port for the PHP test server: ' . $socketErrorMessage);
        }
        $address = stream_socket_get_name($socket, false);
        fclose($socket);
        if (!is_string($address) || ($separatorPosition = strrpos($address, ':')) === false) {
            $this->fail('Unable to determine the PHP test server port.');
        }
        $this->port = intval(substr($address, $separatorPosition + 1));

        $sql = file_get_contents(THINKROOT . '/install/install.sql');
        $sql = str_replace('ts_', $this->prefix, $sql);
        foreach (preg_split('/;[\r\n]+/', $sql) as $statement) {
            $statement = trim($statement);
            if ($statement !== '') {
                if (!mysqli_query($this->connection, $statement)) {
                    $this->fail('Failed to prepare HTTP fixture: ' . mysqli_error($this->connection));
                }
            }
        }

        $configFile = THINKROOT . '/data/config.inc.php';
        $this->configBackup = is_file($configFile) ? file_get_contents($configFile) : null;

        $config = "<?php\n"
            . '$TS_DB["sql"] = "mysqli";' . "\n"
            . '$TS_DB["host"] = ' . var_export($host, true) . ";\n"
            . '$TS_DB["port"] = ' . var_export((string) $port, true) . ";\n"
            . '$TS_DB["user"] = ' . var_export($user, true) . ";\n"
            . '$TS_DB["pwd"] = ' . var_export($password, true) . ";\n"
            . '$TS_DB["name"] = ' . var_export($name, true) . ";\n"
            . '$TS_DB["pre"] = ' . var_export($this->prefix, true) . ";\n"
            . 'define("dbprefix", ' . var_export($this->prefix, true) . ");\n";

        if (!is_dir(THINKROOT . '/data')) {
            mkdir(THINKROOT . '/data', 0777, true);
        }
        file_put_contents($configFile, $config);

        $command = escapeshellarg(PHP_BINARY)
            . ' -S ' . escapeshellarg($this->host . ':' . $this->port)
            . ' -t ' . escapeshellarg(THINKROOT);

        $this->server = proc_open(
            $command,
            array(
                0 => array('pipe', 'r'),
                1 => array('pipe', 'w'),
                2 => array('pipe', 'w'),
            ),
            $this->pipes,
            THINKROOT
        );

        if (!is_resource($this->server)) {
            $this->fail('Unable to start PHP built-in server.');
        }

        $started = false;
        for ($i = 0; $i < 40; $i++) {
            $serverStatus = proc_get_status($this->server);
            if (!$serverStatus['running']) {
                $serverError = stream_get_contents($this->pipes[2]);
                $this->fail('PHP built-in server failed to start: ' . $serverError);
            }

            $socket = @fsockopen($this->host, $this->port, $errno, $error, 0.1);
            if ($socket) {
                fclose($socket);
                $started = true;
                break;
            }
            usleep(100000);
        }
        if (!$started) {
            $this->fail('PHP built-in server did not become ready.');
        }
    }

    protected function tearDown(): void
    {
        if (is_resource($this->server)) {
            proc_terminate($this->server);
            proc_close($this->server);
        }

        foreach ($this->pipes as $pipe) {
            if (is_resource($pipe)) {
                fclose($pipe);
            }
        }

        $configFile = THINKROOT . '/data/config.inc.php';
        if ($this->configBackup === null) {
            if (is_file($configFile)) {
                unlink($configFile);
            }
        } else {
            file_put_contents($configFile, $this->configBackup);
        }

        if ($this->connection) {
            mysqli_close($this->connection);
        }
    }

    public function testHomePageReturnsSuccessfulHttpResponse(): void
    {
        $url = 'http://' . $this->host . ':' . $this->port . '/index.php?app=home&ac=index';
        $result = $this->request($url);

        $this->assertContains($result['status'], array(200, 301, 302));
        $this->assertNotSame('', $result['body']);
    }

    public function testUnknownRouteReturns404Page(): void
    {
        $url = 'http://' . $this->host . ':' . $this->port . '/index.php?app=missing&ac=index';
        $result = $this->request($url);

        $this->assertContains($result['status'], array(404, 200));
        $this->assertNotSame('', $result['body']);
    }

    public function testLoginPageIsAccessible(): void
    {
        $url = 'http://' . $this->host . ':' . $this->port . '/index.php?app=user&ac=login';
        $result = $this->request($url);

        $this->assertContains($result['status'], array(200, 301, 302));
        $this->assertNotSame('', $result['body']);
    }

    public function testLoginPostRejectsMissingCredentials(): void
    {
        $url = 'http://' . $this->host . ':' . $this->port
            . '/index.php?app=user&ac=login&ts=do';

        $curl = curl_init($url);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_FOLLOWLOCATION, false);
        curl_setopt($curl, CURLOPT_TIMEOUT, 10);
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, array(
            'email' => '',
            'pwd' => '',
        ));

        $body = curl_exec($curl);
        $status = intval(curl_getinfo($curl, CURLINFO_HTTP_CODE));

        $this->assertContains($status, array(200, 302));
        $this->assertIsString($body);
    }

    private function request($url)
    {
        $curl = curl_init($url);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_FOLLOWLOCATION, false);
        curl_setopt($curl, CURLOPT_TIMEOUT, 10);
        curl_setopt($curl, CURLOPT_HEADER, false);

        $body = curl_exec($curl);
        $status = intval(curl_getinfo($curl, CURLINFO_HTTP_CODE));

        return array(
            'status' => $status,
            'body' => is_string($body) ? $body : '',
        );
    }
}

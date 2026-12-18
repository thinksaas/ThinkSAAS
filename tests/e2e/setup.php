<?php

$root = dirname(__DIR__, 2);
$host = getenv('THINKSAAS_TEST_DB_HOST') ?: '127.0.0.1';
$port = intval(getenv('THINKSAAS_TEST_DB_PORT') ?: '3306');
$user = getenv('THINKSAAS_TEST_DB_USER') ?: 'root';
$password = getenv('THINKSAAS_TEST_DB_PASSWORD') ?: '';
$name = getenv('THINKSAAS_TEST_DB_NAME') ?: 'thinksaas_test';
$prefix = getenv('THINKSAAS_TEST_DB_PREFIX') ?: 'ts_test_';

$mysqli = mysqli_connect($host, $user, $password, $name, $port);
if (!$mysqli) {
    fwrite(STDERR, 'Database setup failed: ' . mysqli_connect_error() . PHP_EOL);
    exit(1);
}
mysqli_set_charset($mysqli, 'utf8mb4');

$sql = file_get_contents($root . '/install/install.sql');
$sql = str_replace('ts_', $prefix, $sql);

foreach (preg_split('/;[\r\n]+/', $sql) as $statement) {
    $statement = trim($statement);
    if ($statement === '') {
        continue;
    }
    if (!mysqli_query($mysqli, $statement)) {
        fwrite(STDERR, 'Install SQL failed: ' . mysqli_error($mysqli) . PHP_EOL);
        exit(1);
    }
}
mysqli_close($mysqli);

$config = "<?php\n"
    . '$TS_DB["sql"]="mysqli";' . "\n"
    . '$TS_DB["host"]=' . var_export($host, true) . ";\n"
    . '$TS_DB["port"]=' . var_export((string) $port, true) . ";\n"
    . '$TS_DB["user"]=' . var_export($user, true) . ";\n"
    . '$TS_DB["pwd"]=' . var_export($password, true) . ";\n"
    . '$TS_DB["name"]=' . var_export($name, true) . ";\n"
    . '$TS_DB["pre"]=' . var_export($prefix, true) . ";\n"
    . 'define("dbprefix",' . var_export($prefix, true) . ");\n";

if (!is_dir($root . '/data')) {
    mkdir($root . '/data', 0777, true);
}
file_put_contents($root . '/data/config.inc.php', $config);

echo "E2E database and configuration ready.\n";

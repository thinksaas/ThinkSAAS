<?php

use PHPUnit\Framework\TestCase;

final class CliTest extends TestCase
{
    private function runCli(array $arguments)
    {
        $root = dirname(__DIR__, 2);
        $command = array_merge(array(PHP_BINARY, $root . '/bin/ts'), $arguments);
        $pipes = array();
        $process = proc_open(
            $command,
            array(
                0 => array('pipe', 'r'),
                1 => array('pipe', 'w'),
                2 => array('pipe', 'w'),
            ),
            $pipes,
            $root
        );

        if (!is_resource($process)) {
            $this->fail('Unable to start ThinkSAAS CLI');
        }

        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        return array(
            'exitCode' => $exitCode,
            'stdout' => $stdout,
            'stderr' => $stderr,
        );
    }

    public function testVersionCommand(): void
    {
        $result = $this->runCli(array('version'));

        $this->assertSame(0, $result['exitCode']);
        $this->assertStringStartsWith('  _____', $result['stdout']);
        $this->assertStringContainsString('ThinkSAAS Microkernel & Extension CLI Toolchain', $result['stdout']);
        $this->assertStringContainsString('[Version ', $result['stdout']);
        $this->assertStringNotContainsString("\033[", $result['stdout']);
        $this->assertSame('', $result['stderr']);
    }

    public function testHelpCommand(): void
    {
        $result = $this->runCli(array('help'));

        $this->assertSame(0, $result['exitCode']);
        $this->assertStringContainsString('ThinkSAAS 极客命令行工具', $result['stdout']);
        $this->assertStringContainsString('db:seed --yes', $result['stdout']);
    }

    public function testJsonHelpReturnsValidJson(): void
    {
        $result = $this->runCli(array('help', '--json'));

        $this->assertSame(0, $result['exitCode']);
        $data = json_decode($result['stdout'], true);
        $this->assertIsArray($data);
        $this->assertSame(1, $data['status']);
        $this->assertContains('doctor', $data['data']['commands']);
        $this->assertContains('db:seed', $data['data']['commands']);
    }

    public function testDbSeedRequiresExplicitEnvironmentOptIn(): void
    {
        $previous = getenv('THINKSAAS_ALLOW_DEMO_SEED');
        putenv('THINKSAAS_ALLOW_DEMO_SEED=0');
        try {
            $result = $this->runCli(array('db:seed', '--yes', '--json'));
        } finally {
            if ($previous === false) {
                putenv('THINKSAAS_ALLOW_DEMO_SEED');
            } else {
                putenv('THINKSAAS_ALLOW_DEMO_SEED=' . $previous);
            }
        }

        $this->assertSame(1, $result['exitCode']);
        $data = json_decode($result['stdout'], true);
        $this->assertSame(0, $data['status']);
        $this->assertStringContainsString('THINKSAAS_ALLOW_DEMO_SEED', $data['message']);
        $this->assertStringContainsString("\$env:THINKSAAS_ALLOW_DEMO_SEED = '1'", $data['message']);
        $this->assertStringContainsString('php bin/ts db:seed --yes', $data['message']);
        $this->assertStringContainsString('Remove-Item Env:\\THINKSAAS_ALLOW_DEMO_SEED', $data['message']);
    }

    public function testDbSeedRequiresConfirmationFlag(): void
    {
        $previous = getenv('THINKSAAS_ALLOW_DEMO_SEED');
        putenv('THINKSAAS_ALLOW_DEMO_SEED=1');
        try {
            $result = $this->runCli(array('db:seed', '--json'));
        } finally {
            if ($previous === false) {
                putenv('THINKSAAS_ALLOW_DEMO_SEED');
            } else {
                putenv('THINKSAAS_ALLOW_DEMO_SEED=' . $previous);
            }
        }

        $this->assertSame(1, $result['exitCode']);
        $data = json_decode($result['stdout'], true);
        $this->assertSame(0, $data['status']);
        $this->assertStringContainsString('--yes', $data['message']);
    }

    public function testAppListCommand(): void
    {
        $result = $this->runCli(array('app:list'));

        $this->assertSame(0, $result['exitCode']);
        $this->assertStringContainsString('article', $result['stdout']);
        $this->assertStringContainsString('topic', $result['stdout']);
    }

    public function testServeReportsUnavailableAddress(): void
    {
        $result = $this->runCli(array('serve', '--host=invalid.invalid'));

        $this->assertSame(1, $result['exitCode']);
        $this->assertStringContainsString('无法监听 invalid.invalid:8080', $result['stderr']);
        $this->assertStringContainsString('--port=8081', $result['stderr']);
        $this->assertStringNotContainsString('Starting ThinkSAAS', $result['stdout']);
    }

    public function testServeRejectsPortOutsideValidRange(): void
    {
        $result = $this->runCli(array('serve', '--port=65536'));

        $this->assertSame(1, $result['exitCode']);
        $this->assertStringContainsString('端口必须在 1 到 65535 之间', $result['stderr']);
    }
}

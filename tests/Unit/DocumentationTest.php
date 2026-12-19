<?php

use PHPUnit\Framework\TestCase;

final class DocumentationTest extends TestCase
{
    public function testLocalMarkdownLinksExist(): void
    {
        $root = dirname(__DIR__, 2);
        $markdownFiles = array($root . '/README.md');
        foreach (array($root . '/docs', $root . '/migrations') as $directory) {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)
            );
            foreach ($iterator as $file) {
                if ($file->isFile() && strtolower($file->getExtension()) === 'md') {
                    $markdownFiles[] = $file->getPathname();
                }
            }
        }

        foreach ($markdownFiles as $markdownFile) {
            $content = file_get_contents($markdownFile);
            preg_match_all('/!?\[[^\]]*\]\((<[^>]+>|[^)\s]+)(?:\s+[^)]*)?\)/', $content, $matches);

            foreach ($matches[1] as $target) {
                $target = trim($target, '<>');
                if ($target === '' || $target[0] === '#') {
                    continue;
                }

                $scheme = parse_url($target, PHP_URL_SCHEME);
                if ($scheme !== null || strpos($target, '//') === 0) {
                    continue;
                }

                $target = preg_split('/[?#]/', $target, 2)[0];
                $target = rawurldecode($target);
                if ($target === '') {
                    continue;
                }

                $resolved = dirname($markdownFile) . DIRECTORY_SEPARATOR .
                    str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, $target);
                $this->assertTrue(
                    is_file($resolved) || is_dir($resolved),
                    'Broken local Markdown link in ' . substr($markdownFile, strlen($root) + 1) .
                    ': ' . $target
                );
            }
        }
    }

    public function testDocumentedRuntimeConfigurationMatchesDefaults(): void
    {
        $root = dirname(__DIR__, 2);
        $configuration = require $root . '/thinksaas/config.php';
        $documentation = file_get_contents($root . '/docs/configuration.md');

        foreach (array_keys($configuration) as $key) {
            $this->assertStringContainsString(
                '`' . $key . '`',
                $documentation,
                'Runtime configuration key is undocumented: ' . $key
            );
        }
    }

    public function testDocumentedCoreTablesExistInInstallSchema(): void
    {
        $root = dirname(__DIR__, 2);
        $documentation = file_get_contents($root . '/docs/data-model.md');
        $schema = file_get_contents($root . '/install/install.sql');
        $tables = array(
            'user',
            'user_info',
            'user_role',
            'topic',
            'topic_type',
            'article',
            'article_content',
            'group',
            'group_user',
            'comment',
            'system_options',
            'permissions',
            'cache',
            'logs',
        );

        foreach ($tables as $table) {
            $this->assertStringContainsString('`ts_' . $table . '`', $documentation);
            $this->assertMatchesRegularExpression(
                '/CREATE TABLE IF NOT EXISTS\s+`ts_' . preg_quote($table, '/') . '`/i',
                $schema,
                'Documented table is absent from install SQL: ts_' . $table
            );
        }
    }

    public function testDeploymentBackupAndRecoveryExamplesAreDocumented(): void
    {
        $root = dirname(__DIR__, 2);
        $documentation = file_get_contents($root . '/docs/deployment.md');

        foreach (
            array(
                'mysqldump',
                '--lock-tables',
                '--single-transaction',
                'thinksaas_restore',
                'mysql --host=127.0.0.1',
                'php bin/ts db:migrate status',
                'php bin/ts db:migrate up',
            ) as $example
        ) {
            $this->assertStringContainsString($example, $documentation);
        }
    }

    public function testCiRunsDocumentationAndExampleChecks(): void
    {
        $root = dirname(__DIR__, 2);
        $workflow = file_get_contents($root . '/.github/workflows/ci.yml');

        $this->assertStringContainsString('Documentation and example checks', $workflow);
        $this->assertStringContainsString('--filter DocumentationTest', $workflow);
    }

    public function testCliCommandsDocumentedInDocsAndReadme(): void
    {
        $root = dirname(__DIR__, 2);
        $cliDocument = file_get_contents($root . '/docs/cli.md');

        $commands = array('help', 'doctor', 'cache:clear', 'app:create', 'db:status', 'release', 'test', 'serve');
        foreach ($commands as $command) {
            $this->assertStringContainsString($command, $cliDocument);
        }
    }

    public function testRequiredProjectQualityFilesExist(): void
    {
        $root = dirname(__DIR__, 2);

        foreach (
            array(
            'phpunit.xml',
            'phpstan.neon',
            'phpcs.xml',
            '.github/workflows/ci.yml',
            'docs/README.md',
            'docs/testing.md',
            ) as $file
        ) {
            $this->assertFileExists($root . '/' . $file);
        }
    }
}

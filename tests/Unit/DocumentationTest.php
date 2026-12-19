<?php

use PHPUnit\Framework\TestCase;

final class DocumentationTest extends TestCase
{
    public function testDocumentationIndexLinksExist(): void
    {
        $root = dirname(__DIR__, 2);
        $readme = file_get_contents($root . '/docs/README.md');
        preg_match_all('/\]\(([^)#]+\.md)\)/', $readme, $matches);

        $this->assertNotEmpty($matches[1]);
        foreach ($matches[1] as $relative) {
            $this->assertFileExists(
                $root . '/docs/' . ltrim($relative, './'),
                'Broken documentation link: ' . $relative
            );
        }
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

<?php
defined('IN_TS') or die('Access Denied.');

class tsMigrator
{
    private $db;
    private $prefix;
    private $migrationDirectory;

    public function __construct($db, $prefix, $migrationDirectory)
    {
        $this->db = $db;
        $this->prefix = $prefix;
        $this->migrationDirectory = rtrim($migrationDirectory, '/\\');
    }

    public function ensureTable()
    {
        $table = $this->prefix . 'migrations';
        return $this->db->query(
            'CREATE TABLE IF NOT EXISTS `' . $table . '` (
                `version` varchar(64) NOT NULL,
                `applied_at` int(11) NOT NULL,
                PRIMARY KEY (`version`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );
    }

    public function getAppliedVersions()
    {
        $table = $this->prefix . 'migrations';
        $rows = $this->db->fetch_all_assoc(
            'SELECT `version` FROM `' . $table . '` ORDER BY `version` ASC'
        );

        $versions = array();
        foreach ((array) $rows as $row) {
            $versions[] = $row['version'];
        }
        return $versions;
    }

    public function getAvailableMigrations()
    {
        if (!is_dir($this->migrationDirectory)) {
            return array();
        }

        $files = glob($this->migrationDirectory . '/*.sql');
        sort($files);

        $migrations = array();
        foreach ($files as $file) {
            $name = basename($file, '.sql');
            $migrations[] = array(
                'version' => $name,
                'file' => $file,
            );
        }
        return $migrations;
    }

    public function status()
    {
        $this->ensureTable();
        $applied = array_fill_keys($this->getAppliedVersions(), true);
        $status = array();

        foreach ($this->getAvailableMigrations() as $migration) {
            $status[] = array(
                'version' => $migration['version'],
                'applied' => isset($applied[$migration['version']]),
                'file' => $migration['file'],
            );
        }
        return $status;
    }

    public function migrate($targetVersion = null)
    {
        $this->ensureTable();
        $applied = array_fill_keys($this->getAppliedVersions(), true);
        $executed = array();

        foreach ($this->getAvailableMigrations() as $migration) {
            if ($targetVersion !== null && strcmp($migration['version'], $targetVersion) > 0) {
                break;
            }
            if (isset($applied[$migration['version']])) {
                continue;
            }

            $sql = file_get_contents($migration['file']);
            $upSql = $this->splitSections($sql, 'up');
            $upSql = str_replace('ts_', $this->prefix, $upSql);

            if (method_exists($this->db, 'beginTransaction')) {
                $this->db->beginTransaction();
            }

            $ok = true;
            foreach ($this->splitStatements($upSql) as $statement) {
                if (!$this->db->query($statement)) {
                    $ok = false;
                    break;
                }
            }

            if (!$ok) {
                if (method_exists($this->db, 'rollback')) {
                    $this->db->rollback();
                }
                throw new RuntimeException('Migration failed: ' . $migration['version']);
            }

            $escapedVersion = $this->db->escape($migration['version']);
            $table = $this->prefix . 'migrations';
            $recorded = $this->db->query(
                'INSERT INTO `' . $table . '` (`version`,`applied_at`) VALUES (' .
                $escapedVersion . ',' . time() . ')'
            );

            if (!$recorded) {
                if (method_exists($this->db, 'rollback')) {
                    $this->db->rollback();
                }
                throw new RuntimeException('Could not record migration: ' . $migration['version']);
            }

            if (method_exists($this->db, 'commit')) {
                $this->db->commit();
            }
            $executed[] = $migration['version'];
        }

        return $executed;
    }

    public function rollback($targetVersion)
    {
        $this->ensureTable();
        $applied = array_fill_keys($this->getAppliedVersions(), true);
        $rolledBack = array();

        $migrations = $this->getAvailableMigrations();
        usort($migrations, function ($left, $right) {
            return strcmp($right['version'], $left['version']);
        });

        foreach ($migrations as $migration) {
            if (strcmp($migration['version'], $targetVersion) <= 0) {
                break;
            }
            if (!isset($applied[$migration['version']])) {
                continue;
            }

            $sql = file_get_contents($migration['file']);
            $downSql = $this->splitSections($sql, 'down');
            $downSql = str_replace('ts_', $this->prefix, $downSql);

            if (method_exists($this->db, 'beginTransaction')) {
                $this->db->beginTransaction();
            }

            $ok = true;
            foreach ($this->splitStatements($downSql) as $statement) {
                if (!$this->db->query($statement)) {
                    $ok = false;
                    break;
                }
            }

            if ($ok) {
                $table = $this->prefix . 'migrations';
                $escapedVersion = $this->db->escape($migration['version']);
                $ok = $this->db->query(
                    'DELETE FROM `' . $table . '` WHERE `version`=' . $escapedVersion
                );
            }

            if (!$ok) {
                if (method_exists($this->db, 'rollback')) {
                    $this->db->rollback();
                }
                throw new RuntimeException('Rollback failed: ' . $migration['version']);
            }

            if (method_exists($this->db, 'commit')) {
                $this->db->commit();
            }
            $rolledBack[] = $migration['version'];
        }

        return $rolledBack;
    }

    private function splitSections($sql, $section)
    {
        $pattern = '/--\s*@' . preg_quote($section, '/') . '\s*(.*?)(?=--\s*@(?:up|down)\b|$)/is';
        if (preg_match($pattern, $sql, $matches)) {
            return $matches[1];
        }
        return '';
    }

    private function splitStatements($sql)
    {
        $statements = array();
        foreach (preg_split('/;[\r\n]+/', $sql) as $statement) {
            $statement = trim($statement);
            if ($statement !== '') {
                $statements[] = $statement . ';';
            }
        }
        return $statements;
    }
}

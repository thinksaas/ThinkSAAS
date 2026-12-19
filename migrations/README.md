# ThinkSAAS 数据库迁移

迁移由 `php bin/ts db:migrate` 执行。迁移文件按文件名升序排列，并由 `data/config.inc.php` 提供数据库连接；命令不会读取 PHPUnit 的 `THINKSAAS_TEST_DB_*` 环境变量。

## 文件命名与格式

新增 `YYYYMMDD_NNNN_description.sql` 文件，例如：

```text
migrations/20261219_0002_add_article_flag.sql
```

每个文件必须包含 `-- @up` 和 `-- @down` 两段。SQL 表名使用字面量 `ts_` 前缀，执行器会将文件中的 `ts_` 替换成当前配置的数据库表前缀；不要写 `{prefix}`，也避免在非表名内容中放入 `ts_` 字符串。

```sql
-- @up
ALTER TABLE `ts_article`
  ADD COLUMN `example_flag` tinyint(1) NOT NULL DEFAULT 0;

-- @down
ALTER TABLE `ts_article`
  DROP COLUMN `example_flag`;
```

语句应以分号结束，并将下一条 SQL 或段标记放在新行。`@down` 必须能撤销 `@up` 的结构变更；如果数据无法无损恢复，应在迁移说明中明确影响和恢复方案。

仓库现有样例位于 [20261219_0001_example.sql](20261219_0001_example.sql)，会创建 `ts_migration_example` 表。该文件是迁移目录中的实际文件，执行全部待迁移项时也会被执行；部署前先检查 `status` 输出，切勿把示例迁移误当成只存在于文档中的伪代码。

## 本地端到端流程

使用可丢弃的 MySQL 8 测试数据库。在运行命令的工作区中，将 `data/config.inc.php` 指向该测试库，并先备份原文件；迁移 CLI 使用的正是此配置。

```bash
php bin/ts db:migrate status
php bin/ts db:migrate up
php bin/ts db:migrate status
```

首次执行 `status` 会创建迁移记录表，所以它不是严格只读命令。`up` 会执行所有未应用的迁移；如需限制执行范围，可用 `--target=<version>`。

验证某次迁移的回滚时，应只在专用测试库执行。`rollback --target=<version>` 保留目标版本及之前的迁移，回滚所有更晚的已应用迁移：

```bash
php bin/ts db:migrate rollback --target=20261218_9999
php bin/ts db:migrate status
```

回滚会执行各迁移文件的 `@down` SQL，可能删除表或字段。MySQL DDL 可能隐式提交，不能假设事务一定能恢复所有部分失败；生产迁移前必须备份数据库、审核 SQL，并准备恢复方案。

## 自动化测试

[MigrationIntegrationTest.php](../tests/Integration/MigrationIntegrationTest.php) 使用 `THINKSAAS_TEST_DB_*` 配置的独立数据库和临时迁移目录，验证状态、升级、表前缀替换与回滚。运行完整 PHPUnit 测试的方法见[测试规范](../docs/testing.md)。

已应用的迁移不得修改；后续变更应新增迁移文件。部署记录、备份、上线检查和失败恢复仍由发布流程负责，迁移工具不会替代审批或备份。

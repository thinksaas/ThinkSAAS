# 数据库与升级规范

## 数据库配置

主数据库配置由安装程序写入 `data/config.inc.php`：

```php
$TS_DB['host'];
$TS_DB['port'];
$TS_DB['user'];
$TS_DB['pwd'];
$TS_DB['name'];
$TS_DB['pre'];
define('dbprefix', $TS_DB['pre']);
```

生产环境不要提交 `data/config.inc.php` 或在文档中记录真实密码。

数据库连接类位于 [`thinksaas/mysqli.php`](../thinksaas/mysqli.php)，字符集会设置为 `utf8mb4`。

## 表命名

- 表名使用小写下划线。
- 默认表前缀为 `ts_`。
- 查询使用 `dbprefix` 或 `tsApp` 方法拼接表名。
- 主键推荐使用 `<表名>id` 或模块中已有约定。
- 状态字段应明确数值含义，禁止使用散乱布尔值。
- 时间字段应统一为整数时间戳或明确的日期字段。

## 安装结构

完整初始结构位于 [`install/install.sql`](../install/install.sql)。主要表域：

- 用户：`ts_user`、`ts_user_info`、`ts_user_role`、`ts_user_score`
- 小组：`ts_group`、`ts_group_user`、`ts_group_cate`
- 话题：`ts_topic`、`ts_topic_photo`、`ts_topic_type`
- 文章：`ts_article`、`ts_article_content`
- 评论：`ts_comment`
- 消息：`ts_message`
- 标签：`ts_tag` 及各对象索引表
- 缓存：`ts_cache`
- 系统：`ts_system_options`、`ts_permissions`、`ts_logs`

## 查询规范

优先使用：

```php
$record = $new['demo']->find('demo', array(
    'demoid' => tsIntval($id),
));
```

数组条件会由 `tsApp::escape()` 转义。使用字符串条件时必须自行确认安全性，禁止直接拼接用户输入。

列表查询应明确：

- 页大小
- 排序字段
- 是否审核
- 是否软删除
- 最多返回条数

禁止在循环中重复查询相同的用户、分类、图片和小组记录。

## 缓存

数据库缓存通过 [`tsMySqlCache`](../thinksaas/tsMySqlCache.php) 使用 `ts_cache` 表。

缓存分为：

- 配置缓存
- APP 配置缓存
- 权限缓存
- 插件列表缓存
- 模板编译缓存
- 文件或 Redis Session 缓存

修改配置、权限或插件启用状态时，必须同步清理对应缓存和本地 PHP 文件。

## 升级规范

当前版本号位于 [`upgrade/version.php`](../upgrade/version.php)。升级入口位于 [`upgrade/index.php`](../upgrade/index.php)。

新增数据库升级时应包含：

1. 目标版本号。
2. 需要执行的 SQL。
3. 新增、修改或删除字段说明。
4. 数据转换方式。
5. 是否幂等可重复执行。
6. 回滚方式或回滚数据。
7. 升级前备份提示。
8. 升级失败检查和日志。

项目已提供独立迁移目录、迁移执行器和 CLI 命令。新版本数据库变更应新增迁移文件，不要修改已发布的迁移或直接改写历史安装 SQL。文件格式、命名和可复制执行流程见[数据库迁移说明](../migrations/README.md)。

升级流程：

1. 备份数据库和 `data/`、`uploadfile/`。
2. 检查目标版本和 PHP 环境。
3. 确认 `data/config.inc.php` 指向目标数据库，先运行 `php bin/ts db:migrate status`，再经审批运行 `php bin/ts db:migrate up`。
4. 清理配置、模板和插件缓存。
5. 检查登录、发布、评论、后台和插件页面。
6. 验证失败时恢复备份。

`db:migrate` 使用 `data/config.inc.php` 的数据库连接；不会读取 PHPUnit 的 `THINKSAAS_TEST_DB_*` 环境变量。迁移命令前务必核对配置指向，特别是执行 `up` 或 `rollback` 前。

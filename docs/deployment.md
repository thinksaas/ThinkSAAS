# 部署与运维规范

本文面向 ThinkSAAS 当前的单实例部署。具体 Web Server、域名、证书、文件系统和云存储策略由部署环境决定；以下流程不假定项目内置维护模式、原子发布或自动化恢复工具。

## 部署目录

部署前确认：

- `data/` 可写但不可被客户端直接执行或下载。
- `cache/` 可写。
- `uploadfile/` 可写并禁止 PHP 执行。
- `tslogs/` 可写且不可公开访问。
- `install/` 部署完成后应限制或删除。
- `public/` 和主题目录应可由 Web Server 读取。
- Web Server 文档根目录应指向项目根目录，且禁止下载 `.env`、备份文件、配置文件及日志。
- `vendor/` 需与 `composer.lock` 匹配；生产环境不要安装 Composer 开发依赖。

`data/config.inc.php` 含数据库凭据，应限制为 PHP 进程可读、不可由 HTTP 下载。生产部署包不要携带开发机的 `data/config.inc.php` 或测试数据。

## Apache

根目录包含 `.htaccess`，部署时应确认：

- Apache 已启用 URL 重写模块。
- 虚拟主机允许读取根目录 `.htaccess`。
- 目录级别允许后端脚本写入必要目录。
- 静态资源目录不被反向代理或伪静态规则拦截。

## Nginx

项目提供 `nginx.htaccess` 作为参考。部署时应将 URL 重写规则转为实际 Nginx `location` 配置，并限制：

- `data/`
- `cache/`
- `tslogs/`
- `install/`
- 用户上传目录中的脚本执行

## PHP 配置

建议：

- 关闭生产环境错误输出。
- 设置合理的 `memory_limit` 和执行时间。
- 明确 `post_max_size` 和 `upload_max_filesize`。
- 使用兼容的 MySQLi 扩展。
- 配置时区。
- Session 与 Redis 配置保持一致。

## 缓存与模板

部署后需要检查：

- 模板缓存是否可写。
- `ts_cache` 是否可读写。
- 配置缓存是否已更新。
- 插件缓存是否已更新。
- 模板旧缓存是否被自动或手工清理。

多机部署应共享或一致处理：

- Session
- 用户自动登录 Cookie
- Redis/Memcache
- 上传目录
- 模板缓存
- 配置缓存

## 备份

升级、迁移或切换版本前，在应用停止写入或进入维护窗口后至少备份：

- 数据库
- `data/config.inc.php` 及必要的非缓存业务文件
- `uploadfile/`
- 自定义主题、APP、插件以及本地改动
- Composer lock 文件及 vendor 状态
- 当前可回滚的发布包/代码版本及 Web Server 配置

数据库备份需包含表结构和数据。安装 SQL 中大量历史表使用 MyISAM；为得到一致备份，维护窗口内使用 `mysqldump` 的表锁（不要加 `--single-transaction`，该选项不能为 MyISAM 提供一致快照）。以下命令使用 `-p` 交互输入密码，备份文件应写在 Web 根目录之外，并设置仅运维账号可读：

```bash
mysqldump --host=127.0.0.1 --port=3306 --user=thinksaas --password \
  --default-character-set=utf8mb4 --lock-tables --routines --triggers \
  thinksaas > /secure-backup/thinksaas-20261219-1900.sql
```

配置项示例中 `--password` 不带密码值，会提示交互输入。不要把密码直接追加到命令行或写入 shell history。通过数据库服务商快照备份时，也应确认涵盖所有表引擎并记录备份时间点。

在 Linux 上可单独备份配置、上传和自定义资源；按部署实际路径调整目录清单：

```bash
tar -czf /secure-backup/thinksaas-files-20261219-1900.tar.gz \
  data/config.inc.php uploadfile theme app plugins .htaccess
```

若某目录不存在，从命令中移除该路径；`data/` 中可能含密钥和会话等敏感文件，备份必须加密/限权并按安全策略保留。缓存可以重建，不应以缓存归档替代配置或上传文件备份。

备份后至少核对 SQL 文件非空、文件归档可列出，并定期在隔离数据库验证恢复。备份任务成功不等于已验证可恢复。

## 发布步骤

1. 在预发布环境安装目标代码，核对 PHP >= 8.1、MySQL >= 8.0、扩展和 Composer 锁文件。
2. 运行完整测试/质量门禁；审查迁移 SQL 和实际部署差异。
3. 确认可回滚代码、数据库备份、`data/config.inc.php`、上传目录及自定义 APP/插件/主题均有可用副本。
4. 在负载均衡、反向代理或 Web Server 层启用维护窗口/停止写请求；ThinkSAAS 本身不提供这里所述的通用维护开关。
5. 部署代码时保留目标环境的配置、上传数据和自定义资源；不要把版本包中的默认/示例配置覆盖到生产。
6. 检查并确认 `data/config.inc.php` 指向预期生产数据库，再先运行 `php bin/ts db:migrate status`，经审批后运行 `php bin/ts db:migrate up`。
7. 核对运行目录权限，执行 `php bin/ts cache:clear` 清理模板编译缓存；该命令不清理数据库缓存或所有 `data/` 缓存。
8. 从外网和管理端验证首页、登录/退出、文章或话题读取、发布/评论、后台权限、上传、插件和静态资源；检查 PHP、Web Server、MySQL 日志。
9. 确认写入及队列/外部服务正常后关闭维护窗口，并记录版本、迁移状态、备份位置和验证结果。

## 日志

项目可能输出：

- MySQL 错误日志
- 慢 SQL 日志
- 用户行为日志
- 系统错误日志

生产环境应配置轮转、存储上限和脱敏规则。日志目录不得公开访问。

## 恢复与回滚

发生严重故障或数据异常时，先阻断写入并保存当前日志和故障现场。不要在未确认目标数据库、备份时间点或用户数据影响前反复执行迁移。恢复完整备份会丢弃该备份之后的写入；需要保留这些写入时，应先做数据比对/恢复演练并制定单独方案。

推荐通过恢复到**新数据库**验证，而不是直接覆盖生产库：

1. 在 Web Server/反向代理层停止写请求，记录故障时间和当前发布版本。
2. 从备份恢复到一个新建的空 MySQL 数据库。运维账号需有创建数据库权限；应用账号需要新库的最小必要访问权限。
3. Linux 恢复示例（目标数据库必须是新建的空库）：

   ```bash
   mysql --host=127.0.0.1 --port=3306 --user=thinksaas --password \
     thinksaas_restore < /secure-backup/thinksaas-20261219-1900.sql
   ```

4. 检查恢复库表数量、关键业务表和抽样数据；恢复对应时间点的 `uploadfile/`、自定义主题/插件/APP，并备份当前 `data/config.inc.php` 后切换到已验证的新库。
5. 恢复与数据库状态兼容的上一版本代码和部署配置；不要混用已升级的 schema 与无法兼容它的旧代码。
6. 清理可重建的模板缓存，验证登录、读取、写入、上传和后台；确认健康后恢复流量。
7. 保留故障库和备份用于调查，记录数据时间点、执行操作和剩余影响；确认后再按运维保留策略处理旧库。

若已验证迁移可安全逆向，也可以对目标库执行 `php bin/ts db:migrate rollback --target=<保留的迁移版本>`。反向迁移可能丢弃新增字段/表中的数据；MySQL DDL 也可能无法整体事务回滚，因此它不替代数据库备份。CLI 使用当前工作区的 `data/config.inc.php`，执行前再次确认目标库。

通用代码/数据回滚清单：

1. 恢复上一份代码/发布包和 Web Server 配置。
2. 恢复经验证的数据库快照，或经审核执行反向迁移。
3. 恢复对应版本的配置、上传文件和自定义资源。
4. 重建模板缓存；仅恢复与当前版本兼容的缓存/配置文件。
5. 验证登录、读取和写入、发布、评论、上传、后台及插件。
6. 记录失败原因、恢复时间点、数据损失/重放情况和后续措施。

# 配置项参考

ThinkSAAS 配置分为运行时配置、站点后台选项和数据库连接三类。不要把它们混为一处修改，也不要提交含凭据的生产配置。

## 运行时配置：`thinksaas/config.php`

此文件返回运行时配置数组，入口 [index.php](../index.php) 将其加载为 `$TS_CF`。当前仓库默认项如下：

| 配置项 | 默认值/格式 | 用途与注意事项 |
| --- | --- | --- |
| `redis` | `tcp://127.0.0.1:6379`、host、port | Redis Session/相关 Redis 功能的连接信息；启用前确认服务可访问并限制网络来源。 |
| `memcache` | 空数组 | 配置 host、port 后才尝试连接 Memcache；需安装对应 PHP 扩展。 |
| `debug` | `true` | 调试错误报告；生产环境应关闭。核心入口仍显式设置 `display_errors`，上线时须核对 PHP-FPM/Web Server 错误输出策略。 |
| `hook` | `false` | 调试时输出已触发的 Hook 名称；普通生产请求保持关闭。 |
| `session` | 空字符串 | 默认 PHP Session 存储；设置为 `redis` 会用 `redis.tcp` 作为 Session 存储地址。 |
| `orm` | `false` | 可选 ORM 开关；启用前应验证应用兼容性及所需扩展。 |
| `sessionpath` | 未设置 | 可选自定义 Session 目录；启用前创建目录并确保 PHP 进程有权限。 |
| `logs` | `false` | ThinkSAAS 系统日志开关；启用后检查 `tslogs/` 写权限、访问限制、容量和轮转。 |
| `slowsqllogs` | `0` | 慢 SQL 阈值，单位秒；例如 `0.5` 表示记录超过 0.5 秒的查询。 |
| `subdomain` | 空数组 | 可选 APP 子域；配置 `domain` 和允许的 `app` 列表，并正确设置 DNS、Cookie 域及 Web Server。 |
| `appdomain` | 空数组 | 可选 APP 独立域名映射，例如 APP 名到域名；需同时配置 DNS 和 HTTPS 虚拟主机。 |
| `fileurl` | `url`、`dir` 均为空 | 可选静态文件域名和映射目录；只有域名已正确解析并指向文件目录后才能启用。 |
| `feed` | 各事件为空字符串 | 可配置用户、话题、文章等事件的 feed 模板数据；按实际消费点设置。 |
| `urllock` | 空字符串 | 可选访问域名锁定；设置后必须与正式请求的 `SERVER_NAME` 完全匹配，反向代理环境需先核实转发配置。 |
| `info` | 项目元信息 | 系统名称、项目地址、作者等元信息；代码注释标记为系统信息，不应当作站点标题/URL 的后台配置。 |

该表是对当前 [`thinksaas/config.php`](../thinksaas/config.php) 默认项的说明。配置变更后应在测试环境验证启动、登录、Session、URL 和日志；涉及配置/模板缓存时按运维流程检查缓存。不要把 Redis、SMTP、云存储或其他服务密钥写入文档、测试输出或提交记录。

## 数据库连接：`data/config.inc.php`

安装程序生成数据库连接文件，包含 MySQLi 驱动、主机、端口、用户名、密码、数据库名和表前缀。该文件属于环境机密配置：

- 不提交到 Git、不通过 issue/日志粘贴真实密码。
- 部署时使用目标环境独立数据库账号，限制其访问范围。
- 在运行 `php bin/ts db:migrate` 前检查该文件的数据库名和前缀；迁移命令使用这里的连接，不读取测试环境变量。
- 不要把测试库账号配置到正式站点，也不要把站点配置用于自动化测试。

配置结构和迁移注意事项见[数据库与升级规范](database-and-upgrade.md)。

## 站点后台选项

站点选项由数据库表 `ts_system_options` 保存，安装结构见 [`install/install.sql`](../install/install.sql)。后台选项页面通过 [`app/system/action/options.php`](../app/system/action/options.php) 管理大部分选项，站点基本资料也由 [`app/system/action/do.php`](../app/system/action/do.php) 更新。运行时核心从数据库缓存/生成的 `data/system_options.php` 读取选项。

常见选项按用途归类：

- **站点信息**：`site_title`、`site_subtitle`、`site_key`、`site_desc`、`site_url`、`site_email`、`site_icp`、`timezone`。
- **注册与访问**：`visitor`、`isinvite`、`isverify`、`isverifyphone`、`isface`、`isauthcode`、`istoken`、`publisher`、`isniming`。
- **发布与内容安全**：`pubtime`、`timeblank`、`isallowedit`、`isallowdelete`、`anti_word_type`、各 APP 自己的审核/发布选项。
- **外观与 URL**：`site_theme`、`site_urltype`、`logo`、`link_url`。
- **上传与存储**：`photo_size`、`photo_type`、`photo_check`、`photo_driver`、`attach_size`、`attach_type`、`file_upload_type`。
- **外部服务**：`alioss_*`、`is_weixin`/`weixin_*`、`is_vaptcha`/`vaptcha_*`。

具体选项以安装 SQL 和当前后台表单为准；不同版本的表单/安装项可能变化。保存选项时会重建数据库和文件缓存，URL 模式还可能写根目录 `.htaccess`。变更 URL、上传驱动、外部存储或身份验证选项前先备份并在预发布环境验证。

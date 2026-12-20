# ThinkSAAS 极客命令行工具

命令行入口位于 `bin/ts`，使用项目现有 PHP 和 Composer 环境，不需要额外框架。

## 基本用法

```bash
php bin/ts help
php bin/ts version
```

普通终端输出会先显示带项目版本号的 ThinkSAAS ASCII 横幅；交互终端支持时使用 ANSI 颜色，管道输出保持纯文本，设置 `NO_COLOR` 可禁用颜色。支持 `--json` 的命令会省略横幅，保证标准输出仍是可解析的 JSON。

在 Unix 环境完成可执行权限设置后，也可以直接运行：

```bash
./bin/ts help
```

## 环境检查

```bash
php bin/ts doctor
php bin/ts doctor --json
```

检查 PHP 版本、MySQLi、mbstring、Composer、数据库配置和主要目录权限。

## 缓存与模板

```bash
php bin/ts cache:clear
php bin/ts template:compile
```

`cache:clear` 只清理 `cache/template/` 下的模板编译文件，不会删除 Session、上传文件或数据库缓存。

## 查看模块

```bash
php bin/ts app:list
php bin/ts plugin:list
php bin/ts route:list
```

`route:list` 基于当前文件树列出可能的普通 Action 路径，不替代完整运行时路由解析。

## 创建 APP

```bash
php bin/ts app:create demo
```

名称必须以小写字母开头，只能包含小写字母、数字和下划线。目录已存在时不会覆盖。

生成的骨架包括：

- `app/demo/about.php`
- `app/demo/config.php`
- `app/demo/class.demo.php`
- `app/demo/action/index.php`
- `app/demo/html/index.html`
- `app/demo/js/`
- `app/demo/skin/`

生成后应补充数据库表、权限、模板和测试。

## 创建公共插件

```bash
php bin/ts plugin:create demo
```

生成：

- `plugins/pubs/demo/about.php`
- `plugins/pubs/demo/demo.php`

插件名约束与 APP 相同，已有目录不会被覆盖。

## 数据库状态

```bash
php bin/ts db:status
php bin/ts db:status --json
```

该命令只读取 `data/config.inc.php` 和建立只读连接，不打印数据库密码，不执行 SQL。

## 本机演示数据

```powershell
$env:THINKSAAS_ALLOW_DEMO_SEED = '1'
php bin/ts db:seed --yes
Remove-Item Env:\THINKSAAS_ALLOW_DEMO_SEED
```

`db:seed` 创建可重复使用的本机演示数据：5 个普通用户、2 个推荐小组、8 篇文章、12 个帖子、30 条评论、2 个推荐相册、8 张相册图片和 4 个关联到文章/帖子的话题标签，并生成文章/小组封面。重复运行会按稳定标识复用记录，不会清空表或删除其他数据；如果发现同名测试账号的密码与本机凭据不符，会停止而不会重置密码。业务表为 MyISAM，意外中断后可安全重跑补齐。

为了避免误写，命令必须同时提供 `--yes`、将 `THINKSAAS_ALLOW_DEMO_SEED` 显式设为 `1`，且数据库主机必须是 `localhost`、`127.0.0.1` 或 `::1`。不要对生产站点运行。

首次成功运行时会生成一组随机密码，供全部演示账号使用；完整账号和密码也会输出到终端。凭据保存在当前操作系统用户的应用配置目录（Windows 为 `%LOCALAPPDATA%\ThinkSAAS\test-seed\`），不写入项目仓库。账号均为普通用户，邮箱使用 `@example.test` 域名。`--json` 输出也包含密码，请妥善保管：

```powershell
$env:THINKSAAS_ALLOW_DEMO_SEED = '1'
php bin/ts db:seed --yes --json
Remove-Item Env:\THINKSAAS_ALLOW_DEMO_SEED
```

## 数据库迁移

```bash
php bin/ts db:migrate status
php bin/ts db:migrate up
php bin/ts db:migrate rollback --target=20261219_0000
```

`status` 会在首次运行时创建迁移记录表；`up` 按文件名排序执行所有待执行迁移。`rollback --target=<version>` 会回滚目标版本之后所有已应用迁移，目标版本本身保留。命令使用 `data/config.inc.php` 中的数据库连接。新建迁移前缀规则、完整示例和测试方式见[数据库迁移说明](../migrations/README.md)。生产迁移前必须备份数据库并核对配置目标。

## 测试

```bash
php bin/ts test
```

该命令封装 PHPUnit 配置，不会连接生产数据库。

## 生成 Release 安装包

```bash
php bin/ts release
php bin/ts release --output=dist
```

命令根据 `upgrade/version.php` 中的版本号生成 `dist/ThinkSAAS-v<版本号>.zip`，只打包 Git 已跟踪的项目文件；ZIP 内包含生产依赖，不包含 PHPUnit、测试代码、Node 开发依赖和本机数据库配置。构建需要 Git、Composer 和 PHP `zip` 扩展；Composer 安装生产依赖时需要可访问依赖源。构建失败时会返回非零退出码，不会保留不完整的 ZIP。

正式发布前请先完成测试并提交代码，再执行 `php bin/ts release`。打包目录默认为 `dist/`，也可以通过 `--output` 指定其他目录。解压后按 [安装说明](../INSTALL.TXT) 配置 Web 服务器、数据库和目录写权限。

## 本地开发服务器

```bash
php bin/ts serve
php bin/ts serve --host=127.0.0.1 --port=8081
```

默认监听 `127.0.0.1:8080`。如果端口已被占用或被系统保留，命令会报错并提示更换端口。项目不存在时仍使用 PHP 内置服务器，不用于正式生产环境。

## JSON 输出

支持的诊断和查询命令可以增加 `--json`：

```bash
php bin/ts doctor --json
php bin/ts app:list --json
php bin/ts db:status --json
php bin/ts route:list --json
```

JSON 输出适合脚本和后续桌面工具调用。

# 本地开发与质量门禁

本文按“准备环境、安装项目、运行测试、通过完整质量门禁”的顺序，提供一套可重复的本地流程。测试必须使用独立数据库，不能连接生产数据库。

## 1. 准备工具

- PHP CLI >= 8.1；与 CI 对齐时，分别用 PHP 8.1 和 8.5 验证
- MySQL >= 8.0
- Composer 2
- Node.js 20 和 npm（仅运行浏览器 E2E 测试需要）
- PHP 扩展：`mysqli`、`mbstring`、`gd`、`curl`、`zip`；Composer 还需要可用的 `openssl` 和 `fileinfo`

确认命令行使用的是预期 PHP，而不只是 Web Server 配置的 PHP：

```text
php -v
php --ini
php -m
composer --version
mysql --version
```

运行 E2E 时另外检查：

```text
node --version
npm --version
```

如 PHP 扩展未启用，请在当前 CLI 使用的 `php.ini` 中启用后重新检查。Windows 用户可在 PHPStudy 中确认 CLI PHP 版本及其 `php.ini`；Web PHP 与 CLI PHP 可能不是同一个版本。

## 2. 安装依赖并准备本地站点

在仓库根目录安装锁定的 Composer 依赖：

```bash
composer install --prefer-dist --no-interaction
composer check-platform-reqs
```

为本地站点、PHPUnit 和 E2E 分别创建专用数据库。以下 SQL 以 MySQL 8 为例；请替换示例密码，并用有权限创建数据库和用户的本地管理员执行一次：

```sql
CREATE DATABASE thinksaas_local CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE thinksaas_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE thinksaas_e2e CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE USER 'thinksaas_dev'@'127.0.0.1' IDENTIFIED BY 'replace-with-a-local-password';
GRANT ALL PRIVILEGES ON thinksaas_local.* TO 'thinksaas_dev'@'127.0.0.1';
GRANT ALL PRIVILEGES ON thinksaas_test.* TO 'thinksaas_dev'@'127.0.0.1';
GRANT ALL PRIVILEGES ON thinksaas_e2e.* TO 'thinksaas_dev'@'127.0.0.1';
```

启动本地开发服务器：

```bash
php bin/ts serve --host 127.0.0.1 --port 8080
```

浏览器访问 `http://127.0.0.1:8080/`，按安装页面填写 `thinksaas_local` 数据库连接信息。安装器会创建站点表并生成 `data/config.inc.php`。确认本地站点可以访问后再继续；不要把本地站点数据库用于自动化测试。

## 3. 配置 PHPUnit 测试数据库

在运行测试的同一个终端中设置环境变量。请使用 `thinksaas_test`，并确认数据库名、用户和密码与上面的本地 MySQL 设置一致。

PowerShell：

```powershell
$env:THINKSAAS_TEST_DB_HOST = '127.0.0.1'
$env:THINKSAAS_TEST_DB_PORT = '3306'
$env:THINKSAAS_TEST_DB_USER = 'thinksaas_dev'
$env:THINKSAAS_TEST_DB_PASSWORD = 'replace-with-a-local-password'
$env:THINKSAAS_TEST_DB_NAME = 'thinksaas_test'
$env:THINKSAAS_TEST_DB_PREFIX = 'ts_test_'
```

Bash：

```bash
export THINKSAAS_TEST_DB_HOST=127.0.0.1
export THINKSAAS_TEST_DB_PORT=3306
export THINKSAAS_TEST_DB_USER=thinksaas_dev
export THINKSAAS_TEST_DB_PASSWORD='replace-with-a-local-password'
export THINKSAAS_TEST_DB_NAME=thinksaas_test
export THINKSAAS_TEST_DB_PREFIX=ts_test_
```

单元测试不需要数据库；数据库集成和 HTTP 功能测试需要以上配置。若未设置测试库，相关测试会跳过，因此不能把“测试命令退出成功”误认为完整数据库测试已执行。测试会创建、重置或删除带指定前缀的测试表；不要将测试库变量指向本地站点库或生产库。

## 4. 执行 PHP 质量门禁

先对齐 CI 的 PHP 语法检查。

PowerShell：

```powershell
$phpFiles = Get-ChildItem app, thinksaas, plugins, bin, tests -Recurse -File -Filter *.php
foreach ($file in $phpFiles) {
    & php -l $file.FullName
    if ($LASTEXITCODE -ne 0) {
        throw "PHP syntax check failed: $($file.FullName)"
    }
}
& php -l bin/ts
if ($LASTEXITCODE -ne 0) {
    throw 'PHP syntax check failed: bin/ts'
}
```

Bash：

```bash
find app thinksaas plugins bin tests -type f -name '*.php' -print0 | xargs -0 -n1 php -l
php -l bin/ts
```

运行与 CI 相同的 Composer 质量脚本及依赖安全审计：

```bash
composer quality
composer security-audit
```

`composer quality` 会依次校验 Composer 配置、运行 PHPStan、PHPCS 和 PHPUnit。`composer security-audit` 单独运行 Composer 依赖审计。依赖审计需要访问 Packagist/安全公告服务；网络不可用时应在联网环境重试，不能把未完成的审计视为通过。

## 5. 执行浏览器 E2E

E2E 使用另一个空的 `thinksaas_e2e` 数据库。`tests/e2e/setup.php` 会导入安装结构并写入 `data/config.inc.php`；运行前备份已有配置，结束后恢复备份（若原先没有该文件，则删除本次生成的配置）。不要在有未备份本地配置的工作区直接运行 setup。

停止正在运行的本地站点服务器。在终端一备份配置、设置 E2E 数据库变量并运行 setup。PowerShell 示例：

```powershell
$configPath = 'data/config.inc.php'
$configBackup = Join-Path $env:TEMP ('thinksaas-config-' + [guid]::NewGuid().ToString('N') + '.bak')
$hadConfig = Test-Path $configPath
if ($hadConfig) {
    Copy-Item $configPath $configBackup
}
$env:THINKSAAS_TEST_DB_HOST = '127.0.0.1'
$env:THINKSAAS_TEST_DB_PORT = '3306'
$env:THINKSAAS_TEST_DB_USER = 'thinksaas_dev'
$env:THINKSAAS_TEST_DB_PASSWORD = 'replace-with-a-local-password'
$env:THINKSAAS_TEST_DB_NAME = 'thinksaas_e2e'
$env:THINKSAAS_TEST_DB_PREFIX = 'ts_test_'
php tests/e2e/setup.php
php bin/ts serve --host 127.0.0.1 --port 18081
```

服务器启动后，在终端二安装 Node 依赖和 Chromium 浏览器，然后运行测试：

```bash
npm ci
npx playwright install chromium
```

```powershell
$env:THINKSAAS_E2E_URL = 'http://127.0.0.1:18081'
npm run test:e2e
```

如在 Bash 中运行，终端一可复制以下步骤；请替换示例密码。服务器停止后，按代码块注释恢复配置：

```bash
config_path=data/config.inc.php
config_backup=$(mktemp)
had_config=0
if [ -f "$config_path" ]; then
  cp "$config_path" "$config_backup"
  had_config=1
fi
export THINKSAAS_TEST_DB_HOST=127.0.0.1
export THINKSAAS_TEST_DB_PORT=3306
export THINKSAAS_TEST_DB_USER=thinksaas_dev
export THINKSAAS_TEST_DB_PASSWORD='replace-with-a-local-password'
export THINKSAAS_TEST_DB_NAME=thinksaas_e2e
export THINKSAAS_TEST_DB_PREFIX=ts_test_
php tests/e2e/setup.php
php bin/ts serve --host 127.0.0.1 --port 18081
# 按 Ctrl+C 停止服务器后执行：
if [ "$had_config" = 1 ]; then
  cp "$config_backup" "$config_path"
else
  rm -f "$config_path"
fi
rm -f "$config_backup"
```

PowerShell 终端二安装依赖和浏览器并运行：

```powershell
npm ci
npx playwright install chromium
$env:THINKSAAS_E2E_URL = 'http://127.0.0.1:18081'
npm run test:e2e
```

Bash 终端二：

```bash
npm ci
npx playwright install chromium
export THINKSAAS_E2E_URL=http://127.0.0.1:18081
npm run test:e2e
```

完成后在终端一按 `Ctrl+C` 停止服务器，并恢复配置。PowerShell：

```powershell
if ($hadConfig) {
    Copy-Item $configBackup $configPath -Force
    Remove-Item $configBackup
} elseif (Test-Path $configPath) {
    Remove-Item $configPath
}
```

如在 Bash 中运行，保存原配置后，用 `cp` 恢复；若原先没有配置文件，则仅删除 E2E setup 生成的 `data/config.inc.php`。E2E 失败或中断时也必须执行恢复步骤。

Linux CI 使用 `npx playwright install --with-deps chromium` 安装浏览器及系统依赖。E2E 失败时先检查服务器仍在运行、URL 可访问、测试数据库连接正确及 Chromium 已安装。

## 6. 提交前完整检查

从仓库根目录按顺序执行：

1. PHP 语法检查。
2. `composer quality`。
3. `composer security-audit`。
4. `npm ci`、安装 Playwright Chromium 并运行 `npm run test:e2e`。
5. `git diff --check`，确认改动和生成文件符合预期。

CI 在 PHP 8.1 和 8.5 上运行 PHP 检查、Composer 质量脚本、依赖审计和 PHPUnit；另有独立的 MySQL 8.0 + Chromium E2E job。需要在本机复现 PHP 矩阵时，分别切换 CLI PHP 版本并重新运行第 4 节命令。

测试库可保留以便重复运行。确认它们是专用且可丢弃的测试库后，才可由 MySQL 管理员手动删除；不要对站点库或生产库执行删除操作。不要提交 `data/config.inc.php`、数据库密码或 Playwright 生成的本地状态。

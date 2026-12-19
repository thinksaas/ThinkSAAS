# 测试规范

## 当前状态

项目已有 PHPUnit 单元、集成和 HTTP smoke 测试，以及 Playwright 浏览器 smoke 测试；目前仍是基础回归套件，尚未完整覆盖所有业务流程和权限边界。核心修改应补充小型、可重复的针对性回归测试。

## 测试目录与命名

```text
tests/
  Unit/
  Integration/
  Feature/
  Support/
  e2e/
```

APP 相关的集成和 HTTP 功能测试按业务 APP 命名，例如 `AppArticleTest.php`、`AppGroupTest.php`、`AppUserTest.php`。单元测试仍按被测组件命名；数据库迁移、CLI、平台等跨 APP 测试放在对应的技术测试类中。只在实际有测试时创建 APP 测试文件，不用空文件表示覆盖。

涉及多个 APP 的场景应放在主要业务归属的 APP 测试中，并明确断言协作结果；共享数据库、HTTP 服务器等测试设施放入 `tests/Support/`，避免每个 APP 重复实现。测试只操作专用测试数据库、固定前缀的表和临时配置，不得使用生产数据库。

测试不得使用生产数据库，不得修改生产上传目录和生产配置。

## 优先测试范围

第一批应覆盖：

- 用户注册和登录
- 密码校验和自动登录
- CSRF Token
- 游客和管理员权限
- APP 后台权限
- 小组加入、退出和发布限制
- 话题发布、审核和删除
- 评论发布和统计
- 积分增加和扣减
- 敏感词、IP、邮箱和验证码
- URL 模式解析
- 模板编译
- 插件启用和 Hook
- 数据库安装和升级

## 修复测试

修复 Bug 时应：

1. 写一个能复现问题的失败测试。
2. 修复根因。
3. 验证相关正向和反向场景。
4. 保留回归测试。

## 测试数据库

- 使用独立数据库或可重置容器。
- 测试环境变量必须指向专用测试数据库，并使用固定表前缀；不得连接本地站点库或生产库。
- 数据库集成测试按测试需要创建最小表结构；HTTP 功能测试和 E2E setup 使用 `install/install.sql` 准备表结构。
- 测试数据使用固定值，不依赖真实生产用户。
- 测试后按测试前缀清理或重置数据库；E2E setup 还会写入 `data/config.inc.php`，须备份并在测试后恢复。

## 最小验收清单

提交前至少检查：

- 登录、退出和未登录访问
- 新页面和旧 URL 的可访问性
- 正常操作和越权操作
- 数据库变更和缓存失效
- 模板缓存更新
- 后台和插件配置
- PHP 错误日志和 SQL 错误日志

## PHPUnit 套件

项目已提供最小 PHPUnit 9 测试套件：

```bash
composer test
```

或：

```bash
vendor/bin/phpunit --configuration phpunit.xml
```

首批测试覆盖：

- 整数、字符串和 UTF-8 截取工具
- 标题和内容解码
- URL 参数生成
- 插件 Hook 注册和执行
- `tsApp` 的创建、计数、分页和字段增加
- 模板标签编译

测试不得连接生产数据库，也不得修改生产上传目录和配置。未配置 `THINKSAAS_TEST_DB_*` 时，数据库相关测试会跳过；完整的本地运行步骤见[本地开发与质量门禁](local-development.md)。

## 数据库集成测试

数据库集成测试位于 `tests/Integration/`，需要使用独立测试库：

```text
THINKSAAS_TEST_DB_HOST
THINKSAAS_TEST_DB_PORT
THINKSAAS_TEST_DB_USER
THINKSAAS_TEST_DB_PASSWORD
THINKSAAS_TEST_DB_NAME
THINKSAAS_TEST_DB_PREFIX
```

本地没有配置测试库时，集成测试会明确跳过，不会读取生产 `data/config.inc.php`。

CI 会启动独立的 MySQL 8.0 容器，并通过上述环境变量运行相同测试。

## 按 APP 组织的集成测试

当前已有的 APP 集成测试位于 `tests/Integration/`：

- `AppArticleTest`：文章作者关系查询。
- `AppGroupTest`：小组存在性、创建者、管理员和成员关系查询。
- `AppUserTest`：账号状态读取、积分余额和积分日志。
- `AppTopicTest`：话题记录及作者统计的数据库读写。
- `AppCommentTest`：评论记录及话题评论数的数据库读写。

这些目前是模型/数据库集成测试，不等同于完整的文章发布、小组加入、话题发布、审核或评论 HTTP 业务流程；各 APP 的端到端业务覆盖仍需继续补充。

## 平台质量门禁

CI 应同时执行：

- Composer 配置校验
- PHP 语法检查
- PHPStan 静态分析
- PHPCS 代码风格检查
- PHPUnit 单元、数据库集成和 HTTP 功能测试
- Composer 依赖安全审计
- Playwright 浏览器 smoke 测试

CI 使用 MySQL 8.0 独立服务；测试库变量未设置时，数据库及 HTTP 功能测试会跳过，不得读取生产配置。可复制的完整命令见[本地开发与质量门禁](local-development.md)。

## 按 APP 组织的 HTTP 功能测试

`tests/Feature/AppHomeTest.php` 和 `tests/Feature/AppUserTest.php` 使用 PHP 内置服务器和独立测试数据库验证：

- 首页可返回非空 HTTP 响应，未知 APP 不会返回空响应
- 用户登录页可访问，缺少账号密码时请求不会导致服务器异常
- 测试数据库配置不会保留在工作区
- 测试结束后恢复或删除原 `data/config.inc.php`

成功登录、注册、退出、发帖及权限拒绝等完整业务流程仍未由当前 HTTP 测试覆盖。

## 安全测试

安全测试位于 `tests/Unit/SecurityTest.php`，至少覆盖：

- 权限拒绝优先级
- 未配置路由键的默认行为
- 标题 HTML 转义
- URL 参数非白名单字符
- 负数或非数字输入
- 密码、盐和自动登录令牌不得进入公开返回值
- APP 和插件名称拒绝路径穿越

安全测试是回归门禁，不替代 Web 安全扫描和人工代码审查。

## Playwright 浏览器测试

浏览器测试位于 `tests/e2e/`。

```bash
npm ci
npx playwright install chromium
npm run test:e2e
```

需要设置：

```text
THINKSAAS_E2E_URL=http://127.0.0.1:18081
```

CI 先准备独立数据库和测试配置，再启动 PHP 内置服务器，然后运行 Playwright。`tests/e2e/setup.php` 会改写 `data/config.inc.php`，本地运行前后须备份和恢复该文件。

## GitHub Actions CI

项目的 [CI 配置](../.github/workflows/ci.yml) 会在以下情况自动执行：

- 推送代码到任意分支
- 创建或更新 Pull Request

CI 使用 PHP 8.1 和 8.5 分别执行：

1. Composer 配置校验和依赖安装
2. PHP 语法检查、PHPStan 静态分析和 PHPCS 代码风格检查
3. Composer 依赖安全审计和 PHPUnit 测试

另有独立的 Playwright 浏览器 smoke job，使用 PHP 8.1、MySQL 和 Chromium。

Pull Request 合并前应确认对应 CI 检查全部通过。

可在本地使用命令行工具运行相同测试入口：

```bash
php bin/ts test
```

该命令只运行 PHPUnit，不包含 PHPStan、PHPCS、依赖审计或 Playwright；完整门禁请使用[本地开发与质量门禁](local-development.md)中的步骤。

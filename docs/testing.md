# 测试规范

## 当前状态

项目已有 PHPUnit 单元、集成和 HTTP smoke 测试，以及 Playwright 浏览器 smoke 测试；目前仍是基础回归套件，尚未完整覆盖所有业务流程和权限边界。核心修改应补充小型、可重复的针对性回归测试。

## 推荐目录

```text
tests/
  Unit/
  Integration/
  Feature/
  fixtures/
```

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
- 安装前清空测试数据库。
- 测试前加载 `install/install.sql`。
- 测试数据使用固定值，不依赖真实生产用户。
- 测试后清理或重置数据库。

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

测试不得连接生产数据库，也不得修改生产上传目录和配置。数据库集成测试应使用独立测试数据库并由迁移脚本初始化。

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

## 核心业务集成测试

`CoreBusinessIntegrationTest` 使用独立数据库验证：

- 用户账号和资料状态
- 用户积分增加和扣减
- 话题发布后的用户统计更新
- 评论发布后的话题统计更新
- 权限路由的明确拒绝和默认允许

这些测试只操作测试前缀表，不读取生产数据库配置。完整站点请求、支付和插件扩展仍需要后续 HTTP 功能测试。

## 平台质量门禁

CI 应同时执行：

- Composer 配置校验
- PHP 语法检查
- PHPUnit 单元测试
- 独立数据库集成测试
- 安装 SQL 表结构验证
- 核心权限、缓存、插件和内容安全测试

数据库集成测试仅在设置测试库环境变量时执行；CI 中使用独立 MySQL 容量，不得读取生产配置。

## HTTP 功能测试

`tests/Feature/HttpSmokeTest.php` 使用 PHP 内置服务器和独立测试数据库验证：

- 首页可返回 HTTP 响应
- 未知 APP 不会进入空白或异常页面
- 测试数据库配置不会保留在工作区
- 测试结束后恢复或删除原 `data/config.inc.php`

该文件还应覆盖登录页可访问性和缺少账号密码时的拒绝响应。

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
npm install
npm run test:e2e:install
npm run test:e2e
```

需要设置：

```text
THINKSAAS_E2E_URL=http://127.0.0.1:18081
```

CI 应先准备独立数据库和测试配置，再启动 PHP 内置服务器，然后运行 Playwright。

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

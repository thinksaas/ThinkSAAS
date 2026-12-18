# 测试规范

## 当前状态

项目当前没有成熟的 PHPUnit 测试目录。核心修改应首先建立小型、可重复的回归测试。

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

## GitHub Actions CI

项目的 [CI 配置](../.github/workflows/ci.yml) 会在以下情况自动执行：

- 推送代码到任意分支
- 创建或更新 Pull Request

CI 使用 PHP 7.4、8.0 和 8.1 分别执行：

1. `composer validate --no-check-publish`
2. `composer install --prefer-dist --no-interaction --no-progress`
3. `composer test`

Pull Request 合并前应确认对应 CI 检查全部通过。

可在本地使用命令行工具运行相同测试入口：

```bash
php bin/ts test
```

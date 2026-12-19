# 快速开始

## 运行环境

- PHP >= 8.1；建议使用仍受支持的 PHP 版本，CI 覆盖 PHP 8.1 和 8.5
- MySQL >= 8.0
- Apache、Nginx 或兼容的 PHP-FPM 环境
- Composer

## 本地安装

完整的本地开发环境、独立测试数据库及质量门禁步骤见[本地开发与质量门禁](local-development.md)。

1. 将项目部署到 Web 根目录。
2. 确保以下目录可由 Web Server 写入：
   - `data/`
   - `cache/`
   - `uploadfile/`
   - `tslogs/`
3. 浏览器访问项目根目录，不要手动带上 `install` 路径。
4. 在安装页面填写数据库、网站和管理员信息。
5. 安装器读取 [`install/install.sql`](../install/install.sql)，创建表并生成 `data/config.inc.php`。
6. 安装完成后删除或限制安装入口的访问能力，并确认管理员可登录后台。

不要把真实生产数据库密码提交到配置示例或文档。

## Composer

项目依赖声明位于 [`composer.json`](../composer.json)。安装或更新依赖：

```bash
composer install
```

项目会在入口中加载 `vendor/autoload.php`。

## 开发配置

核心环境配置位于 [`thinksaas/config.php`](../thinksaas/config.php)：

- 生产环境应关闭 `debug`
- 默认关闭 MySQL 慢 SQL 日志
- 默认关闭系统日志
- 生产环境应配置正确的域名锁定和 URL 类型
- Redis、Memcache 和自定义 Session 路径均为可选配置

修改配置后，应清理受影响的配置缓存和模板缓存。

## 核心入口

根目录 [`index.php`](../index.php) 会：

1. 检查 PHP 版本。
2. 定义框架、APP、数据、插件和安装目录常量。
3. 加载核心配置和版本号。
4. 启动 Session。
5. 加载 Composer 和 ThinkSAAS 核心。
6. 检查数据库配置是否存在。

缺少 `data/config.inc.php` 时，程序进入安装流程。

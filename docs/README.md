# ThinkSAAS 开发文档

本文档面向 ThinkSAAS 二次开发、模块维护、插件开发和生产部署。

## 文档导航

- [快速开始](getting-started.md)
- [配置项参考](configuration.md)
- [本地开发与质量门禁](local-development.md)
- [系统架构](architecture.md)
- [APP 开发规范](app-development.md)
- [插件开发规范](plugin-development.md)
- [Hook 开发参考](hook-development.md)
- [数据库与升级规范](database-and-upgrade.md)
- [安全与权限规范](security-and-permissions.md)
- [模板、前端与路由规范](template-routing.md)
- [测试规范](testing.md)
- [部署与运维规范](deployment.md)
- [编码规范与故障排查](coding-and-troubleshooting.md)
- [API 规范](api.md)
- [数据模型](data-model.md)
- [权限现状清单与目标矩阵](permissions.md)
- [权限点目录（静态盘点版）](permission-catalog.md)

## 文档适用范围

当前文档以项目中的自研框架约定为准：

- 单入口：根目录 `index.php`
- 模块入口：`app/<app>/action/`
- 模块模型：`app/<app>/class.<app>.php`
- 模板：`app/<app>/html/`
- 插件：`plugins/<area>/<plugin>/`
- 数据库：MySQL 8.0+ + MySQLi
- 缓存：`ts_cache`、本地 PHP 缓存、模板缓存、可选 Redis/Memcache

文档中的约定应与代码保持一致。修改公共核心、数据库结构、URL 格式或插件 Hook 时，应同步更新相关文档。

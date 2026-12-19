# 插件开发规范

## 插件目录

公共插件：

```text
plugins/pubs/<plugin>/
  about.php
  <plugin>.php
  edit.php
  edit_set.html
  style.css
  *.js
```

APP 插件：

```text
plugins/<app>/<plugin>/
  about.php
  <plugin>.php
  *.html
  *.css
  *.js
```

## 插件元信息

`about.php` 应返回插件信息：

```php
<?php
defined('IN_TS') or die('Access Denied.');

return array(
    'hook' => 'beforeAction',
    'name' => '示例插件',
    'version' => '1.0',
    'desc' => '插件说明',
    'url' => 'https://example.com',
    'email' => 'support@example.com',
    'author' => '作者',
    'author_url' => 'https://example.com',
    'isedit' => '0',
);
```

字段应准确反映插件状态，不允许保留失效的外部地址。

## Hook 注册

插件入口使用 `addAction()`：

```php
function demoBeforeAction()
{
    global $TS_USER, $TS_URL;
    // 插件逻辑
}

addAction('beforeAction', 'demoBeforeAction');
```

核心会在 `beforeAction` 阶段执行注册函数。插件也可以注册到模板或业务 Hook。

插件加载、Hook 触发时机、参数传递和端到端实例见[Hook 开发参考](hook-development.md)。

触发示例：

```php
doAction('topic', $content);
```

## 插件加载范围

- 公共插件从 `plugins/pubs/` 加载。
- APP 插件从 `plugins/<app>/` 加载。
- 启用插件保存在配置或数据库缓存中。
- 插件目录存在后方可加载；核心不会递归加载任意未启用插件。

## 模板加载

插件模板使用：

```php
include template('login', 'login');
```

第一个参数是模板文件名，第二个参数是插件目录名。

## 开发约束

- 禁止在插件中直接覆盖核心业务流程而不保留可读日志。
- 禁止未经确认修改用户、订单、积分和权限等高风险数据。
- 禁止直接执行未经校验的表名、列名和排序参数。
- 插件应保留禁用状态下不影响核心功能的能力。
- 插件函数名应带插件前缀，避免同名函数冲突。
- 插件安装、升级和卸载应明确数据库变更。
- 插件配置应校验类型、范围和长度。
- 插件资源应使用 `SITE_URL` 拼接绝对地址。

## 端到端参考：首页推荐文章

项目内已有完整的 APP 插件示例，可按以下调用链阅读：

1. [about.php](../plugins/home/recommendarticle/about.php) 声明插件元信息和 Hook 名 `home_index_left`。
2. 插件启用后，核心在首页请求中加载 [recommendarticle.php](../plugins/home/recommendarticle/recommendarticle.php)；它读取文章数据，注册 `addAction('home_index_left', 'recommendarticle')`，并渲染插件模板。
3. [app/home/html/index.html](../app/home/html/index.html) 执行 `doAction('home_index_left')`，所以插件输出插入首页中左栏。
4. [recommendarticle.html](../plugins/home/recommendarticle/recommendarticle.html) 展示推荐文章、作者、分类和链接。
5. Hook 的声明目录应与 [app/home/about.php](../app/home/about.php) 公布的 Hook 清单一致。

插件并非仅仅放进目录就会运行：核心按 `data/pubs_plugins.php` 或 `data/<app>_plugins.php`（缺少文件时读取 MySQL 缓存）加载已启用插件。插件应保持未启用时不影响核心页面，并用测试验证 Hook 注册函数及插件输出。

## 插件后台配置

如插件需要后台设置：

- 设置入口放在 `edit.php`
- 表单由插件目录中的 HTML 模板渲染
- 修改配置时同步更新配置缓存或本地缓存文件
- 后台配置必须检查管理员权限
- 保存前检查权限、类型和内容长度

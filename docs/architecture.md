# 系统架构

## 请求处理流程

```text
浏览器
  ↓
index.php
  ↓
load data/config.inc.php
  ↓
reurl() / reurlsubdomain()
  ↓
解析 app/ac/mg/my/api/ts/userkey/page
  ↓
加载 APP config.php 和 class.<app>.php
  ↓
权限、登录、插件初始化
  ↓
beforeAction Hook
  ↓
执行 app/<app>/action/<ac>.php
  ↓
模板编译并渲染
```

核心调度位于 [`thinksaas/thinksaas.php`](../thinksaas/thinksaas.php)。

## URL 参数

核心运行期参数统一存放在 `$TS_URL`：

| 参数 | 含义 |
|---|---|
| `app` | APP 名称，默认 `home` |
| `ac` | Action 名称，默认 `index` |
| `mg` | 后台子入口 |
| `my` | 个人中心子入口 |
| `api` | API 子入口 |
| `ts` | APP 内的业务子操作 |
| `plugin` | 插件名称 |
| `in` | 插件管理操作 |
| `tp` | 内容分页 |
| `page` | 列表分页 |
| `js` | JSON 返回标记 |
| `userkey` | 加密用户标识 |

路由解析由 [`thinksaas/tsFunction.php`](../thinksaas/tsFunction.php) 中的 `reurl()` 和 `reurlsubdomain()` 完成。

## APP 目录约定

一个标准 APP 位于 `app/<app>/`：

```text
app/demo/
  about.php
  config.php
  class.demo.php
  action/
  html/
  js/
  skin/
```

- `about.php`：APP 描述和元数据。
- `config.php`：APP 名称及可选独立数据库配置。
- `class.demo.php`：继承 `tsApp` 的模块模型。
- `action/`：页面、后台、个人中心和 API 分发文件。
- `html/`：模板源文件。
- `js/`：APP 专用 JavaScript。
- `skin/`：APP 专用样式和图片。

## Action 分发

普通 Action：

```text
app/<app>/action/<ac>.php
```

后台 Action：

```text
app/<app>/action/admin/<mg>.php
```

个人中心 Action：

```text
app/<app>/action/my/<my>.php
```

API Action：

```text
app/<app>/action/api/<api>.php
```

后台入口会检查管理权限；APP 文件由对应的 `admin.php`、`my.php` 或 `api.php` 分发器加载。

## 模型与数据库

模块模型继承 [`tsApp`](../thinksaas/tsApp.php)，可使用：

- `create()`
- `update()`
- `delete()`
- `find()`
- `findAll()`
- `findCount()`
- `incrField()` / `decrField()`
- `escape()`
- `doSql()`

跨模块模型使用 `aac('模块名')` 加载，例如：

```php
$strUser = aac('user')->getSimpleUser($userid);
```

每个 APP 可以在 `config.php` 中配置独立数据库。独立数据库只适用于确实需要物理隔离的场景，不应作为普通模块拆分手段。

## 模板

模板入口由 [`template()`](../thinksaas/tsFunction.php) 选择：

- APP 模板：`app/<app>/html/<file>.html`
- 公共模板：`public/html/<file>.html`
- 插件模板：`plugins/<app>/<plugin>/<file>.html`

源模板会编译到 `cache/template/`。模板源文件更新后重新编译；部署时应确保缓存目录可写。

## 插件

公共插件位于 `plugins/pubs/`，APP 插件位于 `plugins/<app>/`。

插件通过：

```php
addAction('hook_name', 'functionName');
```

注册钩子，通过：

```php
doAction('hook_name', $参数);
```

触发钩子。核心会加载启用的插件并注册其函数。

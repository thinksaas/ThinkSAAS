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

## 架构方向：模块化单体与双模入口

ThinkSAAS 的目标架构是**模块化单体 + SSR/Headless API 双模入口，共用一套 APP 业务和权限核心**。同一个业务 Action 可以按显式格式参数或 `Accept` 请求头输出 HTML 或 JSON；无需为同一业务复制查询、授权和状态规则。文章首页是该模式的首个实验，其他现有 Action/API 尚未统一。

```text
浏览器或客户端请求 ─> 双模 Action ─> APP 业务方法 ─> 授权/资源范围检查 ─> 数据访问
                                      ├─ HTML 表示 ─> 模板渲染
                                      └─ JSON 表示 ─> 标准响应
```

- 一个 APP 的业务规则只有一个权威实现。发布、审核、资源归属、可见性和小组范围等规则由共用 APP 业务方法执行；双模 Action 负责请求输入、调用业务方法，并按协商结果渲染模板或序列化 JSON。
- `?format=json` 显式请求 JSON，`?format=html` 显式要求 HTML 并覆盖 `Accept`；未提供格式时，仅在 `Accept` 明确接受 JSON 时返回 JSON。不得仅因 Ajax 标记或认证头自动改变表示形式。
- 保持单一代码库、单一部署单元和现有 APP 边界；不因增加 Headless API 而拆成微服务，也不要求把 SSR 改为 SPA。
- 优先复用 `class.<app>.php` 和现有 APP 方法。只有业务复杂度确实需要时，才在 APP 内提取服务；不为所有模块预先建立通用框架或重复业务层。
- JSON 表示是面向独立客户端的接口，不是权限旁路；HTML 与 JSON 必须采用相同的授权决策、资源过滤和业务不变量。
- 不同业务语义或不同 HTTP 方法确实需要独立资源端点时，应先设计明确的路由机制；不再新增旧式 `action/api.php` 分发器或 `action/api/` 目录。
- 既有 API 按具体迁移要求保留或移除，不默认假设所有旧 URL 都必须兼容；响应契约变化必须明确记录。

## URL 参数

核心运行期参数统一存放在 `$TS_URL`：

| 参数 | 含义 |
|---|---|
| `app` | APP 名称，默认 `home` |
| `ac` | Action 名称，默认 `index` |
| `mg` | 后台子入口 |
| `my` | 个人中心子入口 |
| `api` | 旧 API 子入口参数；当前 APP 分发器已移除 |
| `ts` | APP 内的业务子操作 |
| `plugin` | 插件名称 |
| `in` | 插件管理操作 |
| `tp` | 内容分页 |
| `page` | 列表分页 |
| `js` | JSON 返回标记 |
| `format` | 显式选择 `html` 或 `json` 表示 |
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
- `action/`：页面、后台和个人中心入口；页面 Action 可显式协商 HTML/JSON。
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

后台入口会检查管理权限；APP 文件由对应的 `admin.php` 或 `my.php` 分发器加载。普通 Action 可按请求显式协商 HTML/JSON。旧式 `api.php` 分发器和 `api/` 子目录已从各 APP 移除。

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

# APP 开发规范

## 新建 APP

推荐目录：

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

在根目录通过 `index.php?app=demo&ac=index` 访问新 APP。

脚手架可使用 `php bin/ts app:create demo` 生成基础文件；命令不会覆盖已有目录。生成后仍需补齐 APP 元信息、业务表、权限、Action、模板和测试，详见[CLI 文档](cli.md)。

## 命名规则

- APP 名称只使用小写英文字母、数字和下划线。
- 类名与目录名一致，例如 `demo extends tsApp`。
- URL 参数中的 APP 名称必须通过 `tsUrlCheck()` 白名单限制字符。
- 数据表统一使用 `dbprefix` 拼接，不在代码中硬编码前缀。

## `config.php`

```php
<?php
defined('IN_TS') or die('Access Denied.');

$skin = 'default';
$TS_APP['appname'] = '示例';
```

如需独立数据库：

```php
$tsAppDb = array(
    'sql' => 'mysqli',
    'host' => 'localhost',
    'port' => '3306',
    'user' => '数据库用户',
    'pwd' => '数据库密码',
    'name' => '数据库名',
);
```

独立数据库前缀通过 `dbprefix` 或配置处理。不要把真实密码提交到代码库。

## `class.demo.php`

模块模型继承 `tsApp`：

```php
<?php
defined('IN_TS') or die('Access Denied.');

class demo extends tsApp
{
    public function __construct($db)
    {
        $tsAppDb = array();
        include 'app/demo/config.php';

        if ($tsAppDb) {
            $db = new MySql($tsAppDb);
        }

        parent::__construct($db);
    }

    public function getOneDemo($id)
    {
        return $this->find('demo', array('demoid' => tsIntval($id)));
    }
}
```

模型负责数据访问和属于该模块的计算。页面校验、重定向和模板选择留在 Action；发布资格、审核、资源归属和权限等跨 SSR/API 共用的业务规则，不应只存在于某一个 Action 分支。

## Action 实现

普通页面：

```php
<?php
defined('IN_TS') or die('Access Denied.');

$page = tsIntval($_GET['page'], 1);
$url = tsUrl('demo', 'index', array('page' => ''));

$title = '示例';
include template('index');
```

提交操作应使用 `switch ($ts)` 区分页面和处理：

```php
switch ($ts) {
    case '':
        include template('add');
        break;

    case 'do':
        // 参数校验
        // 权限校验
        // 写入模型
        // 返回成功或失败
        break;
}
```

## Action 分发约定

- 普通：`action/<ac>.php`
- 后台：`action/admin.php` 根据 `mg` 加载 `action/admin/<mg>.php`
- 个人中心：`action/my.php` 根据 `my` 加载 `action/my/<my>.php`

后台入口必须保留管理用户检查。不要只在模板中隐藏后台按钮。旧式 `action/api.php` 分发器和 `action/api/` 子目录已移除，不要在新 APP 中重新创建。

## SSR 与 Headless API 双模入口

同一个业务 Action 可以显式协商 HTML/JSON 表示，同时调用同一 APP 业务方法与授权逻辑。文章首页实验使用 `index.php?app=article&ac=index` 输出 SSR HTML，使用 `&format=json` 输出 JSON。

```text
请求 ─> 双模 Action ─> 参数校验 ─> APP 共用业务方法 ─> 授权与资源范围检查 ─> 数据操作
                                  ├─ HTML 表示 ─> 模板
                                  └─ JSON 表示 ─> JSON 响应
```

- 优先将共用业务操作放在现有 `class.<app>.php` 的 APP 方法中；需要拆分时留在该 APP 内。不要在 HTML/JSON 分支里复制查询、发布/审核规则或授权逻辑。
- `format=json` 和 `format=html` 是显式格式选择；没有 `format` 时，可按明确的 `Accept: application/json` 协商。认证头和 Ajax 标记不应隐式切换响应格式。
- Action 负责解析并验证 HTTP 参数、识别请求主体、调用 APP 方法，再渲染模板或序列化响应。模板、重定向和 JSON 表示不放进共用业务方法。
- 共用方法接收明确的主体和资源上下文，并在服务端确认资源归属、内容状态及小组范围；不能信任客户端传入的作者 ID 或权限结果。
- SSR 与 API 的认证凭证可以不同，但应映射到同一用户主体并调用同一授权策略。浏览器 Session 写请求仍需 CSRF 防护。
- 业务语义确实不同的接口不应挤进无关 Action；如需独立资源路由，应先设计统一路由机制，而不是恢复旧式 API 文件分发器。

## 端到端参考：文章发布

文章 APP 是现有业务链路的参考，可沿以下路径逐层阅读：

| 阶段 | 项目文件 | 作用 |
| --- | --- | --- |
| APP 元信息与配置 | [about.php](../app/article/about.php)、[config.php](../app/article/config.php) | 描述 APP；默认使用主数据库，独立数据库配置示例保持注释状态 |
| 模型加载 | [class.article.php](../app/article/class.article.php) | `article extends tsApp`，继承 `find`、`create`、`update` 等数据操作 |
| 页面 Action | [action/add.php](../app/article/action/add.php) | `ts` 为空时准备分类、草稿并渲染表单；`ts=do` 时校验登录、发布权限、频率、内容和积分 |
| 输入表单 | [html/add.html](../app/article/html/add.html) | POST 到 `index.php?app=article&ac=add&ts=do`，包含标题、分类、内容、标签、封面及 CSRF Token |
| 持久化与关联 | [action/add.php](../app/article/action/add.php)、[install/install.sql](../install/install.sql) | 创建 `article` 和 `article_content` 记录，处理封面、标签、积分和发布日志；表结构以安装 SQL 为准 |
| 发布后页面 | [action/show.php](../app/article/action/show.php)、[html/show.html](../app/article/html/show.html) | 按文章 ID 读取并展示文章 |
| 现有回归测试 | [AppArticleTest.php](../tests/Integration/AppArticleTest.php) | 覆盖文章作者关系的数据库查询；不是完整的发布 HTTP 测试 |

实际访问链路是：打开 `index.php?app=article&ac=add` → Action 加载 `html/add.html` → 表单 POST 到 `...&ts=do` → Action 验证并调用模型/相关 APP → 成功后跳转到文章详情。新增或修改业务时，应同时覆盖成功、未登录/无权限、无效输入及数据库失败等路径；若要验证完整 HTTP 发布流程，应新增文章 Feature 测试，而不是把现有模型集成测试当作端到端覆盖。

## 参数处理

外部参数必须先进行类型或格式处理：

- 整数使用 `tsIntval()`
- 字符串使用 `tsTrim()` 或项目已有的清洗函数
- 富文本使用 `tsClean()`
- URL 参数使用 `tsUrlCheck()`
- 输出到模板前按场景过滤敏感 HTML

数组条件可自动转义，但原始 SQL 字符串仍需谨慎处理。不要拼接用户提供的表名、列名和排序表达式。

## JSON 接口

部分 Action 使用 `getJson()` 输出 JSON。该函数实际总是返回 `status`、`msg`、`data`、`url` 四个字段。双模 Action 应使用 [API 规范](api.md) 定义的外层响应；新增接口要在接口文档中固定响应格式，不要假定所有现有 JSON 响应完全相同。

对同时提供页面与客户端数据的同一业务操作，在同一个 Action 中协商表示：默认 HTML，`?format=json` 显式请求 JSON，`?format=html` 强制 HTML；未指定格式时可按明确的 `Accept: application/json` 或 `application/*+json` 选择 JSON。不要让 `X-Requested-With` 或 `Authorization` 隐式切换表示。双模 JSON 应使用 [API 规范](api.md) 的统一外层响应。

`getJson()` 示例：

```json
{
  "status": 1,
  "msg": "操作成功",
  "data": {},
  "url": ""
}
```

`getJson($msg, $js, $status, $url, $data)` 在 `$js` 为真时会输出 JSON 并结束请求。接口应记录实际使用的入口和参数，并为成功、失败、登录失效和越权场景提供测试。

## 数据操作

涉及多张表的操作应集中在模型或公共业务方法中，避免把完整事务分散在 Action 中。涉及删除、积分、评论、通知或统计更新时，应先明确失败回滚方式。

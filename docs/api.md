# ThinkSAAS API 开发规范

## 路由与格式协商

当 HTML 页面与 JSON API 表示同属一个业务操作时，优先使用同一个 Action，通过显式格式协商返回不同表示：

```text
index.php?app=article&ac=index
index.php?app=article&ac=index&format=json
```

- 默认返回 SSR HTML。
- `format=json` 显式请求 JSON；`format=html` 显式请求 HTML，优先级高于 `Accept`。
- 未指定 `format` 时，只有 `Accept` 明确接受 `application/json` 或 `application/*+json`（含 `q > 0`）才返回 JSON。
- `format` 仅接受 `html` 或 `json`；其他值返回 HTTP 406。
- 不通过 `X-Requested-With` 或 `Authorization` 自动切换表示。

旧式 `action/api.php` 分发器和 `action/api/` 目录已从 APP 中移除。暂不为不同业务语义建立新的分散式 API 文件入口；确有独立 HTTP 方法或资源路由需求时，应先设计统一路由方案。

## 架构定位

ThinkSAAS 采用模块化单体的目标方向：HTML 与 JSON 表示由同一个 Action 提供，并调用同一 APP 业务方法和授权策略，不复制发布、审核、所有权或小组范围规则。JSON 不是权限旁路。文章首页是首个双模入口实验；原有分散式 API 文件入口已删除。

```text
同一 Action ─> APP 业务方法 ─> 共用授权/资源检查 ─> 数据访问
    ├─ HTML 表示 ─> 模板渲染
    └─ JSON 表示 ─> JSON 响应
```

优先复用 `class.<app>.php` 中的 APP 方法；模板渲染和 JSON 序列化属于表示层，不放进业务方法。不要从一个 HTTP Action 调用另一个 HTTP Action，也不要把业务规则复制到客户端。

## 响应

`getJson()` 用于部分 Action/AJAX 操作；当 `$js` 为真时，实际响应包含 `status`、`msg`、`data` 和 `url`，并在输出后退出：

```json
{
  "status": 1,
  "msg": "操作成功",
  "data": {},
  "url": ""
}
```

例如调用 `getJson('参数错误', 1, 0)` 会返回：

```json
{
  "status": 0,
  "msg": "参数错误",
  "data": "",
  "url": ""
}
```

双模 Action 可以输出 JSON 并定义接口契约。不要假定它与 `getJson()` 的外层字段一致。

## 端到端参考：文章首页双模输出

文章首页同一个 Action 处理 HTML 与 JSON：

1. 浏览器请求 `GET /index.php?app=article&ac=index`，默认渲染 SSR 模板。
2. 客户端请求 `GET /index.php?app=article&ac=index&format=json`，或发送 `Accept: application/json`。
3. 两种表示都通过 [getPublicArticlePage](../app/article/class.article.php) 获取同一批已审核文章；置顶排序、用户和分类补充在同一 Action 中完成。
4. JSON 使用 API 文档规定的标准外层结构：

```json
{
  "code": 0,
  "status": true,
  "message": "Success",
  "data": {
    "page": 1,
    "per_page": 10,
    "total": 1,
    "total_pages": 1,
    "list": [
      {
        "articleid": 12,
        "title": "示例文章",
        "gaiyao": "文章摘要",
        "user": {
          "userid": 2,
          "username": "示例用户"
        }
      }
    ]
  },
  "timestamp": 1797680000
}
```

列表项只投影首页所需字段，不序列化完整数据库记录。可在本地安装并准备文章数据后验证两种表示：

```bash
curl "http://127.0.0.1:8080/index.php?app=article&ac=index"
curl -H "Accept: application/json" "http://127.0.0.1:8080/index.php?app=article&ac=index"
curl "http://127.0.0.1:8080/index.php?app=article&ac=index&format=json"
```

此首页固定每页 10 条，不支持客户端传入 `limit`，也不支持 JSONP。显式提供 `format=html` 时即使 `Accept` 包含 JSON 仍返回 HTML；未知格式返回 HTTP 406。协商逻辑由 [tsWantsJson](../thinksaas/tsFunction.php) 处理并有单元测试；分页查询由文章模型测试覆盖。HTTP 层端到端测试仍需测试数据库环境。

```php
$pageInput = isset($_GET['page']) ? $_GET['page'] : 1;
$page = tsIntval($pageInput, 1);
```

不要将未经校验的分页参数传入数据访问层或拼入 SQL。

新增接口应提供：

- 请求方法
- 参数名、类型和必填性
- 用户认证方式
- 成功响应示例
- 业务错误码
- 限流规则
- 跨域规则

新接口应采用统一的 HTTP 状态码、错误码和响应契约。已有接口是否保持字段、语义与 URL 兼容，应按明确的迁移要求决定，不应默认为所有旧接口保留兼容层。

## 参数

外部参数必须使用整数、字符串、枚举或长度校验。禁止把未知参数直接拼接到 SQL、表名、列名或文件路径。

## 用户认证

受保护接口必须校验：

- Session 登录状态
- 已验证的客户端身份；核实 `userkey` 的现有安全语义后才能将其作为凭证使用
- 用户是否存在
- 用户是否禁用
- APP 或内容级权限
- CSRF，适用于浏览器会话写操作

外部客户端应以真实用户主体访问并执行对应用户权限；当前业务决策不新增 API 服务账号。若引入独立客户端凭证，应具备过期、撤销和安全存储机制，且不能替代资源级授权。以上是目标要求，不能据此推断现有 `userkey` 已具备这些特性。

## CORS

CORS 来源应集中维护在核心配置，不应由各业务文件重复设置。预检请求应明确允许的头和方法。

## 兼容性

修改现有接口时：

- 若迁移要求保留兼容性，应保持旧字段含义、分页语义和错误码；新增字段采用增量方式，废弃字段先标记再删除
- 错误码应避免复用为不同语义
- HTML 与 JSON 共用业务规则；对同一主体、同一资源的授权结果应一致
- 是否保留旧 URL 由具体迁移要求决定；有意移除或变更接口时，更新文档与调用方，不做无意的兼容承诺

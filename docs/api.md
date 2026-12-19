# ThinkSAAS API 开发规范

## 路由

API 使用：

```text
app/<app>/action/api/<api>.php
```

入口由 `app/<app>/action/api.php` 分发。客户端请求通常使用：

```text
index.php?app=<app>&ac=api&api=<api>
```

也可以通过项目配置的伪静态模式生成等价 URL。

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

`app/<app>/action/api/<api>.php` 也可以直接输出 JSON 并定义 API 专属的数据结构。不要假定它与 `getJson()` 的外层字段一致。

## 端到端参考：文章列表

现有公开只读接口的真实链路：

1. 请求 `GET /index.php?app=article&ac=api&api=list&page=1&limit=10`。
2. [api.php](../app/article/action/api.php) 按 `api` 分发到 [api/list.php](../app/article/action/api/list.php)。
3. `list.php` 只查询已审核文章，并组织 `previous`、`page`、`next`、`total` 和 `list`。
4. 它直接 `json_encode()` 输出，不调用 `getJson()`，因此成功响应的具体结构是：

```json
{
  "status": 1,
  "msg": "success",
  "data": {
    "previous": 0,
    "page": 1,
    "next": 2,
    "total": 1,
    "list": [
      {
        "articleid": "12",
        "title": "示例文章",
        "gaiyao": "文章摘要"
      }
    ]
  }
}
```

完整字段以 [api/list.php](../app/article/action/api/list.php) 实际选择字段和补充的分类/封面信息为准。可在本地安装并准备文章数据后手动验证：

```bash
curl "http://127.0.0.1:8080/index.php?app=article&ac=api&api=list&page=1&limit=10"
```

这是现存接口的行为参考，不应原样复制其参数处理：当前文件未对 `limit` 设置最大值，且支持 JSONP callback。新接口应把页码和条数转换为正整数、为条数设上限；如确需 JSONP，必须先校验 callback 格式，否则不要提供该能力。新接口可按如下方式安全构造分页参数：

```php
$pageInput = isset($_GET['page']) ? $_GET['page'] : 1;
$limitInput = isset($_GET['limit']) ? $_GET['limit'] : 10;

$page = tsIntval($pageInput, 1);
$limit = min(50, tsIntval($limitInput, 1));
$offset = ($page - 1) * $limit;
```

然后将 `$offset . ',' . $limit` 作为模型 `findAll()` 的分页参数；不要将原始 `$_GET` 值拼进 SQL。当前仓库没有文章列表 API 的 HTTP 回归测试，新增接口时应在 `tests/Feature/` 增加成功响应、非法分页、空列表及权限场景测试。

新增接口应提供：

- 请求方法
- 参数名、类型和必填性
- 用户认证方式
- 成功响应示例
- 业务错误码
- 限流规则
- 跨域规则

## 参数

外部参数必须使用整数、字符串、枚举或长度校验。禁止把未知参数直接拼接到 SQL、表名、列名或文件路径。

## 用户认证

受保护接口必须校验：

- Session 登录状态
- `userkey` 或项目约定的客户端身份
- 用户是否存在
- 用户是否禁用
- APP 或内容级权限
- CSRF，适用于浏览器会话写操作

## CORS

CORS 来源应集中维护在核心配置，不应由各业务文件重复设置。预检请求应明确允许的头和方法。

## 兼容性

修改现有接口时：

- 保留旧字段含义
- 增量新增字段
- 废弃字段标记而不是直接删除
- 错误码应避免复用为不同语义
- 分页参数保持向后兼容

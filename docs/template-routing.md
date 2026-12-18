# 模板、前端与路由规范

## URL 生成

生成站内链接使用 `tsUrl()`：

```php
tsUrl('topic', 'show', array('id' => $topicid));
```

不要手工拼接 `index.php?app=...&ac=...`，避免破坏项目支持的 URL 模式。

项目支持查询参数、斜杠参数、短链接和子域名等 URL 配置。当前解析入口位于 [`thinksaas/tsFunction.php`](../thinksaas/tsFunction.php)。

URL 模式修改应保持：

- 旧 URL 可以重定向或兼容解析
- 新 URL 构造和解析成对一致
- 分页参数不会与内容参数冲突
- 参数只允许文档和代码约定的字符

## 模板加载

APP 模板：

```php
include template('index');
```

公共模板：

```php
include pubTemplate('header');
```

插件模板：

```php
include template('login', 'login');
```

模板源文件更新后会编译到 `cache/template/`。

## 模板标签

项目支持：

- 变量：`{$变量}`
- 条件：`{if 条件}`、`{else}`、`{/if}`
- 循环：`{loop $数组 $键 $值}`
- PHP：`{php 语句}`
- 模板包含：`{template header}`
- URL：`{tsUrl topic show id=$topicid}`
- 标题过滤：`{tsTitle $title}`

模板中应避免直接执行：

- 数据库查询
- 文件删除
- 用户积分修改
- 内容审核状态修改
- Session 或 Cookie 修改

复杂判断应放在 Action 或模型中，以模板变量形式传入。

## 前端资源

- 公共资源放在 `public/`
- APP 资源放在 `app/<app>/js/` 或 `app/<app>/skin/`
- 插件资源放在插件目录
- 第三方静态库放在对应 `public/` 或插件目录

资源引用应使用 `SITE_URL`：

```php
<link href="{tsUrl}" />
```

模板或 PHP 中使用相对地址时，应考虑子域名和 URL 重写后的实际目录。

## AJAX 与 JSON

页面 JavaScript 应：

- 提交现有 `token` 和必要验证码
- 区分成功、失败和登录失效
- 不依赖页面源码中的隐藏业务权限
- 对重复提交进行防抖或禁用按钮
- 对上传、评论和发布操作增加状态反馈

接口应保留兼容状态码和业务消息，修改现有接口时不直接改变历史字段含义。

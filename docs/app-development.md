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

模型只负责数据读取、数据写入和属于该模块的计算。页面校验、重定向和模板选择应留在 Action。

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
- API：`action/api.php` 根据 `api` 加载 `action/api/<api>.php`

后台入口必须保留管理用户检查。不要只在模板中隐藏后台按钮。

## 参数处理

外部参数必须先进行类型或格式处理：

- 整数使用 `tsIntval()`
- 字符串使用 `tsTrim()` 或项目已有的清洗函数
- 富文本使用 `tsClean()`
- URL 参数使用 `tsUrlCheck()`
- 输出到模板前按场景过滤敏感 HTML

数组条件可自动转义，但原始 SQL 字符串仍需谨慎处理。不要拼接用户提供的表名、列名和排序表达式。

## JSON 接口

现有项目使用 `getJson()` 输出部分接口结果。新增接口应统一返回状态和消息：

```json
{
  "status": 1,
  "msg": "操作成功",
  "data": {}
}
```

接口应记录实际使用的入口和参数，并为成功、失败、登录失效和越权场景提供测试。

## 数据操作

涉及多张表的操作应集中在模型或公共业务方法中，避免把完整事务分散在 Action 中。涉及删除、积分、评论、通知或统计更新时，应先明确失败回滚方式。

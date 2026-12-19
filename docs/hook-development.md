# Hook 开发参考

ThinkSAAS Hook 是同步回调机制：插件在加载时用 `addAction()` 注册函数，核心在预留位置调用 `doAction()`，已注册回调按注册顺序执行。

## 完整链路：首页推荐文章

首页中左栏的推荐文章插件展示了从声明到输出的完整路径：

1. [app/home/about.php](../app/home/about.php) 列出首页提供的 Hook，包括 `home_index_left`。
2. 插件启用后，核心从插件清单加载 [plugins/home/recommendarticle/recommendarticle.php](../plugins/home/recommendarticle/recommendarticle.php)；插件入口注册 `addAction('home_index_left', 'recommendarticle')`。
3. [app/home/html/index.html](../app/home/html/index.html) 在中左栏执行 `doAction('home_index_left')`。
4. 回调查询推荐文章、补充作者和分类资料，再通过 `template('recommendarticle', 'recommendarticle')` 渲染 [插件模板](../plugins/home/recommendarticle/recommendarticle.html)。
5. [plugins/home/recommendarticle/about.php](../plugins/home/recommendarticle/about.php) 中的 `hook` 字段标记插件所属 Hook，供插件管理界面展示；真正的运行时注册仍由插件 PHP 文件调用 `addAction()` 完成。

核心加载插件的入口位于 [thinksaas/thinksaas.php](../thinksaas/thinksaas.php)：公共插件和当前 APP 插件从缓存/本地清单中读取，未启用的插件不会因目录存在而自动运行。Hook 名称应来自对应 APP 的 Hook 清单，并与 `about.php` 中声明保持一致。

## 注册与触发

最小注册形式：

```php
function demoHomeBlock()
{
    $arrArticle = aac('article')->findAll(
        'article',
        array('isaudit' => 0),
        'addtime desc',
        'articleid,title',
        10
    );

    include template('block', 'demo');
}

addAction('home_index_left', 'demoHomeBlock');
```

把代码放在已启用插件的入口文件中，并确保插件模板 `plugins/home/demo/block.html` 存在。`doAction()` 不会输出回调函数的返回值；如要在页面插入内容，应在回调中输出或包含模板。函数名应包含插件前缀，避免与其他插件冲突。

核心也可向 Hook 传递参数，例如话题详情中的 `doAction('topic', $content)`。回调按顺序接收这些参数：

```php
function demoTopicHook($content)
{
    // 执行不改变调用方变量的附加处理
}

addAction('topic', 'demoTopicHook');
```

当前 `doAction()` 忽略回调返回值，参数也不是引用传递；不要通过 `return` 期望替换话题详情中的 `$content`。若需求是过滤并替换数据，应设计明确的过滤器接口，而不是把事件 Hook 当作数据管道。

## 新增 Hook 的步骤

1. 在提供该扩展点的 APP 代码/模板中选择明确的触发时机，确认是否需要传参。
2. 在 APP 的 `about.php` Hook 清单中登记名称和用途，避免与现有名称重复。
3. 在触发点调用 `doAction('<hook-name>'[, $arg...])`。
4. 插件入口用 `addAction()` 注册带前缀的回调，并只处理该扩展点所需逻辑。
5. 更新插件元信息和插件模板，确保未启用插件时主流程不变。
6. 为回调注册/参数传递补充单元测试；端到端页面输出则在对应 Feature 测试中验证。

现有基础行为测试见 [TsFunctionTest.php](../tests/Unit/TsFunctionTest.php)；它验证了 `addAction()` 注册的函数会收到 `doAction()` 传入的参数。该测试不代表推荐文章插件自身已有完整浏览器端到端测试。

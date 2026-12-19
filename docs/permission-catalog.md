# ThinkSAAS 权限点目录（静态盘点版）

本文按当前 GitHub 工作区的 APP Action 路由和旧权限实现整理，供 RBAC 设计与迁移使用。**这是代码路由清单与候选授权分类，不代表下列新权限已经在代码中生效，也不把文件名推断当作最终业务授权。**

## 1. 范围与路由键规则

- 当前盘点到 15 个 APP、201 个 `app/*/action/**/*.php` 文件：152 个 `action/*.php` 入口文件，以及 49 个 `admin/`、`my/` 子文件。所有 APP 的旧式 `action/api.php` 分发器及 `action/api/` 子目录已移除。
- 核心入口在 [`thinksaas.php`](../thinksaas/thinksaas.php) 按 URL 参数生成旧权限键，再加载 `action/<ac>.php`；后台和个人中心入口仍由 `admin.php`、`my.php` 分发。
- 旧键按以下规则拼接；`mg`、`api` 的值为 `index` 时省略，非空 `ts` 始终追加：

  ```text
  key = app + "_" + ac
  if mg != "" and mg != "index": key += "_" + mg
  if api != "" and api != "index": key += "_" + api
  if ts != "": key += "_" + ts
  ```

- `my` 参数没有拼入旧权限键，因此 `action/my/*.php` 子页通常共用 `app_my`（如果另有 `ts` 则再追加）。核心仍保留历史 `api` 参数的权限键拼接逻辑，但 APP 的旧 API 分发文件已删除；不同 APP 的 `ts` 分支也可能把多个业务动作映射到同一文件族，迁移时须从 URL 参数和分支行为共同生成权限键。
- [`tsPermissionAllowed()`](../thinksaas/tsFunction.php) 对缺失键、空配置或非数组配置默认允许；核心只在 APP 权限配置非空时调用该检查。初始权限数据仅有文章 APP 的部分键，详见 [`install.sql`](../install/install.sql)。因此“文件已盘点”不等于“现有路由已受权限表保护”。
- 旧路由树中的 `ts` 分支只能作为迁移输入；新能力应使用稳定语义名，例如 `article.create`、`article.moderate`，而不是把历史 URL 参数拼接规则当成新权限契约。

## 2. 全部 Action 文件清单

以下各列列出对应目录下的 PHP 文件名（省略 `.php`）。`action/*.php` 为直接 Action 入口；其余列为由入口按路由参数分发的子文件。各项合计为 201 个文件。

| APP（文件总数） | `action/*.php` | `action/admin/*.php` | `action/my/*.php` |
| --- | --- | --- | --- |
| article（19） | add, admin, ajax, cate, common, delete, edit, index, my, score, show, tag, tags | article, cate, options, permissions, sitemap | index |
| comment（8） | add, admin, delete, my, recomment | comment, options | index |
| group（22） | admin, ajax, audit, cate, create, delete, edit, index, kicked, my, plugin, show, tag, tags, topic, user | cate, group, options, permissions, upuser | index |
| home（9） | admin, index, info, my, plugin, report, theme | info, options | — |
| mail（3） | admin | do, options | — |
| message（14） | admin, common, friend, index, msgbox, my, newmsg, read, sendbox, sendmsg, system, user | msg, options | — |
| my（7） | admin, common, index, invite, score, setting | options | — |
| photo（16） | admin, ajax, album, create, delete, edit, index, my, show, upload, user | album, options, permissions, photo | index |
| pubs（10） | admin, aliyun, code, draft, editor, email, home, index, plugin | options | — |
| search（6） | admin, common, index, s, xs | options | — |
| system（18） | anti, apps, cache, do, editor, index, login, logo, logs, main, options, phpinfo, plugin, redis, spam, sql, test, update | — | — |
| tag（8） | add, add_ajax, admin, index, topic | do, list, options | — |
| topic（17） | add, admin, ajax, delete, edit, group, index, move, my, score, show, tag, tags | options, permissions, topic | index |
| user（33） | admin, anti, article, follow, followed, forgetpwd, group, guestbook, index, invite, login, logout, message, my, plugin, register, resetpwd, role, signin, space, system, topic, userinfo, verify | group, guestbook, options, permissions, role, score, user | common, index |
| weibo（11） | add, admin, delete, index, my, photo, show | options, permissions, weibo | index |

### 路由分支生成的旧权限键

下表列出源码中显式 `switch ($ts)` 分支对应的权限键族。`(base)` 表示不追加 `ts`；其他值会成为 `_ts` 后缀。它补充上面的文件树清单，不能替代对分支内 HTTP 方法、数据写入及资源归属的检查。

```text
article:
  article_add: (base), do
  article_admin_article: list, isaudit0, isaudit1, delete, deleteuser, isrecommend, istop
  article_admin_cate: list, add, add_do, del, edit, edit_do
  article_admin_options: (base), do
  article_admin_permissions: (base), do
  article_ajax: twocate
  article_edit: (base), do
  article_score: pay

comment:
  comment_admin_comment: list, delete, isaudit
  comment_admin_options: (base), do

group:
  group_admin_cate: list, add, add_do, del, edit, edit_do
  group_admin_group: list, recommend, orderid, edit, editdo, del, isaudit, isrecommend
  group_admin_options: (base), do
  group_admin_permissions: (base), do
  group_ajax: joingroup, exitgroup
  group_audit: (base), do, delete
  group_cate: (base), 2, 3, group, do, two, three
  group_create: (base), do
  group_edit: base, basedo, icon, icondo, privacy, type, typeadd, typeedit,
              typedelete, cate, useraudit, userauditdo, transfer, transferdo,
              adduser, isadmin, isadmindo, isadmindel, user, xuqi
  group_user: (base)

home:
  home_admin_info: list, add, adddo, edit, editdo, delete
  home_admin_options: (base)
  home_report: (base), do
  home_theme: (base)

mail:
  mail_admin_do: options
  mail_admin_options: (base)

message:
  message_admin_msg: list, delete
  message_admin_options: (base)

my:
  my_admin_options: (base)
  my_setting: base, basedo, face, facedo, pwd, pwddo, email, emaildo, city,
              citydo, tag, tagdo

photo:
  photo_admin_album: list, photo, del_album, del_photo, face, count, isrecommend,
                     isaudit, nophoto, isaudit
  photo_admin_options: (base), do
  photo_admin_permissions: (base), do
  photo_admin_photo: list, isrecommend
  photo_ajax: upload, net, flash, album, photo, create, create_do, info
  photo_album: (base), edit, editdo, info, info_do, del
  photo_create: (base), do
  photo_edit: (base), do
  photo_upload: (base), do

pubs:
  pubs_admin_options: (base), do
  pubs_aliyun: callback
  pubs_editor: photo, markdown

search:
  search_admin_options: (base), do
  search_index: (base), group, topic, user, article
  search_s: group, topic, user, article

system:
  system_anti: word, worddo, worddelall, worddel, wordadd, wordadddo, ip, ipdo,
               ipdel, cloud, report, reportdelete, email, email_add, email_del,
               phone, phone_add, phone_del
  system_apps: list, appnav, unappnav, mynav, unmynav, applist, applistdo,
               mylist, mylistdo
  system_cache: (base), delall, deltemp, delgroup, deluser, dellang
  system_do: options
  system_editor: list, delete
  system_login: (base), do, out
  system_logs: list, show, delete, clean
  system_options: (base), do
  system_plugin: list, do, delete
  system_spam: (base), get
  system_test: (base), do
  system_update: (base), iswritable, hand, one, two, twodo, three, threedo

tag:
  tag_add: (base), do
  tag_add_ajax: (base), do
  tag_admin_do: adddo, isaudit, del, opt
  tag_admin_options: (base), do

topic:
  topic_add: (base), do
  topic_admin_options: (base), do
  topic_admin_permissions: (base), do
  topic_admin_topic: list, delete, isaudit, isrecommend, istop, deletetopic,
                     edittopic, update, editview
  topic_ajax: topicaudit, isrecommend, book, topic_istop, isposts
  topic_edit: (base), do
  topic_move: (base), do
  topic_score: pay

user:
  user_admin_group: list, add, edit, delete
  user_admin_guestbook: list, delete
  user_admin_options: (base), do
  user_admin_permissions: (base), do
  user_admin_role: list, do
  user_admin_score: list, adddo, editdo, send, senddo, delete
  user_admin_user: list, edit, view, isenable, pwd, pwddo, deldata, admin,
                   clean, face, isrenzheng, isverify, ugid, add, adddo
  user_follow: (base), do, un
  user_forgetpwd: (base), resetpwd, do
  user_guestbook: (base), do, redo, delete
  user_invite: (base), code
  user_login: (base), do
  user_message: add, do
  user_register: (base), do
  user_resetpwd: (base), do
  user_signin: (base), ajax
  user_verify: (base), post, do, setemail, face, facedo

weibo:
  weibo_add: (base)
  weibo_admin_options: (base), do
  weibo_admin_permissions: (base), do
  weibo_admin_weibo: list, isaudit, delete
  weibo_photo: upload, list, delete
```

文章首页已改为同一 Action 协商 HTML/JSON；其余 APP 原 API 示例和空分发器已全部移除。核心中历史 `api` 权限键解析仅供遗留配置迁移参考，不代表仍有可访问的 APP API 分发入口。

## 3. 候选能力、角色与资源边界

以下为已确认业务规则下的**候选授权映射**。凡标为“逐分支核实”的路由都不能仅凭文件名直接授予或拒绝。

| 路由/能力族 | 目标能力键示例 | 候选角色 | 必须带入的资源范围/业务条件 |
| --- | --- | --- | --- |
| 公开内容列表与详情（`index/show/cate/tag/tags/search` 等） | `article.read.public`、`topic.read.public` | 游客、注册用户、内容审核员、小组管理员、系统管理员 | 仍过滤待审、私有、付费和禁用内容；读取某条资源不能因为路由可访问而绕过可见性检查 |
| 文章、话题创建 | `article.create`、`topic.create` | 注册用户、内容审核员、小组管理员；系统管理员允许 | 普通身份检查全站发布资格、对应 APP 开关和审核规则；系统管理员创建文章/话题按确认规则豁免这三项；话题还需 `groupid` 与小组状态/成员条件 |
| 编辑/删除本人内容 | `article.update.own`、`topic.delete.own`、`photo.update.own` | 注册用户、内容审核员、小组管理员 | 传入目标资源并核对作者 `userid`、内容状态；小组内容还核对 `groupid` |
| 审核文章/话题 | `article.moderate`、`topic.moderate` | 内容审核员、系统管理员；小组管理员仅限被管理小组 | 审核操作要区分内容域和 `groupid`；审核员自审尚未定稿；系统管理员创建文章/话题不要求审核后公开 |
| 小组成员/小组内容管理 | `group.member.manage`、`group.content.moderate` | 小组管理员、系统管理员 | 每次授权均绑定目标 `groupid`；小组管理员不得跨组，也不能获得全站审核/管理权 |
| 私信、个人设置、关注、个人空间、用户资料 | `message.read.own`、`user.profile.update.own` | 注册用户；公开资料读取可开放游客 | `userid`、发件人/收件人必须从已认证主体与数据库资源确定，不能仅信任请求参数 |
| APP 设置、路由权限、角色/用户管理、插件管理 | `system.app.manage`、`system.user.manage`、`system.rbac.manage`、`system.plugin.manage` | 系统管理员 | 不设置通用 APP 管理员；安装时创建的系统管理员账号须阻止其他管理员操作、修改、降权或删除 |
| 公开/受保护 JSON 表示 | 与对应 HTML 页面能力一致 | 使用现有用户身份；不新增 API 服务账号 | 同一 Action 的 JSON 表示必须复用相同资源范围、可见性、发布和审核判定 |
| AJAX、回调、混合 Action（`ajax/common/editor/callback` 等） | 按具体分支拆分能力，不设置通用 `app.ajax` | 逐分支确定 | 逐一确认 HTTP 方法、CSRF、目标对象、所有权、权限变化及外部回调身份 |
| 系统运维与全站设置（`system_*`） | `system.settings.manage`、`system.maintenance.execute` | 系统管理员；数据库迁移另属部署流程 | 除登录入口外均按系统管理操作保护；危险运维操作不得仅靠前端菜单隐藏 |

### 按 APP 的路由文件族分类

文件名分类是第一轮授权候选，不是对每个分支已完成的运行时行为审计。路径均相对 `app/<app>/action/`；`admin/`、`api/`、`my/` 表示对应子目录。

| APP | 公开读取候选 | 主体/资源写操作候选 | 系统管理或混合分支候选 | 目标主体、范围和旧规则 |
| --- | --- | --- | --- | --- |
| article | `index`（HTML/JSON 双模）, `cate,show,tag,tags` | `add,edit,delete,my,my/index,score` | `ajax,common,admin,admin/article,admin/cate,admin/options,admin/permissions,admin/sitemap` | 公开内容仍过滤待审/私有/付费；写操作核对 `articleid` 与作者；审核映射 `article.moderate`。只有该 APP 有安装权限初始数据，未配置键仍可能放行 |
| comment | `recomment`（核实是否含写入） | `add,delete,my,my/index` | `admin,admin/comment,admin/options` | `commentid`、作者和被评论资源；评论审核/删除与普通内容权限分离。旧安装数据无完整映射 |
| group | `index,cate,show,tag,tags,topic,user` | `create,edit,delete,audit,kicked,my,my/index,ajax` | `admin,admin/cate,admin/group,admin/options,admin/permissions,admin/upuser,plugin` | 小组/成员/话题操作绑定 `groupid`；组管理员只作用于管理的小组；审核员的全站审核能力与小组范围能力分开。旧安装数据无完整映射 |
| home | `index,info` | `my,report` | `admin,admin/info,admin/options,plugin,theme` | 个人数据绑定当前 `userid`；站点资料/主题配置为系统级；`report` 和插件 Hook 逐分支核实。旧安装数据无完整映射 |
| mail | — | — | `admin,admin/do,admin/options` | 邮件模板、发送及站点配置均按系统管理/后台任务核验；旧安装数据无完整映射 |
| message | —（所有读取按私信可见性处理） | `common,friend,index,msgbox,my,newmsg,read,sendbox,sendmsg,system,user` | `admin,admin/msg,admin/options` | 读写按 sender/recipient `userid` 和 `messageid` 授权；系统消息单独区分。JSON 与页面使用相同资源规则；旧安装数据无完整映射 |
| my | `index,common` | `invite,score,setting` | `admin,admin/options` | 用户自助功能绑定当前 `userid`；积分转移/设置操作需单独核实副作用；旧安装数据无完整映射 |
| photo | `index,show,album,user` | `create,upload,edit,delete,album,my,my/index,ajax` | `admin,admin/album,admin/photo,admin/options,admin/permissions` | 照片与相册分别核对 owner、`photoid`、`albumid` 和审核状态；Ajax 操作逐项核实。旧安装数据无完整映射 |
| pubs | `index,home`（核实公开范围） | `editor,draft,aliyun,code,email` | `admin,admin/options,plugin` | 编辑器、草稿、邮件/代码设置及插件管理不应由普通内容角色自然获得；回调需单独验证来源和签名。旧安装数据无完整映射 |
| search | `index,s,xs,common` | — | `admin,admin/options` | 搜索结果沿用被搜索资源的可见性授权；旧安装数据无完整映射 |
| system | `login`（登录流程） | — | `anti,apps,cache,do,editor,index,logo,logs,main,options,phpinfo,plugin,redis,spam,sql,test,update` | 系统级操作限制为系统管理员；对 SQL、升级、缓存清理、日志等按副作用分别设权。旧安装数据无完整映射 |
| tag | `index,topic` | `add,add_ajax` | `admin,admin/do,admin/list,admin/options` | `tagid`、创建者和关联内容；全局审核/删除与新增标签分开。旧安装数据无完整映射 |
| topic | `index,show,group,tag,tags` | `add,edit,delete,move,score,my,my/index,ajax` | `admin,admin/topic,admin/options,admin/permissions` | `topicid`、作者及 `groupid`；小组管理员仅管理自己负责小组；审核动作与管理设置分离。旧安装数据无完整映射 |
| user | `index,article,followed,group,role,space,topic`（按资料可见性过滤） | `follow,guestbook,invite,login,logout,message,my,my/common,my/index,register,resetpwd,signin,userinfo,verify,forgetpwd,anti` | `admin,admin/group,admin/guestbook,admin/options,admin/permissions,admin/role,admin/score,admin/user,plugin,system` | 自助资料/关注/留言限定当前 `userid`；管理他人、角色、权限只限系统管理员；安装管理员账号另有不可由其他管理员操作的保护规则。旧安装数据无完整映射 |
| weibo | `index,show` | `add,delete,my,my/index,photo` | `admin,admin/weibo,admin/options,admin/permissions` | 动态/图片按 `weiboid`、作者和媒体对象授权；审核和 APP 设置分离。旧安装数据无完整映射 |

### 按 APP 的首轮范围映射

| APP | 重点权限族 | 主要上下文 | 旧权限映射与核查重点 |
| --- | --- | --- | --- |
| article | read、create、update/delete、moderate、分类与 APP 设置 | `articleid`、作者 `userid`、审核状态 | 有安装路由权限初始数据；文章内容管理、审核和设置须拆开；发布总闸/审核按系统管理员例外处理 |
| comment | add、delete、recomment、moderate、设置 | `commentid`、作者、被评论对象 | 无完整全站路由矩阵；核实删除者与对象所有者规则 |
| group | create、update/delete、member.manage、topic.moderate、group settings | `groupid`、`userid`、founder/admin 成员关系 | 小组关系权限必须严格限组；`ajax/edit/audit/kicked` 含多个分支需逐项核查 |
| home | info/profile、report、theme 与 APP 设置 | 用户或站点级目标 | 报告提交与后台资料/主题设置分开 |
| mail | mail settings/operations | 站点级配置 | 管理路由仅系统管理员；核实邮件发送等副作用 |
| message | send/read/delete、friend、system/admin | `messageid`、sender/recipient `userid` | 私信只能按参与者授权；系统消息与用户私信区分 |
| my | invite、score、setting、个人资料 | 当前 `userid` | 自助设置仅允许主体本人；积分相关变更不能从“个人中心”路由名推断可授予 |
| photo | create/upload、edit/delete、album、moderate、settings | `photoid`、`albumid`、作者/专辑 owner | `ajax` 与 `album` 多分支；检查目标照片与专辑归属及审核状态 |
| pubs | editor、draft、email/code/plugin settings | 站点配置、媒体/草稿资源 | 插件与系统配置操作应为系统管理员；媒体上传需验证目标用途和主体 |
| search | search read | 查询词及搜索结果可见性 | 不授予写能力；搜索结果仍应用目标资源的可见性/权限过滤 |
| system | 全站设置、用户/插件/缓存/日志/升级/SQL 等 | 系统级 | 属于系统管理员高风险能力；逐个列出读操作与有副作用操作 |
| tag | add、audit、delete、settings | `tagid`、创建者、关联内容 | 新建/审核/全局删除分权；与普通内容编辑权限分开 |
| topic | create、update/delete、move、moderate、settings | `topicid`、作者、`groupid`、审核状态 | 话题审核与小组范围绑定；系统管理员创建文章/话题例外；小组管理员不得跨组 |
| user | login/register、profile、follow、guestbook、score、admin user/role/groups | 当前主体 `userid` 与目标 `userid` | 区分公开用户资料、自助操作和管理他人；保护安装管理员写入口 |
| weibo | create/delete、photo、moderate、settings | `weiboid`、作者及媒体资源 | 用户动态只能操作本人内容；后台审核/配置另行授权 |

## 4. 当前权限数据到目录的映射

| 当前配置/实现 | 当前行为 | 目录处理 |
| --- | --- | --- |
| `ts_permissions` 路由权限 | 目前安装数据只包含 article 的部分组权限；记录字段拆分 `app/action/mg/api/ts` | 只作为旧路由兼容源；不能推导资源所有权或全量业务能力 |
| APP 权限缓存文件/缓存值 | 权限配置为空时核心跳过该 APP 的路由权限检查；配置存在但缺少某个键时，`tsPermissionAllowed()` 默认允许 | 新权限目录需明确公开路由；未知受保护键应拒绝并可观测，不复用旧缺省允许 |
| `isadmin` 与全局后台限制 | 核心在 APP/admin 路由和 system 路由另行检查管理员身份 | 暂时作为兼容门禁；未来内容审核员路线需与 APP 设置后台路径分开，否则无法满足“审核员可审核但不是 APP 管理员” |
| Action 内 `isLogin()`、`isUser()`、作者/小组检查 | 分散于 Action 与模型中，不由路由键完整表达 | 逐步迁移为 `authorize(subject, capability, context)` 或保留为业务不变量；不得删除资源归属和审核/可见性检查 |
| 插件路由/Hook | 当前插件可参与 APP Hook，但没有完整的命名空间权限声明/注册契约 | 后续权限键须有插件命名空间和受限注册机制；插件不能通过缺键默认行为或宽泛豁免获取权限 |

## 5. 验收与未完成项

- [x] 盘点 15 个 APP 的 201 个 Action PHP 文件；全站旧 API 分发目录已移除。
- [x] 按核心拼接规则记录旧权限键族和源码中显式 `ts` 分支。
- [x] 对照安装 SQL 确认旧路由权限初始数据仅覆盖文章 APP 的部分路由。
- [ ] 对所有带写入副作用的分支逐一核对 HTTP 方法、CSRF、身份检查、作者/资源归属和审核状态；本目录的文件名分类不代替这项代码审计。
- [ ] 对 API 文件逐接口确认认证方式、写入能力、资源过滤和响应可见性。
- [ ] 对 APP 插件、Hook、异步任务和动态路由补齐权限声明与调用点盘点。
- [ ] 将动态旧路由逐项映射到稳定的新权限键，并记录每个旧键的兼容期、目标角色和回滚方式。

在以上未完成项关闭前，本目录可作为权限清点基线，不应直接据此批量启用默认拒绝或自动授予角色。

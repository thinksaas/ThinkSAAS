# ThinkSAAS 核心数据模型

## 表前缀

默认前缀为 `ts_`，实际前缀来自 `data/config.inc.php` 和 `dbprefix`。

数据库模型应通过前缀常量或 `tsApp` 自动拼接表名，不应硬编码其他项目前缀。

完整、权威的建表字段、索引、默认值和初始数据以 [`install/install.sql`](../install/install.sql) 为准；以下是业务表域索引，不是完整 ER 图。安装 SQL 当前创建 57 张核心表；新增/升级表结构分别通过安装 SQL（新安装基线）和独立迁移文件维护。

## 核心表域

### 用户域

- `ts_user`：账号、密码盐、Email、手机号
- `ts_user_info`：用户资料、角色、积分、签到和状态
- `ts_user_role`：用户角色定义（不是 `ts_role`）
- `ts_user_follow`：关注关系
- `ts_user_invites`：邀请码
- `ts_user_score`：积分规则
- `ts_user_score_log`：积分流水

### 内容域

- `ts_topic`：话题主体
- `ts_topic_type`：话题分类
- `ts_topic_photo`：话题图片
- `ts_topic_user`：付费或已购买话题关联
- `ts_article`：文章主体
- `ts_article_content`：文章正文
- `ts_article_cate`：文章分类
- `ts_photo`：图片
- `ts_photo_album`：相册
- `ts_weibo`：短动态

### 社区域

- `ts_group`：小组
- `ts_group_cate`：小组分类
- `ts_group_user`：小组成员
- `ts_group_user_isaudit`：小组成员审核

### 互动域

- `ts_comment`：评论和楼中楼回复
- `ts_love`：点赞
- `ts_collect`：收藏
- `ts_message`：站内消息

### 标签域

- `ts_tag`
- `ts_tag_*_index`：对象与标签的关联

### 系统域

- `ts_system_options`：全站配置
- `ts_permissions`：权限配置
- `ts_cache`：数据库缓存
- `ts_logs`：行为日志
- `ts_anti_*`：反垃圾和封禁数据

## 数据一致性

复合写操作应使用事务或明确补偿流程：

- 注册
- 发帖
- 评论
- 删除内容
- 积分变动
- 支付和续期

安装 SQL 中大量历史表仍使用 MyISAM，包括部分内容主体表；MyISAM 不支持事务。新增表优先使用 InnoDB。跨表写操作不能仅因调用了事务 API 就假设所有历史表都可回滚；实现时核对涉及表的引擎，并设计补偿和恢复步骤。

## 核心表结构索引

| 业务域 | 主要表 | 关系/用途提示 |
| --- | --- | --- |
| 账号与角色 | `ts_user`、`ts_user_info`、`ts_user_role`、`ts_user_follow`、`ts_user_score`、`ts_user_score_log` | 用户基本身份、扩展资料、角色、关注和积分流水；详见安装 SQL 中各表字段。 |
| 话题 | `ts_topic`、`ts_topic_type`、`ts_topic_photo`、`ts_topic_user`、`ts_topic_edit` | 话题主体、分类、图片、阅读关联与编辑记录。 |
| 文章 | `ts_article`、`ts_article_cate`、`ts_article_content`、`ts_article_user` | 文章元信息和正文分表；`articleid` 用于关联。 |
| 小组 | `ts_group`、`ts_group_cate`、`ts_group_user`、`ts_group_user_isaudit` | 小组主体、分类、成员及待审成员关系。 |
| 评论与互动 | `ts_comment`、`ts_love`、`ts_collect`、`ts_message` | 评论、点赞、收藏和站内消息。 |
| 标签 | `ts_tag`、`ts_tag_article_index`、`ts_tag_group_index`、`ts_tag_photo_index`、`ts_tag_topic_index`、`ts_tag_user_index` | 标签主体及各对象的关联表。 |
| 系统 | `ts_system_options`、`ts_permissions`、`ts_cache`、`ts_logs`、`ts_draft`、`ts_upload` | 站点配置、权限、数据库缓存、行为记录、草稿和上传记录。 |

字段名、主键/唯一键、索引和存储引擎可能随版本变化；以安装 SQL 与迁移记录为准。自动化安装结构检查见 [`InstallSqlIntegrationTest.php`](../tests/Integration/InstallSqlIntegrationTest.php)。

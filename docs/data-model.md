# ThinkSAAS 核心数据模型

## 表前缀

默认前缀为 `ts_`，实际前缀来自 `data/config.inc.php` 和 `dbprefix`。

数据库模型应通过前缀常量或 `tsApp` 自动拼接表名，不应硬编码其他项目前缀。

## 核心表域

### 用户域

- `ts_user`：账号、密码盐、Email、手机号
- `ts_user_info`：用户资料、角色、积分、签到和状态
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

MyISAM 不支持事务；新增表应优先使用 InnoDB，保持旧表兼容时需明确兼容策略。

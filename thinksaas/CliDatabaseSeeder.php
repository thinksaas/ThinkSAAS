<?php

final class ThinkSAASCliDatabaseSeeder
{
    private $db;
    private $prefix;
    private $root;
    private $databaseName;
    private $created = array();

    public function __construct(mysqli $db, $prefix, $root, $databaseName)
    {
        if (!is_string($prefix) || preg_match('/^[A-Za-z0-9_]*$/', $prefix) !== 1) {
            throw new InvalidArgumentException('Invalid database table prefix.');
        }

        $this->db = $db;
        $this->prefix = $prefix;
        $this->root = $root;
        $this->databaseName = $databaseName;
    }

    public function seed()
    {
        $this->requireTables(array(
            'user',
            'user_info',
            'article',
            'article_cate',
            'article_content',
            'group',
            'group_cate',
            'group_user',
            'topic',
            'topic_type',
            'comment',
            'photo_album',
            'photo',
            'tag',
            'tag_article_index',
            'tag_topic_index',
        ));

        $userSpecs = $this->userSpecs();
        $existingUsers = array();
        foreach ($userSpecs as $spec) {
            $existingUsers[$spec['email']] = $this->findOne(
                'user',
                'userid,pwd,salt',
                array('email' => $spec['email'])
            );
        }

        $password = $this->loadSeedPassword((bool)array_filter($existingUsers));
        $this->verifyExistingUsers($userSpecs, $existingUsers, $password);
        $this->ensureImages();

        $users = $this->seedUsers($userSpecs, $existingUsers, $password);
        $articleCategories = $this->seedArticleCategories();
        $groupCategories = $this->seedGroupCategories();
        $groups = $this->seedGroups($users, $groupCategories);
        $topicTypes = $this->seedTopicTypes($groups);
        $articles = $this->seedArticles($users, $articleCategories);
        $topics = $this->seedTopics($users, $groups, $topicTypes);
        $tags = $this->seedTags($articles, $topics);
        $this->seedComments($users, $articles, $topics);
        $this->seedAlbumsAndPhotos($users);
        $this->refreshCounters($users, $groups, $articles, $topics, $groupCategories, $topicTypes);

        return array(
            'counts' => array(
                'users' => count($users),
                'articles' => count($articles),
                'groups' => count($groups),
                'topics' => count($topics),
                'comments' => 30,
                'albums' => 2,
                'photos' => 8,
                'tags' => count($tags),
                'local_images' => 18,
            ),
            'created' => $this->created,
            'accounts' => array_map(function ($user) {
                return array(
                    'email' => $user['email'],
                    'username' => $user['username'],
                );
            }, $users),
            'password' => $password,
        );
    }

    private function userSpecs()
    {
        $users = array();
        for ($index = 1; $index <= 5; $index++) {
            $number = sprintf('%02d', $index);
            $users[] = array(
                'email' => 'thinksaas.demo.user' . $number . '@example.test',
                'username' => '测试用户' . $number,
                'signed' => 'ThinkSAAS 本地测试数据',
            );
        }

        return $users;
    }

    private function loadSeedPassword($hasExistingUsers)
    {
        $file = $this->credentialsFile();
        if (is_file($file)) {
            $data = json_decode((string)file_get_contents($file), true);
            if (!is_array($data) || !isset($data['password']) || !is_string($data['password'])) {
                throw new RuntimeException('本机测试账号凭据文件格式无效：' . $file);
            }

            return $data['password'];
        }

        if ($hasExistingUsers) {
            throw new RuntimeException(
                '发现测试用户但本机凭据文件不存在。为避免覆盖账号密码，已停止写入。'
            );
        }

        $password = 'TSdemo-' . bin2hex(random_bytes(12));
        $directory = dirname($file);
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('无法创建本机测试凭据目录：' . $directory);
        }

        $content = json_encode(
            array('password' => $password),
            JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
        );
        if (file_put_contents($file, $content . PHP_EOL, LOCK_EX) === false) {
            throw new RuntimeException('无法保存本机测试账号凭据：' . $file);
        }
        @chmod($file, 0600);

        return $password;
    }

    private function credentialsFile()
    {
        $base = getenv('LOCALAPPDATA');
        if (!is_string($base) || $base === '') {
            $base = getenv('APPDATA');
        }
        if (!is_string($base) || $base === '') {
            $base = getenv('HOME');
        }
        if (!is_string($base) || $base === '') {
            $base = sys_get_temp_dir();
        }

        $root = realpath($this->root);
        $name = hash('sha256', ($root ?: $this->root) . '|' . $this->databaseName) . '.json';
        return rtrim($base, '\\/') . DIRECTORY_SEPARATOR . 'ThinkSAAS' .
            DIRECTORY_SEPARATOR . 'test-seed' . DIRECTORY_SEPARATOR . $name;
    }

    private function verifyExistingUsers(array $specs, array $existingUsers, $password)
    {
        foreach ($specs as $spec) {
            $user = $existingUsers[$spec['email']];
            if (!$user) {
                continue;
            }

            if (!hash_equals((string)$user['pwd'], md5((string)$user['salt'] . $password))) {
                throw new RuntimeException(
                    '测试用户已存在且密码与本机凭据不匹配：' . $spec['email'] .
                    '。未修改该账号或其他站点数据。'
                );
            }

            $profile = $this->findOne(
                'user_info',
                'userid,email,username',
                array('userid' => (int)$user['userid'])
            );
            if (
                $profile &&
                ((string)$profile['email'] !== $spec['email'] ||
                    (string)$profile['username'] !== $spec['username'])
            ) {
                throw new RuntimeException(
                    '测试用户资料与 seed 标识不匹配：' . $spec['email'] .
                    '。未修改该账号或其他站点数据。'
                );
            }
        }
    }

    private function seedUsers(array $specs, array $existingUsers, $password)
    {
        $users = array();
        foreach ($specs as $spec) {
            $row = $existingUsers[$spec['email']];
            if ($row) {
                $userid = (int)$row['userid'];
            } else {
                $salt = bin2hex(random_bytes(16));
                $userid = $this->insert('user', array(
                    'pwd' => md5($salt . $password),
                    'salt' => $salt,
                    'email' => $spec['email'],
                    'phone' => $spec['email'],
                ));
                $this->incrementCreated('users');
            }

            if (!$this->findOne('user_info', 'userid', array('userid' => $userid))) {
                $this->insert('user_info', array(
                    'userid' => $userid,
                    'ugid' => 3,
                    'username' => $spec['username'],
                    'email' => $spec['email'],
                    'phone' => $spec['email'],
                    'sex' => '保密',
                    'signed' => $spec['signed'],
                    'allscore' => 100,
                    'count_score' => 100,
                    'isadmin' => 0,
                    'isenable' => 0,
                    'isverify' => 1,
                    'addtime' => time(),
                    'uptime' => time(),
                ));
            }

            $users[] = array(
                'userid' => $userid,
                'email' => $spec['email'],
                'username' => $spec['username'],
            );
        }

        return $users;
    }

    private function seedArticleCategories()
    {
        $names = array('开发实践', '社区生活');
        $categories = array();
        foreach ($names as $index => $name) {
            $name = '测试数据-' . $name;
            $categories[] = $this->createIfMissing(
                'article_cate',
                'cateid',
                array('referid' => 0, 'catename' => $name),
                array(
                    'referid' => 0,
                    'catename' => $name,
                    'cateinfo' => '由 bin/ts db:seed 创建的本地测试分类。',
                    'orderid' => $index + 1,
                ),
                'article_categories'
            );
        }

        return $categories;
    }

    private function seedGroupCategories()
    {
        $names = array('技术交流', '生活分享');
        $categories = array();
        foreach ($names as $index => $name) {
            $name = '测试数据-' . $name;
            $categories[] = $this->createIfMissing(
                'group_cate',
                'cateid',
                array('referid' => 0, 'catename' => $name),
                array(
                    'catename' => $name,
                    'referid' => 0,
                    'uptime' => time(),
                ),
                'group_categories'
            );
        }

        return $categories;
    }

    private function seedGroups(array $users, array $categories)
    {
        $groups = array();
        for ($index = 1; $index <= 2; $index++) {
            $number = sprintf('%02d', $index);
            $filename = 'group-' . $number . '.png';
            $owner = $users[$index - 1];
            $groupName = '测试数据-开发小组-' . $number;
            $groupid = $this->createIfMissing(
                'group',
                'groupid',
                array('groupname' => $groupName),
                array(
                    'userid' => $owner['userid'],
                    'cateid' => $categories[$index - 1],
                    'groupname' => $groupName,
                    'groupdesc' => '本地演示小组，可用于测试成员管理、帖子列表和评论流程。',
                    'path' => 'demo',
                    'photo' => 'demo/' . $filename,
                    'joinway' => 0,
                    'addtime' => time() - ($index * 3600),
                    'isopen' => 1,
                    'isaudit' => 0,
                    'ispost' => 0,
                    'isshow' => 1,
                    'ispostaudit' => 0,
                    'uptime' => time(),
                ),
                'groups'
            );
            $this->updateById('group', 'groupid', $groupid, array('isrecommend' => 1));
            $groups[] = $groupid;
        }

        for ($groupIndex = 0; $groupIndex < count($groups); $groupIndex++) {
            $groupid = $groups[$groupIndex];
            $ownerId = $users[$groupIndex]['userid'];
            foreach ($users as $user) {
                $this->insertIfMissing(
                    'group_user',
                    array('userid' => $user['userid'], 'groupid' => $groupid),
                    array(
                        'userid' => $user['userid'],
                        'groupid' => $groupid,
                        'isfounder' => $user['userid'] === $ownerId ? 1 : 0,
                        'addtime' => time(),
                    ),
                    'group_memberships'
                );
            }
        }

        return $groups;
    }

    private function seedTopicTypes(array $groups)
    {
        $types = array();
        foreach ($groups as $groupid) {
            $types[] = $this->createIfMissing(
                'topic_type',
                'typeid',
                array('groupid' => $groupid, 'typename' => '测试讨论'),
                array(
                    'groupid' => $groupid,
                    'typename' => '测试讨论',
                    'count_topic' => 0,
                ),
                'topic_types'
            );
        }

        return $types;
    }

    private function seedArticles(array $users, array $categories)
    {
        $titles = array(
            '模块化单体如何保持简单',
            '用 SSR 与 JSON 服务不同客户端',
            'ThinkSAAS APP 开发小记',
            '让测试数据可重复生成',
            '从页面路由逐步演进 API',
            '社区功能的权限边界',
            '本地调试图片上传流程',
            'PHP 项目部署前的检查清单',
        );
        $articles = array();

        foreach ($titles as $index => $titleText) {
            $number = $index + 1;
            $title = '测试数据-' . $titleText;
            $user = $users[$index % count($users)];
            $categoryId = $categories[$index % count($categories)];
            $photo = 'demo/article-' . sprintf('%02d', $number) . '.png';
            $content = '<p>这是由 <strong>php bin/ts db:seed</strong> 生成的本地测试文章。</p>' .
                '<p>内容用于验证文章详情、作者信息、分类、封面和评论关联。</p>';
            $articleid = $this->createIfMissing(
                'article',
                'articleid',
                array('userid' => $user['userid'], 'title' => $title),
                array(
                    'userid' => $user['userid'],
                    'cateid' => $categoryId,
                    'title' => $title,
                    'tags' => '测试数据,ThinkSAAS',
                    'gaiyao' => '本地测试文章：' . $titleText,
                    'score' => 0,
                    'path' => 'demo',
                    'photo' => $photo,
                    'istop' => $number === 1 ? 1 : 0,
                    'isaudit' => 0,
                    'isrecommend' => $number % 3 === 0 ? 1 : 0,
                    'count_view' => $number * 3,
                    'addtime' => date('Y-m-d H:i:s', time() - ($number * 3600)),
                    'uptime' => time(),
                ),
                'articles'
            );

            $this->insertIfMissing(
                'article_content',
                array('articleid' => $articleid),
                array(
                    'articleid' => $articleid,
                    'userid' => $user['userid'],
                    'content' => $content,
                ),
                'article_contents'
            );
            $articles[] = array('articleid' => $articleid, 'userid' => $user['userid']);
        }

        return $articles;
    }

    private function seedTopics(array $users, array $groups, array $topicTypes)
    {
        $topics = array();
        for ($number = 1; $number <= 12; $number++) {
            $groupIndex = ($number - 1) % count($groups);
            $user = $users[($number + 1) % count($users)];
            $title = '测试数据-小组帖子-' . sprintf('%02d', $number);
            $content = '<p>这是一条用于验证小组话题列表的本地测试帖子。</p>' .
                '<p>可以检查小组归属、作者、浏览量和评论数据。</p>';
            $topicid = $this->createIfMissing(
                'topic',
                'topicid',
                array(
                    'groupid' => $groups[$groupIndex],
                    'userid' => $user['userid'],
                    'title' => $title,
                ),
                array(
                    'groupid' => $groups[$groupIndex],
                    'typeid' => $topicTypes[$groupIndex],
                    'userid' => $user['userid'],
                    'title' => $title,
                    'content' => $content,
                    'gaiyao' => '本地测试帖子，用于验证小组话题展示和评论。',
                    'score' => 0,
                    'count_view' => $number * 2,
                    'istop' => $number === 1 ? 1 : 0,
                    'isclose' => 0,
                    'iscomment' => 0,
                    'isaudit' => 0,
                    'isdelete' => 0,
                    'isrecommend' => $number % 4 === 0 ? 1 : 0,
                    'addtime' => time() - ($number * 1800),
                    'uptime' => time(),
                ),
                'topics'
            );
            $topics[] = array(
                'topicid' => $topicid,
                'userid' => $user['userid'],
                'groupid' => $groups[$groupIndex],
            );
        }

        return $topics;
    }

    private function seedComments(array $users, array $articles, array $topics)
    {
        for ($number = 1; $number <= 30; $number++) {
            $user = $users[($number - 1) % count($users)];
            $isArticleComment = $number <= 16;
            $parent = $isArticleComment
                ? $articles[($number - 1) % count($articles)]
                : $topics[($number - 17) % count($topics)];
            $ptable = $isArticleComment ? 'article' : 'topic';
            $pkey = $isArticleComment ? 'articleid' : 'topicid';
            $pid = $parent[$pkey];
            $content = '测试数据评论-' . sprintf('%02d', $number) .
                '：这条评论用于验证列表、回复关系和评论计数。';

            $this->createIfMissing(
                'comment',
                'commentid',
                array(
                    'ptable' => $ptable,
                    'pkey' => $pkey,
                    'pid' => (string)$pid,
                    'content' => $content,
                ),
                array(
                    'ptable' => $ptable,
                    'pkey' => $pkey,
                    'pid' => (string)$pid,
                    'referid' => 0,
                    'userid' => $user['userid'],
                    'touserid' => $parent['userid'],
                    'content' => $content,
                    'ispublic' => 0,
                    'isaudit' => 0,
                    'addtime' => time() - ($number * 300),
                ),
                'comments'
            );
        }
    }

    private function seedTags(array $articles, array $topics)
    {
        $tagNames = array(
            '测试数据-PHP',
            '测试数据-开发',
            '测试数据-社区',
            '测试数据-ThinkSAAS',
        );
        $tagIds = array();

        foreach ($tagNames as $tagName) {
            $tagIds[] = $this->createIfMissing(
                'tag',
                'tagid',
                array('tagname' => $tagName),
                array(
                    'tagname' => $tagName,
                    'count_article' => 0,
                    'count_topic' => 0,
                    'isaudit' => 0,
                    'uptime' => time(),
                ),
                'tags'
            );
        }

        foreach ($articles as $index => $article) {
            $tagid = $tagIds[$index % count($tagIds)];
            $this->insertIfMissing(
                'tag_article_index',
                array('articleid' => $article['articleid'], 'tagid' => $tagid),
                array('articleid' => $article['articleid'], 'tagid' => $tagid),
                'tag_article_indexes'
            );
        }

        foreach ($topics as $index => $topic) {
            $tagid = $tagIds[$index % count($tagIds)];
            $this->insertIfMissing(
                'tag_topic_index',
                array('topicid' => $topic['topicid'], 'tagid' => $tagid),
                array('topicid' => $topic['topicid'], 'tagid' => $tagid),
                'tag_topic_indexes'
            );
        }

        foreach ($tagIds as $tagid) {
            $this->updateById('tag', 'tagid', $tagid, array(
                'count_article' => $this->countRows('tag_article_index', array('tagid' => $tagid)),
                'count_topic' => $this->countRows('tag_topic_index', array('tagid' => $tagid)),
                'isaudit' => 0,
                'uptime' => time(),
            ));
        }

        return $tagIds;
    }

    private function seedAlbumsAndPhotos(array $users)
    {
        for ($albumNumber = 1; $albumNumber <= 2; $albumNumber++) {
            $owner = $users[$albumNumber - 1];
            $albumName = '测试数据-相册-' . sprintf('%02d', $albumNumber);
            $albumid = $this->createIfMissing(
                'photo_album',
                'albumid',
                array('userid' => $owner['userid'], 'albumname' => $albumName),
                array(
                    'userid' => $owner['userid'],
                    'path' => 'demo',
                    'albumface' => '',
                    'albumname' => $albumName,
                    'albumdesc' => '由 bin/ts db:seed 创建的本地图片测试相册。',
                    'count_photo' => 0,
                    'count_view' => 0,
                    'isaudit' => 0,
                    'addtime' => date('Y-m-d H:i:s'),
                    'uptime' => date('Y-m-d H:i:s'),
                ),
                'albums'
            );
            $this->updateById('photo_album', 'albumid', $albumid, array('isrecommend' => 1));

            $firstPhoto = '';
            for ($offset = 1; $offset <= 4; $offset++) {
                $photoNumber = (($albumNumber - 1) * 4) + $offset;
                $photourl = 'demo/photo-' . sprintf('%02d', $photoNumber) . '.png';
                $file = $this->imagePath('photo', $photourl);
                $photoid = $this->createIfMissing(
                    'photo',
                    'photoid',
                    array('albumid' => $albumid, 'title' => '测试数据图片-' . sprintf('%02d', $photoNumber)),
                    array(
                        'albumid' => $albumid,
                        'userid' => $owner['userid'],
                        'title' => '测试数据图片-' . sprintf('%02d', $photoNumber),
                        'phototype' => 'png',
                        'path' => 'demo',
                        'photourl' => $photourl,
                        'photosize' => is_file($file) ? (string)filesize($file) : '0',
                        'photodesc' => '本地测试图片，用于相册列表和详情页面。',
                        'count_view' => 0,
                        'count_comment' => 0,
                        'count_love' => 0,
                        'isrecommend' => $photoNumber === 1 ? 1 : 0,
                        'addtime' => date('Y-m-d H:i:s', time() - ($photoNumber * 600)),
                        'uptime' => time(),
                    ),
                    'photos'
                );

                if ($firstPhoto === '') {
                    $firstPhoto = $photourl;
                }
                if ($photoid < 1) {
                    throw new RuntimeException('无法创建测试相册图片记录。');
                }
            }

            $this->updateById('photo_album', 'albumid', $albumid, array(
                'count_photo' => $this->countRows('photo', array('albumid' => $albumid)),
                'albumface' => $firstPhoto,
            ));
        }
    }

    private function seedImages()
    {
        for ($number = 1; $number <= 8; $number++) {
            $suffix = sprintf('%02d', $number);
            $this->createDemoImage('article', 'article-' . $suffix . '.png', 'ARTICLE ' . $suffix, $number);
            $this->createDemoImage('photo', 'photo-' . $suffix . '.png', 'PHOTO ' . $suffix, $number + 8);
        }

        for ($number = 1; $number <= 2; $number++) {
            $suffix = sprintf('%02d', $number);
            $this->createDemoImage('group', 'group-' . $suffix . '.png', 'GROUP ' . $suffix, $number + 16);
        }
    }

    private function ensureImages()
    {
        if (!extension_loaded('gd') || !function_exists('imagepng')) {
            throw new RuntimeException('PHP GD is required to generate local demo images.');
        }

        $this->seedImages();
    }

    private function createDemoImage($app, $filename, $label, $paletteIndex)
    {
        $relative = 'demo/' . $filename;
        $path = $this->imagePath($app, $relative);
        if (is_file($path)) {
            if (@getimagesize($path) === false) {
                throw new RuntimeException('Existing demo image is invalid and was not overwritten: ' . $path);
            }
            return;
        }

        $directory = dirname($path);
        if (!is_dir($directory) && !mkdir($directory, 0777, true) && !is_dir($directory)) {
            throw new RuntimeException('Unable to create image directory: ' . $directory);
        }

        $palette = array(
            array(38, 91, 128),
            array(53, 117, 94),
            array(129, 83, 125),
            array(176, 113, 56),
            array(57, 118, 143),
            array(157, 76, 80),
        );
        $color = $palette[$paletteIndex % count($palette)];
        $image = imagecreatetruecolor(800, 450);
        $background = imagecolorallocate($image, $color[0], $color[1], $color[2]);
        $accent = imagecolorallocate(
            $image,
            min(255, $color[0] + 35),
            min(255, $color[1] + 35),
            min(255, $color[2] + 35)
        );
        $white = imagecolorallocate($image, 255, 255, 255);
        imagefill($image, 0, 0, $background);
        imagefilledellipse($image, 690, 90, 260, 260, $accent);
        imagefilledrectangle($image, 0, 360, 800, 450, $accent);
        imagestring($image, 5, 36, 34, 'ThinkSAAS DEMO', $white);
        imagestring($image, 5, 36, 70, $label, $white);

        $written = imagepng($image, $path, 6);
        imagedestroy($image);
        if (!$written || !is_file($path) || filesize($path) < 1) {
            throw new RuntimeException('Unable to generate demo image: ' . $path);
        }
    }

    private function imagePath($app, $relative)
    {
        if (!in_array($app, array('article', 'group', 'photo'), true)) {
            throw new InvalidArgumentException('Unsupported demo image APP.');
        }

        return $this->root . DIRECTORY_SEPARATOR . 'uploadfile' . DIRECTORY_SEPARATOR .
            $app . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    }

    private function refreshCounters(
        array $users,
        array $groups,
        array $articles,
        array $topics,
        array $groupCategories,
        array $topicTypes
    ) {
        foreach ($articles as $article) {
            $this->updateById('article', 'articleid', $article['articleid'], array(
                'count_comment' => $this->countRows('comment', array(
                    'ptable' => 'article',
                    'pkey' => 'articleid',
                    'pid' => (string)$article['articleid'],
                )),
            ));
        }

        foreach ($topics as $topic) {
            $this->updateById('topic', 'topicid', $topic['topicid'], array(
                'count_comment' => $this->countRows('comment', array(
                    'ptable' => 'topic',
                    'pkey' => 'topicid',
                    'pid' => (string)$topic['topicid'],
                )),
            ));
        }

        foreach ($groups as $groupid) {
            $this->updateById('group', 'groupid', $groupid, array(
                'count_user' => $this->countRows('group_user', array('groupid' => $groupid)),
                'count_topic' => $this->countRows('topic', array('groupid' => $groupid, 'isdelete' => 0)),
            ));
        }

        foreach ($users as $user) {
            $this->updateById('user_info', 'userid', $user['userid'], array(
                'count_group' => $this->countRows('group_user', array('userid' => $user['userid'])),
                'count_topic' => $this->countRows('topic', array('userid' => $user['userid'], 'isdelete' => 0)),
            ));
        }

        foreach ($groupCategories as $categoryId) {
            $this->updateById('group_cate', 'cateid', $categoryId, array(
                'count_group' => $this->countRows('group', array('cateid' => $categoryId)),
            ));
        }

        foreach ($topicTypes as $typeId) {
            $this->updateById('topic_type', 'typeid', $typeId, array(
                'count_topic' => $this->countRows('topic', array('typeid' => $typeId, 'isdelete' => 0)),
            ));
        }
    }

    private function requireTables(array $tables)
    {
        foreach ($tables as $table) {
            $this->query('SELECT 1 FROM ' . $this->table($table) . ' LIMIT 0');
        }
    }

    private function createIfMissing($table, $idField, array $criteria, array $data, $counter)
    {
        $existing = $this->findOne($table, $idField, $criteria);
        if ($existing) {
            return (int)$existing[$idField];
        }

        $id = $this->insert($table, $data);
        $this->incrementCreated($counter);
        return $id;
    }

    private function insertIfMissing($table, array $criteria, array $data, $counter)
    {
        if ($this->findOne($table, '1', $criteria)) {
            return false;
        }

        $this->insert($table, $data);
        $this->incrementCreated($counter);
        return true;
    }

    private function insert($table, array $data)
    {
        if (!$data) {
            throw new InvalidArgumentException('Cannot insert an empty seed record.');
        }

        $columns = array();
        $values = array();
        foreach ($data as $column => $value) {
            $columns[] = $this->identifier($column);
            $values[] = $this->literal($value);
        }

        $this->query(
            'INSERT INTO ' . $this->table($table) . ' (' . implode(',', $columns) .
            ') VALUES (' . implode(',', $values) . ')'
        );

        return (int)mysqli_insert_id($this->db);
    }

    private function updateById($table, $idField, $id, array $data)
    {
        $sets = array();
        foreach ($data as $column => $value) {
            $sets[] = $this->identifier($column) . '=' . $this->literal($value);
        }

        $this->query(
            'UPDATE ' . $this->table($table) . ' SET ' . implode(',', $sets) .
            ' WHERE ' . $this->identifier($idField) . '=' . (int)$id . ' LIMIT 1'
        );
    }

    private function findOne($table, $fields, array $criteria)
    {
        $result = $this->query(
            'SELECT ' . $fields . ' FROM ' . $this->table($table) .
            ' WHERE ' . $this->where($criteria) . ' LIMIT 1'
        );
        $row = mysqli_fetch_assoc($result);
        return $row ? $row : null;
    }

    private function countRows($table, array $criteria)
    {
        $result = $this->query(
            'SELECT COUNT(*) AS row_count FROM ' . $this->table($table) .
            ' WHERE ' . $this->where($criteria)
        );
        $row = mysqli_fetch_assoc($result);
        return (int)$row['row_count'];
    }

    private function where(array $criteria)
    {
        if (!$criteria) {
            throw new InvalidArgumentException('Seed queries require explicit conditions.');
        }

        $parts = array();
        foreach ($criteria as $column => $value) {
            $parts[] = $this->identifier($column) . '=' . $this->literal($value);
        }

        return implode(' AND ', $parts);
    }

    private function table($table)
    {
        $name = $this->prefix . $table;
        if (preg_match('/^[A-Za-z0-9_]+$/', $name) !== 1) {
            throw new InvalidArgumentException('Invalid seed table name.');
        }

        return '`' . $name . '`';
    }

    private function identifier($identifier)
    {
        if (!is_string($identifier) || preg_match('/^[A-Za-z0-9_]+$/', $identifier) !== 1) {
            throw new InvalidArgumentException('Invalid seed SQL identifier.');
        }

        return '`' . $identifier . '`';
    }

    private function literal($value)
    {
        if ($value === null) {
            return 'NULL';
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (is_int($value) || is_float($value)) {
            return (string)$value;
        }

        return "'" . mysqli_real_escape_string($this->db, (string)$value) . "'";
    }

    private function query($sql)
    {
        try {
            $result = mysqli_query($this->db, $sql);
        } catch (Throwable $error) {
            throw new RuntimeException('数据库 seed 查询失败：' . $error->getMessage(), 0, $error);
        }
        if ($result === false) {
            throw new RuntimeException('数据库 seed 查询失败：' . mysqli_error($this->db));
        }

        return $result;
    }

    private function incrementCreated($name)
    {
        if (!isset($this->created[$name])) {
            $this->created[$name] = 0;
        }
        $this->created[$name]++;
    }
}

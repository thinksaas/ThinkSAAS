<?php

define('IN_TS', true);
define('THINKROOT', dirname(__DIR__));
define('THINKAPP', THINKROOT . '/app');
define('THINKDATA', THINKROOT . '/data');
define('THINKSAAS', THINKROOT . '/thinksaas');
define('THINKPLUGIN', THINKROOT . '/plugins');

require THINKROOT . '/vendor/autoload.php';
require THINKROOT . '/thinksaas/tsFunction.php';
require THINKROOT . '/thinksaas/tsApp.php';
require THINKROOT . '/thinksaas/tsTemplate.php';
require THINKROOT . '/thinksaas/tsMigrator.php';
require THINKROOT . '/app/user/class.user.php';
require THINKROOT . '/app/topic/class.topic.php';
require THINKROOT . '/app/comment/class.comment.php';
require THINKROOT . '/app/article/class.article.php';
require THINKROOT . '/app/group/class.group.php';
require THINKROOT . '/tests/Support/AppDatabaseTestCase.php';
require THINKROOT . '/tests/Support/HttpFeatureTestCase.php';

$testDbPrefix = getenv('THINKSAAS_TEST_DB_PREFIX');
if (!defined('dbprefix')) {
    define('dbprefix', $testDbPrefix ?: 'ts_');
}

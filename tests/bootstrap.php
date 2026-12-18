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

<?php
defined ( 'IN_TS' ) or die ( 'Access Denied.' );

$format = null;
if (array_key_exists('format', $_GET)) {
	$format = $_GET['format'];
	if (!is_string($format) || !in_array(strtolower(trim($format)), array('html', 'json'), true)) {
		http_response_code(406);
		header('Content-Type: application/json; charset=utf-8');
		header('Vary: Accept');
		echo json_encode(array(
			'code' => 406,
			'status' => false,
			'message' => 'Unsupported response format.',
			'data' => null,
			'timestamp' => time(),
		), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
		exit;
	}
	$format = strtolower(trim($format));
}
$wantsJson = tsWantsJson($format);
header('Vary: Accept');

$cateid = 0;

// 列表
$page = tsIntval($_GET['page'],1);
$url = tsUrl ( 'article', 'index', array ('page' => '') );
$articlePage = $new['article']->getPublicArticlePage($page, 10, 0, true);
$arrArticle = $articlePage['list'];
$articleNum = $articlePage['total'];

$pageUrl = pagination ( $articleNum, 10, $page, $url );

foreach ($arrArticle as $key => $item) {
	$arrArticle[$key]['user'] = aac('user')->getSimpleUser($item['userid']);
	$arrArticle[$key]['cate'] = $new['article']->find('article_cate', array(
        'cateid' => $item ['cateid']
	));

	#封面图
	if ($item['photo']) {
		$arrArticle[$key]['photo_url'] = $new['article']->getArticlePhoto($item);
	}
}

if ($wantsJson) {
	$jsonArticles = array();
	foreach ($arrArticle as $item) {
		$user = isset($item['user']) && is_array($item['user']) ? $item['user'] : array();
		$category = isset($item['cate']) && is_array($item['cate']) ? $item['cate'] : array();
		$jsonArticles[] = array(
			'articleid' => (int)$item['articleid'],
			'title' => stripslashes($item['title']),
			'gaiyao' => stripslashes($item['gaiyao']),
			'score' => (int)$item['score'],
			'cateid' => (int)$item['cateid'],
			'catename' => isset($category['catename']) ? $category['catename'] : '',
			'photo_url' => isset($item['photo_url']) ? $item['photo_url'] : '',
			'count_comment' => (int)$item['count_comment'],
			'count_love' => (int)$item['count_love'],
			'count_view' => (int)$item['count_view'],
			'istop' => (int)$item['istop'],
			'addtime' => $item['addtime'],
			'user' => array(
				'userid' => isset($user['userid']) ? (int)$user['userid'] : 0,
				'username' => isset($user['username']) ? $user['username'] : '',
			),
		);
	}

	header('Content-Type: application/json; charset=utf-8');
	echo json_encode(array(
		'code' => 0,
		'status' => true,
		'message' => 'Success',
		'data' => array(
			'page' => $page,
			'per_page' => 10,
			'total' => $articleNum,
			'total_pages' => (int)ceil($articleNum / 10),
			'list' => $jsonArticles,
		),
		'timestamp' => time(),
	), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
	exit;
}

foreach ($arrArticle as $key => $item) {
	$arrArticle[$key]['title'] = tsTitle($item['title']);
	$arrArticle[$key]['gaiyao'] = tsTitle($item['gaiyao']);
}

// 推荐阅读
$arrRecommend = $new ['article']->getRecommendArticle ();

// 一周热门
$arrHot7 = $new ['article']->getHotArticle ( 7 );
// 一月热门
$arrHot30 = $new ['article']->getHotArticle ( 30 );


$sitekey = $TS_APP['appkey'];
$sitedesc = $TS_APP['appdesc'];
$title = '文章';

include template ( 'index' );
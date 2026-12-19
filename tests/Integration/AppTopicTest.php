<?php

namespace ThinkSAAS\Tests\Integration;

use ThinkSAAS\Tests\Support\AppDatabaseTestCase;

final class AppTopicTest extends AppDatabaseTestCase
{
    public function testTopicAndAuthorStatisticsCanBePersistedTogether(): void
    {
        $userid = $this->createUser('salt123', 'secret');
        $topicModel = new \topic($this->db);

        $topicid = $topicModel->create('topic', array(
            'userid' => $userid,
            'title' => '集成测试话题',
            'content' => '测试内容',
            'isaudit' => 0,
            'addtime' => time(),
        ));

        $topicCount = $topicModel->findCount('topic', array('userid' => $userid));
        $topicModel->update('user_info', array('userid' => $userid), array(
            'count_topic' => $topicCount,
        ));

        $record = $topicModel->find('topic', array('topicid' => $topicid));
        $userInfo = $topicModel->find('user_info', array('userid' => $userid));
        $this->assertSame('集成测试话题', $record['title']);
        $this->assertSame('1', $userInfo['count_topic']);
    }
}

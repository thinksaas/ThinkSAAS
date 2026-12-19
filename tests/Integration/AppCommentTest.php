<?php

namespace ThinkSAAS\Tests\Integration;

use ThinkSAAS\Tests\Support\AppDatabaseTestCase;

final class AppCommentTest extends AppDatabaseTestCase
{
    public function testCommentAndTopicCommentCountCanBePersistedTogether(): void
    {
        $userid = $this->createUser('salt123', 'secret');
        $topicModel = new \topic($this->db);
        $topicid = $topicModel->create('topic', array(
            'userid' => $userid,
            'title' => '评论目标',
            'content' => '内容',
        ));

        $commentModel = new \comment($this->db);
        $commentid = $commentModel->create('comment', array(
            'ptable' => 'topic',
            'pkey' => 'topicid',
            'pid' => $topicid,
            'userid' => $userid,
            'content' => '集成评论',
            'addtime' => time(),
        ));

        $count = $commentModel->findCount('comment', array(
            'ptable' => 'topic',
            'pkey' => 'topicid',
            'pid' => $topicid,
        ));
        $commentModel->update('topic', array('topicid' => $topicid), array(
            'count_comment' => $count,
        ));

        $topic = $commentModel->find('topic', array('topicid' => $topicid));
        $this->assertGreaterThan(0, $commentid);
        $this->assertSame('1', $topic['count_comment']);
    }
}

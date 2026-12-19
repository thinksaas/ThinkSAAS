<?php

namespace ThinkSAAS\Tests\Integration;

use ThinkSAAS\Tests\Support\AppDatabaseTestCase;

final class AppUserTest extends AppDatabaseTestCase
{
    public function testUserPasswordAndAccountStateCanBeRead(): void
    {
        $userid = $this->createUser('salt123', 'secret');
        $userModel = new \user($this->db);
        $record = $userModel->find('user', array('userid' => $userid));

        $this->assertSame(md5('salt123secret'), $record['pwd']);
        $this->assertTrue($userModel->isUser($userid));
        $this->assertFalse($userModel->isUser($userid + 100));
    }

    public function testScoreChangesUpdateUserBalanceAndHistory(): void
    {
        $userid = $this->createUser('salt123', 'secret');
        $userModel = new \user($this->db);

        $userModel->create('user_score', array(
            'scorename' => '发布话题',
            'app' => 'topic',
            'action' => 'add',
            'mg' => '',
            'api' => '',
            'ts' => 'do',
            'score' => 5,
            'status' => 0,
        ));

        $_SESSION['tsuser']['userid'] = $userid;
        $userModel->doScore('topic', 'add', '', '', 'do');

        $userInfo = $userModel->find('user_info', array('userid' => $userid));
        $this->assertSame('25', $userInfo['count_score']);

        $userModel->delScore($userid, '扣除积分', 10);
        $userInfo = $userModel->find('user_info', array('userid' => $userid));
        $this->assertSame('15', $userInfo['count_score']);

        $logCount = $userModel->findCount('user_score_log', array('userid' => $userid));
        $this->assertSame(2, intval($logCount));
    }
}

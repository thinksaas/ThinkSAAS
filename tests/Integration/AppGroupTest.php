<?php

namespace ThinkSAAS\Tests\Integration;

use ThinkSAAS\Tests\Support\AppDatabaseTestCase;

final class AppGroupTest extends AppDatabaseTestCase
{
    public function testGroupOwnerMemberAndAdminLookupsUseStoredRelationships(): void
    {
        $groupModel = new \group($this->db);
        $groupid = $groupModel->create('group', array(
            'userid' => 21,
            'groupname' => '集成测试小组',
        ));
        $groupModel->create('group_user', array(
            'userid' => 22,
            'groupid' => $groupid,
            'isadmin' => 1,
        ));
        $groupModel->create('group_user', array(
            'userid' => 23,
            'groupid' => $groupid,
            'isadmin' => 0,
        ));

        $this->assertTrue($groupModel->isGroup($groupid));
        $this->assertFalse($groupModel->isGroup($groupid + 100));
        $this->assertTrue($groupModel->isGroupCreater($groupid, 21));
        $this->assertFalse($groupModel->isGroupCreater($groupid, 22));
        $this->assertTrue($groupModel->isGroupAdmin($groupid, 22));
        $this->assertFalse($groupModel->isGroupAdmin($groupid, 23));
        $this->assertTrue($groupModel->isGroupUser($groupid, 23));
        $this->assertFalse($groupModel->isGroupUser($groupid, 24));
    }
}

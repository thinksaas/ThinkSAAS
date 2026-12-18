<?php

use PHPUnit\Framework\TestCase;

require_once THINKROOT . '/thinksaas/tsTemplate.php';

final class TsTemplateTest extends TestCase
{
    public function testParseConvertsIfLoopAndVariableTags(): void
    {
        $template = new tsTemplate();

        $result = $template->parse(
            '{if $show}<ul>{loop $items $item}<li>{$item}</li>{/loop}</ul>{/if}'
        );

        $this->assertStringContainsString('if($show)', $result);
        $this->assertStringContainsString('foreach((array)$items as $item)', $result);
        $this->assertStringContainsString('$item', $result);
    }

    public function testParseConvertsTsUrlAndTsTitleTags(): void
    {
        $template = new tsTemplate();

        $result = $template->parse('{tsUrl topic show id=12}{tsTitle $title}');

        $this->assertStringContainsString('tsurl', $result);
        $this->assertStringContainsString('tsTitle', $result);
    }
}

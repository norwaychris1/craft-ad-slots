<?php

namespace urgesta\adslots\tests\unit;

use PHPUnit\Framework\TestCase;
use urgesta\adslots\services\BotFilter;

class BotFilterTest extends TestCase
{
    public function testBrowsersCountAndToolsDoNot(): void
    {
        $f = new BotFilter();
        $this->assertFalse($f->isBot('Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 Version/17.0 Safari/605.1.15'));
        $this->assertTrue($f->isBot(''));
        $this->assertTrue($f->isBot(null));
        $this->assertTrue($f->isBot('Googlebot/2.1'));
        $this->assertTrue($f->isBot('curl/8.5.0'));
        $this->assertTrue($f->isBot('Mozilla/5.0 HeadlessChrome/120'));
    }
}

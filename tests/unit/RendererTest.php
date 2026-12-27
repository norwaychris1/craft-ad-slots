<?php

namespace urgesta\adslots\tests\unit;

use PHPUnit\Framework\TestCase;
use urgesta\adslots\services\Renderer;

class RendererTest extends TestCase
{
    public function testImageAdLinksThroughTheClickUrlAndEscapes(): void
    {
        $html = Renderer::html(
            ['slot' => 'side', 'type' => 'image', 'altText' => 'Say "hi" <b>', 'html' => null],
            '/actions/x?a=1&id=2',
            '/img/a b.png',
            300,
            250,
        );
        $this->assertStringContainsString('href="/actions/x?a=1&amp;id=2"', $html);
        $this->assertStringContainsString('alt="Say &quot;hi&quot; &lt;b&gt;"', $html);
        $this->assertStringContainsString('width="300" height="250"', $html);
        $this->assertStringContainsString('rel="sponsored noopener"', $html);
        $this->assertStringContainsString('class="ad-slot ad-slot-side"', $html);
    }

    public function testImageAdWithoutAnImageShowsNothing(): void
    {
        $this->assertSame('', Renderer::html(['slot' => 's', 'type' => 'image', 'altText' => '', 'html' => null], '/c', null));
    }

    public function testHtmlAdIsPrintedAsSaved(): void
    {
        $html = Renderer::html(['slot' => 's', 'type' => 'html', 'altText' => '', 'html' => '<p>Buy <b>now</b></p>'], '/c', null);
        $this->assertSame('<div class="ad-slot ad-slot-s"><p>Buy <b>now</b></p></div>', $html);
    }
}

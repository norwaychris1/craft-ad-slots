<?php

namespace urgesta\adslots\services;

use yii\base\Component;

/**
 * Decides from the User-Agent header whether a request is a crawler.
 * The header is read, compared and dropped. It is never written anywhere.
 */
class BotFilter extends Component
{
    public const DEFAULT_PATTERN = 'bot|crawl|spider|slurp|facebookexternalhit|embedly|preview|monitor|uptime|pingdom|lighthouse|headless|curl/|wget|python-requests|python-urllib|go-http-client|java/|libwww|httpclient|okhttp|axios|node-fetch|scrapy|phantomjs|ahrefs|semrush|mj12|dotbot|petalbot|bytespider|gptbot|claudebot|ccbot';

    /** Extra pattern from the plugin settings, a PCRE body without delimiters. */
    public string $extraPattern = '';

    public function isBot(?string $userAgent): bool
    {
        $userAgent = trim((string)$userAgent);

        // A real browser always sends one.
        if ($userAgent === '') {
            return true;
        }

        if (preg_match($this->regex(self::DEFAULT_PATTERN), $userAgent) === 1) {
            return true;
        }

        if ($this->extraPattern !== '') {
            // A pattern that does not compile is ignored rather than breaking the page.
            return @preg_match($this->regex($this->extraPattern), $userAgent) === 1;
        }

        return false;
    }

    private function regex(string $body): string
    {
        return '~' . str_replace('~', '\~', $body) . '~i';
    }
}

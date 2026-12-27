<?php

namespace urgesta\adslots\services;

/** Turns one chosen ad into HTML. */
class Renderer
{
    public static function html(array $ad, string $clickUrl, ?string $imageUrl, ?int $width = null, ?int $height = null): string
    {
        $slot = htmlspecialchars((string)$ad['slot'], ENT_QUOTES);
        if ($ad['type'] === 'html') {
            // Written only by admins (see AdsController), so it is printed as it was saved.
            return '<div class="ad-slot ad-slot-' . $slot . '">' . $ad['html'] . '</div>';
        }
        if (!$imageUrl) {
            return '';
        }
        $size = ($width && $height) ? ' width="' . $width . '" height="' . $height . '"' : '';
        $alt = htmlspecialchars((string)$ad['altText'], ENT_QUOTES);

        return '<div class="ad-slot ad-slot-' . $slot . '"><a href="' . htmlspecialchars($clickUrl, ENT_QUOTES)
            . '" rel="sponsored noopener" target="_blank"><img src="' . htmlspecialchars($imageUrl, ENT_QUOTES)
            . '" alt="' . $alt . '"' . $size . ' loading="lazy"></a></div>';
    }
}

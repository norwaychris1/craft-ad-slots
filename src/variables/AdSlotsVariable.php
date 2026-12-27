<?php

namespace urgesta\adslots\variables;

use Craft;
use craft\elements\Asset;
use craft\helpers\Template;
use craft\helpers\UrlHelper;
use Twig\Markup;
use urgesta\adslots\Plugin;
use urgesta\adslots\services\Picker;
use urgesta\adslots\services\Renderer;
use urgesta\adslots\services\Rules;

/** craft.adSlots in Twig. */
class AdSlotsVariable
{
    /**
     * {{ craft.adSlots.show('sidebar') }}
     * Options: { mode: 'turn' | 'random' }. Prints nothing when no ad is live in the slot.
     */
    public function show(string $slot, array $options = []): Markup
    {
        $plugin = Plugin::getInstance();
        $ads = $plugin->ads;
        if (!Rules::validSlot($slot)) {
            return Template::raw('');
        }
        $mode = ($options['mode'] ?? 'turn') === 'random' ? 'random' : 'turn';
        $picked = Picker::pickRendered($ads->all($slot), $ads->today(), $ads->shownToday(), $mode, static function (array $ad): string {
            $imageUrl = null;
            $w = $h = null;
            if ($ad['type'] === 'image' && $ad['assetId']) {
                $asset = Asset::find()->id((int)$ad['assetId'])->one();
                $imageUrl = $asset?->getUrl();
                $w = $asset?->getWidth();
                $h = $asset?->getHeight();
            }
            $clickUrl = UrlHelper::actionUrl('urgesta-ad-slots/click/go', ['id' => (int)$ad['id']]);

            return Renderer::html($ad, $clickUrl, $imageUrl, $w, $h);
        });
        if ($picked === null) {
            return Template::raw('');
        }
        [$ad, $html] = $picked;

        if ($html !== '' && $this->countsAsView()) {
            $ads->count((int)$ad['id'], 'impressions');
        }

        return Template::raw($html);
    }

    private function countsAsView(): bool
    {
        $request = Craft::$app->getRequest();

        return $request->getIsSiteRequest()
            && $request->getIsGet()
            && !$request->getIsAjax()
            && !$request->getIsPreview()
            && !$request->getIsLivePreview()
            && !$request->getHadToken()
            && !Plugin::getInstance()->botFilter->isBot($request->getUserAgent());
    }
}

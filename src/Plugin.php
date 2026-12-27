<?php

namespace urgesta\adslots;

use Craft;
use craft\base\Plugin as BasePlugin;
use craft\events\RegisterCpNavItemsEvent;
use craft\events\RegisterUrlRulesEvent;
use craft\events\RegisterUserPermissionsEvent;
use craft\services\UserPermissions;
use craft\web\twig\variables\Cp;
use craft\web\twig\variables\CraftVariable;
use craft\web\UrlManager;
use urgesta\adslots\services\Ads;
use urgesta\adslots\services\BotFilter;
use urgesta\adslots\variables\AdSlotsVariable;
use yii\base\Event;

/**
 * Ad Slots: image or HTML ads in named slots, with daily impression and click counts.
 *
 * @property-read Ads $ads
 * @property-read BotFilter $botFilter
 */
class Plugin extends BasePlugin
{
    public const PERMISSION = 'urgesta-ad-slots:manageAds';

    public string $schemaVersion = '1.0.0';

    public bool $hasCpSection = true;

    public bool $hasCpSettings = false;

    public static function config(): array
    {
        return [
            'components' => [
                'ads' => ['class' => Ads::class],
                'botFilter' => ['class' => BotFilter::class],
            ],
        ];
    }

    public function init(): void
    {
        parent::init();

        Event::on(CraftVariable::class, CraftVariable::EVENT_INIT, static function (Event $event) {
            /** @var CraftVariable $variable */
            $variable = $event->sender;
            $variable->set('adSlots', AdSlotsVariable::class);
        });

        Event::on(UrlManager::class, UrlManager::EVENT_REGISTER_CP_URL_RULES, static function (RegisterUrlRulesEvent $event) {
            $event->rules['urgesta-ad-slots'] = 'urgesta-ad-slots/ads/index';
            $event->rules['urgesta-ad-slots/new'] = 'urgesta-ad-slots/ads/edit';
            $event->rules['urgesta-ad-slots/<id:\d+>'] = 'urgesta-ad-slots/ads/edit';
        });

        Event::on(UserPermissions::class, UserPermissions::EVENT_REGISTER_PERMISSIONS, static function (RegisterUserPermissionsEvent $event) {
            $event->permissions[] = [
                'heading' => Craft::t('urgesta-ad-slots', 'Ad Slots'),
                'permissions' => [
                    self::PERMISSION => ['label' => Craft::t('urgesta-ad-slots', 'Manage ads')],
                ],
            ];
        });
    }

    public function getCpNavItem(): ?array
    {
        if (!Craft::$app->getUser()->checkPermission(self::PERMISSION)) {
            return null;
        }
        $item = parent::getCpNavItem();
        $item['label'] = Craft::t('urgesta-ad-slots', 'Ad Slots');
        $item['url'] = 'urgesta-ad-slots';

        return $item;
    }
}

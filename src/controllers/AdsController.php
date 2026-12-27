<?php

namespace urgesta\adslots\controllers;

use Craft;
use craft\elements\Asset;
use craft\web\Controller;
use urgesta\adslots\Plugin;
use urgesta\adslots\services\Rules;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/** Control panel pages. Every action needs the "Manage ads" permission. */
class AdsController extends Controller
{
    public function beforeAction($action): bool
    {
        if (!parent::beforeAction($action)) {
            return false;
        }
        $this->requirePermission(Plugin::PERMISSION);

        return true;
    }

    public function actionIndex(): Response
    {
        $ads = Plugin::getInstance()->ads;

        return $this->renderTemplate('urgesta-ad-slots/index.twig', [
            'ads' => $ads->all(),
            'totals' => $ads->totals(30),
            'today' => $ads->today(),
        ]);
    }

    public function actionEdit(?int $id = null, ?array $ad = null): Response
    {
        $service = Plugin::getInstance()->ads;
        if ($ad === null) {
            $ad = $id ? $service->find($id) : [
                'id' => null, 'title' => '', 'slot' => '', 'type' => 'image', 'assetId' => null, 'altText' => '',
                'html' => '', 'url' => '', 'startDate' => null, 'endDate' => null, 'enabled' => true, 'sortOrder' => 0,
            ];
            if (!$ad) {
                throw new NotFoundHttpException();
            }
        }
        $asset = !empty($ad['assetId']) ? $this->findAsset((int)$ad['assetId']) : null;
        // An image from a volume this user cannot view is kept on the ad but not shown to them.
        $hiddenAssetId = null;
        if ($asset && !Craft::$app->getElements()->canView($asset, Craft::$app->getUser()->getIdentity())) {
            $hiddenAssetId = $asset->id;
            $asset = null;
        }

        return $this->renderTemplate('urgesta-ad-slots/edit.twig', [
            'ad' => $ad,
            'assets' => $asset ? [$asset] : [],
            'hiddenAssetId' => $hiddenAssetId,
            'isAdmin' => (bool)Craft::$app->getUser()->getIdentity()?->admin,
            'daily' => !empty($ad['id']) ? $service->daily((int)$ad['id']) : [],
        ]);
    }

    public function actionSave(): ?Response
    {
        $this->requirePostRequest();
        $request = Craft::$app->getRequest();
        $service = Plugin::getInstance()->ads;
        $isAdmin = (bool)Craft::$app->getUser()->getIdentity()?->admin;

        $id = (int)$request->getBodyParam('id') ?: null;
        $existing = $id ? $service->find($id) : null;
        if ($id && !$existing) {
            throw new NotFoundHttpException();
        }

        if ($existing && $request->getBodyParam('delete')) {
            $service->delete((int)$id);
            Craft::$app->getSession()->setNotice(Craft::t('urgesta-ad-slots', 'Ad deleted.'));

            return $this->redirect('urgesta-ad-slots');
        }

        $type = $request->getBodyParam('type') === 'html' ? 'html' : 'image';
        if (!Rules::mayEditAs($isAdmin, $type, $existing)) {
            throw new ForbiddenHttpException('Only an admin can make an HTML ad.');
        }
        $html = $isAdmin ? (string)$request->getBodyParam('html') : (string)($existing['html'] ?? '');
        $assetIds = array_values(array_filter((array)$request->getBodyParam('assetId')));
        $assetId = (int)($assetIds[0] ?? 0) ?: null;
        // An image from a volume this user cannot view stays on the ad if they did not choose another.
        if ($assetId === null && $existing && (int)$request->getBodyParam('keepAssetId') === (int)($existing['assetId'] ?? 0)) {
            $assetId = (int)$existing['assetId'] ?: null;
        }
        if ($type === 'image' && $assetId !== null) {
            $asset = $this->findAsset($assetId);
            $canView = $asset && Craft::$app->getElements()->canView($asset, Craft::$app->getUser()->getIdentity());
            if (!$asset && !Rules::mayUseAsset($assetId, false, $existing)) {
                $assetId = null;
            } elseif (!Rules::mayUseAsset($assetId, (bool)$canView, $existing)) {
                throw new ForbiddenHttpException('You can only choose an image from a volume you are allowed to view.');
            }
        }

        $ad = [
            'id' => $id,
            'title' => trim((string)$request->getBodyParam('title')),
            'slot' => strtolower(trim((string)$request->getBodyParam('slot'))),
            'type' => $type,
            'assetId' => $type === 'image' ? $assetId : null,
            'altText' => trim((string)$request->getBodyParam('altText')),
            'html' => $type === 'html' ? $html : null,
            'url' => trim((string)$request->getBodyParam('url')),
            'startDate' => Rules::dateOrNull($request->getBodyParam('startDate')),
            'endDate' => Rules::dateOrNull($request->getBodyParam('endDate')),
            'enabled' => (bool)$request->getBodyParam('enabled'),
            'sortOrder' => (int)$request->getBodyParam('sortOrder'),
        ];

        $errors = [];
        if ($ad['title'] === '') {
            $errors[] = Craft::t('urgesta-ad-slots', 'Give the ad a title.');
        }
        if (!Rules::validSlot($ad['slot'])) {
            $errors[] = Craft::t('urgesta-ad-slots', 'The slot name must be lower case letters, digits and hyphens, such as sidebar.');
        }
        if (!Rules::validDestination($ad['url'])) {
            $errors[] = Craft::t('urgesta-ad-slots', 'The link must start with http:// or https://, or be a path on this site that starts with one slash.');
        }
        if ($type === 'image' && !$ad['assetId']) {
            $errors[] = Craft::t('urgesta-ad-slots', 'Choose an image.');
        }
        if ($type === 'html' && trim((string)$ad['html']) === '') {
            $errors[] = Craft::t('urgesta-ad-slots', 'Enter the HTML of the ad.');
        }
        if ($ad['startDate'] && $ad['endDate'] && $ad['endDate'] < $ad['startDate']) {
            $errors[] = Craft::t('urgesta-ad-slots', 'The end date is before the start date.');
        }

        if ($errors) {
            Craft::$app->getSession()->setError(implode(' ', $errors));
            Craft::$app->getUrlManager()->setRouteParams(['ad' => $ad]);

            return null;
        }

        $service->save($ad);
        Craft::$app->getSession()->setNotice(Craft::t('urgesta-ad-slots', 'Ad saved.'));

        return $this->redirect('urgesta-ad-slots');
    }

    /**
     * Loads the asset in a site this user can edit, as the control panel's asset picker does. Craft's view check
     * also asks for that, so a user who edits only a second site is judged on that site, not on the primary one.
     */
    private function findAsset(int $id): ?Asset
    {
        $siteIds = Craft::$app->getSites()->getEditableSiteIds();
        if (!$siteIds) {
            return null;
        }

        return Asset::find()->id($id)->siteId($siteIds)->unique()->status(null)->one();
    }
}

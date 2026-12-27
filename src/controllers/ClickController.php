<?php

namespace urgesta\adslots\controllers;

use Craft;
use craft\web\Controller;
use urgesta\adslots\Plugin;
use urgesta\adslots\services\Rules;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * GET /actions/urgesta-ad-slots/click/go?id=12
 * Redirects to the address saved on ad 12 and nowhere else: the address is looked up
 * by id and never taken from the request, so this cannot be used as an open redirect.
 */
class ClickController extends Controller
{
    protected array|bool|int $allowAnonymous = ['go'];

    public function actionGo(): Response
    {
        $id = (int)Craft::$app->getRequest()->getQueryParam('id');
        $plugin = Plugin::getInstance();
        $ad = $id > 0 ? $plugin->ads->find($id) : null;
        if (!$ad || !Rules::validDestination((string)$ad['url'])) {
            throw new NotFoundHttpException();
        }

        $request = Craft::$app->getRequest();
        if (!$plugin->botFilter->isBot($request->getUserAgent())) {
            $plugin->ads->count($id, 'clicks');
        }

        $response = $this->redirect((string)$ad['url'], 302);
        $response->getHeaders()->set('Cache-Control', 'no-store');
        $response->getHeaders()->set('X-Robots-Tag', 'noindex');

        return $response;
    }
}

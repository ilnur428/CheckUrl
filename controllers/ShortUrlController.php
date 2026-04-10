<?php

namespace app\controllers;

use app\models\ShortUrl;
use app\models\UrlForm;
use app\services\QrCodeDataUriGenerator;
use app\services\UrlAvailabilityChecker;
use Throwable;
use Yii;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class ShortUrlController extends Controller
{
    public function behaviors()
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'create' => ['post'],
                ],
            ],
        ];
    }

    public function actionCreate(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $form = new UrlForm();
        $form->load(Yii::$app->request->post(), '');

        if (!$form->validate()) {
            return [
                'success' => false,
                'message' => $form->getFirstError('url') ?: 'Указан некорректный URL.',
            ];
        }

        $availabilityChecker = $this->getAvailabilityChecker();
        if (!$availabilityChecker->isAvailable($form->url)) {
            return [
                'success' => false,
                'message' => 'Данный URL не доступен',
            ];
        }

        $urlHash = hash('sha256', $form->url);
        $shortUrl = ShortUrl::findOne(['url_hash' => $urlHash]);

        if ($shortUrl === null) {
            $shortUrl = new ShortUrl([
                'original_url' => $form->url,
            ]);

            if (!$shortUrl->save()) {
                return [
                    'success' => false,
                    'message' => 'Не удалось сохранить ссылку.',
                    'errors' => $shortUrl->getErrors(),
                ];
            }
        }

        try {
            $qrCodeGenerator = $this->getQrCodeGenerator();
            $shortLink = $shortUrl->getShortUrl();

            return [
                'success' => true,
                'data' => [
                    'originalUrl' => $shortUrl->original_url,
                    'shortCode' => $shortUrl->short_code,
                    'shortUrl' => $shortLink,
                    'visitCount' => (int) $shortUrl->visit_count,
                    'qrCodeDataUri' => $qrCodeGenerator->generate($shortLink),
                ],
            ];
        } catch (Throwable $exception) {
            Yii::error($exception->getMessage(), __METHOD__);

            return [
                'success' => false,
                'message' => 'QR код не удалось сформировать.',
            ];
        }
    }

    public function actionGo(string $code): Response
    {
        $shortUrl = ShortUrl::findOne(['short_code' => $code]);

        if ($shortUrl === null) {
            throw new NotFoundHttpException('Короткая ссылка не найдена.');
        }

        $shortUrl->registerVisit((string) Yii::$app->request->userIP, (string) Yii::$app->request->userAgent);

        return $this->redirect($shortUrl->original_url);
    }

    protected function getAvailabilityChecker(): UrlAvailabilityChecker
    {
        return Yii::createObject(UrlAvailabilityChecker::class);
    }

    protected function getQrCodeGenerator(): QrCodeDataUriGenerator
    {
        return Yii::createObject(QrCodeDataUriGenerator::class);
    }
}
<?php

use app\models\ShortUrl;
use app\services\QrCodeDataUriGenerator;
use app\services\UrlAvailabilityChecker;

class ShortUrlCest
{
    private const CREATE_ROUTE = '/index-test.php?r=short-url%2Fcreate';

    private function grabJsonResponse(FunctionalTester $I): array
    {
        return json_decode($I->grabPageSource(), true, 512, JSON_THROW_ON_ERROR);
    }

    public function _before(FunctionalTester $I)
    {
        Yii::$container->clear(UrlAvailabilityChecker::class);
        Yii::$container->clear(QrCodeDataUriGenerator::class);
        ShortUrl::deleteAll();
        Yii::$app->response->headers->removeAll();
    }

    public function rejectInvalidUrl(FunctionalTester $I)
    {
        $I->sendAjaxPostRequest(self::CREATE_ROUTE, [
            'url' => 'not-a-valid-url',
        ]);

        $I->seeResponseCodeIs(200);
        $response = $this->grabJsonResponse($I);

        verify($response['success'])->false();
        verify(ShortUrl::find()->where(['original_url' => 'not-a-valid-url'])->exists())->false();
    }

    public function returnUnavailableMessageForDeadUrl(FunctionalTester $I)
    {
        Yii::$container->set(UrlAvailabilityChecker::class, static fn () => new class () extends UrlAvailabilityChecker {
            public function isAvailable(string $url): bool
            {
                return false;
            }
        });

        $I->sendAjaxPostRequest(self::CREATE_ROUTE, [
            'url' => 'https://dead.example.test',
        ]);

        $I->seeResponseCodeIs(200);
        $response = $this->grabJsonResponse($I);

        verify($response['success'])->false();
        verify($response['message'])->equals('Данный URL не доступен');
    }

    public function createShortUrlAndReturnQrPayload(FunctionalTester $I)
    {
        Yii::$container->set(UrlAvailabilityChecker::class, static fn () => new class () extends UrlAvailabilityChecker {
            public function isAvailable(string $url): bool
            {
                return true;
            }
        });

        Yii::$container->set(QrCodeDataUriGenerator::class, static fn () => new class () extends QrCodeDataUriGenerator {
            public function generate(string $data): string
            {
                return 'data:image/svg+xml;base64,ZmFrZQ==';
            }
        });

        $I->sendAjaxPostRequest(self::CREATE_ROUTE, [
            'url' => 'https://example.com/articles?id=15',
        ]);

        $I->seeResponseCodeIs(200);
        $response = $this->grabJsonResponse($I);

        verify($response['success'])->true();
        verify($response['data']['originalUrl'])->equals('https://example.com/articles?id=15');
        verify($response['data']['visitCount'])->equals(0);
        verify($response['data']['qrCodeDataUri'])->equals('data:image/svg+xml;base64,ZmFrZQ==');
        verify(ShortUrl::find()->where(['original_url' => 'https://example.com/articles?id=15'])->exists())->true();
    }
}
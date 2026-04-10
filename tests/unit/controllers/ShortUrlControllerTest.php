<?php

namespace tests\unit\controllers;

use app\controllers\ShortUrlController;
use app\models\ShortUrl;

class ShortUrlControllerTest extends \Codeception\Test\Unit
{
    public function testRedirectActionReturnsResponseAndWritesVisit()
    {
        $model = new ShortUrl([
            'original_url' => 'https://example.com/product/7',
        ]);
        $model->save();

        $controller = new ShortUrlController('short-url', \Yii::$app);
        $response = $controller->actionGo($model->short_code);
        $model->refresh();

        verify($response->statusCode)->equals(302);
        verify($response->headers->get('Location'))->equals('https://example.com/product/7');
        verify($model->visit_count)->equals(1);
    }
}
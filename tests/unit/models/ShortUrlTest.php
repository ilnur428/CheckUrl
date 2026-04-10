<?php

namespace tests\unit\models;

use app\models\ShortUrl;
use app\models\ShortUrlVisit;

class ShortUrlTest extends \Codeception\Test\Unit
{
    public function testGeneratesShortCodeAndHashOnSave()
    {
        $model = new ShortUrl([
            'original_url' => 'https://example.com/catalog/item/42',
        ]);

        verify($model->save())->true();
        verify(strlen($model->short_code))->equals(8);
        verify(strlen($model->url_hash))->equals(64);
        verify($model->visit_count)->equals(0);
    }

    public function testRegisterVisitIncrementsCounterAndCreatesLog()
    {
        $model = new ShortUrl([
            'original_url' => 'https://example.com/landing',
        ]);
        $model->save();

        $model->registerVisit('203.0.113.55', 'UnitTestAgent/1.0');
        $model->refresh();

        verify($model->visit_count)->equals(1);
        verify($model->last_visited_at)->notEmpty();
        verify(ShortUrlVisit::find()->where(['short_url_id' => $model->id])->count())->equals(1);
        verify(ShortUrlVisit::findOne(['short_url_id' => $model->id])->ip_address)->equals('203.0.113.55');
    }
}
<?php

namespace tests\unit\models;

use app\models\UrlForm;

class UrlFormTest extends \Codeception\Test\Unit
{
    public function testAcceptsHttpAndHttpsUrls()
    {
        $model = new UrlForm(['url' => 'https://example.com/path?query=1']);

        verify($model->validate())->true();

        $model = new UrlForm(['url' => 'http://example.com']);

        verify($model->validate())->true();
    }

    public function testRejectsUnsupportedScheme()
    {
        $model = new UrlForm(['url' => 'ftp://example.com/file']);

        verify($model->validate())->false();
        verify($model->errors)->arrayHasKey('url');
    }

    public function testRejectsMalformedUrl()
    {
        $model = new UrlForm(['url' => 'example without scheme']);

        verify($model->validate())->false();
        verify($model->errors)->arrayHasKey('url');
    }
}
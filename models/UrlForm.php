<?php

namespace app\models;

use yii\base\Model;

class UrlForm extends Model
{
    public ?string $url = null;

    public function rules()
    {
        return [
            ['url', 'filter', 'filter' => 'trim'],
            ['url', 'required'],
            ['url', 'string', 'max' => 2048],
            ['url', 'url'],
            ['url', 'validateScheme'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'url' => 'URL',
        ];
    }

    public function validateScheme(string $attribute): void
    {
        if ($this->hasErrors($attribute)) {
            return;
        }

        $scheme = parse_url((string) $this->{$attribute}, PHP_URL_SCHEME);
        if (!in_array($scheme, ['http', 'https'], true)) {
            $this->addError($attribute, 'Разрешены только URL с http:// или https://');
        }
    }
}
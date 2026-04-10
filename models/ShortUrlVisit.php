<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $short_url_id
 * @property string $ip_address
 * @property string|null $user_agent
 * @property int $created_at
 */
class ShortUrlVisit extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%short_url_visit}}';
    }

    public function rules(): array
    {
        return [
            [['short_url_id', 'ip_address', 'created_at'], 'required'],
            [['short_url_id', 'created_at'], 'integer'],
            [['user_agent'], 'string'],
            [['ip_address'], 'string', 'max' => 45],
        ];
    }
}
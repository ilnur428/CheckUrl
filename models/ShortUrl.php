<?php

namespace app\models;

use RuntimeException;
use Throwable;
use Yii;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\helpers\Url;

/**
 * @property int $id
 * @property string $original_url
 * @property string $url_hash
 * @property string $short_code
 * @property int $visit_count
 * @property int|null $last_visited_at
 * @property int $created_at
 */
class ShortUrl extends ActiveRecord
{
    private const CODE_LENGTH = 8;

    public static function tableName(): string
    {
        return '{{%short_url}}';
    }

    public function rules(): array
    {
        return [
            [['original_url', 'url_hash', 'short_code'], 'required'],
            [['original_url'], 'string'],
            [['visit_count', 'last_visited_at', 'created_at'], 'integer'],
            [['url_hash'], 'string', 'length' => 64],
            [['short_code'], 'string', 'length' => self::CODE_LENGTH],
            [['url_hash'], 'unique'],
            [['short_code'], 'unique'],
        ];
    }

    public function beforeValidate(): bool
    {
        if (!parent::beforeValidate()) {
            return false;
        }

        if ($this->original_url !== null) {
            $this->url_hash = hash('sha256', $this->original_url);
        }

        if ($this->isNewRecord) {
            $this->created_at = time();
            $this->visit_count = 0;
        }

        if ($this->short_code === null || $this->short_code === '') {
            $this->short_code = $this->generateUniqueCode();
        }

        return true;
    }

    public function getVisits(): ActiveQuery
    {
        return $this->hasMany(ShortUrlVisit::class, ['short_url_id' => 'id']);
    }

    public function getShortUrl(): string
    {
        return Url::to(['/short-url/go', 'code' => $this->short_code], true);
    }

    public function registerVisit(string $ipAddress, string $userAgent = ''): void
    {
        $timestamp = time();
        $transaction = static::getDb()->beginTransaction();

        try {
            $this->updateCounters(['visit_count' => 1]);
            $this->updateAttributes(['last_visited_at' => $timestamp]);

            $visit = new ShortUrlVisit([
                'short_url_id' => $this->id,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
                'created_at' => $timestamp,
            ]);
            $visit->save(false);

            $transaction->commit();
        } catch (Throwable $exception) {
            $transaction->rollBack();
            Yii::error($exception->getMessage(), __METHOD__);
        }
    }

    private function generateUniqueCode(): string
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $candidate = substr(strtr(Yii::$app->security->generateRandomString(12), ['-' => 'a', '_' => 'b']), 0, self::CODE_LENGTH);

            if (!static::find()->where(['short_code' => $candidate])->exists()) {
                return $candidate;
            }
        }

        throw new RuntimeException('Unable to generate a unique short code.');
    }
}
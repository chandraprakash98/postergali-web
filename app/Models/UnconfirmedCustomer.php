<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UnconfirmedCustomer extends Model
{
    protected $table = 'unconfirmedCustomer';

    public const STATUS_UNCONFIRMED = 'unconfirmed';
    public const STATUS_CONFIRMED = 'confirmed';

    protected $fillable = [
        'deviceId',
        'intent',
        'language',
        'fcm',
        'status',
    ];

    public static function normalizeLanguage(?string $language): string
    {
        $language = strtolower(trim((string) $language));

        return in_array($language, ['en', 'hi'], true) ? $language : 'en';
    }
}

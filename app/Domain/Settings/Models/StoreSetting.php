<?php

declare(strict_types=1);

namespace App\Domain\Settings\Models;

use Illuminate\Database\Eloquent\Model;

final class StoreSetting extends Model
{
    public const MAIN_ID = 1;

    protected $attributes = ['id' => self::MAIN_ID];

    protected $fillable = [
        'store_name',
        'preparation_days',
        'template_id',
        'logo_path',
        'color_primary',
        'color_secondary',
        'color_button',
        'legal_name', 'state_register', 'economic_activity_code',
        'cnpj',
        'phone',
        'whatsapp',
        'email',
        'zip_code',
        'street',
        'number',
        'complement',
        'neighborhood',
        'city',
        'state',
        'instagram_url',
        'facebook_url',
        'youtube_url',
        'seo_title',
        'seo_description',
        'shipping_origin_zip_code',
        'blog_enabled',
        'blog_show_on_home',
        'cookie_notice_title',
        'cookie_notice_message',
        'cookie_notice_categories',
        'cookie_consent_version',
    ];

    protected function casts(): array
    {
        return [
            'template_id' => 'integer',
            'preparation_days' => 'integer',
            'blog_enabled' => 'boolean',
            'blog_show_on_home' => 'boolean',
            'cookie_consent_version' => 'integer',
        ];
    }

    protected $hidden = ['singleton'];
}

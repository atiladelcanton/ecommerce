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
        'show_phone',
        'show_whatsapp',
        'show_email',
        'show_address',
        'show_cnpj',
        'show_social_links',
        'shipping_origin_zip_code',
        'blog_enabled',
        'blog_show_on_home',
        'cookie_notice_title',
        'cookie_notice_message',
        'cookie_notice_categories',
        'cookie_consent_version',
        'analytics_enabled',
        'analytics_exclude_admins',
        'analytics_exclude_bots',
        'analytics_retention_days',
        'analytics_consolidated_retention_months',
        'analytics_options',
    ];

    protected function casts(): array
    {
        return [
            'template_id' => 'integer',
            'preparation_days' => 'integer',
            'show_phone' => 'boolean',
            'show_whatsapp' => 'boolean',
            'show_email' => 'boolean',
            'show_address' => 'boolean',
            'show_cnpj' => 'boolean',
            'show_social_links' => 'boolean',
            'blog_enabled' => 'boolean',
            'blog_show_on_home' => 'boolean',
            'cookie_consent_version' => 'integer',
            'analytics_enabled' => 'boolean',
            'analytics_exclude_admins' => 'boolean',
            'analytics_exclude_bots' => 'boolean',
            'analytics_retention_days' => 'integer',
            'analytics_consolidated_retention_months' => 'integer',
            'analytics_options' => 'array',
        ];
    }

    protected $hidden = ['singleton'];
}

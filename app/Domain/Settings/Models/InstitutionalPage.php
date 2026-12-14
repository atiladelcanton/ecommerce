<?php

declare(strict_types=1);

namespace App\Domain\Settings\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Conteúdo institucional identificado por uma chave estável.
 *
 * A tabela é propositalmente pequena: novas políticas reutilizam a mesma
 * estrutura com outra chave, sem transformar o painel em um CMS de páginas
 * ilimitadas.
 */
final class InstitutionalPage extends Model
{
    public const KEY_ABOUT = 'about';

    public const KEY_EXCHANGES = 'exchanges';

    public const KEY_PRIVACY = 'privacy';

    /** @var list<string> */
    public const SUPPORTED_KEYS = [self::KEY_ABOUT, self::KEY_EXCHANGES, self::KEY_PRIVACY];

    protected $fillable = ['key', 'title', 'content', 'seo_title', 'seo_description'];

    protected $casts = [
        'created_at' => 'immutable_datetime',
        'updated_at' => 'immutable_datetime',
    ];
}

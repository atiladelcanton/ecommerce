<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Domain\Catalog\Models\SizeGuide;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\HtmlString;

final class SizeGuideForm
{
    /**
     * @return array<int, mixed>
     */
    public static function fields(string $prefix = 'size_guide', bool $required = false): array
    {
        $path = $prefix === '' ? '' : $prefix.'.';

        return [
            Select::make($path.'basis')->label('O que as medidas representam')
                ->options(['garment' => 'Medidas da peça', 'body' => 'Medidas corporais'])
                ->placeholder('Selecione o tipo de medida')
                ->required($required)
                ->helperText('Escolha “Medidas da peça” para dimensões do produto pronto; “Medidas corporais” para dimensões do corpo.'),
            Textarea::make($path.'instructions')->label('Como medir')
                ->rows(2)->maxLength(2000)
                ->placeholder('Ex.: Deixe a peça estendida em uma superfície plana antes de medir.'),
            TextInput::make($path.'tolerance_cm')->label('Tolerância informada pelo fabricante')
                ->numeric()->minValue(0.01)->step('0.01')->suffix('cm')
                ->helperText('Opcional. Preencha somente se o fornecedor ou fabricante informar uma tolerância.'),
            Repeater::make($path.'rows')->label('Tamanhos e medidas')
                ->defaultItems(0)->maxItems(30)->collapsible()
                ->required($required)
                ->addActionLabel('Adicionar tamanho')
                ->itemLabel(fn (array $state): string => filled($state['size'] ?? null) ? 'Tamanho '.trim((string) $state['size']) : 'Novo tamanho')
                ->columns(['default' => 1, 'lg' => 2])
                ->schema([
                    TextInput::make('size')->label('Tamanho')->required()->maxLength(40)->placeholder('Ex.: P, M, G ou 42'),
                    Repeater::make('measurements')->label('Medidas deste tamanho')
                        ->defaultItems(0)->maxItems(12)->addActionLabel('Adicionar medida')
                        ->columns(['default' => 1, 'lg' => 2])
                        ->schema([
                            TextInput::make('label')->label('Nome da medida')->required()->maxLength(80)
                                ->placeholder('Ex.: Largura da peça, comprimento ou manga'),
                            TextInput::make('value_cm')->label('Valor')->required()->numeric()->minValue(0.01)->maxValue(999999.99)->step('0.01')->suffix('cm'),
                        ]),
                ]),
        ];
    }

    public static function previewHtml(?SizeGuide $guide): HtmlString
    {
        if (! $guide) {
            return new HtmlString('');
        }

        $basis = $guide->basis === 'body' ? 'Medidas corporais' : 'Medidas da peça';
        $html = '<div class="space-y-1"><p><strong>Tabela selecionada: '.e($guide->name).'</strong></p>';
        $html .= '<p>'.$basis.'</p>';
        if (filled($guide->instructions)) {
            $html .= '<p>'.e($guide->instructions).'</p>';
        }
        if (filled($guide->tolerance_cm)) {
            $tolerance = rtrim(rtrim((string) $guide->tolerance_cm, '0'), '.');
            $html .= '<p>Tolerância informada: ±'.e($tolerance).' cm.</p>';
        }
        $rows = collect($guide->rows ?? [])->filter(fn (mixed $row): bool => is_array($row));
        if ($rows->isNotEmpty()) {
            $html .= '<ul>';
            foreach ($rows as $row) {
                $measurements = collect($row['measurements'] ?? [])
                    ->filter(fn (mixed $measurement): bool => is_array($measurement))
                    ->map(fn (array $measurement): string => e((string) ($measurement['label'] ?? '')).' — '.e((string) ($measurement['value_cm'] ?? '')).' cm')
                    ->implode('; ');
                $html .= '<li><strong>'.e((string) ($row['size'] ?? '')).'</strong>: '.$measurements.'</li>';
            }
            $html .= '</ul>';
        }

        return new HtmlString($html.'</div>');
    }
}

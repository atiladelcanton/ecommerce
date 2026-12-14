<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Domain\Access\AdminPermissions;
use App\Domain\Catalog\Models\LaunchInterest;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExportLaunchInterestsAction
{
    public function execute(Builder $query): StreamedResponse
    {
        abort_unless(AdminPermissions::check(AdminPermissions::CATALOG_LAUNCH_INTERESTS), 403);

        return response()->streamDownload(function () use ($query): void {
            $file = fopen('php://output', 'wb');
            try {
                fputcsv($file, ['Produto', 'Nome', 'E-mail', 'Estado', 'Cadastro', 'Envio'], escape: '');
                foreach ($query->reorder()->with('product:id,name')->lazyById(250) as $row) {
                    $cells = [$row->product?->name, $row->name, $row->email, LaunchInterest::STATUSES[$row->status], $row->created_at, $row->sent_at];
                    fputcsv($file, array_map(self::safeCell(...), $cells), escape: '');
                }
            } finally {
                fclose($file);
            }
        }, 'interessados-lancamento.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }

    private static function safeCell(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^(?:[\p{Z}\p{C}]*[=+\-@＝＋－＠]|[\t\r\n])/u', $value) ? "'".$value : $value;
    }
}

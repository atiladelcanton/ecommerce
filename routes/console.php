<?php

use App\Actions\Catalog\ManageOrderInventoryAction;
use App\Actions\Coupon\ExpireUnusedCouponReservationsAction;
use App\Domain\Access\Models\AdminGroup;
use App\Domain\Payment\Models\PaymentIntegration;
use App\Models\User;
use App\Support\Analytics\AnalyticsSettings;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('saba:about', function (): void {
    $this->info('Saba Equipamentos e-commerce starter');
})->purpose('Display project identification');

Artisan::command('saba:expire-stock-reservations', function (): void {
    $count = app(ManageOrderInventoryAction::class)->expire();
    $this->info($count.' reserva(s) expirada(s).');
})->purpose('Liberar reservas de estoque vencidas');

Schedule::command('saba:expire-stock-reservations')->everyMinute()->withoutOverlapping();

Artisan::command('saba:expire-coupon-reservations', function (): void {
    $count = app(ExpireUnusedCouponReservationsAction::class)->execute();
    $this->info($count.' reserva(s) de cupom liberada(s).');
})->purpose('Liberar reservas de cupons abandonadas e sem cobrança pendente');

Schedule::command('saba:expire-coupon-reservations')->everyFiveMinutes()->withoutOverlapping();

// Consulta somente leitura no Asaas (GET /payments?checkoutSession=...), em lotes
// limitados e com intervalo mínimo de 5 minutos por pagamento. Nunca cria cobrança.
Schedule::command('saba:payments:reconcile --all-pending --limit=25')
    ->everyTenMinutes()
    ->withoutOverlapping()
    ->when(function (): bool {
        try {
            return PaymentIntegration::query()->where('provider', 'asaas')->where('is_enabled', true)->exists();
        } catch (Throwable) {
            return false;
        }
    });

Schedule::command('analytics:consolidate')->everyFifteenMinutes()->timezone('UTC')
    ->when(fn (): bool => AnalyticsSettings::enabled());
Schedule::command('analytics:prune')->hourly()->timezone('UTC');
Schedule::command('analytics:reconcile')->everyFiveMinutes()->timezone('UTC')
    ->when(fn (): bool => AnalyticsSettings::enabled());

// Usar somente no terminal do servidor por quem administra a instalação.
// Permite recuperar acesso se a primeira conta for criada depois da migration.
Artisan::command('saba:grant-admin {email}', function (string $email): void {
    $group = AdminGroup::query()->where('slug', 'administrador')->firstOrFail();
    $user = User::query()->where('email', $email)->firstOrFail();
    $user->update(['admin_group_id' => $group->id]);
    $this->info('Acesso de Administrador concedido a '.$user->email.'.');
})->purpose('Atribuir acesso de administrador a uma conta existente via terminal');

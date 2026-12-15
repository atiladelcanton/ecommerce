<?php $coverage = $report['coverage'] ?? null; ?>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(($showCoverage ?? true) && $coverage !== null): ?>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(! $coverage['has_data']): ?>
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Ainda não há dados consolidados. A coleta depende de consentimento e a consolidação roda a cada 15 minutos.
        </div>
    <?php elseif($coverage['insufficient']): ?>
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Histórico consolidado disponível a partir de <?php echo e(\Carbon\CarbonImmutable::parse($coverage['first_date'])->format('d/m/Y')); ?>. O período solicitado é maior do que a retenção disponível.
        </div>
    <?php elseif($coverage['stale'] && ($coverage['last_date'] ?? null) !== null): ?>
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            A consolidação mais recente é de <?php echo e(\Carbon\CarbonImmutable::parse($coverage['last_date'])->format('d/m/Y')); ?>. Os números podem estar defasados em até 15 minutos.
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(! empty($report['note'])): ?>
    <p class="text-xs leading-5 text-gray-500"><?php echo e($report['note']); ?></p>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
<?php /**PATH /var/www/html/resources/views/filament/pages/analytics/partials/coverage.blade.php ENDPATH**/ ?>
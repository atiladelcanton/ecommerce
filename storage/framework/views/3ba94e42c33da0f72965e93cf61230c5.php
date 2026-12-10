<?php if (isset($component)) { $__componentOriginal166a02a7c5ef5a9331faf66fa665c256 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal166a02a7c5ef5a9331faf66fa665c256 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'filament-panels::components.page.index','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('filament-panels::page'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

    <link rel="stylesheet" href="<?php echo e(asset('help/admin-help.css')); ?>">
    <div class="saba-help">
        <header class="saba-help-hero">
            <div>
                <p class="saba-help-eyebrow">CENTRAL DE AJUDA • MANUAL DO LOJISTA</p>
                <h2>Encontre uma resposta e siga o passo a passo</h2>
                <p>Guias práticos de cadastro, vendas, pagamentos, frete, etiquetas, blog e inteligência artificial. Somente leitura; nada nesta página altera sua loja.</p>
            </div>
            <span class="saba-help-count"><?php echo e(count($helpTopics)); ?> tutoriais</span>
        </header>

        <form method="GET" action="<?php echo e(\App\Filament\Pages\Help::getUrl()); ?>" class="saba-help-search" role="search">
            <label for="saba-help-query">Buscar no manual (inclusive dentro dos artigos)</label>
            <div class="saba-help-search-controls">
                <input id="saba-help-query" type="search" name="q" value="<?php echo e($searchTerm); ?>" placeholder="Ex.: emitir etiqueta, cupom, cadastrar produto..." maxlength="90" autocomplete="off">
                <button type="submit">Pesquisar</button>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($searchTerm !== ''): ?><a href="<?php echo e(\App\Filament\Pages\Help::getUrl()); ?>">Limpar</a><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
        </form>

        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($searchTerm !== ''): ?>
            <section class="saba-help-results" aria-label="Resultados da pesquisa">
                <h3><?php echo e(count($searchResults)); ?> <?php echo e(count($searchResults) === 1 ? 'resultado encontrado' : 'resultados encontrados'); ?> para “<?php echo e($searchTerm); ?>”</h3>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $searchResults; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $slug => $topic): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                    <a href="<?php echo e(\App\Filament\Pages\Help::getUrl(['topico' => $slug])); ?>" class="saba-help-result">
                        <strong><?php echo e($topic['title']); ?></strong><small><?php echo e($topic['summary']); ?></small>
                    </a>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                    <p>Não encontramos esse termo. Tente outra palavra, por exemplo “etiqueta”, “frete”, “Asaas”, “banner” ou “produto”.</p>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </section>
        <?php else: ?>
            <div class="saba-help-layout">
                <nav class="saba-help-nav" aria-label="Tópicos de ajuda">
                    <?php ($lastGroup = null); ?>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $helpTopics; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $slug => $topic): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($lastGroup !== $topic['group']): ?>
                            <p class="saba-help-nav-group"><?php echo e($topic['group']); ?></p>
                            <?php ($lastGroup = $topic['group']); ?>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        <a class="<?php echo \Illuminate\Support\Arr::toCssClasses(['saba-help-nav-link', 'is-current' => $selectedTopic === $slug]); ?>"
                           <?php if($selectedTopic === $slug): ?> aria-current="page" <?php endif; ?>
                           href="<?php echo e(\App\Filament\Pages\Help::getUrl(['topico' => $slug])); ?>"><?php echo e($topic['title']); ?></a>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                </nav>
                <article class="saba-help-article">
                    <div class="saba-help-article-topline">
                        <span><?php echo e($activeTopic['group']); ?></span>
                        <span>Guia operacional</span>
                    </div>
                    <h1><?php echo e($activeTopic['title']); ?></h1>
                    <p class="saba-help-lead"><?php echo e($activeTopic['summary']); ?></p>
                    <div class="saba-help-article-tools">
                        <a href="<?php echo e(\App\Filament\Pages\Help::getUrl(['topico' => $selectedTopic])); ?>" title="Link permanente deste tutorial">Link do tutorial</a>
                        <button type="button" onclick="window.print()" aria-label="Imprimir ou salvar tutorial em PDF">Imprimir / Salvar PDF</button>
                    </div>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(count($helpHeadings) > 1): ?>
                        <nav class="saba-help-toc" aria-label="Índice deste tutorial">
                            <strong>Neste tutorial</strong>
                            <ul>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $helpHeadings; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $heading): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                                    <li class="<?php echo \Illuminate\Support\Arr::toCssClasses(['is-subheading' => $heading['level'] === 3]); ?>">
                                        <a href="#<?php echo e($heading['id']); ?>"><?php echo e($heading['title']); ?></a>
                                    </li>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                            </ul>
                        </nav>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    <div class="saba-help-content"><?php echo $helpHtml; ?></div>
                    <footer class="saba-help-foot">
                        <p><strong>Precisa de outro assunto?</strong> Avance para o próximo tutorial ou consulte os guias relacionados no menu.</p>
                        <div class="saba-help-pagination">
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($previousTopicSlug): ?>
                                <a rel="prev" href="<?php echo e(\App\Filament\Pages\Help::getUrl(['topico' => $previousTopicSlug])); ?>">← <?php echo e($helpTopics[$previousTopicSlug]['title']); ?></a>
                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($nextTopicSlug): ?>
                                <a rel="next" href="<?php echo e(\App\Filament\Pages\Help::getUrl(['topico' => $nextTopicSlug])); ?>"><?php echo e($helpTopics[$nextTopicSlug]['title']); ?> →</a>
                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </div>
                    </footer>
                </article>
            </div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal166a02a7c5ef5a9331faf66fa665c256)): ?>
<?php $attributes = $__attributesOriginal166a02a7c5ef5a9331faf66fa665c256; ?>
<?php unset($__attributesOriginal166a02a7c5ef5a9331faf66fa665c256); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal166a02a7c5ef5a9331faf66fa665c256)): ?>
<?php $component = $__componentOriginal166a02a7c5ef5a9331faf66fa665c256; ?>
<?php unset($__componentOriginal166a02a7c5ef5a9331faf66fa665c256); ?>
<?php endif; ?>
<?php /**PATH /home/atila/projects/saba-ecommerce-starter/resources/views/filament/pages/help.blade.php ENDPATH**/ ?>
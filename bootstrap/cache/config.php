<?php return array (
  'cors' => 
  array (
    'paths' => 
    array (
      0 => 'api/*',
      1 => 'sanctum/csrf-cookie',
    ),
    'allowed_methods' => 
    array (
      0 => '*',
    ),
    'allowed_origins' => 
    array (
      0 => '*',
    ),
    'allowed_origins_patterns' => 
    array (
    ),
    'allowed_headers' => 
    array (
      0 => '*',
    ),
    'exposed_headers' => 
    array (
    ),
    'max_age' => 0,
    'supports_credentials' => false,
  ),
  'view' => 
  array (
    'paths' => 
    array (
      0 => '/var/www/html/resources/views',
    ),
    'compiled' => '/var/www/html/storage/framework/views',
  ),
  'broadcasting' => 
  array (
    'default' => 'log',
    'connections' => 
    array (
      'reverb' => 
      array (
        'driver' => 'reverb',
        'key' => NULL,
        'secret' => NULL,
        'app_id' => NULL,
        'options' => 
        array (
          'host' => NULL,
          'port' => 443,
          'scheme' => 'https',
          'useTLS' => true,
        ),
        'client_options' => 
        array (
        ),
      ),
      'pusher' => 
      array (
        'driver' => 'pusher',
        'key' => NULL,
        'secret' => NULL,
        'app_id' => NULL,
        'options' => 
        array (
          'cluster' => NULL,
          'host' => 'api-mt1.pusher.com',
          'port' => 443,
          'scheme' => 'https',
          'encrypted' => true,
          'useTLS' => true,
        ),
        'client_options' => 
        array (
        ),
      ),
      'ably' => 
      array (
        'driver' => 'ably',
        'key' => NULL,
      ),
      'mercure' => 
      array (
        'driver' => 'mercure',
        'url' => NULL,
        'public_url' => NULL,
        'secret' => NULL,
        'encryption_key' => NULL,
        'claims' => 
        array (
          'iss' => NULL,
          'client_id' => 'SABA Máquinas',
        ),
        'cookie_name' => NULL,
        'subscribe_expiration' => 5,
      ),
      'log' => 
      array (
        'driver' => 'log',
      ),
      'null' => 
      array (
        'driver' => 'null',
      ),
    ),
  ),
  'images' => 
  array (
    'default' => 'gd',
  ),
  'hashing' => 
  array (
    'driver' => 'bcrypt',
    'bcrypt' => 
    array (
      'rounds' => 12,
      'verify' => true,
      'limit' => NULL,
    ),
    'argon' => 
    array (
      'memory' => 65536,
      'threads' => 1,
      'time' => 4,
      'verify' => true,
    ),
    'rehash_on_login' => true,
  ),
  'concurrency' => 
  array (
    'default' => 'process',
  ),
  'address' => 
  array (
    'provider' => 'viacep',
    'cache_ttl' => 86400,
    'providers' => 
    array (
      'viacep' => 
      array (
        'url' => 'https://viacep.com.br/ws',
        'timeout' => 4,
        'connect_timeout' => 3,
      ),
    ),
  ),
  'admin_help' => 
  array (
    'topics' => 
    array (
      'primeiros-passos' => 
      array (
        'title' => 'Primeiros passos e mapa do painel',
        'group' => 'Comece aqui',
        'summary' => 'Sequência recomendada para colocar sua loja em funcionamento.',
      ),
      'configurar-loja' => 
      array (
        'title' => 'Dados da loja e identidade visual',
        'group' => 'Comece aqui',
        'summary' => 'Nome, CNPJ, endereço, logo, cores, WhatsApp, SEO e seleção de template.',
      ),
      'acessos-seguranca' => 
      array (
        'title' => 'Usuários, grupos, permissões e segurança',
        'group' => 'Comece aqui',
        'summary' => 'Cadastre operadores, controle módulos por grupo e proteja contas e credenciais.',
      ),
      'categorias' => 
      array (
        'title' => 'Cadastrar e organizar categorias',
        'group' => 'Catálogo e conteúdo',
        'summary' => 'Categoria, imagem, ordenação, ativação e alteração.',
      ),
      'produtos' => 
      array (
        'title' => 'Cadastrar produtos passo a passo',
        'group' => 'Catálogo e conteúdo',
        'summary' => 'Passo a passo completo: fotos, preços, variações, guia opcional de medidas, estoque, frete e publicação.',
      ),
      'variacoes' => 
      array (
        'title' => 'Variações, medidas e estoque',
        'group' => 'Catálogo e conteúdo',
        'summary' => 'Combinações, preço próprio, estoque compartilhado, peso e dimensões.',
      ),
      'promocoes' => 
      array (
        'title' => 'Preços e promoções',
        'group' => 'Catálogo e conteúdo',
        'summary' => 'Preço normal, promoção, vitrine e destaque de produtos.',
      ),
      'banners' => 
      array (
        'title' => 'Banners: imagens, formatos e agendamento',
        'group' => 'Catálogo e conteúdo',
        'summary' => 'Medidas sugeridas, desktop/mobile, links, vigência e problemas frequentes.',
      ),
      'quem-somos' => 
      array (
        'title' => 'Quem somos: editar a página institucional',
        'group' => 'Catálogo e conteúdo',
        'summary' => 'Edite título, texto, SEO e publique sem alterar o código do site.',
      ),
      'politica-de-trocas-e-devolucoes' => 
      array (
        'title' => 'Política de trocas e devoluções: editar a página institucional',
        'group' => 'Catálogo e conteúdo',
        'summary' => 'Publique títulos, condições e canais de atendimento da política de trocas e devoluções.',
      ),
      'politica-de-privacidade' => 
      array (
        'title' => 'Política de privacidade: editar a página institucional',
        'group' => 'Catálogo e conteúdo',
        'summary' => 'Publique identificação, dados coletados, finalidades, bases legais, compartilhamento, retenção e direitos dos titulares.',
      ),
      'cookies-e-consentimento' => 
      array (
        'title' => 'Cookies e consentimento: aviso e preferências',
        'group' => 'Catálogo e conteúdo',
        'summary' => 'Edite o aviso de cookies, consulte as categorias ativas e entenda a ciência registrada pelo visitante.',
      ),
      'blog' => 
      array (
        'title' => 'Blog: artigos, categorias e IA',
        'group' => 'Catálogo e conteúdo',
        'summary' => 'Redação de posts, rascunho, publicação agendada e últimas notícias.',
      ),
      'seo-divulgacao' => 
      array (
        'title' => 'SEO, divulgação e campanhas',
        'group' => 'Catálogo e conteúdo',
        'summary' => 'Melhore descrições, artigos, banners e campanhas com dados verificáveis.',
      ),
      'cupons' => 
      array (
        'title' => 'Cupons: cadastro e regras',
        'group' => 'Vendas e clientes',
        'summary' => 'Desconto por produto/categoria, limite, validade e uso por CPF/CNPJ.',
      ),
      'influenciadores' => 
      array (
        'title' => 'Influenciadores, cupons e comissões',
        'group' => 'Vendas e clientes',
        'summary' => 'Cadastro de parceiros, vínculo de cupons, cálculo, aprovações, pagamentos e acesso ao portal.',
      ),
      'clientes' => 
      array (
        'title' => 'Clientes, contas e endereços',
        'group' => 'Vendas e clientes',
        'summary' => 'Consulta de compras, aniversariantes e pedidos de visitantes.',
      ),
      'pedidos' => 
      array (
        'title' => 'Pedidos e mudanças de status',
        'group' => 'Vendas e clientes',
        'summary' => 'Recebido, pago, preparação, envio, entrega, retirada e cancelamento.',
      ),
      'pos-venda' => 
      array (
        'title' => 'Pós-venda, devoluções e estornos',
        'group' => 'Vendas e clientes',
        'summary' => 'Pagamentos pendentes, reembolsos, cancelamentos, extravios e trocas.',
      ),
      'frete' => 
      array (
        'title' => 'Meios de entrega e cotações',
        'group' => 'Frete e etiquetas',
        'summary' => 'Melhor Envio, retirada, frete manual, transportadoras e serviços.',
      ),
      'etiquetas' => 
      array (
        'title' => 'Gerar, imprimir e postar etiquetas',
        'group' => 'Frete e etiquetas',
        'summary' => 'Preparar envio, NF-e, declaração, compra, impressão e postagem.',
      ),
      'acoes-etiquetas' => 
      array (
        'title' => 'Ações da etiqueta e solução de falhas',
        'group' => 'Frete e etiquetas',
        'summary' => 'Verificar, cancelar, reemitir, atualizar rastreamento e contingência.',
      ),
      'frete-consulta' => 
      array (
        'title' => 'Frete sob consulta e negociação',
        'group' => 'Frete e etiquetas',
        'summary' => 'Como cotar um pedido sem entrega automática e enviar a proposta ao cliente.',
      ),
      'pagamentos' => 
      array (
        'title' => 'Pagamentos Asaas e cobranças',
        'group' => 'Pagamentos e IA',
        'summary' => 'Checkout hospedado, Pix/cartão, webhooks, cancelamentos e revisão.',
      ),
      'criar-asaas' => 
      array (
        'title' => 'Criar conta e configurar o Asaas',
        'group' => 'Pagamentos e IA',
        'summary' => 'Cadastro, Sandbox, API Key, webhooks e teste de conexão.',
      ),
      'criar-melhor-envio' => 
      array (
        'title' => 'Criar conta e conectar o Melhor Envio',
        'group' => 'Pagamentos e IA',
        'summary' => 'Conta, verificação, aplicativo, OAuth, serviços e etiquetas.',
      ),
      'inteligencia-artificial' => 
      array (
        'title' => 'Assistente de IA: Groq para produtos e blog',
        'group' => 'Pagamentos e IA',
        'summary' => 'Criar API Key Groq, selecionar modelo e revisar sugestões.',
      ),
      'painel' => 
      array (
        'title' => 'Dashboard, relatórios e aniversariantes',
        'group' => 'Operação diária',
        'summary' => 'Indicadores de pedidos, vendas, gráficos e prioridades.',
      ),
      'problemas' => 
      array (
        'title' => 'Dúvidas frequentes e solução de problemas',
        'group' => 'Operação diária',
        'summary' => 'Produto invisível, frete indisponível, cupom recusado, webhook e imagem.',
      ),
      'casos-praticos' => 
      array (
        'title' => 'Situações práticas: do cadastro à entrega',
        'group' => 'Operação diária',
        'summary' => 'Sete cenários guiados para operar a loja com autonomia.',
      ),
      'glossario' => 
      array (
        'title' => 'Glossário dos termos do e-commerce',
        'group' => 'Operação diária',
        'summary' => 'Significado de status, siglas, etiquetas, cupons e integrações.',
      ),
      'checklists' => 
      array (
        'title' => 'Checklists de abertura e operação',
        'group' => 'Operação diária',
        'summary' => 'Passos para publicar a loja, atender pedidos e operar com segurança.',
      ),
      'analytics' => 
      array (
        'title' => 'Analytics: primeiros passos, filtros e glossário',
        'group' => 'Analytics',
        'summary' => 'Escolha um relatório, combine filtros e entenda as fórmulas e os limites dos números.',
      ),
      'analytics-visao-geral' => 
      array (
        'title' => 'Analytics: Visão geral',
        'group' => 'Analytics',
        'summary' => 'Acompanhe audiência, engajamento, compras atribuídas e evolução.',
      ),
      'analytics-tempo-real' => 
      array (
        'title' => 'Analytics: Tempo real',
        'group' => 'Analytics',
        'summary' => 'Confira se a vitrine está registrando atividade consentida nos últimos cinco minutos.',
      ),
      'analytics-publico' => 
      array (
        'title' => 'Analytics: Público',
        'group' => 'Analytics',
        'summary' => 'Entenda novos visitantes, recorrência, frequência, dias e horários.',
      ),
      'analytics-aquisicao' => 
      array (
        'title' => 'Analytics: Aquisição',
        'group' => 'Analytics',
        'summary' => 'Compare campanhas, origens, mídias e domínios de referência.',
      ),
      'analytics-localizacao' => 
      array (
        'title' => 'Analytics: Localização',
        'group' => 'Analytics',
        'summary' => 'Interprete países, regiões, cidades e cobertura geográfica.',
      ),
      'analytics-tecnologia' => 
      array (
        'title' => 'Analytics: Tecnologia',
        'group' => 'Analytics',
        'summary' => 'Compare dispositivos, navegadores e sistemas e priorize testes da vitrine.',
      ),
      'analytics-navegacao' => 
      array (
        'title' => 'Analytics: Navegação',
        'group' => 'Analytics',
        'summary' => 'Encontre entradas, saídas, transições e tempo ativo por página.',
      ),
      'analytics-pesquisas' => 
      array (
        'title' => 'Analytics: Pesquisas',
        'group' => 'Analytics',
        'summary' => 'Meça buscas com e sem resultado e entenda quais termos podem ser exibidos.',
      ),
      'analytics-produtos' => 
      array (
        'title' => 'Analytics: Produtos',
        'group' => 'Analytics',
        'summary' => 'Compare visualizações, adições, unidades vendidas e conversão dos produtos.',
      ),
      'analytics-eventos' => 
      array (
        'title' => 'Analytics: Eventos',
        'group' => 'Analytics',
        'summary' => 'Diferencie interações de visitantes únicos e vendas.',
      ),
      'analytics-conversao' => 
      array (
        'title' => 'Analytics: Conversão',
        'group' => 'Analytics',
        'summary' => 'Interprete o funil, pagamentos, frete e abandono estimado.',
      ),
      'analytics-retencao' => 
      array (
        'title' => 'Analytics: Retenção',
        'group' => 'Analytics',
        'summary' => 'Leia coortes semanais, retornos D1, D7, D14 e D30 e recompra.',
      ),
      'analytics-configuracoes' => 
      array (
        'title' => 'Analytics: Configurações',
        'group' => 'Analytics',
        'summary' => 'Controle consentimento, coleta, geolocalização, sessões e retenção.',
      ),
      'analytics-diagnostico' => 
      array (
        'title' => 'Analytics: Diagnóstico',
        'group' => 'Analytics',
        'summary' => 'Separe problemas de consentimento, coleta, consolidação e agendamento.',
      ),
    ),
  ),
  'ai' => 
  array (
    'groq' => 
    array (
      'base_url' => 'https://api.groq.com/openai/v1',
      'models' => 
      array (
        'openai/gpt-oss-120b' => 'GPT-OSS 120B · melhor qualidade',
        'openai/gpt-oss-20b' => 'GPT-OSS 20B · mais rápido',
      ),
    ),
  ),
  'analytics' => 
  array (
    'enabled' => true,
    'geolocation_provider' => 'none',
    'cloudflare_secret' => NULL,
    'cloudflare_direct_peer' => false,
    'session_minutes' => 30,
    'visitor_days' => 365,
    'flush_seconds' => 15,
    'batch_size' => 20,
    'heartbeat_seconds' => 60,
    'retention_days' => 90,
    'exclude_admins' => true,
    'exclude_bots' => true,
  ),
  'app' => 
  array (
    'name' => 'SABA Máquinas',
    'env' => 'local',
    'debug' => true,
    'url' => 'http://localhost:8081',
    'frontend_url' => 'http://localhost:3000',
    'asset_url' => NULL,
    'timezone' => 'America/Sao_Paulo',
    'locale' => 'pt_BR',
    'fallback_locale' => 'pt_BR',
    'faker_locale' => 'pt_BR',
    'cipher' => 'AES-256-CBC',
    'key' => 'base64:wykrTdCjtb9UDaA4aFuILBgMh74oW0kpXq/ANYdg/8s=',
    'previous_keys' => 
    array (
    ),
    'maintenance' => 
    array (
      'driver' => 'file',
      'store' => 'database',
    ),
    'providers' => 
    array (
      0 => 'Illuminate\\Auth\\AuthServiceProvider',
      1 => 'Illuminate\\Broadcasting\\BroadcastServiceProvider',
      2 => 'Illuminate\\Bus\\BusServiceProvider',
      3 => 'Illuminate\\Cache\\CacheServiceProvider',
      4 => 'Illuminate\\Foundation\\Providers\\ConsoleSupportServiceProvider',
      5 => 'Illuminate\\Concurrency\\ConcurrencyServiceProvider',
      6 => 'Illuminate\\Cookie\\CookieServiceProvider',
      7 => 'Illuminate\\Database\\DatabaseServiceProvider',
      8 => 'Illuminate\\Encryption\\EncryptionServiceProvider',
      9 => 'Illuminate\\Filesystem\\FilesystemServiceProvider',
      10 => 'Illuminate\\Image\\ImageServiceProvider',
      11 => 'Illuminate\\Foundation\\Providers\\FoundationServiceProvider',
      12 => 'Illuminate\\Hashing\\HashServiceProvider',
      13 => 'Illuminate\\Mail\\MailServiceProvider',
      14 => 'Illuminate\\Notifications\\NotificationServiceProvider',
      15 => 'Illuminate\\Pagination\\PaginationServiceProvider',
      16 => 'Illuminate\\Auth\\Passwords\\PasswordResetServiceProvider',
      17 => 'Illuminate\\Pipeline\\PipelineServiceProvider',
      18 => 'Illuminate\\Queue\\QueueServiceProvider',
      19 => 'Illuminate\\Redis\\RedisServiceProvider',
      20 => 'Illuminate\\Session\\SessionServiceProvider',
      21 => 'Illuminate\\Translation\\TranslationServiceProvider',
      22 => 'Illuminate\\Validation\\ValidationServiceProvider',
      23 => 'Illuminate\\View\\ViewServiceProvider',
      24 => 'App\\Providers\\AppServiceProvider',
      25 => 'App\\Providers\\Filament\\AdminPanelProvider',
    ),
    'aliases' => 
    array (
      'App' => 'Illuminate\\Support\\Facades\\App',
      'Arr' => 'Illuminate\\Support\\Arr',
      'Artisan' => 'Illuminate\\Support\\Facades\\Artisan',
      'Auth' => 'Illuminate\\Support\\Facades\\Auth',
      'Benchmark' => 'Illuminate\\Support\\Benchmark',
      'Blade' => 'Illuminate\\Support\\Facades\\Blade',
      'Broadcast' => 'Illuminate\\Support\\Facades\\Broadcast',
      'Bus' => 'Illuminate\\Support\\Facades\\Bus',
      'Cache' => 'Illuminate\\Support\\Facades\\Cache',
      'Concurrency' => 'Illuminate\\Support\\Facades\\Concurrency',
      'Config' => 'Illuminate\\Support\\Facades\\Config',
      'Context' => 'Illuminate\\Support\\Facades\\Context',
      'Cookie' => 'Illuminate\\Support\\Facades\\Cookie',
      'Crypt' => 'Illuminate\\Support\\Facades\\Crypt',
      'Date' => 'Illuminate\\Support\\Facades\\Date',
      'DB' => 'Illuminate\\Support\\Facades\\DB',
      'Eloquent' => 'Illuminate\\Database\\Eloquent\\Model',
      'Event' => 'Illuminate\\Support\\Facades\\Event',
      'File' => 'Illuminate\\Support\\Facades\\File',
      'Gate' => 'Illuminate\\Support\\Facades\\Gate',
      'Hash' => 'Illuminate\\Support\\Facades\\Hash',
      'Http' => 'Illuminate\\Support\\Facades\\Http',
      'Image' => 'Illuminate\\Support\\Facades\\Image',
      'Js' => 'Illuminate\\Support\\Js',
      'Lang' => 'Illuminate\\Support\\Facades\\Lang',
      'Log' => 'Illuminate\\Support\\Facades\\Log',
      'Mail' => 'Illuminate\\Support\\Facades\\Mail',
      'Notification' => 'Illuminate\\Support\\Facades\\Notification',
      'Number' => 'Illuminate\\Support\\Number',
      'Password' => 'Illuminate\\Support\\Facades\\Password',
      'Process' => 'Illuminate\\Support\\Facades\\Process',
      'Queue' => 'Illuminate\\Support\\Facades\\Queue',
      'RateLimiter' => 'Illuminate\\Support\\Facades\\RateLimiter',
      'Redirect' => 'Illuminate\\Support\\Facades\\Redirect',
      'Request' => 'Illuminate\\Support\\Facades\\Request',
      'Response' => 'Illuminate\\Support\\Facades\\Response',
      'Route' => 'Illuminate\\Support\\Facades\\Route',
      'Schedule' => 'Illuminate\\Support\\Facades\\Schedule',
      'Schema' => 'Illuminate\\Support\\Facades\\Schema',
      'Session' => 'Illuminate\\Support\\Facades\\Session',
      'Storage' => 'Illuminate\\Support\\Facades\\Storage',
      'Str' => 'Illuminate\\Support\\Str',
      'Uri' => 'Illuminate\\Support\\Uri',
      'URL' => 'Illuminate\\Support\\Facades\\URL',
      'Validator' => 'Illuminate\\Support\\Facades\\Validator',
      'View' => 'Illuminate\\Support\\Facades\\View',
      'Vite' => 'Illuminate\\Support\\Facades\\Vite',
    ),
  ),
  'auth' => 
  array (
    'defaults' => 
    array (
      'guard' => 'web',
      'passwords' => 'users',
    ),
    'guards' => 
    array (
      'web' => 
      array (
        'driver' => 'session',
        'provider' => 'users',
      ),
      'influencer' => 
      array (
        'driver' => 'session',
        'provider' => 'influencers',
      ),
      'customer' => 
      array (
        'driver' => 'session',
        'provider' => 'customers',
      ),
    ),
    'providers' => 
    array (
      'users' => 
      array (
        'driver' => 'eloquent',
        'model' => 'App\\Models\\User',
      ),
      'influencers' => 
      array (
        'driver' => 'eloquent',
        'model' => 'App\\Domain\\Influencer\\Models\\Influencer',
      ),
      'customers' => 
      array (
        'driver' => 'eloquent',
        'model' => 'App\\Domain\\Customer\\Models\\Customer',
      ),
    ),
    'passwords' => 
    array (
      'users' => 
      array (
        'provider' => 'users',
        'table' => 'password_reset_tokens',
        'expire' => 60,
        'throttle' => 60,
      ),
      'customers' => 
      array (
        'provider' => 'customers',
        'table' => 'password_reset_tokens',
        'expire' => 60,
        'throttle' => 60,
      ),
    ),
    'password_timeout' => 10800,
  ),
  'cache' => 
  array (
    'default' => 'redis',
    'stores' => 
    array (
      'array' => 
      array (
        'driver' => 'array',
        'serialize' => false,
      ),
      'session' => 
      array (
        'driver' => 'session',
        'key' => '_cache',
      ),
      'database' => 
      array (
        'driver' => 'database',
        'connection' => NULL,
        'table' => 'cache',
        'lock_connection' => NULL,
        'lock_table' => NULL,
      ),
      'file' => 
      array (
        'driver' => 'file',
        'path' => '/var/www/html/storage/framework/cache/data',
        'lock_path' => '/var/www/html/storage/framework/cache/data',
      ),
      'storage' => 
      array (
        'driver' => 'storage',
        'disk' => NULL,
        'path' => 'framework/cache/data',
      ),
      'memcached' => 
      array (
        'driver' => 'memcached',
        'persistent_id' => NULL,
        'sasl' => 
        array (
          0 => NULL,
          1 => NULL,
        ),
        'options' => 
        array (
        ),
        'servers' => 
        array (
          0 => 
          array (
            'host' => '127.0.0.1',
            'port' => 11211,
            'weight' => 100,
          ),
        ),
      ),
      'redis' => 
      array (
        'driver' => 'redis',
        'connection' => 'cache',
        'lock_connection' => 'default',
      ),
      'dynamodb' => 
      array (
        'driver' => 'dynamodb',
        'key' => NULL,
        'secret' => NULL,
        'region' => 'us-east-1',
        'table' => 'cache',
        'endpoint' => NULL,
      ),
      'octane' => 
      array (
        'driver' => 'octane',
      ),
      'failover' => 
      array (
        'driver' => 'failover',
        'stores' => 
        array (
          0 => 'database',
          1 => 'array',
        ),
      ),
    ),
    'prefix' => 'saba-maquinas-cache-',
  ),
  'cookies' => 
  array (
    'consent_cookie' => 'saba_cookie_consent',
    'consent_lifetime_days' => 180,
    'categories' => 
    array (
      'necessary' => 
      array (
        'label' => 'Estritamente necessários',
        'description' => 'Sessão, autenticação, proteção CSRF, carrinho, checkout e segurança da aplicação.',
        'required' => true,
        'enabled' => true,
      ),
      'functional' => 
      array (
        'label' => 'Funcionais opcionais',
        'description' => 'Preferências e recursos externos opcionais, como mídia incorporada.',
        'required' => false,
        'enabled' => false,
      ),
      'analytics' => 
      array (
        'label' => 'Analíticos',
        'description' => 'Medição de audiência e desempenho.',
        'required' => false,
        'enabled' => false,
      ),
      'marketing' => 
      array (
        'label' => 'Marketing',
        'description' => 'Publicidade, remarketing e mensuração de campanhas.',
        'required' => false,
        'enabled' => false,
      ),
    ),
  ),
  'database' => 
  array (
    'default' => 'mysql',
    'connections' => 
    array (
      'sqlite' => 
      array (
        'driver' => 'sqlite',
        'url' => NULL,
        'database' => 'saba',
        'prefix' => '',
        'foreign_key_constraints' => true,
        'busy_timeout' => NULL,
        'journal_mode' => NULL,
        'synchronous' => NULL,
      ),
      'mysql' => 
      array (
        'driver' => 'mysql',
        'url' => NULL,
        'host' => 'mysql',
        'port' => '3306',
        'database' => 'saba',
        'username' => 'sail',
        'password' => 'password',
        'unix_socket' => '',
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
        'prefix' => '',
        'prefix_indexes' => true,
        'strict' => true,
        'engine' => NULL,
        'options' => 
        array (
          20 => true,
        ),
      ),
      'mariadb' => 
      array (
        'driver' => 'mariadb',
        'url' => NULL,
        'host' => 'mysql',
        'port' => '3306',
        'database' => 'saba',
        'username' => 'sail',
        'password' => 'password',
        'unix_socket' => '',
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
        'prefix' => '',
        'prefix_indexes' => true,
        'mask_bindings_in_exception_messages' => false,
        'strict' => true,
        'engine' => NULL,
        'options' => 
        array (
        ),
      ),
      'pgsql' => 
      array (
        'driver' => 'pgsql',
        'url' => NULL,
        'host' => 'mysql',
        'port' => '3306',
        'database' => 'saba',
        'username' => 'sail',
        'password' => 'password',
        'charset' => 'utf8',
        'prefix' => '',
        'prefix_indexes' => true,
        'mask_bindings_in_exception_messages' => false,
        'search_path' => 'public',
        'sslmode' => 'prefer',
        'pooled' => false,
        'direct' => 
        array (
        ),
      ),
      'sqlsrv' => 
      array (
        'driver' => 'sqlsrv',
        'url' => NULL,
        'host' => 'mysql',
        'port' => '3306',
        'database' => 'saba',
        'username' => 'sail',
        'password' => 'password',
        'charset' => 'utf8',
        'prefix' => '',
        'prefix_indexes' => true,
        'mask_bindings_in_exception_messages' => false,
      ),
    ),
    'migrations' => 
    array (
      'table' => 'migrations',
      'update_date_on_publish' => true,
    ),
    'redis' => 
    array (
      'client' => 'phpredis',
      'options' => 
      array (
        'cluster' => 'redis',
        'prefix' => 'saba-maquinas-database-',
        'persistent' => false,
      ),
      'default' => 
      array (
        'url' => NULL,
        'host' => 'redis',
        'username' => NULL,
        'password' => NULL,
        'port' => '6379',
        'database' => '0',
      ),
      'cache' => 
      array (
        'url' => NULL,
        'host' => 'redis',
        'username' => NULL,
        'password' => NULL,
        'port' => '6379',
        'database' => '1',
      ),
    ),
  ),
  'filesystems' => 
  array (
    'default' => 'local',
    'disks' => 
    array (
      'local' => 
      array (
        'driver' => 'local',
        'root' => '/var/www/html/storage/app/private',
        'serve' => true,
        'throw' => false,
        'report' => false,
      ),
      'public' => 
      array (
        'driver' => 'local',
        'root' => '/var/www/html/storage/app/public',
        'url' => 'http://localhost:8081/storage',
        'visibility' => 'public',
        'throw' => false,
        'report' => false,
      ),
      's3' => 
      array (
        'driver' => 's3',
        'key' => NULL,
        'secret' => NULL,
        'region' => NULL,
        'bucket' => NULL,
        'url' => NULL,
        'endpoint' => NULL,
        'use_path_style_endpoint' => false,
        'throw' => false,
        'report' => false,
      ),
    ),
    'links' => 
    array (
      '/var/www/html/public/storage' => '/var/www/html/storage/app/public',
    ),
  ),
  'logging' => 
  array (
    'default' => 'stack',
    'deprecations' => 
    array (
      'channel' => 'null',
      'trace' => false,
    ),
    'channels' => 
    array (
      'stack' => 
      array (
        'driver' => 'stack',
        'channels' => 
        array (
          0 => 'daily',
        ),
        'ignore_exceptions' => false,
      ),
      'single' => 
      array (
        'driver' => 'single',
        'path' => '/var/www/html/storage/logs/laravel.log',
        'level' => 'debug',
        'replace_placeholders' => true,
      ),
      'daily' => 
      array (
        'driver' => 'daily',
        'path' => '/var/www/html/storage/logs/laravel.log',
        'level' => 'debug',
        'max_files' => 14,
        'replace_placeholders' => true,
      ),
      'monthly' => 
      array (
        'driver' => 'monthly',
        'path' => '/var/www/html/storage/logs/laravel.log',
        'level' => 'debug',
        'max_files' => 3,
        'replace_placeholders' => true,
      ),
      'slack' => 
      array (
        'driver' => 'slack',
        'url' => NULL,
        'username' => 'Laravel Log',
        'emoji' => ':boom:',
        'level' => 'debug',
        'replace_placeholders' => true,
      ),
      'papertrail' => 
      array (
        'driver' => 'monolog',
        'level' => 'debug',
        'handler' => 'Monolog\\Handler\\SyslogUdpHandler',
        'handler_with' => 
        array (
          'host' => NULL,
          'port' => NULL,
          'connectionString' => 'tls://:',
        ),
        'processors' => 
        array (
          0 => 'Monolog\\Processor\\PsrLogMessageProcessor',
        ),
      ),
      'stderr' => 
      array (
        'driver' => 'monolog',
        'level' => 'debug',
        'handler' => 'Monolog\\Handler\\StreamHandler',
        'handler_with' => 
        array (
          'stream' => 'php://stderr',
        ),
        'formatter' => NULL,
        'processors' => 
        array (
          0 => 'Monolog\\Processor\\PsrLogMessageProcessor',
        ),
      ),
      'syslog' => 
      array (
        'driver' => 'syslog',
        'level' => 'debug',
        'facility' => 8,
        'replace_placeholders' => true,
      ),
      'errorlog' => 
      array (
        'driver' => 'errorlog',
        'level' => 'debug',
        'replace_placeholders' => true,
      ),
      'null' => 
      array (
        'driver' => 'monolog',
        'handler' => 'Monolog\\Handler\\NullHandler',
      ),
      'emergency' => 
      array (
        'path' => '/var/www/html/storage/logs/laravel.log',
      ),
    ),
  ),
  'mail' => 
  array (
    'default' => 'log',
    'mailers' => 
    array (
      'smtp' => 
      array (
        'transport' => 'smtp',
        'scheme' => NULL,
        'url' => NULL,
        'host' => '127.0.0.1',
        'port' => '2525',
        'username' => NULL,
        'password' => NULL,
        'timeout' => NULL,
        'local_domain' => 'localhost',
      ),
      'ses' => 
      array (
        'transport' => 'ses',
      ),
      'postmark' => 
      array (
        'transport' => 'postmark',
      ),
      'resend' => 
      array (
        'transport' => 'resend',
      ),
      'sendmail' => 
      array (
        'transport' => 'sendmail',
        'path' => '/usr/sbin/sendmail -bs -i',
      ),
      'log' => 
      array (
        'transport' => 'log',
        'channel' => NULL,
      ),
      'array' => 
      array (
        'transport' => 'array',
      ),
      'failover' => 
      array (
        'transport' => 'failover',
        'mailers' => 
        array (
          0 => 'smtp',
          1 => 'log',
        ),
        'retry_after' => 60,
      ),
      'roundrobin' => 
      array (
        'transport' => 'roundrobin',
        'mailers' => 
        array (
          0 => 'ses',
          1 => 'postmark',
        ),
        'retry_after' => 60,
      ),
    ),
    'from' => 
    array (
      'address' => 'contato@sabamaquinas.local',
      'name' => 'SABA Máquinas',
    ),
    'markdown' => 
    array (
      'theme' => 'default',
      'paths' => 
      array (
        0 => '/var/www/html/resources/views/vendor/mail',
      ),
      'extensions' => 
      array (
      ),
    ),
  ),
  'payments' => 
  array (
    'default' => 'fake',
    'gateways' => 
    array (
      'fake' => 'App\\Infrastructure\\Payments\\FakePaymentGateway',
    ),
  ),
  'queue' => 
  array (
    'default' => 'database',
    'connections' => 
    array (
      'sync' => 
      array (
        'driver' => 'sync',
      ),
      'database' => 
      array (
        'driver' => 'database',
        'connection' => NULL,
        'table' => 'jobs',
        'queue' => 'default',
        'retry_after' => 90,
        'after_commit' => false,
      ),
      'beanstalkd' => 
      array (
        'driver' => 'beanstalkd',
        'host' => 'localhost',
        'queue' => 'default',
        'retry_after' => 90,
        'block_for' => 0,
        'after_commit' => false,
      ),
      'sqs' => 
      array (
        'driver' => 'sqs',
        'key' => NULL,
        'secret' => NULL,
        'prefix' => 'https://sqs.us-east-1.amazonaws.com/your-account-id',
        'queue' => 'default',
        'suffix' => NULL,
        'region' => 'us-east-1',
        'after_commit' => false,
        'overflow' => 
        array (
          'enabled' => false,
          'store' => NULL,
          'always' => false,
          'delete_after_processing' => true,
          'flush_on_clear' => false,
        ),
      ),
      'redis' => 
      array (
        'driver' => 'redis',
        'connection' => 'default',
        'queue' => 'default',
        'retry_after' => 90,
        'block_for' => NULL,
        'after_commit' => false,
      ),
      'deferred' => 
      array (
        'driver' => 'deferred',
      ),
      'failover' => 
      array (
        'driver' => 'failover',
        'connections' => 
        array (
          0 => 'database',
          1 => 'deferred',
        ),
      ),
    ),
    'batching' => 
    array (
      'database' => 'mysql',
      'table' => 'job_batches',
    ),
    'failed' => 
    array (
      'driver' => 'database-uuids',
      'database' => 'mysql',
      'table' => 'failed_jobs',
    ),
  ),
  'saba-homolog-inks' => 
  array (
    'host' => 'https://www.telesilkonline.com.br',
    'products' => 
    array (
      0 => 
      array (
        'number' => '276',
        'slug' => 'plastisol-stamp-super-opaco-276',
        'name' => 'Plastisol Stamp Super Opaco',
        'category' => 'Tinta Plastisol',
        'code' => 'TP',
        'summary' => 'Tinta plastisol de alta opacidade para serigrafia em tecidos; requer cura térmica.',
        'path' => '/produto/plastisol-stamp-super-opaco-276',
        'colors' => 
        array (
          0 => 'Amarelo limão 003',
          1 => 'Amarelo ouro 002',
          2 => 'Azul médio 015',
          3 => 'Azul ultramar 017',
          4 => 'Bordô 014',
          5 => 'Branco super opaco 101',
          6 => 'Incolor mix',
          7 => 'Preto 025',
          8 => 'Verde bandeira 020',
          9 => 'Vermelho vivo 010',
          10 => 'Violeta 030',
        ),
        'packages' => 
        array (
          0 => '5kg',
          1 => '900ml',
        ),
        'fallback_image' => 'https://cdn.vnda.com.br/150x/telesilkonline/2025/09/30/16_53_03_244_08d2fd3b03122923eff17695892fd58e.jpg?v=1761247206',
      ),
      1 => 
      array (
        'number' => '243',
        'slug' => 'tinta-hidrocryl-cromia-243',
        'name' => 'Tinta Hidrocryl Cromia',
        'category' => 'Tinta Base Água',
        'code' => 'TA',
        'summary' => 'Tinta serigráfica de base aquosa para impressões em quadricromia CMYK sobre tecidos claros.',
        'path' => '/produto/tinta-hidrocryl-cromia-243',
        'colors' => 
        array (
          0 => 'Amarelo 150',
          1 => 'Cyan 152',
          2 => 'Magenta 151',
          3 => 'Preto 153',
        ),
        'packages' => 
        array (
          0 => '900ml',
        ),
        'fallback_image' => 'https://cdn.vnda.com.br/150x/telesilkonline/2026/02/11/08_23_17_561_hidrocryl-cromia-08023060.jpg?v=1770808999',
      ),
      2 => 
      array (
        'number' => '249',
        'slug' => 'tinta-hidrocryl-perolizado-249',
        'name' => 'Tinta Hidrocryl Perolizado',
        'category' => 'Tinta Base Água',
        'code' => 'TA',
        'summary' => 'Tinta à base de água para serigrafia em tecidos com efeito perolado de brilho suave.',
        'path' => '/produto/tinta-hidrocryl-perolizado-249',
        'colors' => 
        array (
          0 => 'Ouro rico 081',
          1 => 'Prata 033',
        ),
        'packages' => 
        array (
          0 => '250ml',
          1 => '900ml',
        ),
        'fallback_image' => 'https://cdn.vnda.com.br/150x/telesilkonline/2026/08/25/09_25_44_684_hidrocryl-perolizado-250-09084580.jpg?v=1787660747',
      ),
      3 => 
      array (
        'number' => '250',
        'slug' => 'tinta-hidrocryl-prime-soft-toque-900ml-250',
        'name' => 'Tinta Hidrocryl Prime Soft Toque 900ml',
        'category' => 'Tinta Base Água',
        'code' => 'TA',
        'summary' => 'Acabamento à base de água para proporcionar toque macio e levemente aveludado às estampas.',
        'path' => '/produto/tinta-hidrocryl-prime-soft-toque-900ml-250',
        'colors' => 
        array (
        ),
        'packages' => 
        array (
          0 => '900ml',
        ),
        'fallback_image' => 'https://cdn.vnda.com.br/150x/telesilkonline/2025/11/08/11_07_34_427_hidrocryl-prime-soft-900ml-11116870.jpg?v=1762610854',
      ),
      4 => 
      array (
        'number' => '264',
        'slug' => 'plastisol-free-super-macio-264',
        'name' => 'Plastisol Free Super Macio',
        'category' => 'Tinta Plastisol',
        'code' => 'TP',
        'summary' => 'Tinta plastisol de toque macio para serigrafia; requer equipamento de cura térmica.',
        'path' => '/produto/plastisol-free-super-macio-264',
        'colors' => 
        array (
          0 => 'Branco 001',
          1 => 'Incolor 000',
        ),
        'packages' => 
        array (
          0 => '900ml',
        ),
        'fallback_image' => 'https://cdn.vnda.com.br/150x/telesilkonline/2026/01/16/10_05_51_559_tinta-plastisol-free-super-macio-10014190.jpg?v=1768568754',
      ),
      5 => 
      array (
        'number' => '273',
        'slug' => 'tinta-plastisol-stamp-soft-fluor-273',
        'name' => 'Tinta Plastisol Stamp Soft Fluor',
        'category' => 'Tinta Plastisol',
        'code' => 'TP',
        'summary' => 'Tinta plastisol fluorescente para efeitos visuais intensos em serigrafia; exige cura térmica.',
        'path' => '/produto/tinta-plastisol-stamp-soft-fluor-273',
        'colors' => 
        array (
          0 => 'Amarelo limão fluorescente 070',
          1 => 'Laranja fluorescente 072',
          2 => 'Pink (maravilha) fluorescente 074',
          3 => 'Verde fluorescente 075',
        ),
        'packages' => 
        array (
          0 => '900ml',
        ),
        'fallback_image' => 'https://cdn.vnda.com.br/150x/telesilkonline/2026/01/16/10_19_06_382_tinta-plastisol-stamp-soft-fluor-10017190.jpg?v=1768569549',
      ),
      6 => 
      array (
        'number' => '270',
        'slug' => 'tinta-plastisol-relevo-base-270',
        'name' => 'Tinta Plastisol Relevo Base',
        'category' => 'Tinta Plastisol',
        'code' => 'TP',
        'summary' => 'Plastisol para serigrafia com efeito de relevo e necessidade de cura térmica.',
        'path' => '/produto/tinta-plastisol-relevo-base-270',
        'colors' => 
        array (
          0 => 'Amarelo limão 003',
          1 => 'Amarelo limão fluorescente 070',
          2 => 'Amarelo ouro 002',
          3 => 'Azul marinho 016',
          4 => 'Azul médio 015',
          5 => 'Branco 001',
          6 => 'Cinza',
          7 => 'Incolor clear 000',
          8 => 'Laranja fluorescente 072',
          9 => 'Pink (maravilha) fluorescente 074',
          10 => 'Preto 025',
          11 => 'Verde bandeira 020',
          12 => 'Verde fluorescente 075',
          13 => 'Vermelho vivo 010',
          14 => 'Violeta 030',
        ),
        'packages' => 
        array (
          0 => '900ml',
        ),
        'fallback_image' => 'https://cdn.vnda.com.br/150x/telesilkonline/2026/01/16/10_08_37_120_tinta-plastisol-relevo-base-10019520.jpg?v=1768568921',
      ),
    ),
  ),
  'services' => 
  array (
    'postmark' => 
    array (
      'token' => NULL,
    ),
    'resend' => 
    array (
      'key' => NULL,
    ),
    'ses' => 
    array (
      'key' => NULL,
      'secret' => NULL,
      'region' => 'us-east-1',
    ),
    'slack' => 
    array (
      'notifications' => 
      array (
        'bot_user_oauth_token' => NULL,
        'channel' => NULL,
      ),
    ),
  ),
  'session' => 
  array (
    'driver' => 'database',
    'lifetime' => 120,
    'expire_on_close' => false,
    'encrypt' => false,
    'files' => '/var/www/html/storage/framework/sessions',
    'connection' => NULL,
    'table' => 'sessions',
    'store' => NULL,
    'lottery' => 
    array (
      0 => 2,
      1 => 100,
    ),
    'cookie' => 'saba-maquinas-session',
    'path' => '/',
    'domain' => NULL,
    'secure' => NULL,
    'http_only' => true,
    'same_site' => 'lax',
    'partitioned' => false,
  ),
  'shipping' => 
  array (
    'default' => NULL,
    'providers' => 
    array (
      'manual' => 'App\\Infrastructure\\Shipping\\ManualShippingProvider',
      'melhor_envio' => 'App\\Infrastructure\\Shipping\\MelhorEnvio\\MelhorEnvioShippingProvider',
      'local_pickup' => 'App\\Infrastructure\\Shipping\\LocalPickupProvider',
    ),
    'melhor_envio' => 
    array (
      'callback_url' => 'https://top-ultimately-mallard.ngrok-free.app/admin/shipping/melhor-envio/callback',
      'scopes' => 
      array (
        0 => 'cart-write',
        1 => 'orders-read',
        2 => 'shipping-calculate',
        3 => 'shipping-cancel',
        4 => 'shipping-checkout',
        5 => 'shipping-companies',
        6 => 'shipping-generate',
        7 => 'shipping-print',
        8 => 'shipping-tracking',
        9 => 'ecommerce-shipping',
      ),
    ),
  ),
  'storefront' => 
  array (
    'order_prefix' => 'SABA',
    'about' => 
    array (
      'title' => 'Quem Somos',
      'introduction' => 'Conheça nosso catálogo e encontre produtos, variações e condições de compra em um só lugar.',
      'sections' => 
      array (
        0 => 
        array (
          'title' => 'Produtos para diferentes necessidades',
          'text' => 'Explore o catálogo por categorias e encontre a opção adequada para cada necessidade.',
        ),
        1 => 
        array (
          'title' => 'Atendimento especializado',
          'text' => 'Converse com a equipe sobre os produtos do catálogo e tire suas dúvidas antes de escolher.',
        ),
        2 => 
        array (
          'title' => 'Escolhas para diferentes necessidades',
          'text' => 'Cada produto pode ter opções próprias de cor, tamanho, medida, embalagem ou outras características. Escolha a combinação que faz sentido para você.',
        ),
      ),
    ),
  ),
  'storefront_templates' => 
  array (
    'active' => '2',
    'available' => 
    array (
      1 => 'Tema padrão',
      2 => 'Mercatto',
      3 => 'Horizonte',
      4 => 'Essência',
      5 => 'Pulso',
    ),
    'descriptions' => 
    array (
      1 => 'Visual original, com foco em catálogo e navegação direta.',
      2 => 'Vitrine comercial com departamentos e busca em destaque.',
      3 => 'Loja moderna com campanha ampla e navegação clássica.',
      4 => 'Composição editorial minimalista e produtos em primeiro plano.',
      5 => 'Estilo urbano de alto contraste e comunicação impactante.',
    ),
  ),
  'trustedproxy' => 
  array (
    'proxies' => '*',
  ),
  'blade-heroicons' => 
  array (
    'prefix' => 'heroicon',
    'fallback' => '',
    'class' => '',
    'attributes' => 
    array (
    ),
  ),
  'blade-icons' => 
  array (
    'sets' => 
    array (
    ),
    'class' => '',
    'attributes' => 
    array (
    ),
    'fallback' => '',
    'components' => 
    array (
      'disabled' => false,
      'default' => 'icon',
    ),
  ),
  'filament' => 
  array (
    'broadcasting' => 
    array (
    ),
    'default_filesystem_disk' => 'local',
    'temporary_file_url_expiry_minutes' => 30,
    'assets_path' => NULL,
    'cache_path' => '/var/www/html/bootstrap/cache/filament',
    'livewire_loading_delay' => 'default',
    'file_generation' => 
    array (
      'flags' => 
      array (
      ),
    ),
    'system_route_prefix' => 'filament',
  ),
  'livewire' => 
  array (
    'component_locations' => 
    array (
      0 => '/var/www/html/resources/views/components',
      1 => '/var/www/html/resources/views/livewire',
    ),
    'component_namespaces' => 
    array (
      'layouts' => '/var/www/html/resources/views/layouts',
      'pages' => '/var/www/html/resources/views/pages',
    ),
    'component_layout' => 'layouts::app',
    'component_placeholder' => NULL,
    'make_command' => 
    array (
      'type' => 'sfc',
      'emoji' => true,
      'with' => 
      array (
        'js' => false,
        'css' => false,
        'test' => false,
      ),
    ),
    'class_namespace' => 'App\\Livewire',
    'class_path' => '/var/www/html/app/Livewire',
    'view_path' => '/var/www/html/resources/views/livewire',
    'temporary_file_upload' => 
    array (
      'disk' => NULL,
      'rules' => NULL,
      'directory' => NULL,
      'middleware' => NULL,
      'preview_mimes' => 
      array (
        0 => 'png',
        1 => 'gif',
        2 => 'bmp',
        3 => 'svg',
        4 => 'wav',
        5 => 'mp4',
        6 => 'mov',
        7 => 'avi',
        8 => 'wmv',
        9 => 'mp3',
        10 => 'm4a',
        11 => 'jpg',
        12 => 'jpeg',
        13 => 'mpga',
        14 => 'webp',
        15 => 'wma',
      ),
      'max_upload_time' => 5,
      'cleanup' => true,
    ),
    'render_on_redirect' => false,
    'legacy_model_binding' => false,
    'inject_assets' => true,
    'navigate' => 
    array (
      'show_progress_bar' => true,
      'progress_bar_color' => '#2299dd',
    ),
    'inject_morph_markers' => true,
    'smart_wire_keys' => true,
    'pagination_theme' => 'tailwind',
    'release_token' => 'a',
    'csp_safe' => false,
    'payload' => 
    array (
      'max_size' => 1048576,
      'max_nesting_depth' => 10,
      'max_calls' => 50,
      'max_components' => 200,
    ),
  ),
  'tinker' => 
  array (
    'commands' => 
    array (
    ),
    'alias' => 
    array (
    ),
    'dont_alias' => 
    array (
      0 => 'App\\Nova',
    ),
    'trust_project' => 'always',
  ),
);

<?php

declare(strict_types=1);

return [
    // Stable name and short JSON payload, encrypted by the web middleware.
    'consent_cookie' => 'saba_cookie_consent',
    'consent_lifetime_days' => 180,

    // Only enabled categories are shown in the public notice. The starter has no
    // optional tracking integration, so only strictly necessary cookies are active.
    // When a real optional integration is added, enable its category and gate the
    // script with the consent API documented in docs/privacy-and-cookies.md.
    'categories' => [
        'necessary' => [
            'label' => 'Estritamente necessários',
            'description' => 'Sessão, autenticação, proteção CSRF, carrinho, checkout e segurança da aplicação.',
            'required' => true,
            'enabled' => true,
        ],
        'functional' => [
            'label' => 'Funcionais opcionais',
            'description' => 'Preferências e recursos externos opcionais, como mídia incorporada.',
            'required' => false,
            'enabled' => false,
        ],
        'analytics' => [
            'label' => 'Analíticos',
            'description' => 'Medição de audiência e desempenho.',
            'required' => false,
            'enabled' => false,
        ],
        'marketing' => [
            'label' => 'Marketing',
            'description' => 'Publicidade, remarketing e mensuração de campanhas.',
            'required' => false,
            'enabled' => false,
        ],
    ],
];

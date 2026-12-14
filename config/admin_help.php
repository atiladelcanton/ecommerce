<?php

declare(strict_types=1);

// Keep the topic IDs stable: they are linked from the admin Help page.
return [
    'topics' => [
        'primeiros-passos' => ['title' => 'Primeiros passos e mapa do painel', 'group' => 'Comece aqui', 'summary' => 'Sequência recomendada para colocar sua loja em funcionamento.'],
        'configurar-loja' => ['title' => 'Dados da loja e identidade visual', 'group' => 'Comece aqui', 'summary' => 'Nome, CNPJ, endereço, logo, cores, WhatsApp, SEO e seleção de template.'],
        'acessos-seguranca' => ['title' => 'Usuários, grupos, permissões e segurança', 'group' => 'Comece aqui', 'summary' => 'Cadastre operadores, controle módulos por grupo e proteja contas e credenciais.'],
        'categorias' => ['title' => 'Cadastrar e organizar categorias', 'group' => 'Catálogo e conteúdo', 'summary' => 'Categoria, imagem, ordenação, ativação e alteração.'],
        'produtos' => ['title' => 'Cadastrar produtos passo a passo', 'group' => 'Catálogo e conteúdo', 'summary' => 'Passo a passo completo: fotos, preços, variações, guia opcional de medidas, estoque, frete e publicação.'],
        'variacoes' => ['title' => 'Variações, medidas e estoque', 'group' => 'Catálogo e conteúdo', 'summary' => 'Combinações, preço próprio, estoque compartilhado, peso e dimensões.'],
        'promocoes' => ['title' => 'Preços e promoções', 'group' => 'Catálogo e conteúdo', 'summary' => 'Preço normal, promoção, vitrine e destaque de produtos.'],
        'banners' => ['title' => 'Banners: imagens, formatos e agendamento', 'group' => 'Catálogo e conteúdo', 'summary' => 'Medidas sugeridas, desktop/mobile, links, vigência e problemas frequentes.'],
        'quem-somos' => ['title' => 'Quem somos: editar a página institucional', 'group' => 'Catálogo e conteúdo', 'summary' => 'Edite título, texto, SEO e publique sem alterar o código do site.'],
        'politica-de-trocas-e-devolucoes' => ['title' => 'Política de trocas e devoluções: editar a página institucional', 'group' => 'Catálogo e conteúdo', 'summary' => 'Publique títulos, condições e canais de atendimento da política de trocas e devoluções.'],
        'politica-de-privacidade' => ['title' => 'Política de privacidade: editar a página institucional', 'group' => 'Catálogo e conteúdo', 'summary' => 'Publique identificação, dados coletados, finalidades, bases legais, compartilhamento, retenção e direitos dos titulares.'],
        'cookies-e-consentimento' => ['title' => 'Cookies e consentimento: aviso e preferências', 'group' => 'Catálogo e conteúdo', 'summary' => 'Edite o aviso de cookies, consulte as categorias ativas e entenda a ciência registrada pelo visitante.'],
        'blog' => ['title' => 'Blog: artigos, categorias e IA', 'group' => 'Catálogo e conteúdo', 'summary' => 'Redação de posts, rascunho, publicação agendada e últimas notícias.'],
        'seo-divulgacao' => ['title' => 'SEO, divulgação e campanhas', 'group' => 'Catálogo e conteúdo', 'summary' => 'Melhore descrições, artigos, banners e campanhas com dados verificáveis.'],
        'cupons' => ['title' => 'Cupons: cadastro e regras', 'group' => 'Vendas e clientes', 'summary' => 'Desconto por produto/categoria, limite, validade e uso por CPF/CNPJ.'],
        'influenciadores' => ['title' => 'Influenciadores, cupons e comissões', 'group' => 'Vendas e clientes', 'summary' => 'Cadastro de parceiros, vínculo de cupons, cálculo, aprovações, pagamentos e acesso ao portal.'],
        'clientes' => ['title' => 'Clientes, contas e endereços', 'group' => 'Vendas e clientes', 'summary' => 'Consulta de compras, aniversariantes e pedidos de visitantes.'],
        'pedidos' => ['title' => 'Pedidos e mudanças de status', 'group' => 'Vendas e clientes', 'summary' => 'Recebido, pago, preparação, envio, entrega, retirada e cancelamento.'],
        'pos-venda' => ['title' => 'Pós-venda, devoluções e estornos', 'group' => 'Vendas e clientes', 'summary' => 'Pagamentos pendentes, reembolsos, cancelamentos, extravios e trocas.'],
        'frete' => ['title' => 'Meios de entrega e cotações', 'group' => 'Frete e etiquetas', 'summary' => 'Melhor Envio, retirada, frete manual, transportadoras e serviços.'],
        'etiquetas' => ['title' => 'Gerar, imprimir e postar etiquetas', 'group' => 'Frete e etiquetas', 'summary' => 'Preparar envio, NF-e, declaração, compra, impressão e postagem.'],
        'acoes-etiquetas' => ['title' => 'Ações da etiqueta e solução de falhas', 'group' => 'Frete e etiquetas', 'summary' => 'Verificar, cancelar, reemitir, atualizar rastreamento e contingência.'],
        'frete-consulta' => ['title' => 'Frete sob consulta e negociação', 'group' => 'Frete e etiquetas', 'summary' => 'Como cotar um pedido sem entrega automática e enviar a proposta ao cliente.'],
        'pagamentos' => ['title' => 'Pagamentos Asaas e cobranças', 'group' => 'Pagamentos e IA', 'summary' => 'Checkout hospedado, Pix/cartão, webhooks, cancelamentos e revisão.'],
        'criar-asaas' => ['title' => 'Criar conta e configurar o Asaas', 'group' => 'Pagamentos e IA', 'summary' => 'Cadastro, Sandbox, API Key, webhooks e teste de conexão.'],
        'criar-melhor-envio' => ['title' => 'Criar conta e conectar o Melhor Envio', 'group' => 'Pagamentos e IA', 'summary' => 'Conta, verificação, aplicativo, OAuth, serviços e etiquetas.'],
        'inteligencia-artificial' => ['title' => 'Assistente de IA: Groq para produtos e blog', 'group' => 'Pagamentos e IA', 'summary' => 'Criar API Key Groq, selecionar modelo e revisar sugestões.'],
        'painel' => ['title' => 'Dashboard, relatórios e aniversariantes', 'group' => 'Operação diária', 'summary' => 'Indicadores de pedidos, vendas, gráficos e prioridades.'],
        'problemas' => ['title' => 'Dúvidas frequentes e solução de problemas', 'group' => 'Operação diária', 'summary' => 'Produto invisível, frete indisponível, cupom recusado, webhook e imagem.'],
        'casos-praticos' => ['title' => 'Situações práticas: do cadastro à entrega', 'group' => 'Operação diária', 'summary' => 'Sete cenários guiados para operar a loja com autonomia.'],
        'glossario' => ['title' => 'Glossário dos termos do e-commerce', 'group' => 'Operação diária', 'summary' => 'Significado de status, siglas, etiquetas, cupons e integrações.'],
        'checklists' => ['title' => 'Checklists de abertura e operação', 'group' => 'Operação diária', 'summary' => 'Passos para publicar a loja, atender pedidos e operar com segurança.'],
    ],
];

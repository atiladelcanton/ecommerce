<?php

declare(strict_types=1);

namespace App\Filament\Support;

/**
 * Bundled, full Portuguese operator manual.
 * This independent fallback prevents missing Markdown assets in incremental deployments.
 * Edit resources/help/*.md and regenerate this file when changing instructions.
 */
final class BundledHelpArticles
{
    /** @return array<string, string> */
    public static function all(): array
    {
        static $articles = null;

        return $articles ??= [
            'analytics' => <<<'ARTICLE_ANALYTICS_END'
## Comece pelo objetivo

No painel, abra **Analytics** para medir a jornada consentida na loja. Pelo menu **Ajuda e tutoriais → Analytics**, escolha um guia. Em qualquer tela do Analytics, o botão **Ajuda desta tela** abre o artigo correspondente. Os guias não concedem permissões: relatórios e diagnóstico exigem acesso de leitura; Configurações exige permissão de gerenciamento.

- Para entender volume e comportamento: [Visão geral](?topico=analytics-visao-geral), [Tempo real](?topico=analytics-tempo-real), [Público](?topico=analytics-publico), [Aquisição](?topico=analytics-aquisicao), [Localização](?topico=analytics-localizacao) e [Tecnologia](?topico=analytics-tecnologia).
- Para melhorar a vitrine e vender: [Navegação](?topico=analytics-navegacao), [Pesquisas](?topico=analytics-pesquisas), [Produtos](?topico=analytics-produtos), [Eventos](?topico=analytics-eventos), [Conversão](?topico=analytics-conversao) e [Retenção](?topico=analytics-retencao).
- Para verificar a operação: [Configurações](?topico=analytics-configuracoes) e [Diagnóstico](?topico=analytics-diagnostico).

## Período e comparação

As datas incluem o primeiro e o último dia, no fuso da loja (horário de Brasília, configuração padrão). **Hoje** conta desde a meia-noite até o que já foi consolidado. **Ontem** seleciona o dia anterior. **Últimos 7, 15, 30 ou 90 dias** incluem hoje; por exemplo, no dia 15, os últimos 7 dias começam no dia 9. **Mês atual** vai do dia 1 até hoje; **Mês anterior** usa todo o mês civil anterior. No **Personalizado**, escolha início e fim; datas futuras não são incluídas e o recorte tem limite de 730 dias, sem garantia de que todo esse histórico ainda exista.

**Comparar com período anterior** usa os mesmos filtros e o intervalo imediatamente anterior com o mesmo número de dias. Por exemplo: de 9 a 15, compare com 2 a 8. Não é necessariamente o mês anterior. A caixa de comparação mostra visitantes, sessões e ocorrências; alguns cartões mostram também a variação percentual. Sem base comparável, aparece um traço (`—`) ou não há variação. Atenção: hoje pode estar incompleto, enquanto o dia anterior já terminou.

## Filtros e combinações

As telas consolidadas compartilham os filtros abaixo. O início é **Últimos 30 dias**. Clique em **Aplicar filtros** e use **Limpar filtros** para voltar ao padrão. Opções de dimensões vêm dos valores já observados; as de produto/categoria vêm do catálogo. Listas e rankings têm limites: nem todo valor histórico precisa aparecer como opção. Tempo real, Configurações e Diagnóstico não usam esses recortes.

| Filtro | O que muda e como usar |
|---|---|
| Origem (canal) | Classificação da sessão: direto/desconhecido, busca orgânica, busca paga, campanha paga, redes sociais, e-mail, referência ou outros, conforme dados disponíveis. Ex.: escolha **Redes sociais** para comparar esse tráfego. Não há um seletor separado para domínio de referência. |
| Mídia | Valor UTM de mídia, como `cpc` ou `email`. Não é sinônimo de canal. Combine com **Campanha** para analisar somente a mídia usada na promoção. |
| Campanha | Nome UTM recebido no acesso, como `volta-as-aulas`. Combine com **Origem** ou **Mídia**. Links sem o parâmetro não entram nesse recorte; não há filtro separado para `utm_source` (disponível no relatório Aquisição). |
| País, Estado e Cidade | Localização conhecida da sessão. País usa código (ex.: BR), estado usa o código registrado e cidade o nome registrado. Combine país/estado para evitar confundir cidades homônimas. Só traz sessões com os valores escolhidos. Esses filtros não usam endereço de entrega. |
| Dispositivo | Tipo reconhecido, como computador, celular e tablet. Combine **Celular** com campanha para saber se ela atrai público móvel. A classificação pode ser desconhecida. |
| Navegador | Família identificada (ex.: Chrome). Combine com dispositivo para investigar um problema de navegação; o sistema operacional aparece em Tecnologia, mas não é um filtro separado. |
| Produto | Restringe eventos com esse produto associado e vendas com o item correspondente. Use em Produtos e Conversão. Não transforma uma busca genérica, uma visita à home ou uma cotação sem ID em evento desse produto. |
| Categoria | Restringe eventos com essa categoria e itens vendidos de produtos associados. Combine com Produto somente quando fizer sentido. A categoria comercial consultada pode mudar após uma reorganização do catálogo. |
| Evento | Escolhe um tipo, como Visualização de página ou Busca sem resultado. Afeta a população de sessões e as ocorrências; uma tabela de outro tipo pode ficar vazia. Em Pesquisas, selecionar **Busca sem resultado** restringe inclusive o denominador: 100% nesse recorte não é a taxa geral. |

Os filtros combinados são cumulativos. Origem, tecnologia e geografia usam a sessão original; vendas e eventos podem ocorrer depois do início da sessão. Os totais de visitas e de eventos podem, por isso, usar datas diferentes. Exemplos: **Celular + Campanha** em Aquisição, **BR + SP** em Localização, **Produto + Últimos 30 dias** em Produtos. Limpe filtros de evento/produto/categoria quando quiser medir toda a jornada, não só ocorrências marcadas. Clique no título de uma coluna para ordenar as linhas retornadas, novamente para inverter, e use a paginação no final da tabela. A ordenação não inclui itens fora do ranking consultado.

## Glossário com exemplos

| Indicador | Significado e exemplo ilustrativo |
|---|---|
| Visitante único | Identidade consentida, contada uma vez no recorte. Uma identidade que acessou na segunda e na terça continua sendo uma, não duas. Não equivale a pessoa física: dois navegadores podem gerar duas identidades. |
| Visitante novo / recorrente | Novo: primeira visita observada no intervalo. Recorrente: já aparece antes no histórico disponível. O expurgo pode ocultar visitas antigas. |
| Sessão / visualização | Sessão é uma visita agrupada pela inatividade configurada. Visualização é uma página vista. Uma identidade pode fazer 2 sessões e abrir 5 páginas; os três totais seriam 1, 2 e 5. |
| Visitante ativo recentemente | Identidade com atividade registrada nos últimos cinco minutos. Não prova que a pessoa ainda está olhando a tela. |
| Engajamento | Sessão engajada: ao menos duas páginas, 10 segundos ativos observados ou compra elegível no recorte. Taxa = sessões engajadas ÷ sessões. 30 de 50 = 60%. |
| Tempo médio de engajamento | Soma do tempo ativo medido ÷ sessões, e não o tempo total com a aba aberta. 120 segundos em 6 sessões = 20 segundos por sessão. |
| Taxa de rejeição / páginas por sessão | Rejeição = sessões não engajadas ÷ sessões. Se 30 de 50 engajaram, rejeição é 40%. 100 páginas em 50 sessões = 2 páginas por sessão. |
| Origem / canal / referrer | Canal é a classificação da origem, como redes sociais. Referrer é o domínio de referência quando detectado, não o endereço completo da página. Direto/desconhecido não significa necessariamente URL digitada. |
| Campanha UTM | Etiquetas no link divulgado. `utm_campaign` identifica a campanha, `utm_medium` a mídia e `utm_source` a plataforma/origem declarada. Ex.: `inverno`, `cpc`, `google`. |
| Impressão / clique / CTR | Impressão de banner é exibição observada; clique é a interação registrada. CTR = cliques ÷ impressões × 100 (10 ÷ 200 = 5%). O relatório mostra ocorrências, **não** um CTR pronto nem necessariamente por banner. Não divida cliques de WhatsApp por impressões de banner. |
| Conversão / taxa | Sessões ou visitantes do recorte que compraram ÷ suas respectivas bases. 4 sessões convertidas de 80 = 5%, mesmo se uma fez dois pedidos. Em Produtos a base são pares produto/sessão com visualização, e a compra deve ocorrer depois. |
| Pedido criado / pagamento aprovado | Pedido criado indica registro da intenção, inclusive aguardando frete/pagamento. Só aprovação elegível em produção conta como compra atribuída. |
| Receita atribuída / ticket médio | Total comercial dos pedidos aprovados atribuídos no recorte, antes de estornos; ticket = receita ÷ pedidos. R$ 500 em 5 pedidos = R$ 100. O Financeiro tem outra finalidade e inclui operações sem atribuição. |
| Valor dos itens / receita líquida | Com o recorte de produto ou categoria, soma-se o valor histórico dos itens, sem frete e antes de desconto do pedido: 2 itens de R$ 100 = R$ 200, ainda que o cliente tenha usado cupom de R$ 20. Não é receita líquida ou margem. |
| Abandono de carrinho / checkout | Estimativa entre sessões com adição/início já fora da janela de espera: sem pedido posterior observado ÷ base madura. 8 sem pedido entre 20 = 40%. Não rastreia cada carrinho; pedido criado e pendente não é abandono automaticamente. |
| Coorte / retenção D1, D7 e D30 | Coorte é o grupo da semana da primeira visita observada. Retenção é retorno no dia exato após essa visita. Em uma base madura de 50 visitantes, 5 voltaram no sétimo dia: D7 = 10%. Não é retorno acumulado até o dia 7. |
| Recompra | Clientes cadastrados com dois ou mais pedidos atribuídos ÷ cadastrados com algum pedido atribuído no período. 3 de 15 = 20%. Não mede retorno para navegar, não inclui convidados. |

## Zero, desconhecido e atualização

**0** significa que não se observou nenhuma ocorrência no recorte, não que ela seja impossível. **Desconhecido** indica que um atributo (por exemplo, cidade) não foi identificado. **`—`** indica base ou informação indisponível, como D30 numa coorte recente. Fatos são atualizados normalmente a cada 15 minutos; Tempo real consulta os cinco minutos recentes e atualiza a tela a cada 30 segundos quando visível. Diferenças entre eles são esperadas. Revise consentimento, filtros e [Diagnóstico](?topico=analytics-diagnostico) antes de concluir que a loja não teve visitas.
ARTICLE_ANALYTICS_END,
            'influenciadores' => <<<'ARTICLE_INFLUENCIADORES_END'
## Para que serve o módulo Influenciadores?

Ele permite que a loja tenha parceiros que divulgam **cupons de desconto**. Quando um cliente usa o cupom de um influenciador, o e-commerce registra o pedido e calcula a comissão conforme as regras configuradas.

Você não precisa abrir uma conta Nuvemshop nem conectar outro aplicativo: **o painel de influenciadores funciona dentro desta instalação do e-commerce**, no endereço `/influencers`. Ele é separado do `/admin` e de **Minha conta** dos compradores.

## 1. Cadastre o influenciador

1. Entre em **Vendas → Influenciadores** no painel administrativo.
2. Clique em **Novo influenciador**.
3. Digite o nome e o e-mail que o parceiro utilizará para acessar seu painel.
4. Crie uma senha inicial com **pelo menos dez caracteres**. Compartilhe-a por um canal seguro.
5. No campo **Comissão (%)**, informe a porcentagem desejada: `5` equivale a **5%**, `7,5` a **7,5%** e `10` a **10%**. O limite é 100%.
6. Opcionalmente, informe Instagram, TikTok e chave Pix. Não é necessário fornecer dados bancários para acompanhar vendas.
7. Deixe **Influenciador ativo** ligado e salve.

**Atenção:** o cadastro **não cria automaticamente um cupom**. O influenciador precisa ter um ou mais cupons vinculados.

## 2. Aproveite a tela de cupons já existente

1. Acesse **Vendas → Cupons de desconto**.
2. Clique em **Novo cupom** ou edite um cupom sem utilizações anteriores.
3. Informe o código que o público vai digitar, por exemplo, `MARIA10`.
4. No campo **Influenciador (opcional)**, escolha o parceiro. Para criar um cupom comum da loja, deixe o campo vazio.
5. Configure o desconto oferecido ao comprador: percentual ou valor fixo. **O desconto do cliente é diferente da comissão do influenciador.**
6. Escolha onde o cupom vale: todos os produtos, categorias selecionadas ou produtos específicos.
7. Revise subtotal mínimo, desconto máximo, data de início, data final, limite total e permissão de acumular com produtos em promoção.
8. Marque **Cupom ativo** e salve.

O cadastro de cupons mantém a regra original de **uma utilização/reserva por CPF/CNPJ e por código**. Não é possível transferir um cupom para outro influenciador depois que algum pedido usou ou reservou esse código, para não transferir comissões retroativamente.

## 3. Entenda o cálculo da comissão

A comissão considera apenas o valor dos produtos **após o desconto do cupom**, **sem incluir frete**.

**Exemplo:** cliente compra R$ 300,00 em produtos; usa um cupom com R$ 30,00 de desconto; paga R$ 25,00 de frete. O influenciador tem comissão de 5%.

- Base da comissão: R$ 300,00 − R$ 30,00 = **R$ 270,00**.
- Comissão prevista: 5% × R$ 270,00 = **R$ 13,50**.
- Frete de R$ 25,00: **não participa** do cálculo.

O percentual é registrado no pedido. Se você mudar a taxa do influenciador amanhã, **as comissões dos pedidos anteriores não mudam**.

## 4. Acompanhe os estados dos pedidos e das comissões

| Situação | Significado para o parceiro |
| --- | --- |
| **Pedido pendente** | O cliente finalizou o carrinho, mas o pagamento ainda não foi confirmado. O valor **não está disponível para repasse**. |
| **Prevista** | O pagamento foi confirmado e a comissão foi calculada, mas a loja ainda não a aprovou. |
| **Aprovada** | A equipe autorizada analisou a comissão; o pagamento ao parceiro ainda precisa ser realizado. |
| **Paga** | Um Administrador registrou no painel que **já fez o repasse**. O sistema não transfere Pix automaticamente. |
| **Cancelada** | O pedido não concluiu a compra ou a reserva foi liberada antes do pagamento. |
| **Em revisão** | Houve cancelamento após pagamento ou outro problema financeiro; é necessário conferir se existe reembolso. |
| **Revertida** | A comissão foi anulada manualmente por Administrador, com justificativa. |

**Nunca aprove nem pague comissões de pedidos pendentes.** Se houver cancelamento depois do pagamento, confira o Asaas e a situação do reembolso antes de decidir sobre a comissão. Cancelar um pedido, por si só, não é comprovante de reembolso financeiro.

## 5. Como aprovar e registrar um repasse

1. Vá em **Vendas → Comissões de influenciadores**.
2. Localize o parceiro, o número do pedido, a base de cálculo e a situação.
3. Depois de conferir o pagamento do cliente, utilize **Aprovar** na comissão prevista.
4. Faça a transferência Pix por sua instituição financeira. Esta operação ocorre **fora do e-commerce**.
5. **Somente depois que a transferência for concluída**, clique em **Registrar repasse**.
6. Se precisar anular uma comissão ainda não paga, utilize **Reverter** e informe a justificativa. Se a comissão já foi paga e depois houve reembolso, trate o valor com o parceiro fora do sistema: **não há recuperação Pix automática**.

Ações de aprovar, registrar pagamento e reverter são restritas aos Administradores. Ao registrar o repasse, informe uma **referência do Pix ou comprovante**. Outros operadores autorizados podem consultar os valores, mas só o Administrador cadastra influenciadores e altera a taxa, a senha e os dados financeiros.

## 6. Como o influenciador acessa o próprio painel

1. Envie o endereço da sua loja seguido de `/influencers/login`.
2. O parceiro entra com o e-mail e a senha cadastrados.
3. Na **Visão geral**, verá seus cupons, volume de pedidos, vendas confirmadas, comissões previstas, aprovadas e pagas.
4. Em **Pedidos**, acompanhará as vendas atribuídas, sem visualizar nome, CPF, e-mail, telefone ou endereço dos compradores.
5. Em **Comissões**, verá o valor calculado por pedido e o status.
6. Em **Pagamentos**, verá apenas os repasses marcados como pagos pelo administrador, com data e valor.
7. Em **Meu perfil**, poderá atualizar redes sociais, chave Pix e senha.

O influenciador não acessa o Filament administrativo, outras contas de influenciadores nem dados pessoais dos clientes.

## 7. Como suspender um influenciador ou um cupom

Para suspender o acesso ao portal, abra **Vendas → Influenciadores**, edite a pessoa e desative **Influenciador ativo**. O cadastro e o histórico permanecem intactos.

**A desativação do perfil não cancela cupons automaticamente.** Se quiser impedir novos descontos, abra **Vendas → Cupons de desconto** e desative também os códigos correspondentes. Vendas e comissões anteriores continuam no histórico.

## 8. Perguntas frequentes

**O cupom dá desconto e também paga comissão?** Sim. O desconto reduz o valor pago pelo comprador; a comissão remunera o parceiro conforme a taxa cadastrada.

**Posso ter mais de um cupom por influenciador?** Sim. Todos os cupons vinculados aparecem na conta do parceiro.

**Posso usar um cupom sem influenciador?** Sim, normalmente. Deixe **Influenciador** em branco no cadastro.

**Posso associar um cupom usado anteriormente a um influenciador?** Não. Depois do primeiro pedido atribuído, a associação fica protegida para não alterar a titularidade histórica.

**O influenciador vê o CPF do comprador?** Não. O painel mostra apenas dados de pedidos e comissões pertinentes ao parceiro.

**Existe transferência automática Pix, gamificação, ranking ou fechamento mensal?** **Não nesta primeira versão integrada.** O registro de repasses é manual. A gamificação e os fechamentos do projeto antigo são funcionalidades que poderão ser migradas depois, sem reintroduzir uma segunda base de pedidos.

**Preciso manter o projeto antigo da Nuvemshop funcionando?** Não para usar este novo portal. A integração nativa obtém os pedidos diretamente do e-commerce atual. O projeto antigo foi utilizado como referência de funcionamento e visual, mas seus dados históricos da Nuvemshop não são importados automaticamente.

## Checklist de implantação

- [ ] Cadastrei o influenciador e configurei a taxa de comissão.
- [ ] Criei um cupom ativo e o vinculei ao parceiro.
- [ ] Testei o acesso em `/influencers/login` com uma conta de teste.
- [ ] Confirmei que um pedido pendente aparece sem gerar valor disponível para repasse.
- [ ] Homologuei o pagamento no Asaas Sandbox e a comissão prevista.
- [ ] Testei a aprovação e o registro manual de repasse.
- [ ] Confirmei que o parceiro não consegue consultar pedidos ou comissões de outro influenciador.
ARTICLE_INFLUENCIADORES_END,
            'acessos-seguranca' => <<<'ARTICLE_ACESSOS_SEGURANCA_END'
## Quem pode usar o administrativo?

O endereço `/admin` é exclusivo para a equipe da loja. Cada pessoa deve ter seu próprio e-mail e sua própria senha. **Nunca compartilhe contas ou credenciais de serviços externos.**

O painel agora possui **grupos de acesso**. O Administrador decide quais módulos cada pessoa pode abrir e utilizar. As permissões são verificadas também quando alguém tenta acessar uma URL diretamente: esconder o menu não é a única proteção.

## Conheça os dois grupos que vêm prontos

| Grupo | O que pode fazer | O que não pode fazer |
| --- | --- | --- |
| **Administrador** | Acessar e operar todos os módulos, cadastrar usuários e criar grupos | Não há restrições de módulos |
| **Operacional** | Cadastrar categorias, produtos, banners e artigos; gerenciar cupons, clientes, pedidos, etiquetas e financeiro | Não pode abrir Configurações da Loja, Meios de Pagamento, Meios de Entrega, Inteligência Artificial nem Usuários e Grupos |

**Atenção:** o grupo Operacional pode **gerar, cancelar, verificar e imprimir etiquetas dentro de Pedidos**, conforme as regras do envio. Ele **não** pode configurar o Melhor Envio ou mudar credenciais. Também pode usar a IA já configurada nos formulários de produto e blog, mas não mudar a chave Groq.

Os dois grupos padrão são protegidos: não é possível editá-los ou excluí-los pela interface. Assim, as regras acima não mudam por acidente.

## Como cadastrar um novo usuário da equipe

Apenas Administradores ou grupos personalizados autorizados a gerir acessos podem fazer isso.

1. Entre no administrativo com sua própria conta.
2. No menu, abra **Acessos → Usuários administrativos**.
3. Clique em **Novo usuário**.
4. Preencha **Nome**, **E-mail** e **Senha** (use uma senha exclusiva e com pelo menos 10 caracteres).
5. Em **Grupo de acesso**, selecione **Operacional** para um colaborador da operação ou outro grupo adequado.
6. Clique para salvar. Informe ao colaborador o endereço do painel; compartilhe a senha inicial somente por canal seguro.
7. Peça à pessoa que entre e teste as telas necessárias ao trabalho.

**Não escolha Administrador apenas para resolver um problema de acesso.** Esse grupo permite alterar credenciais financeiras e administrar todas as contas do painel.

## Como alterar grupo, nome, e-mail ou senha de um funcionário

1. Abra **Acessos → Usuários administrativos**.
2. Selecione o usuário desejado.
3. Altere o nome, e-mail ou grupo. Para manter a senha atual, **deixe o campo Senha vazio**.
4. Para trocar a senha, digite a nova senha e salve.
5. Peça ao funcionário para entrar novamente e confirmar que as telas corretas aparecem.

O sistema impede que você retire **seu próprio** grupo Administrador e também protege o **último Administrador** da instalação contra rebaixamento. A exclusão de usuários pelo painel está desabilitada nesta versão; quando alguém sair da equipe, atribua a pessoa a um grupo personalizado **sem permissões** para bloquear o acesso e preservar o histórico de operações.

## Como criar um grupo personalizado

Utilize grupos personalizados quando precisar de alguém com acesso limitado, por exemplo, somente catálogo e blog.

1. Vá até **Acessos → Grupos de acesso**.
2. Clique em **Novo grupo**.
3. Informe um nome descritivo, como `Marketing`.
4. Preencha um identificador simples sem espaços, como `marketing`.
5. Em **Permissões por módulo**, marque as áreas necessárias: por exemplo **Banners** e **Blog**.
6. Salve o grupo.
7. Abra o usuário e selecione esse novo grupo no campo **Grupo de acesso**.
8. Faça o teste com o usuário para verificar se ele vê apenas os módulos corretos.

As permissões de um grupo personalizado controlam o **acesso completo a cada módulo** (visualizar, cadastrar e editar, quando o módulo permitir). Não são permissões separadas por botão ou operação. O Dashboard e a Ajuda continuam acessíveis a qualquer conta com grupo válido.

## O que fazer quando alguém sai da equipe

1. Um administrador deve criar (uma única vez) um grupo `Sem acesso` **sem marcar nenhuma permissão** e transferir para esse grupo a conta do colaborador que saiu.
2. Revise também os acessos da pessoa no Asaas, Melhor Envio e Groq, se ela tiver contas externas.
3. Troque credenciais eventualmente compartilhadas e solicite que a pessoa encerre sessões abertas. A mudança de grupo restringe os módulos nas próximas requisições; não substitui a revogação de chaves externas.
4. Caso exista suspeita de uso indevido, preserve registros e procure suporte técnico.

## Cuidados com Asaas, Melhor Envio e Groq

| Credencial | Para que serve | Cuidados |
| --- | --- | --- |
| Senha do `/admin` | Entrar no painel | Individual e nunca compartilhada |
| Chave Asaas | Gerenciar cobranças e pagamentos | Somente pessoas autorizadas a configurações financeiras |
| Token Melhor Envio | Cotações e logística | Não divulgar em mensagens ou imagens |
| Chave Groq | Gerações por IA | Proteja contra consumo indevido |
| Segredo de webhook | Autenticar notificações das plataformas | Uso técnico, nunca exibido publicamente |

## Perguntas frequentes

**Um Operacional pode imprimir uma etiqueta?** Sim, dentro do pedido. Não precisa entrar em Configurações → Meios de Entrega.

**O Operacional pode usar o botão de IA no produto?** Sim, se a IA já estiver habilitada e configurada por um Administrador. Não pode mudar o modelo, chave ou limite da IA.

**Quero um funcionário apenas para cadastrar produtos.** Crie um grupo personalizado que tenha apenas **Catálogo — Produtos**. Se ele precisar criar categorias, libere também **Catálogo — Categorias**.

**Quero permitir acesso ao financeiro, mas não às contas de pagamento.** Libere **Financeiro — Fluxo de caixa** e não libere **Configurações — Meios de pagamento**.

**Não consigo abrir uma página.** Confirme com um Administrador se o seu grupo inclui aquele módulo. Se a mensagem for **403 — Acesso negado**, não tente alterar a URL manualmente.

**Criei o primeiro usuário pelo terminal e não consigo entrar.** O responsável técnico deve conceder o grupo Administrador usando o comando `php artisan saba:grant-admin usuario@exemplo.com`. Esse comando deve ser executado exclusivamente no servidor por quem possui acesso técnico.

## Permissões do módulo Influenciadores

O novo módulo **Vendas → Influenciadores** e a listagem **Comissões de influenciadores** seguem a permissão **Vendas — Influenciadores e comissões**. O grupo Operacional pode **consultar** as listas e os valores, mas **não pode cadastrar/editar contas de influenciadores, mudar suas taxas, senha ou chave Pix, nem aprovar ou registrar pagamentos**. Essas operações ficam com o Administrador. A regra é verificada pelo servidor, não apenas pela visibilidade de botões. O portal `/influencers` usa uma autenticação própria, sem acesso ao `/admin`.
ARTICLE_ACESSOS_SEGURANCA_END,
            'acoes-etiquetas' => <<<'ARTICLE_ACOES_ETIQUETAS_END'
## Entenda os botões relacionados a uma etiqueta

No detalhe de **[Pedidos](/admin/orders)** as ações aparecem conforme status, provedor e condição do envio. Nem todo botão estará disponível o tempo todo.

### Gerar etiqueta

Prepara e solicita uma etiqueta com base no **pedido pago e no frete contratado**. Requer os dados de transporte e documento aplicável. Se houver vários volumes, podem existir operações distintas por volume.

### Abrir / imprimir etiqueta

Abre a etiqueta gerada em outra aba. Use para imprimir e fixar no pacote correto. Caso a impressão falhe no Sandbox, não conclua que a compra ou geração falhou; verifique o status antes de repetir operações.

### Baixar arquivo

Na operação de produção, o painel pode oferecer **PDF, ZPL ou JPEG** conforme suporte do serviço e disponibilidade da etiqueta. ZPL costuma ser utilizado em impressoras térmicas compatíveis. O botão não aparece para todo provedor/ambiente.

### Atualizar rastreamento / Atualizar status da etiqueta

Consulta o provedor para buscar novas informações do transporte ou de uma geração ainda aguardando conclusão. **Não realiza nova compra de frete**. Se não houver mudança, aguarde nova informação do operador logístico ou use canal de suporte da transportadora.

### Verificar envio

Aparece quando uma operação de criação/compra ficou em **estado incerto** (por exemplo, falha de conexão após a solicitação). O sistema consulta o Melhor Envio para tentar descobrir se uma etiqueta já foi criada ou comprada e, quando seguro, prosseguir com a mesma operação.

**Como usar:** abra o pedido → localize o volume com alerta → clique **Verificar envio** → confirme → aguarde o resultado. Se continuar pendente, **não force uma segunda compra**: investigue com suporte técnico ou provedor.

### Cancelar etiqueta

Cancela **o envio logístico** quando o Melhor Envio permitir. O painel solicita motivo e confirmação. **Não cancela o pedido comercial nem estorna automaticamente o pagamento do cliente.** Também não restitui estoque do produto por si só. Consulte as regras/custos do provedor.

### Preparar novo envio

Após uma tentativa cancelada, essa ação prepara uma **nova tentativa** no mesmo slot de expedição. Use quando a venda ainda precisa ser enviada e o cancelamento anterior foi confirmado. Ao continuar, poderá haver nova compra de frete. Não use enquanto há operação incerta sem verificação.

### Contingência: Enviado / Entregue

Ação excepcional para casos em que o transporte **não consegue confirmar automaticamente** o status, mas você possui evidência operacional suficiente. Exige **justificativa** e gera trilha de auditoria. Não serve para “adiantar” status nem mascarar falta de postagem.

## Problemas comuns e comportamento correto

| Situação | O que fazer | O que não fazer |
| --- | --- | --- |
| Erro 422 ao montar etiqueta | Leia a mensagem, corrija endereço, documento, dimensões ou serviço | Inventar dados fiscais ou repetir sem corrigir |
| Operação ficou incerta | Use **Verificar envio** | Comprar outra etiqueta por tentativa |
| Etiqueta já paga, mas sem PDF | Use **Atualizar status** e **Abrir / imprimir**; confira limitações de formato | Concluir que nada foi cobrado |
| Cliente cancelou a compra | Verifique separadamente cancelamento comercial, reembolso e cancelamento de etiqueta | Supor que uma ação faz as três |
| Etiqueta cancelada e pedido ainda precisa sair | **Preparar novo envio** após cancelamento confirmado | Apagar envio antigo do banco |
| Correios/Jadlog sem unidade esperada | Sincronize agências/transportadoras, confira serviço e obrigatoriedade | Escolher agência incompatível ou enviar ID aleatório |

## Não confunda os três cancelamentos

1. **Cancelar pedido**: encerra a venda quando permitido.
2. **Cancelar etiqueta**: tenta cancelar operação logística específica.
3. **Reembolsar cobrança**: envolve meio de pagamento e confirmação financeira separada.

Antes de refazer uma operação, consulte o histórico do pedido e do envio.
ARTICLE_ACOES_ETIQUETAS_END,
            'banners' => <<<'ARTICLE_BANNERS_END'
## O que é um banner?

É uma imagem de destaque da **página inicial**, normalmente apresentada no carrossel principal. Pode anunciar campanhas, categorias ou produtos. Um banner não cria desconto automaticamente; se anunciar uma promoção, o produto correspondente também precisa ter preço correto.

## Tamanhos e formatos das imagens

O formulário **não obriga uma dimensão exata em pixels**: ele aceita JPG, PNG ou WebP, com **até 5 MB por arquivo**. Entretanto, para evitar cortes e distorções, use estas **recomendações de design** e confira o resultado em cada template:

| Uso | Referência recomendada | Observação |
| --- | --- | --- |
| Desktop | **1600 × 600 px** (proporção 8:3) | É a proporção indicada pelo componente de banner atual; ideal para uma arte horizontal. |
| Celular | **750 × 900 px** como ponto de partida | Não é um requisito técnico; teste no celular real. Se houver cortes, ajuste conforme o template. |
| Formato | WebP ou JPG para fotos; PNG para transparências | Comprima para manter carregamento rápido. |

O site utiliza `object-contain` no banner original, portanto diferenças de proporção podem gerar **espaços vazios**, em vez de cortar a arte. O template alternativo pode ter apresentação diferente. Evite escrever informações muito importantes junto às bordas, botões do carrossel ou áreas com pouco contraste.

## Como cadastrar

1. Vá a **[Configurações → Banners](/admin/banners)** e escolha **Novo banner**.
2. Dê um **Título** interno que permita localizar a campanha mais tarde.
3. Em **Link**, cole a URL completa de destino (`https://...`) se quiser um banner clicável. Teste esse endereço antes de salvar.
4. Preencha **Texto alternativo** descrevendo a imagem para acessibilidade. Exemplo: “Promoção de tintas para serigrafia”.
5. Em **Imagem desktop**, envie a arte horizontal (obrigatória).
6. Em **Imagem mobile**, envie a arte vertical quando quiser uma composição otimizada para celulares (opcional).
7. Marque **Ativo** para permitir a exibição.
8. Defina **Ordem** (menores números têm prioridade).
9. Opcionalmente, preencha **Início** e **Fim** para agendar a campanha. O intervalo inclui as datas/horários limites, e a data final não pode ser anterior à inicial.
10. Salve e confirme a aparência no computador e no celular.

## Campanha agendada: exemplo

- Título: “Semana de ofertas”.
- Imagem desktop: 1600×600 px.
- Imagem mobile: arte adaptada e legível para celular.
- Início: 01/11 às 08:00.
- Fim: 07/11 às 23:59.
- Ativo: sim.

Fora desse intervalo, o banner não será exibido publicamente mesmo que continue no banco.

## Problemas frequentes

- **Não aparece:** veja se está ativo, se a data de início já chegou, se não expirou e se a imagem foi salva.
- **Aparece em branco:** verifique o formato do arquivo, existência do link de armazenamento público e o resultado no navegador.
- **Texto pequeno no celular:** use uma arte mobile própria; não dependa da redução da arte de desktop.
- **Banner abre destino errado:** revise o campo Link e teste a URL.
- **Lentidão:** compacte a imagem; não é necessário usar 10 MB para uma arte de banner (o limite do formulário é 5 MB).

## Exemplo pronto de campanha na página inicial

Imagine um banner que anuncia um produto com desconto durante uma semana.

1. No produto, cadastre e salve o **preço promocional correto**. O banner sozinho não reduz preço.
2. Prepare uma imagem horizontal de **1600 × 600 px** para computador e, se possível, uma arte própria para celular. Essa é uma sugestão de criação, **não uma obrigação do formulário**.
3. Abra **Banners → Novo banner** e preencha o título interno, como “Semana da Serigrafia — novembro”.
4. Na URL do link, cole o endereço da página real do produto ou da categoria.
5. Envie a imagem, marque como ativo e escolha o período da campanha.
6. Salve. Se a data de início já tiver chegado, confira a home. Se for uma campanha futura, confira quando entrar em vigor.

### Antes de divulgar

- Abra o site no celular e no computador: a arte permanece legível?
- Clique no banner: ele leva ao produto ou página anunciada?
- Os preços e o período promocional estão de acordo com o anúncio?
- A imagem contém informações escondidas em bordas ou cortadas?

**Se precisar de uma peça nova:** não edite a arte antiga sem guardar uma cópia do arquivo. O ideal é manter os banners por campanha, ativando e desativando conforme necessário.
ARTICLE_BANNERS_END,
            'blog' => <<<'ARTICLE_BLOG_END'
## Antes de publicar: ativar o blog

Em **[Configurações da loja](/admin/store-settings)**, seção **Blog**, marque **Ativar blog no e-commerce**. Só então o visitante verá o menu e as páginas públicas. Se desejar, marque também **Exibir “Últimas do Blog” na página inicial**. Essa segunda opção não ativa o blog sozinha.

## Criar uma postagem

1. Entre em **[Conteúdo → Postagens do blog](/admin/blog-posts)** e clique em **Nova postagem**.
2. Escreva um **Título** claro; por exemplo, “Como escolher uma tinta para serigrafia”.
3. O **Slug** é o endereço da postagem. Deixe vazio ao criar para sugerir um slug a partir do título. Não altere depois de divulgar o link sem avaliar redirecionamentos.
4. Digite o **Conteúdo** no editor visual. Use subtítulos, parágrafos curtos, listas, citações e links; não cole código de scripts.
5. Preencha **Resumo/chamada** para usar na listagem e nos cards.
6. Envie a **Imagem de destaque**; acrescente texto alternativo que descreva a foto.
7. Escolha a **Categoria editorial** existente. Você pode criar uma nova diretamente pelo seletor; ela fica disponível em outros artigos.
8. Nas **Etiquetas**, selecione as já usadas ou crie novas, como “tintas”, “tutoriais” e “novidades”.
9. Preencha opcionalmente **Título SEO** e **Descrição SEO**.
10. Escolha **Rascunho** para guardar sem exibir ou **Publicado** para disponibilizar de acordo com a data.
11. Se quiser publicar depois, configure a data/hora no campo **Publicar em**. Confira o fuso e o horário.
12. Salve e abra o artigo na loja pública.

## Rascunho, publicação e agendamento

- **Rascunho:** visível apenas para quem administra o blog.
- **Publicado com data atual ou anterior:** poderá ficar visível quando o blog estiver habilitado.
- **Publicado com data futura:** aguarda a data/hora prevista para aparecer.
- Desativar o blog oculta a área pública, mas preserva os artigos no admin.

## Categoria e etiqueta: qual a diferença?

- **Categoria editorial** agrupa o conteúdo em um assunto principal, como “Novidades” ou “Dicas de uso”.
- **Etiquetas** descrevem temas adicionais e permitem reutilização, como “plastisol”, “equipamentos” ou “iniciantes”.
- Não precisa redigitar tudo: o cadastro mantém um catálogo de termos reutilizáveis, inclusive quando uma postagem que os utilizava é excluída.

## Criar ou melhorar uma postagem com IA

1. Abra a tela Criar/Editar e acione **Assistente de IA**.
2. Escolha **Escrever nova postagem** para produzir conteúdo a partir de um assunto, ou **Melhorar texto existente** para trabalhar no rascunho.
3. Informe objetivo, público e informações verdadeiras do assunto. Ajuste **tom** e **extensão**.
4. Revise a prévia de título, resumo, texto e SEO antes de aplicar.
5. Aplique somente os campos desejados e clique em **Salvar**. A IA não publica automaticamente, não altera categoria, capa nem estado do artigo.

> Confira números, normas, especificações e promessas de produto. A IA escreve textos, mas **não substitui a conferência humana** de dados técnicos ou comerciais.

## Dicas para bons artigos

- Um título útil, um problema concreto e resposta estruturada.
- Parágrafos claros; subtítulos para facilitar a leitura.
- Fotos com direitos de uso adequados e descrições acessíveis.
- Links internos para produtos ou categorias relevantes.
- Revisão ortográfica e SEO sem repetição artificial de palavras-chave.

## Exemplo de artigo pronto para publicar

Imagine que você queira divulgar dicas de manutenção de equipamentos:

1. Abra **Postagens do blog** e clique em criar.
2. Título: “Como conservar seus equipamentos de serigrafia”.
3. Escolha a categoria editorial, como **Dicas de manutenção**, ou crie uma categoria nova.
4. Adicione etiquetas relevantes, como **Serigrafia** e **Conservação**. Se elas já estiverem cadastradas, selecione-as.
5. Escreva uma introdução, três ou quatro dicas úteis e uma conclusão. Use subtítulos para facilitar a leitura.
6. Adicione uma imagem de destaque, resumo e, se desejar, título e descrição de SEO.
7. Salve como rascunho, abra a prévia administrativa e revise. Depois publique ou agende.
8. Veja a página pública. Se a opção **Últimas do Blog** estiver ativa nas Configurações da loja, a postagem poderá aparecer na home.

**Dica:** o assistente de IA pode criar um primeiro rascunho. Você ainda precisa revisar todas as informações, imagens, referências e direitos de uso.
ARTICLE_BLOG_END,
            'casos-praticos' => <<<'ARTICLE_CASOS_PRATICOS_END'
## Cenário 1: cadastrar o primeiro produto e vender

**Situação:** você recebeu um produto novo e quer colocá-lo à venda.

1. Acesse **[Categorias](/admin/categories)** e verifique se existe uma categoria adequada. Crie uma se necessário.
2. Em **[Produtos](/admin/products)**, informe nome, categoria, descrição, fotos, preço de custo, preço de venda e disponibilidade.
3. Informe **peso da embalagem e três dimensões reais** quando oferecer frete por transportadora. Confira estoque e variações, se aplicáveis.
4. Marque o produto como ativo e salve.
5. Abra a loja pública pelo botão **Ver loja** e confirme imagem, preço, disponibilidade, escolha de opções e carrinho.
6. Faça uma compra de teste com CEP válido e acompanhe o pedido no administrativo.
7. Não faça envio real com cobrança ou etiqueta de Sandbox. Separe os ambientes de teste e produção.

**Confira:** o produto aparece na categoria e na busca; o checkout mostra valor correto; o pedido apresenta o item e o frete contratados.

## Cenário 2: criar uma promoção com código

**Situação:** você quer dar 10% de desconto para um grupo de produtos.

1. Acesse **[Cupons](/admin/coupons)** e clique em Novo cupom.
2. Crie um código como `OUTONO10`, escolha **Percentual 10** e abrangência **Produtos selecionados** ou **Categorias selecionadas**.
3. Decida se os produtos já promocionais podem receber esse desconto.
4. Defina datas, limite de usos e subtotal mínimo, se necessários; ative e salve.
5. Confira em um carrinho elegível e em outro que não deve receber desconto.
6. Lembre-se: o cupom pode ficar **reservado** durante uma cobrança pendente, e a utilização só é efetivada no fluxo de aprovação.

**Não faça:** excluir reservas no banco, inventar cupom válido em material publicitário ou concluir que o cliente “já usou” apenas porque fechou a aba.

## Cenário 3: pedido pago com frete do Melhor Envio

1. No pedido, confirme **Pedido pago**; não se baseie apenas no retorno de checkout do cliente.
2. Selecione **Iniciar preparação** e separe os produtos.
3. Confira embalagem, documento fiscal aplicável e dados do destinatário/remetente.
4. Use **Gerar etiqueta**; escolha NF-e ou declaração de conteúdo somente quando cabível, e revise todos os envios.
5. Se houver operação pendente ou resultado incerto, use **Verificar envio** antes de repetir qualquer compra.
6. Abra e imprima as etiquetas, fixe-as nos volumes certos e efetue a postagem.
7. Acompanhe o rastreio até entrega. **Pronto para envio** e **Enviado** são etapas diferentes.

## Cenário 4: o cliente pede retirada na loja

1. Configure **Retirada na loja** em **[Meios de Entrega](/admin/shipping-methods)**, incluindo endereço e instruções.
2. Confirme no pedido a modalidade contratada e o pagamento aprovado.
3. Clique **Iniciar preparação**, depois **Pronto para retirada** quando estiver disponível fisicamente.
4. Oriente o comprador sobre local e identificação necessária.
5. Marque **Entregue** somente após realizar a entrega do produto.

**Não faça:** gerar etiqueta de transportadora para retirada, nem marcar entregue antes da retirada ocorrer.

## Cenário 5: o frete exige cotação manual

**Exemplo:** um cliente pede uma máquina de R$ 2.000,00 que precisa ser entregue por transportadora externa.

1. O cliente seleciona **Solicitar cotação de entrega**. O pedido é criado com valor total **A definir**, sem cobrança.
2. No detalhe do pedido, clique **Informar cotação de entrega** e cadastre a transportadora, o serviço, o frete de R$ 280,00, o prazo e a validade.
3. Confira o novo total: **R$ 2.280,00**. O número do pedido **não muda**.
4. Envie a cotação pelo e-mail cadastrado (SMTP configurado) ou abra **Compartilhar pelo WhatsApp** e confirme o envio manual da mensagem.
5. O cliente abre o link, revisa as condições e clica **Aceitar frete e ir para pagamento**. Ele é direcionado ao checkout do Asaas.
6. Enquanto o pagamento está pendente, **não prepare a mercadoria** e não crie outra cobrança. Se o cliente fechou a aba, pode continuar o checkout pelo acompanhamento do pedido.
7. Após o **webhook confirmar** o pagamento, o pedido passa para **Pedido pago**. Clique **Iniciar preparação**.
8. Como o frete foi contratado diretamente com outra transportadora, use o fluxo de **envio manual**, sem gerar etiqueta do Melhor Envio.

**Se a proposta vencer:** publique outra cotação no mesmo pedido. **Se já houver cobrança pendente:** verifique o Asaas e espere a conclusão antes de alterar o frete.

## Cenário 6: um artigo foi escrito com IA e não aparece na home

1. Abra **[Blog](/admin/blog-posts)** e confira se a postagem foi salva, se está publicada e se a data de publicação já chegou.
2. Em **[Configurações da loja](/admin/store-settings)**, confirme **Ativar blog**.
3. Ative **Exibir “Últimas do Blog”** para mostrar artigos na home. Ela só aparece se existir conteúdo publicado elegível.
4. A IA apenas sugere e preenche campos selecionados; ela **não publica automaticamente**.

## Cenário 7: pagamento confirmado no Asaas, mas pedido pendente

1. Confira se o pedido e a cobrança realmente correspondem ao mesmo comprador, valor e ambiente.
2. Consulte o status de pagamento no Asaas e em **[Meios de Pagamento](/admin/payment-methods)**.
3. Verifique se existem mensagens de falha ou eventos pendentes na integração.
4. Não marque pedido pago manualmente sem identificar a causa. Acione suporte técnico para verificar webhook e processamento de eventos.

## Onde buscar mais detalhes

Use o botão **Ajuda desta tela** no topo do administrativo. Para informações adicionais, consulte **Pedidos**, **Cupons**, **Etiquetas**, **Frete sob consulta**, **Pagamentos** e **Problemas frequentes** no menu desta central.
ARTICLE_CASOS_PRATICOS_END,
            'categorias' => <<<'ARTICLE_CATEGORIAS_END'
## Por que cadastrar categorias primeiro?

Toda mercadoria precisa pertencer a uma categoria. Elas ajudam os compradores a navegar pelo catálogo e podem aparecer no menu e na página inicial.

## Criar uma categoria

1. Acesse **[Catálogo → Categorias](/admin/categories)**.
2. Clique em **Nova categoria**.
3. Preencha **Nome** com um termo claro, como “Máquinas de serigrafia” ou “Acessórios”.
4. O **Slug** é a parte da URL. Ao criar, deixe em branco para gerar automaticamente. Evite mudar slugs já publicados, pois links compartilhados podem deixar de funcionar.
5. **Descrição** é opcional: explique que tipo de produto o visitante encontrará ali.
6. Envie uma **imagem de destaque** se quiser que o cartão da categoria tenha foto. Aceitos JPG, PNG e WebP de até 5 MB.
7. Defina **Ordem**: os menores números aparecem primeiro onde o site respeita ordenação.
8. Marque **Ativo** para que a categoria apareça publicamente.
9. Clique em **Criar** ou **Salvar**.

## Alterar, desativar e excluir

- Para corrigir nome, descrição ou imagem, abra a categoria na listagem e edite.
- Se não quiser exibir uma categoria temporariamente, desative-a em vez de excluir.
- Uma categoria com produtos vinculados não deve ser excluída; primeiro decida o destino de cada produto e faça a transferência para outra categoria.
- Ao remover uma imagem da associação, o arquivo físico pode continuar armazenado por segurança; essa operação não necessariamente libera espaço em disco.

## Boas práticas

- Use nomes curtos e compreensíveis: “Tintas base água” em vez de “Todos os tipos de tintas para qualquer aplicação”.
- Evite duplicidades (“Acessórios”, “Acessorio” e “Acessórios em geral”).
- Não crie categorias vazias apenas para preencher o menu.
- Após salvar, abra a listagem pública e confira o filtro/menu.

**Problema comum:** produto não aparece na categoria esperada → abra **Produtos**, confirme categoria, status ativo e disponibilidade.

## Exemplo completo: criar a categoria “Tintas”

Imagine que você vende tintas para serigrafia e precisa organizar os produtos. Faça assim:

1. Abra o menu **Catálogo** e entre em **Categorias**.
2. Clique para adicionar uma categoria.
3. Digite **Tintas** no nome. Na descrição, escreva: “Tintas para diferentes técnicas de impressão serigráfica”.
4. Coloque uma foto que represente a categoria, se tiver. A imagem é opcional.
5. Mantenha **Ativo** marcado. Use **Ordem 1** se quiser que apareça perto do início do menu.
6. Salve. Em seguida, abra **Produtos**, edite uma tinta e selecione **Tintas** no campo Categoria. Salve o produto.
7. Entre na loja pública e veja se o produto aparece no grupo correto.

### Perguntas frequentes

**Posso criar a categoria antes de ter produtos?** Sim. Ela só terá itens quando você vincular os produtos.

**Posso mudar o nome depois?** Sim. Se o endereço (slug) já estiver sendo divulgado, evite alterá-lo.

**A imagem é obrigatória?** Não. A loja pode usar outra apresentação quando não houver imagem.

**O botão Salvar não funciona?** Confira se o nome está preenchido e se há mensagens de validação ao lado dos campos.
ARTICLE_CATEGORIAS_END,
            'checklists' => <<<'ARTICLE_CHECKLISTS_END'
## Checklist: antes de abrir a loja ao público

- [ ] Nome comercial, razão social, CNPJ e contato conferidos.
- [ ] Logo e cores revisados nos dois tamanhos de tela.
- [ ] WhatsApp abre o número correto.
- [ ] CEP de origem do frete e endereço do remetente corretos.
- [ ] Categorias ativas e produtos vinculados corretamente.
- [ ] Produtos com foto, preço, disponibilidade, peso e dimensões completos.
- [ ] Estoque e variações conferidos.
- [ ] Banners legíveis no desktop e celular; links testados.
- [ ] Meio de entrega configurado, testado e habilitado.
- [ ] Asaas em ambiente **correto**, com webhook testado e Pix/cartão conforme desejado.
- [ ] Compra de teste completa e status conferidos até a etapa esperada.
- [ ] Políticas comerciais/contato conferidos com os responsáveis pela operação.

## Checklist: cotação de entrega negociada

- [ ] Conferir se o pedido está **Pedido recebido / Aguardando cotação**.
- [ ] Conferir transportadora, endereço, preço e prazo com o prestador do transporte.
- [ ] Abrir **Informar cotação de entrega** e preencher todos os campos obrigatórios.
- [ ] Conferir o **total atualizado** do pedido e a validade da proposta.
- [ ] Compartilhar o link assinado: **WhatsApp manual**, **Copiar link** ou **Enviar cotação por e-mail** (com SMTP de verdade).
- [ ] Esperar o **aceite pelo cliente**; não cobrar antes.
- [ ] Esperar a **aprovação Asaas**; não expedir com pagamento apenas pendente.
- [ ] Se o checkout ficou inconclusivo, verificar o Asaas e **não repetir cobrança**.
- [ ] Com o pagamento aprovado, seguir preparação e envio manual.

## Checklist: cadastrar um novo produto

- [ ] Categoria correta.
- [ ] Nome, descrição e dados técnicos verdadeiros.
- [ ] Preço de venda maior que zero; promoção inferior ao preço normal, se houver.
- [ ] Estoque/variações corretos.
- [ ] Fotos nítidas e vídeo opcional verificado.
- [ ] Peso em kg e altura/largura/comprimento em cm, da unidade embalada.
- [ ] Produto ativo e disponibilidade certa.
- [ ] Visualização pública e carrinho testados.

## Checklist: início do dia de trabalho

- [ ] Consultar painel e pedidos que exigem ação.
- [ ] Confirmar pagamentos e revisar cobranças pendentes no Asaas.
- [ ] Iniciar preparação de pedidos pagos.
- [ ] Conferir itens, embalagens e prazo de expedição.
- [ ] Publicar propostas de frete sob consulta e comunicar os clientes.
- [ ] Verificar etiquetas em falha ou operação incerta.
- [ ] Imprimir etiquetas geradas, postar encomendas e guardar comprovantes.
- [ ] Acompanhar rastreamento e resolver ocorrências de entrega.

## Checklist: antes de gerar cada etiqueta

- [ ] Pedido pago, em preparação e frete contratado verificado.
- [ ] Endereço/CEP e dados do remetente conferidos.
- [ ] Embalagem real e número de volumes conferidos.
- [ ] Documento fiscal válido ou declaração permitida à operação.
- [ ] Agência exigida pelo serviço selecionada corretamente.
- [ ] Nenhuma operação de compra em estado incerto aguardando verificação.
- [ ] Após geração, imprimir e conferir todas as etiquetas antes de postar.

## Checklist: criar uma campanha promocional

- [ ] Preço promocional/cupom válido e financeiramente sustentável.
- [ ] Itens contemplados definidos (loja inteira, categorias ou produtos).
- [ ] Se for cupom: mínimo, máximo, prazo e limite de uso conferidos.
- [ ] Se desejar alcançar produtos em promoção, configurar essa permissão explicitamente.
- [ ] Banner com arte adaptada, link correto e agendamento.
- [ ] Teste no checkout com CPF/CNPJ de teste que satisfaça os requisitos.

## Checklist: encerramento semanal

- [ ] Verificar pedidos pagos não enviados.
- [ ] Revisar casos de etiqueta cancelada ou compra incerta.
- [ ] Revisar cobrança em análise e reembolsos pendentes no provedor.
- [ ] Atualizar preços/estoque de produtos desatualizados.
- [ ] Revisar cupons vencidos e campanhas encerradas.
- [ ] Conferir indicadores de pedidos e entregas; **não tratar faturamento como saldo bancário**.

## Regra de segurança

Nunca compartilhe **API Key do Asaas, Groq ou Client Secret do Melhor Envio**, senhas, tokens, dados completos de cartão ou documentos pessoais em grupos. Em situações de cobrança ou etiqueta incerta, consulte o provedor e a equipe técnica antes de repetir uma ação irreversível.

## Checklist opcional — campanha com influenciadores

- [ ] Cadastrei o parceiro em **Vendas → Influenciadores**, defini o percentual e criei acesso ao portal.
- [ ] Criei um cupom em **Vendas → Cupons de desconto**, vinculei o influenciador e revisei limites e validade.
- [ ] Testei o acesso privado em `/influencers/login` e a visualização apenas dos próprios pedidos.
- [ ] Homologuei uma compra e confirmei que a comissão só passou a **prevista** depois do pagamento aprovado.
- [ ] Conferi e aprovei a comissão, realizei o Pix fora do sistema e registrei o repasse com referência.
- [ ] Testei cancelamentos e estornos para não aprovar repasses indevidos.
ARTICLE_CHECKLISTS_END,
            'clientes' => <<<'ARTICLE_CLIENTES_END'
## Consulta de clientes

Acesse **[Vendas → Clientes](/admin/customers)**. A listagem permite localizar cadastros e abrir o detalhe de uma pessoa para conferir informações e compras associadas.

## Como o cliente cria uma conta

1. Na loja pública, o comprador pode criar cadastro com nome, e-mail, telefone, CPF/CNPJ e senha.
2. A área do cliente é separada do acesso dos funcionários ao administrativo.
3. O comprador pode manter vários endereços, definindo um endereço principal.
4. O CPF/CNPJ permanece protegido contra alteração comum na área da conta.
5. O cliente pode consultar **Meus pedidos**, acompanhar o status e verificar o rastreamento quando disponível.

## Compra sem cadastro

A loja permite **checkout de visitante**. Ele informa nome, e-mail, telefone, documento e endereço para realizar o pedido. Isso **não cria automaticamente uma conta**. A vinculação de um pedido de visitante a uma conta criada depois segue validações da sessão de origem, e-mail e documento. Não vincule manualmente pedidos apenas porque dois clientes informaram o mesmo e-mail.

## Acompanhar uma compra com frete sob consulta

Na área **Minha conta → Pedidos**, o cliente autenticado vê o pedido aguardando cotação. Quando a loja publica o frete, aparece um link para revisar a proposta e aceitar o valor. Depois de aceitar, encontra a informação do pagamento pendente e, quando seguro, o botão para continuar no Asaas. Ele não precisa refazer o carrinho nem criar outra compra. Se a proposta vencer, deve pedir uma nova cotação à loja.

Pedidos feitos como visitante podem ser acompanhados usando o **link privado assinado** recebido da loja. O link é restrito ao pedido e tem data de validade. Nunca compartilhe esse link com terceiros.

## Endereços

- O primeiro endereço salvo vira o principal.
- Ao definir outro como principal, o anterior deixa de ser o padrão.
- Excluir o endereço principal promove outro endereço existente.
- Pedidos antigos preservam o endereço usado naquela compra: modificar o cadastro do cliente não altera um pedido já efetuado.

## Data de nascimento

A data de nascimento é opcional no cadastro. Quando preenchida, pode alimentar a área de **Aniversariantes do mês** no dashboard, útil para ações comerciais. Use dados com respeito à privacidade e não exporte documentos ou dados pessoais sem necessidade operacional.

## O que fazer quando um cliente não encontra um pedido?

1. Consulte a lista de pedidos no administrativo pelo número, e-mail ou dado que a tela disponibilizar.
2. Confira se a compra foi feita como visitante ou cliente autenticado.
3. Evite associar manualmente pedidos sem comprovar titularidade.
4. Não compartilhe links privados de pedidos nem capturas com CPF/endereço de outra pessoa.

## Senhas

O painel não deve mostrar senhas dos clientes. O cliente altera a própria senha nos recursos da área de conta, mediante autenticação e validação da senha atual.
ARTICLE_CLIENTES_END,
            'configurar-loja' => <<<'ARTICLE_CONFIGURAR_LOJA_END'
## Onde configurar

Abra **[Configurações → Configurações da loja](/admin/store-settings)**. Os campos são divididos em blocos. Ao alterar algo, **clique em Salvar**: apenas abrir a página não grava nada.

## Identidade da empresa

1. **Nome da loja:** como sua marca será apresentada ao cliente.
2. **Razão social, CNPJ, inscrição estadual e CNAE:** preencha com dados oficiais. Esses dados podem ser necessários para identificar o remetente em operações de transporte e documentos fiscais.
3. Não use números fictícios em produção. Se sua empresa não possui inscrição estadual ou outro dado, verifique com o contador qual configuração se aplica.

## Logotipo e cores da loja

1. No bloco **Identidade visual**, selecione um logotipo em JPG, PNG ou WebP, de até **5 MB**. Prefira PNG/WebP com fundo transparente e proporção horizontal para o cabeçalho.
2. Escolha a **cor primária** para destaques, links e elementos importantes.
3. Escolha a **cor secundária** para faixas e elementos complementares.
4. Escolha a **cor dos botões**, que será aplicada às principais ações de compra.
5. **Clique em Salvar**. A logo cadastrada passa a aparecer tanto na **loja pública** (cabeçalho e rodapé) quanto no **painel /admin**, inclusive na tela de login. O nome exibido no painel também acompanha o campo **Nome da loja**.
6. Abra a loja pública e o painel em outras abas para conferir o resultado. Atualize as páginas após salvar.
7. Para voltar à cor padrão, deixe o campo de cor vazio. Se remover o logotipo, o sistema mostra **o nome da loja como texto**, em vez de uma logo de outra empresa.
8. Para trocar a imagem, envie a nova logo e salve novamente. A loja e o painel devem passar a exibir a mesma imagem.

> **Dica:** o logotipo deve estar em armazenamento público. Se a imagem não abrir, confira se o administrador técnico executou `php artisan storage:link`, se o arquivo foi salvo e se o diretório de arquivos está acessível. A imagem antiga ainda pode aparecer temporariamente por cache do navegador; atualize a página forçando o recarregamento.

A cor do texto dos botões é selecionada para manter contraste. Em algumas seções, a aparência também depende do template em uso.

> **Importante:** a escolha de tema fica em **[Configurações → Temas da loja](/admin/store-templates)** para quem tem permissão de administrar as configurações. O grupo Operacional não pode trocar o tema. A troca do tema não apaga nome, logotipo ou cores cadastrados.

## Contato, endereço e canais

- Informe telefone, e-mail e WhatsApp com DDI e DDD, por exemplo `55` + DDD + número. Esse número é usado pelos links de contato/cotação da loja.
- Preencha o endereço físico corretamente, inclusive UF, CEP e número.
- Preencha **CEP de origem** do frete: a integração logística usa esse local para calcular entregas.
- Use os links completos de Instagram, Facebook e YouTube, começando por `https://`.
- Contatos vazios não precisam aparecer no site: se um canal não existe, pode ser deixado em branco.

## Escolher o que aparece no site

No bloco **Exibição no site**, você decide quais dados preenchidos serão mostrados aos visitantes: telefone, WhatsApp, e-mail, endereço, CNPJ e redes sociais. As opções começam ligadas.

1. Desligue a opção que não deve aparecer na loja pública, por exemplo **Exibir endereço** ou **Exibir telefone**.
2. Clique em **Salvar**.
3. Abra a loja pública e confira o contato, o rodapé e o cabeçalho.

> **Importante:** desligar uma opção oculta apenas a exibição no site. O dado continua salvo e continua sendo usado no frete (inclusive pelo Melhor Envio), em documentos fiscais e no painel administrativo. Para voltar a mostrar, ligue a opção e salve novamente.

## SEO

**Título SEO** é o nome exibido nos resultados de busca. **Descrição SEO** é o resumo apresentado pelos buscadores quando eles optam por utilizá-lo. Evite textos repetitivos; descreva claramente o que a loja vende.

## Blog na loja

Existem duas opções independentes:

1. **Ativar blog no e-commerce:** disponibiliza menu Blog e páginas públicas dos artigos.
2. **Exibir “Últimas do Blog” na página inicial:** apresenta artigos recentes na home, mas somente se o blog estiver ativo e houver postagens publicadas.

Desativar o blog não exclui os textos escritos no painel.

## Como conferir a alteração

1. Clique em **Salvar**.
2. Abra a loja pública e atualize a página.
3. Confira nome, logo e botões no desktop e no celular. Abra também o `/admin` e veja se a marca do painel mudou.
4. Se o WhatsApp abrir número errado, revise DDI/DDD; se o frete falhar, revise principalmente o CEP de origem, peso e dimensões do produto.

## Ao instalar a loja em outro domínio: logo com erro 404

Se a loja foi copiada de outra instalação, é necessário configurar **cada instalação separadamente**. A logo é um arquivo da loja atual; ela não deve depender da pasta nem do domínio da loja anterior.

1. Avise o responsável técnico para verificar o `APP_URL` da instalação atual e o link `public/storage`.
2. Após enviar a logo, clique em **Salvar**. Se aparecer 404, tente abrir a imagem em outra aba para confirmar o erro.
3. O técnico pode executar `php artisan loja:diagnosticar` na pasta da loja para verificar o destino dos uploads e a existência do arquivo. Esse comando não altera dados.
4. O diretório `public/storage` deve apontar para `storage/app/public` **da mesma instalação**. Caso a cópia tenha trazido um link antigo, o técnico deve substituir somente o link simbólico, sem apagar as imagens armazenadas.
5. Se o painel de outra loja mostrar erro 403, o técnico deve conferir o banco de dados, as sessões e o grupo administrativo da conta. Alterar a logo não concede nem remove permissões.

> **Segurança:** não compartilhe `.env`, senhas ou tokens para solicitar ajuda. Nunca utilize `php artisan migrate:fresh` para resolver erros de logo ou de acesso.
ARTICLE_CONFIGURAR_LOJA_END,
            'criar-asaas' => <<<'ARTICLE_CRIAR_ASAAS_END'
## 1. Criar sua conta Asaas

O **Asaas** é o provedor que recebe as cobranças do checkout desta loja. Para cadastrar-se, acesse o site oficial: **[asaas.com](https://www.asaas.com/)**. Utilize seus dados reais de empresa ou pessoa conforme o tipo de conta e conclua a verificação solicitada pelo provedor.

- Para desenvolvimento e testes, o Asaas possui um ambiente separado: **[sandbox.asaas.com](https://sandbox.asaas.com/)**.
- **Sandbox e Produção são contas independentes**, com dados, chaves e URLs distintas. Nunca use a chave de teste em produção.
- O próprio Asaas decide requisitos de validação, taxas, limites e habilitação de métodos de cobrança. Confirme esses dados diretamente no painel da sua conta.

## 2. Gerar uma API Key

1. Entre no painel web do Asaas **no ambiente correto**.
2. Abra a área **Integrações → Chaves de API** (os nomes da interface podem sofrer alterações).
3. Crie uma chave nova, com identificação que permita reconhecer seu e-commerce.
4. **Copie e guarde em local seguro imediatamente**: segundo a documentação oficial, a chave é exibida uma única vez.
5. Não coloque a chave no frontend, código-fonte público, planilhas compartilhadas, prints ou mensagens em grupos.

Referência oficial: [Como criar e gerir chaves de API no Asaas](https://docs.asaas.com/docs/chaves-de-api).

## 3. Configurar no SABA

1. Abra **[Configurações → Meios de Pagamento](/admin/payment-methods)**.
2. Escolha **Sandbox** ou **Produção**.
3. Cole a **API Key** no campo correspondente.
4. Defina um token longo e secreto para autenticação de webhooks (pelo menos **32 caracteres**); ele deve ser igual na configuração do Asaas e do SABA.
5. Defina Pix, cartão, validade do checkout e parcelamento conforme sua operação.
6. Clique **Salvar** e depois **Testar conexão salva**.

## 4. Configurar webhook

1. Na tela de Meios de Pagamento do SABA, copie a **URL do webhook Asaas exibida pelo painel**. Não invente uma URL.
2. No painel do Asaas, procure configuração de **Webhooks** e cadastre a URL.
3. Configure os eventos **CHECKOUT_CREATED, CHECKOUT_PAID, CHECKOUT_CANCELED, CHECKOUT_EXPIRED, PAYMENT_CONFIRMED, PAYMENT_RECEIVED, PAYMENT_OVERDUE e PAYMENT_REFUNDED** indicados pelo SABA (**PAYMENT_CREATED** é opcional).
4. Configure o **mesmo token de autenticação** definido no SABA (é diferente da API Key e precisa ter pelo menos 32 caracteres).
5. Salve, realize compra no Sandbox e confirme se o pedido muda de **Recebido** para **Pago** após notificação válida.
6. Se a conta Asaas também for usada por outra loja ou sistema, cadastre um webhook separado para esta loja. O SABA ignora eventos de checkouts que não pertencem a ele.

Referências: [documentação inicial do Asaas](https://docs.asaas.com/docs/visao-geral), [ambiente Sandbox](https://docs.asaas.com/docs/sandbox) e [API Keys](https://docs.asaas.com/docs/chaves-de-api).

## 5. Passar de testes para produção

- Crie/use conta **real** de produção, com aprovação e cadastros exigidos pelo Asaas.
- Gere **nova chave de produção** e configure novo webhook para o ambiente real.
- No SABA, troque o seletor para **Produção** e informe as credenciais **desse** ambiente.
- Teste uma cobrança real controlada, incluindo confirmação do webhook, antes de anunciar a loja como operacional.

## Erros comuns

- **401/sem conexão:** chave inválida ou ambiente incorreto.
- **Cobrança aprovada no Asaas, pedido pendente:** webhook não chegou, URL ou token divergente, fila parada ou evento ainda não processado. Use **Conferir no Asaas** em Meios de Pagamento ou execute `php artisan saba:payments:reconcile {número-do-pedido}`; nenhuma dessas conferências cria cobrança nova.
- **Cancelamento não liberou reserva:** aguarde confirmação terminal autenticada; investigue no painel Asaas e com suporte técnico.

**Importante:** este roteiro ensina a **criar e conectar sua conta**, não concede acesso ao dinheiro da empresa nem determina taxas cobradas pelo provedor.

## Roteiro de verificação para quem nunca configurou pagamentos

1. **Conta:** entre no site oficial Asaas, cadastre-se e conclua as verificações exigidas para receber pagamentos.
2. **Ambiente:** decida se você está testando (Sandbox) ou recebendo cobranças reais (Produção). Mantenha as chaves separadas.
3. **Chave:** crie uma chave de API no painel do ambiente escolhido e copie-a para **Meios de Pagamento** no SABA. Não cole em um campo de endereço ou em conversas públicas.
4. **Webhook:** copie a URL mostrada pelo SABA, cadastre no Asaas com o mesmo token secreto e ative os eventos necessários. Essa etapa é essencial para que a loja saiba que o pagamento foi confirmado.
5. **Teste:** faça uma compra com valor de teste. Abra o pedido em SABA e confirme que ele mudou de **Recebido** para **Pago** somente depois do evento válido.
6. **Conferência final:** a cobrança aparece no painel do Asaas e o pedido correspondente no SABA? Se não, revise ambiente, URL, token e eventos antes de ativar produção.

**Pergunta comum — “O cliente voltou para o site; o pedido já está pago?”** Não necessariamente. O retorno do navegador, sozinho, não comprova o pagamento. Verifique a confirmação registrada pelo provedor.

**Pergunta comum — “O SABA devolve automaticamente o dinheiro se eu cancelar?”** Não. Consulte o procedimento de pós-venda e execute o estorno no meio de pagamento aplicável quando necessário.
ARTICLE_CRIAR_ASAAS_END,
            'criar-melhor-envio' => <<<'ARTICLE_CRIAR_MELHOR_ENVIO_END'
## 1. Abrir uma conta no Melhor Envio

O **Melhor Envio** calcula e intermedeia serviços de transportadoras e a geração das etiquetas. Acesse o site oficial **[melhorenvio.com.br](https://melhorenvio.com.br/)** e escolha **Cadastrar**.

1. Preencha dados de identificação, contato e senha solicitados pelo Melhor Envio.
2. Complete o cadastro do titular e os dados que o provedor exigir.
3. Siga o processo de **verificação de conta**: é possível que o painel peça confirmação de identidade, foto e documento. Sem verificação, a emissão de etiquetas pode ficar bloqueada.
4. Faça login, confira seus dados e leia as regras de postagem, seguros e limites das transportadoras.

Referências oficiais: [Como se cadastrar e entrar](https://centraldeajuda.melhorenvio.com.br/hc/pt-br/articles/31220393418516-Como-se-cadastrar-e-fazer-login-na-plataforma-do-Melhor-Envio) e [Como verificar a conta](https://centraldeajuda.melhorenvio.com.br/hc/pt-br/articles/31220416677780-Como-fa%C3%A7o-a-verifica%C3%A7%C3%A3o-da-minha-conta-no-Melhor-Envio).

## 2. Preparar o SABA

Antes de conectar:

- Em **[Configurações da loja](/admin/store-settings)** informe o endereço e **CEP de origem**, dados fiscais e contato do remetente.
- Em **[Produtos](/admin/products)** preencha peso e três dimensões de cada produto/variação.
- Tenha à mão o endereço público da loja e a **URL exata de callback** informada pela configuração do Melhor Envio no SABA.

## 3. Cadastrar o aplicativo de integração (etapa técnica/administrativa)

1. No painel do Melhor Envio, entre em **Integrações → Área Dev.**
2. Clique em **Cadastrar aplicativo**.
3. Preencha nome, site da plataforma, e-mails de contato e descrição conforme solicitado.
4. Informe a **URL de redirecionamento (callback)** exatamente igual à indicada no SABA. Qualquer diferença pode causar erro `Client invalid`.
5. A documentação do projeto recomenda deixar **desmarcada** a opção para alterar transportadoras e serviços durante a instalação; esses itens serão administrados no SABA.
6. Após salvar, tenha acesso ao **Client ID** e **Client Secret**. Não compartilhe o segredo ou o salve em locais públicos.

Referências oficiais: [Criando um aplicativo](https://docs.melhorenvio.com.br/docs/criando-um-novo-aplicativo) e [Fluxo de autorização](https://docs.melhorenvio.com.br/reference/fluxo-de-autoriza%C3%A7%C3%A3o).

> Dependendo do tipo de integração e das permissões de sua conta, a criação do aplicativo pode ser feita pelo responsável técnico. O lojista pode realizar a autorização da própria conta depois que o aplicativo estiver configurado.

## 4. Conectar pelo SABA (OAuth)

1. Entre em **[Configurações → Meios de Entrega](/admin/shipping-methods)**.
2. No card **Melhor Envio**, clique **Configurar** e abra a aba **Conexão**.
3. Selecione o ambiente adequado e configure os dados do aplicativo exigidos pelo formulário.
4. Use a ação de **conectar/autorizar** para abrir o Melhor Envio.
5. No portal do Melhor Envio, autentique-se com a sua conta e confirme as permissões necessárias.
6. Aguarde o retorno ao SABA e verifique o estado de conexão.
7. Não cole manualmente tokens de acesso em telas públicas nem envie códigos de autenticação por mensagens.

## 5. Selecionar transportadoras e serviços

1. Abra a aba **Transportadoras e serviços** da configuração.
2. Clique em **Sincronizar transportadoras** e aguarde atualização.
3. Ative **apenas** os serviços que deseja oferecer aos clientes.
4. Confira o modo de operação: novos serviços começam desativados e/ou manuais. A compra automática requer testes e homologação específicos.
5. Abra **Unidades de postagem**, atualize por cidade/UF/transportadora e configure a unidade compatível quando o serviço precisar.
6. Revise as opções de **Operação**, salve e, no card principal, ative a integração.
7. Simule frete com CEPs e volumes conhecidos para validar preços, limites e disponibilidade.

## 6. Como é a compra de uma etiqueta?

A venda é primeiro aprovada no SABA. Depois, no pedido, o operador entra em **Em preparação**, escolhe **Gerar etiqueta**, preenche NF-e/declaração aplicável, confirma a compra do frete, imprime e posta. **Não tente comprar etiqueta de pedido ainda não pago**.

## 7. Custos, crédito e problemas

- A conta do Melhor Envio pode exigir **saldo ou meio de pagamento** para comprar frete: verifique as condições na própria conta.
- Etiquetas em Sandbox têm limitações e não representam necessariamente a operação comercial real.
- Se a compra ficar incerta, use **Verificar envio** no SABA antes de tentar novamente.
- Serviços e agências têm regras próprias; não invente identificadores ou medidas para contornar rejeições.

Referências: [Autenticação e conexão](https://docs.melhorenvio.com.br/docs/autenticacao), [Como gerar um envio](https://centraldeajuda.melhorenvio.com.br/hc/pt-br/articles/31220440109844-Qual-o-passo-a-passo-para-gerar-um-envio).

## Roteiro para testar a integração antes da primeira venda

1. Cadastre-se no **Melhor Envio** e finalize a confirmação de identidade e dados de contato solicitados.
2. Confira no SABA o **CEP de origem** da loja e o endereço completo do remetente.
3. Cadastre um produto com peso e três dimensões reais. Sem essas informações, o frete automático pode não ser calculado.
4. Configure ou autorize o aplicativo Melhor Envio na área de **Meios de Entrega**. Se o sistema pedir Client ID, Client Secret e callback, use exatamente os dados do aplicativo criado no painel do provedor.
5. Sincronize transportadoras e selecione os serviços desejados; confirme se a integração aparece conectada e ativa.
6. Acesse a loja como cliente e faça uma simulação para um CEP atendido. Confira valor, prazo e transportadora.
7. Faça uma venda de teste no ambiente apropriado, acompanhe o pedido pago e experimente a geração de etiqueta conforme as regras da plataforma.

### Se a cotação não aparecer

Verifique na ordem: CEP de origem, CEP de destino, peso, altura, largura, comprimento, situação da conexão, serviços habilitados e limites de tamanho/peso de cada transportadora. Não corrija o problema com medidas fictícias: uma transportadora pode recusar ou cobrar diferença depois.

### Se o Melhor Envio disser que a compra da etiqueta falhou

Confira a mensagem e **Verificar envio** no pedido. Em caso de resultado incerto, é possível que a compra já tenha ocorrido. Repetir a operação pode gerar cobrança duplicada.
ARTICLE_CRIAR_MELHOR_ENVIO_END,
            'cupons' => <<<'ARTICLE_CUPONS_END'
## O que é um cupom?

É um código digitado pelo cliente no **checkout** para obter desconto sob regras definidas por você. **Não é a mesma coisa que preço promocional**: o preço promocional é exibido diretamente no produto, enquanto o cupom precisa ser aplicado e validado.

## Cadastrar um cupom

1. Abra **[Vendas → Cupons de desconto](/admin/coupons)** e clique em **Novo cupom**.
2. **Código:** informe algo simples, como `BEMVINDO10`. O sistema normaliza o código e impede duplicidade.
3. **Descrição interna:** explique o objetivo da campanha para você e sua equipe.
4. **Tipo de desconto:** escolha **Percentual** ou **Valor fixo**.
5. Se percentual, informe um inteiro de **1% a 100%**. Se fixo, informe valor monetário em reais; a aplicação armazena centavos.
6. Em **Aplicável a**, escolha **Todos os produtos**, **Categorias selecionadas** ou **Produtos selecionados**. Se selecionar categorias/produtos, indique exatamente quais entram na campanha.
7. Decida se o cupom pode abranger **produtos já em promoção**, usando **Permitir produtos já em promoção**.
8. Opcionalmente, defina **Subtotal mínimo** e **Desconto máximo**. O subtotal considera itens, **sem frete**.
9. Opcionalmente, defina **Limite total de utilizações** e datas **Válido a partir de/até**.
10. Ative **Cupom ativo** e salve.
11. Teste com um pedido de exemplo que satisfaz a regra e com outro que não satisfaz.

## Exemplos práticos

**Campanha de 10% na loja:** `BEMVINDO10`, tipo Percentual, valor 10, abrangência Todos, ativo. Sobre subtotal elegível de R$ 200,00, o desconto será R$ 20,00, salvo limites/regras adicionais.

**R$ 30 de desconto em tintas:** tipo Valor fixo, valor R$ 30,00, abrangência Categorias selecionadas → Tintas, com subtotal mínimo se desejar. Só os produtos elegíveis entram no cálculo; não assuma que o frete será descontado.

**Produto já em promoção:** com a opção **Permitir produtos já em promoção** desligada, itens promocionais não entram automaticamente no desconto daquele cupom.

## Uma utilização por CPF/CNPJ

O sistema controla a aplicação e o consumo por **documento do comprador** (CPF ou CNPJ), inclusive para clientes que compram sem criar conta. Em regra, o mesmo documento não pode aproveitar o mesmo cupom novamente após o uso confirmado. Não tente contornar isso criando outra conta com o mesmo documento.

## Reserva, confirmação e cancelamento

1. No checkout, o cliente aplica o código e o sistema valida vigência, ativação, elegibilidade, valor mínimo, limite total e documento.
2. Ao criar o pedido, o uso pode ficar **reservado** enquanto a cobrança aguarda conclusão.
3. **Após pagamento aprovado**, a utilização é registrada como efetiva.
4. Em caso de cancelamento/expiração **confirmados**, a reserva é tratada conforme as regras do sistema. Não libere manualmente a reserva só porque o comprador fechou o navegador.
5. Se o checkout estiver aguardando confirmação do Asaas, não considere o uso liberado até receber o evento definitivo.

## Se o cupom é recusado, revise

- Código digitado corretamente, cupom ativo e dentro das datas?
- O carrinho possui produto/categoria contemplado?
- Há produtos promocionais bloqueados pelo cupom?
- A compra cumpre o mínimo? O desconto máximo está configurado?
- O cupom ou o documento já atingiu o limite?
- Há checkout pendente que ainda reserva o cupom?

> **Não exclua registros de reserva ou de histórico diretamente no banco para “liberar” um cupom**: isso pode permitir reutilização incorreta e prejudicar a auditoria.

## Exemplo completo: criar `CLIENTE10` com 10% de desconto

1. Abra **Cupons de desconto** e clique em criar.
2. Código: `CLIENTE10`. Descrição interna: “Primeira campanha de boas-vindas”.
3. Tipo: **Percentual**. Percentual: **10**.
4. Em **Aplicável a**, escolha **Todos os produtos**. Se quiser restringir, selecione Categorias ou Produtos e informe quais são válidos.
5. Selecione se o desconto também vale para itens que já estão em promoção.
6. Se quiser, coloque **Subtotal mínimo** (por exemplo, R$ 100) e **Limite de utilizações**. Não preencha limite se não deseja limitar a campanha por quantidade.
7. Escolha a data final ou deixe sem vencimento. Marque **Cupom ativo** e salve.
8. Abra a loja, adicione um produto elegível e teste o código no checkout. Se o subtotal de produtos elegíveis for R$ 200, o desconto de 10% será de R$ 20, respeitando as regras que você configurou.

### O que significa “uso reservado”?

Uma pessoa pode aplicar o cupom e iniciar um pedido **sem ter pago ainda**. O sistema pode reservar aquela utilização para não ultrapassar o limite da campanha. Se a venda terminar com pagamento confirmado, vira utilização efetiva. Se ela for cancelada ou expirar segundo o fluxo, a reserva será liberada conforme a confirmação do sistema.

**Exemplo:** um cupom com limite total de 2 usos pode parecer esgotado com 1 venda paga e 1 checkout ainda pendente. Não aumente o limite nem limpe o banco antes de investigar os pedidos pendentes.

### Dúvidas comuns

**O desconto inclui frete?** Não: as regras consideram os produtos elegíveis, não o valor da entrega.

**O mesmo cliente pode usar a campanha novamente com outro cadastro?** A proteção usa CPF/CNPJ; mudar e-mail não altera a regra.

**Criar cupom altera o preço cadastrado?** Não. O desconto é aplicado ao pedido válido no checkout.

## Cupons para influenciadores

É possível vincular um cupom a um influenciador no próprio formulário de **Cupons de desconto**, usando **Influenciador (opcional)**. O desconto do comprador e a porcentagem de comissão são coisas diferentes. Não será possível mudar o influenciador desse código depois que ele tiver sido usado ou reservado em algum pedido. Para cadastrar parceiros e acompanhar comissões, consulte **[Influenciadores, cupons e comissões](/admin/ajuda?topico=influenciadores)**.
ARTICLE_CUPONS_END,
            'etiquetas' => <<<'ARTICLE_ETIQUETAS_END'
## O que é uma etiqueta de envio?

É o documento gerado pela transportadora para identificar e encaminhar a encomenda. **Gerar etiqueta**, **comprar frete**, **imprimir**, **postar** e **entregar** são etapas distintas. Uma etiqueta impressa não significa que a transportadora já recebeu o pacote.

## Antes de clicar em “Gerar etiqueta”

1. Abra **[Vendas → Pedidos](/admin/orders)** e selecione o pedido.
2. Confirme **pagamento aprovado** e status **Em preparação**. Se o pedido está apenas “Recebido”, verifique o pagamento ou a cotação.
3. Separe itens e confira **quantidade, variação, tamanho, peso e embalagem real**.
4. Verifique endereço, CEP, destinatário e dados de remetente (incluindo CNPJ/inscrição estadual quando exigidos).
5. Confira o método de frete contratado, transportadora e serviço. Nem todos os serviços usam as mesmas regras de agência, seguro e documentos.
6. Tenha o documento de transporte adequado à operação: **NF-e** ou, quando legalmente cabível, **Declaração de conteúdo**.

## Gerar etiqueta no painel

1. Com pedido pago, clique **Iniciar preparação**.
2. No pedido **Em preparação** com frete automático, clique em **Gerar etiqueta**.
3. Revise o quadro **Entrega contratada**: serviço, transportadora, volumes e valor pago pelo cliente.
4. Selecione **Tipo de documento**: **Nota Fiscal (NF-e)** ou **Declaração de conteúdo**.
5. Para **NF-e**, informe a chave **real** de 44 dígitos da NF-e **modelo 55** emitida externamente. Uma chave inventada, mesmo com tamanho e dígito corretos, pode ser recusada pelo provedor.
6. Para **Declaração de conteúdo**, use a opção **somente quando a legislação e a transportadora permitirem**. O sistema compõe itens, quantidades e valores a partir do pedido. Se você já tiver uma DC-e externa, pode informar sua chave opcionalmente.
7. Se aparecer **Unidade preferida de postagem**, escolha uma unidade elegível. Ela só é obrigatória quando a regra do serviço exigir.
8. Confirme o envio. O sistema inicia a criação/compra e a geração de etiquetas de acordo com as capacidades do serviço; **uma confirmação pode envolver mais de uma etiqueta**.
9. Abra a etiqueta pela ação **Abrir / imprimir etiqueta**. Na produção, podem aparecer formatos adicionais para baixar, como PDF, ZPL e JPEG, conforme o provedor.
10. Fixe a etiqueta correta na embalagem correspondente e **poste a encomenda** no ponto/transportadora indicado. Guarde comprovante de postagem.

## O sistema emite nota fiscal?

**Não.** O SABA solicita os dados necessários para o Melhor Envio, mas **não emite NF-e**. Emita o documento fiscal aplicável em seu emissor/contabilidade e só depois informe a chave no painel. Em caso de dúvida sobre possibilidade de declaração de conteúdo, consulte seu contador e as exigências do serviço.

## Vários volumes

Um único pedido pode ter diferentes envios/volumes. Verifique os links e status de **todos** os volumes. Não considere o pedido pronto se ainda faltar etiqueta de algum volume.

## E após gerar?

- **Etiqueta gerada:** pronta para imprimir/postar.
- **Pronto para envio:** a expedição está preparada; ainda não é confirmação de postagem.
- **Enviado:** o provedor confirmou postagem, ou houve fluxo manual/contingência válido.
- **Entregue:** existe confirmação de entrega.

## Se algo der errado

Não clique repetidamente em **Gerar etiqueta** diante de resultado incerto. Vá para o tutorial **Ações da etiqueta e solução de falhas**: a ação **Verificar envio** existe justamente para evitar compras duplicadas.

## Exemplo simples: a embalagem já está pronta, e agora?

1. Confirme que o pedido está **Pago** e já passou para **Em preparação**.
2. Confira se o cliente escolheu uma entrega automática que permite emissão pelo SABA.
3. Gere a etiqueta seguindo os campos do painel. Use **NF-e** se houver nota fiscal emitida e a operação exigir; use **declaração de conteúdo** somente se legalmente permitida.
4. Se a etiqueta aparecer como disponível, **imprima**, cole na embalagem e confira se código de barras e endereços estão legíveis.
5. Leve a encomenda ao local de postagem indicado pelo serviço. Guarde o recibo físico/digital.
6. Confira se o acompanhamento atualizou. Se estiver parado, consulte o histórico e a ação **Atualizar status**; não marque entregue sem confirmação.

### Diferença entre cada etapa

- **Cotação:** descobrir preço e prazo de entrega; não compra frete.
- **Compra/geração de etiqueta:** contrata o serviço de transporte, conforme o provedor.
- **Impressão:** transforma o documento em papel/etiqueta; não comprova postagem.
- **Postagem:** transportadora recebe o pacote.
- **Entrega:** destinatário recebe o pacote.

Não é possível pular etapas só porque o comprador tem urgência.
ARTICLE_ETIQUETAS_END,
            'frete-consulta' => <<<'ARTICLE_FRETE_CONSULTA_END'
## O que significa “Frete sob consulta”?

Alguns produtos não possuem frete automático — por exemplo, máquinas grandes, móveis ou entregas feitas por transportadora contratada separadamente. Nesses casos, o cliente pode **solicitar uma cotação** em vez de desistir da compra. O pedido recebe um número, mas **ainda não está pago** e o total fica **A definir** até a loja informar o frete.

**Não crie outro pedido para cobrar o frete.** Tudo acontece no pedido original, com o mesmo número, os mesmos produtos e os mesmos dados do cliente.

## Etapa 1 — O cliente solicita a cotação

1. O cliente coloca os produtos no carrinho e preenche os dados do checkout.
2. Quando não há entrega automática elegível, seleciona **Solicitar cotação de entrega**.
3. O pedido é registrado em **Vendas → Pedidos**, com a situação **Aguardando cotação do frete**.
4. O cliente vê **Frete: A definir**, **Total: A definir** e **Pagamento: Aguardando**. Nenhuma cobrança é criada nessa etapa.
5. Os produtos de pronta entrega ficam reservados inicialmente por **24 horas**. Esse prazo não é o prazo de validade da cotação: são coisas diferentes.

## Etapa 2 — O administrador informa o valor

1. Entre no administrativo e abra **[Vendas → Pedidos](/admin/orders)**.
2. Localize o pedido (por exemplo, `PED-000017`) e clique para abrir os detalhes.
3. Selecione **Informar cotação de entrega**.
4. Preencha **Transportadora** (quem transportará), **Serviço / descrição**, **Valor do frete**, **Prazo estimado** em dias úteis, **Instruções** para o cliente e **Válida até**.
5. Confira o endereço completo e o valor negociado com a transportadora. Salve.
6. O e-commerce atualiza automaticamente o valor do frete e o **total do mesmo pedido**. Os produtos, quantidades e preços já negociados permanecem como estavam.

**Exemplo:** produtos R$ 2.000,00 + frete R$ 280,00 = **R$ 2.280,00**. Se houver cupom, o desconto do pedido continua no cálculo.

A situação fica **Frete cotado — aguardando confirmação**. Ainda não existe pagamento aprovado.

## Etapa 3 — Enviar a cotação ao cliente

Depois de publicar uma proposta válida, o pedido mostra as opções:

- **Abrir link do cliente:** visualiza a página que o comprador receberá, com o preço final.
- **Copiar link para o cliente:** copia a URL assinada para enviar por qualquer canal.
- **Compartilhar pelo WhatsApp:** abre o WhatsApp com uma mensagem pronta. O administrador precisa confirmar o envio; não é um envio automático de mensagens.
- **Enviar cotação por e-mail:** solicita o envio da proposta para o **e-mail cadastrado no pedido**. O servidor precisa ter **SMTP / MAIL_MAILER** configurado para envio real. Se estiver configurado com o driver `log`, o e-mail será registrado no log, mas não chegará ao comprador. Um envio aceito pelo servidor de e-mail não garante que a mensagem chegou à caixa de entrada.

**Atenção:** o link contém uma assinatura e uma validade. É particular; não publique em redes sociais. Para um cliente com conta, o sistema também exige login da conta titular.

## Etapa 4 — O cliente aceita a proposta

1. O cliente abre o link recebido ou entra em **Minha conta → Meus pedidos**.
2. A página mostra transportadora, serviço, prazo, validade, observações, produtos, descontos, frete e total.
3. O cliente clica em **Aceitar frete e ir para pagamento**.
4. O sistema confere a validade e verifica novamente o estoque, caso a reserva inicial tenha vencido.
5. O frete muda para **Frete confirmado**, e o sistema prepara a cobrança usando o **mesmo pedido**.
6. Se o Asaas estiver configurado, o cliente segue para o **checkout hospedado do Asaas**, onde escolhe Pix ou cartão, conforme as opções permitidas pela loja.

O clique no botão **não aprova o pagamento**. A compra só fica paga após confirmação efetiva do Asaas.

## Etapa 5 — Cobrança e aprovação

- **Pagamento pendente:** o checkout existe, mas o Asaas ainda não confirmou. O estoque controlado permanece reservado enquanto a cobrança remota estiver pendente.
- **Pagamento aprovado:** o webhook ou a conciliação validada pelo Asaas confirma o valor e o pedido passa para **Pedido pago**. O estoque é efetivamente baixado.
- **Cliente fechou a aba:** pode abrir **Minha conta → Meus pedidos** e continuar a cobrança pendente sem criar outro pedido.
- **Cobrança recusada ou cancelada pelo Asaas:** depois da confirmação do provedor, o cliente pode tentar uma nova cobrança, sujeito à disponibilidade de estoque e às regras de cupom.
- **Criação do checkout inconclusiva:** se houve falha de rede ou resposta indefinida, o sistema **não** cria outra cobrança automaticamente. O administrador deve verificar o painel Asaas e resolver a pendência antes de tentar novamente.

**Em ambiente local com Asaas Sandbox:** o provedor precisa de uma **URL de retorno HTTPS pública**. Um `APP_URL=http://localhost:8081` não é suficiente para receber redirecionamento e webhooks reais. Configure um endereço HTTPS de teste, com endpoint de webhook acessível, antes de homologar.

## Etapa 6 — Preparar e enviar o pedido

Depois que constar **Pedido pago**:

1. Abra o pedido em **Vendas → Pedidos** e clique **Iniciar preparação**.
2. Separe os itens e confira as embalagens.
3. Para entrega manual/transportadora externa, use o envio manual com transportadora e rastreio, quando disponíveis.
4. **Não gere etiqueta do Melhor Envio** para um frete contratado diretamente com outra transportadora.
5. Registre o envio e acompanhe a entrega normalmente.

## O cliente não aceitou a cotação. O que fazer?

Se o cliente não aceitar a proposta, **não inicie uma cobrança**. Se a cotação vencer, publique uma **nova proposta no mesmo pedido**. O link antigo deixa de valer; o histórico de revisões continua guardado.

Se ele já aceitou e existe uma cobrança Asaas pendente, **não altere o preço do frete**, nem cancele o pedido liberando estoque. Primeiro verifique e encerre a cobrança junto ao provedor; aguarde a confirmação oficial.

## Onde o cliente acompanha?

- **Página de confirmação:** mostra frete a definir, cotação disponível, pagamento pendente ou aprovado, conforme a etapa.
- **Minha conta → Pedidos:** apresenta o frete atualizado, o total e o botão de aceitar cotação ou continuar pagamento, quando aplicável.
- **Página de pagamento:** informa se a cobrança está pendente, aprovada ou em revisão e oferece o link do Asaas quando seguro.

## Problemas comuns

**A cotação venceu:** abra o pedido e publique outra proposta com prazo novo.

**O cliente perdeu o link:** abra o pedido e copie ou envie novamente o link ainda válido.

**O cliente vê “estoque indisponível”:** a reserva inicial pode ter vencido e outro cliente comprou o produto. Confira o estoque antes de prometer a entrega.

**O e-mail não chegou:** confira `MAIL_MAILER`, SMTP, domínio remetente e logs. Use o link pelo WhatsApp como alternativa.

**O pedido parece parado após um pagamento:** o worker de filas precisa estar em execução. Com `QUEUE_CONNECTION=database`, configure `php artisan queue:work` no servidor (Supervisor ou serviço equivalente) e o cron do Laravel. Não é necessário Redis.

**O cliente pagou mas o pedido não mudou para Pago:** verifique a cobrança correspondente no Asaas, o valor, o ambiente e a recepção dos webhooks. Não marque como pago somente porque o cliente enviou uma captura de tela.

**A cobrança está em análise:** não repita o checkout. Confira o painel Asaas ou solicite apoio técnico para conciliar o pagamento.

**O frete mudou depois do aceite:** não edite a proposta enquanto existe cobrança pendente. Primeiro resolva o pagamento existente, com cuidado para não gerar cobrança duplicada.
ARTICLE_FRETE_CONSULTA_END,
            'frete' => <<<'ARTICLE_FRETE_END'
## Onde configurar

Abra **[Configurações → Meios de Entrega](/admin/shipping-methods)**. O SABA reúne provedores de frete, retirada e operação manual em uma área específica.

## Antes de ativar frete automático

1. Preencha **Configurações da loja → Frete → CEP de origem**.
2. Confira endereço de remetente, razão social, CNPJ e dados fiscais necessários.
3. Cadastre **peso e dimensões de cada produto e variação**. Peso em kg; altura, largura e comprimento em cm.
4. Crie e verifique sua conta no Melhor Envio.
5. Conecte a conta ao SABA pelo fluxo OAuth descrito no tutorial **Criar conta e conectar o Melhor Envio**.

## Configurar Melhor Envio

1. Em **Meios de Entrega**, localize o card **Melhor Envio** e clique em **Configurar**.
2. A configuração possui áreas/abas para **Conexão**, **Transportadoras e serviços**, **Unidades de postagem** e **Operação**.
3. Em **Conexão**, use ambiente correto (Sandbox ou Produção), credenciais correspondentes e fluxo de autorização da sua conta.
4. Em **Transportadoras e serviços**, **sincronize** o catálogo com o provedor e habilite somente os serviços que realmente deseja oferecer.
5. Serviços novos começam **desativados** e em operação manual; **compra automática** só deve ser habilitada após homologação do serviço na conta.
6. Em **Unidades de postagem**, atualize as agências por filtros de transportadora e localização; escolha a unidade de preferência quando aplicável.
7. Confira configurações operacionais e salve cada aba conforme as instruções do formulário.
8. Ative a integração no card e faça cotações de teste com produtos/CEPs reais e embalagens válidas.

### Como escolher o ponto de postagem

1. Na aba **Unidades de postagem**, selecione a transportadora, informe UF e cidade (por exemplo, `SP` e `Campinas`) e clique em **Sincronizar unidades**. Se a busca não encontrar pontos, confira os filtros e o ambiente da conexão.
2. No resumo, **Nenhuma unidade padrão** significa que ainda não há uma escolha salva. **Nenhuma unidade ativa sincronizada** indica que não há opções locais para selecionar; use **Buscar unidades** para preencher a transportadora no formulário.
3. Clique em **Selecionar unidade** e escolha onde você realmente pretende levar os pacotes. A lista mostra o código ou nome com o endereço, quando o Melhor Envio o informa. Se aparecer só um código, confirme o local no Melhor Envio antes de selecionar.
4. Clique em **Salvar transportadora**. Se o serviço não exigir um ponto específico, você pode deixar **Nenhuma**.

## Por que o checkout pode não oferecer entrega?

- O produto não possui peso e medidas suficientes.
- A transportadora não atende o CEP informado.
- O volume ultrapassa os limites do serviço.
- O serviço está desativado, indisponível ou não foi sincronizado.
- A integração ficou desconectada ou o ambiente está incorreto.

O sistema **não inventa** frete grátis nem medidas. Se não existir opção automática, pode oferecer **Frete sob consulta**, caso permitido pelo fluxo.

## Retirada na loja

No card **Retirada**, clique **Configurar** e preencha **Nome exibido, Endereço da retirada, Instruções e Prazo de preparação**. Salve e ative a opção. A retirada aparece como alternativa independente de etiqueta, quando elegível.

## Outros provedores

Os cards de **SuperFrete** e **Correios direto** podem aparecer como opções futuras. **Isso não significa integração direta funcional**: os Correios apresentados pelo Melhor Envio fazem parte da integração Melhor Envio. Não prometa serviços que ainda não foram implementados/homologados.

## Regras importantes

- A cotação de entrega pertence ao pedido efetuado; gerar etiqueta depois **não deve recalcular silenciosamente o preço contratado**.
- Ao cancelar etiqueta, você não cancela automaticamente a venda.
- Quando houver vários volumes, podem existir várias etiquetas/slots para o mesmo pedido.
ARTICLE_FRETE_END,
            'glossario' => <<<'ARTICLE_GLOSSARIO_END'
## Termos de cadastro e vitrine

**Categoria:** grupo utilizado para organizar produtos (ex.: tintas ou acessórios).

**SKU:** código interno que você utiliza para identificar um produto ou uma variação.

**Slug:** parte amigável do endereço de uma página, geralmente formada pelo nome sem espaços e acentos.

**Produto ativo:** cadastro habilitado para aparecer no catálogo, sujeito também às regras de disponibilidade e categoria.

**Preço promocional:** preço menor que o preço regular, definido diretamente no cadastro. Não depende de código de cupom.

**Variação:** opção ou combinação escolhida pelo comprador (ex.: tamanho M, cor azul). Pode possuir seus próprios valores ou herdar os dados do produto.

**Banner:** arte visual de campanha. Pode ter link e agendamento, mas não cria desconto.

**SEO:** informações e organização de conteúdo que ajudam mecanismos de busca a interpretar uma página. Não garantem posição nas pesquisas.

## Termos de pagamento e pedidos

**Checkout:** etapa em que o cliente confere compra, dados, frete e inicia pagamento.

**Pedido recebido:** pedido criado, mas ainda sem aprovação de pagamento (ou aguardando cotação em alguns fluxos).

**Pedido pago:** compra com pagamento reconhecido pelo sistema, normalmente após confirmação pela integração.

**Sandbox:** ambiente de testes com credenciais e transações separadas de produção. Não representa dinheiro ou postagem real.

**Webhook:** comunicação automática de um provedor (como Asaas) avisando o SABA sobre eventos. O retorno visual do cliente ao site não substitui a confirmação do pagamento.

**Cupom reservado:** limite de uso temporariamente comprometido em um pedido/checkout pendente.

**Cupom consumido:** utilização contabilizada após confirmação do pagamento, respeitando as regras do cupom.

**Estorno/reembolso:** devolução financeira processada pelo provedor de pagamento. Não equivale a cancelar o registro comercial do pedido.

## Termos de entrega

**CEP de origem:** endereço de saída usado para cálculo de frete.

**Frete sob consulta:** proposta de transporte preparada manualmente quando não há cotação automática adequada.

**Etiqueta:** documento emitido pelo serviço de transporte. Pode existir antes de o pacote ser postado.

**Código de rastreio:** identificador do transporte, quando fornecido pela transportadora.

**NF-e:** nota fiscal eletrônica emitida por sistema fiscal apropriado, não pelo módulo de etiquetas do SABA.

**Declaração de conteúdo:** documento que somente pode substituir o documento fiscal quando a legislação e as regras do transporte permitirem.

**Logística reversa:** retorno de um produto ao vendedor. Esta versão do SABA não possui um fluxo completo de troca/devolução automatizado.

## Termos de IA

**Groq:** plataforma que disponibiliza modelos de IA pela API usada no SABA. Não confundir com **Grok**.

**API Key:** segredo que autoriza uso de um serviço. Nunca deve ser divulgado.

**Token de IA:** unidade usada pelos modelos para medir parte do texto processado e gerado; não é o mesmo que uma geração completa.

**Rascunho:** conteúdo salvo no administrativo, ainda não publicado no blog.
ARTICLE_GLOSSARIO_END,
            'inteligencia-artificial' => <<<'ARTICLE_INTELIGENCIA_ARTIFICIAL_END'
## Qual inteligência artificial o SABA usa?

O provedor integrado é o **Groq**, com **q** no final (**GroqCloud**). Ele não é o **Grok**, produto diferente. O SABA usa a API do Groq para ajudar a redigir informações de produtos e postagens do blog. O modelo configurável pode ser `openai/gpt-oss-120b` ou `openai/gpt-oss-20b`, conforme as opções que aparecem no painel.

A IA **sugere conteúdo**; você decide o que aplicar. Ela não publica ou altera valores comerciais automaticamente.

## Criar conta no Groq e obter API Key

1. Abra o portal oficial **[console.groq.com](https://console.groq.com/)**.
2. Crie sua conta, confirme o acesso e entre no console.
3. Acesse **[API Keys](https://console.groq.com/keys)**.
4. Gere uma chave para a sua loja, identifique-a corretamente e copie para um local protegido.
5. Confira os limites de uso e eventuais custos do plano no painel da sua conta. A existência de camada gratuita não garante capacidade ilimitada.

Referência oficial: [Guia inicial do Groq](https://console.groq.com/docs/quickstart).

## Configurar no SABA

1. Abra **[Configurações → Inteligência Artificial](/admin/ai-settings)**.
2. Ative **Assistente de IA**.
3. Selecione **Groq** como provedor e escolha o modelo oferecido pelo formulário.
4. Cole sua **API Key**. Após salvar, ela ficará oculta: o painel não deve exibir o segredo novamente.
5. Opcionalmente, defina **Limite mensal interno de gerações** para controlar consumo no SABA. Ele **não substitui os limites do Groq**.
6. Preencha **Instruções da loja** com preferências de tom, público e restrições de comunicação. Exemplo: “Use português claro, evite promessas não comprovadas e não invente especificações”.
7. Clique **Salvar e testar conexão**.
8. Confira os indicadores de uso da IA: gerações, tokens de entrada e saída e falhas.

## Como usar IA para cadastrar um produto

1. Entre em **[Produtos → Criar/Editar](/admin/products)**.
2. Comece pelo que você sabe: nome, função, material, medidas reais, uso, compatibilidades e restrições.
3. Abra **Assistente de IA** e escolha criar texto novo ou aprimorar o cadastro.
4. Escreva instruções específicas, como “Melhore a descrição deste rodo de serigrafia para iniciantes, preservando somente as características informadas”.
5. Confira a resposta sugerida campo por campo: **nome, descrição curta, descrição completa, SEO e categoria sugerida**.
6. Aplique apenas os campos aprovados. A IA modifica o formulário, mas **é necessário clicar Salvar** para persistir.
7. Verifique dados técnicos manualmente antes de publicar.

## Como usar IA em postagens do blog

1. Abra **[Postagens do blog](/admin/blog-posts)** e escolha Criar/Editar.
2. Clique **Assistente de IA**.
3. Escolha **Escrever nova postagem** ou **Melhorar texto existente**.
4. Informe assunto, objetivo, público, informações confirmadas, tom e tamanho do texto.
5. Revise título, resumo, conteúdo formatado e SEO. Aplique somente o que deseja.
6. Ajuste imagem, categoria e etiquetas. **Salvar** é necessário; a publicação depende do status e da data configurados no artigo.

## O que a IA não pode decidir por você

- **Preço de venda, custo e promoção**.
- **Estoque, SKU, peso e dimensões**.
- Características técnicas não fornecidas, compatibilidades não verificadas ou garantias inexistentes.
- Política comercial, direitos autorais, instruções de segurança, requisitos legais ou financeiros.

> **Atenção:** um texto convincente pode estar factualmente errado. Confira sempre antes de aplicar ou publicar, principalmente números e especificações técnicas.

## Se a IA falhar

- **Chave inválida:** gere ou salve novamente a API Key correta.
- **Limite excedido:** consulte contagem mensal no SABA e cotas na plataforma Groq.
- **Texto incompleto ou incoerente:** forneça mais dados, reduza o escopo e peça revisão; não invente atributos para completar campos.
- **Falha de conexão:** use **Salvar e testar conexão**, confira status do provedor e tente novamente após estabilização.

## Exemplo de pedido para a IA — produto

No cadastro de uma máquina de serigrafia, você pode escrever:

> “Melhore a descrição para compradores iniciantes. As características confirmadas são: quatro berços, acionamento manual e estrutura de aço. Não invente capacidade, peso ou medidas. Escreva em português simples, com um resumo curto e uma descrição detalhada.”

Depois confira a prévia. Se a IA disser que a máquina pesa 50 kg sem você ter informado isso, **apague a informação inventada**. Aprove apenas os textos corretos.

## Exemplo de pedido para a IA — blog

> “Crie um artigo para iniciantes com dicas de conservação de quadros de serigrafia. Organize com introdução, subtítulos e conclusão. Não afirme que existe uma técnica universal. Use um tom educativo e convide o leitor a conhecer os produtos da loja sem prometer resultados.”

Você pode aplicar **somente o título**, **somente a descrição** ou **todo o texto**, conforme as opções da tela. O conteúdo não será publicado sem salvar e definir o estado correto da postagem.

## Como economizar gerações e obter textos melhores

- Reúna as informações reais antes de abrir o assistente. Um pedido específico costuma exigir menos retrabalho do que “faça uma descrição bonita”.
- Se o resultado estiver muito longo, peça para resumir em vez de gerar novamente sem orientação.
- Compare cada sugestão com a ficha real do produto e com as regras da sua marca.
- Nunca inclua CPF, cartão, senha, chave de API ou dados pessoais de clientes no texto enviado à IA.
ARTICLE_INTELIGENCIA_ARTIFICIAL_END,
            'pagamentos' => <<<'ARTICLE_PAGAMENTOS_END'
## Como a loja recebe pagamentos

A integração operacional configurável do projeto é o **Asaas**, com **checkout hospedado** e pagamento por **Pix** e/ou **cartão de crédito**, conforme opções ativadas e disponibilidade da conta. O comprador é encaminhado ao fluxo do gateway. O SABA acompanha o resultado por **webhooks validados**, e não apenas pelo retorno da página do navegador.

## Configurar no administrativo

1. Abra **[Configurações → Meios de Pagamento](/admin/payment-methods)**.
2. Escolha **Sandbox** para testes ou **Produção** para vendas reais. As contas e chaves são independentes.
3. Informe **API Key** correspondente ao ambiente.
4. Informe **Token de autenticação dos Webhooks**, com pelo menos 32 caracteres, **idêntico** ao cadastrado no webhook no Asaas.
5. Ajuste **Validade do checkout** (entre 10 e 1440 minutos) e **Parcelamento máximo** (1 a 21, sujeito às regras comerciais do Asaas).
6. Escolha habilitar **Pix**, **Cartão de crédito** ou ambos.
7. Salve e clique **Testar conexão salva**.
8. Configure no Asaas a URL exibida pelo SABA e os eventos listados no quadro do formulário.
9. Só então marque **Ativar Asaas no checkout**, salve e faça um teste ponta a ponta.

## Ambientes e disponibilidade no checkout

- **Produção usa somente a integração Produção.** A configuração Sandbox fica para testes em ambiente de desenvolvimento/homologação e não é utilizada em vendas reais, mesmo que esteja ativa.
- Para aceitar compras, o Asaas precisa estar **Ativo**, com **API Key** preenchida, **Token de autenticação dos Webhooks** com pelo menos 32 caracteres e pelo menos um meio marcado (**Pix** ou **Cartão de crédito**).
- Se faltar algum desses itens, o checkout mostra **Pagamento indisponível** e impede a finalização sem criar pedido, reservar estoque ou reservar cupom. Corrija a configuração em **Meios de Pagamento**, salve e teste novamente.
- O checkout exibe somente os meios marcados na configuração. O pagamento é concluído no ambiente seguro do Asaas; voltar ao site não aprova a compra.
- O pagamento simulado aparece apenas em desenvolvimento/testes. A loja em produção nunca oferece cobrança de teste.

Se o checkout continuar indisponível, confira se o Asaas está ativo, qual ambiente está configurado, se a API Key está preenchida, se o token tem pelo menos 32 caracteres e se há Pix ou cartão marcado.

## Eventos Asaas esperados pelo sistema

O quadro do administrativo informa a URL exata do webhook, além dos eventos **CHECKOUT_CREATED**, **CHECKOUT_PAID**, **CHECKOUT_CANCELED**, **CHECKOUT_EXPIRED**, **PAYMENT_CONFIRMED**, **PAYMENT_RECEIVED**, **PAYMENT_OVERDUE** e **PAYMENT_REFUNDED** (**PAYMENT_CREATED** é opcional). Configure **todos os eventos indicados** e o mesmo token nos dois sistemas.

- O token do webhook é diferente da API Key e deve ter pelo menos 32 caracteres.
- Se a mesma conta Asaas também atende outra loja ou sistema, cadastre um webhook separado para esta loja, com a URL e o token do SABA. Eventos de checkouts de outra aplicação são ignorados sem alterar nem gravar dados desta loja.
- O SABA confere o pagamento tanto pelos eventos de checkout quanto pelos eventos de cobrança. Um pagamento confirmado é aplicado uma única vez mesmo que cheguem notificações repetidas.
- Um **estorno/chargeback** notificado pelo Asaas não devolve estoque automaticamente: o pagamento e o pedido ficam sinalizados para conferência manual.
- Além dos webhooks, o sistema consulta periodicamente pagamentos pendentes no Asaas (somente leitura, a cada 10 minutos) e oferece o comando `php artisan saba:payments:reconcile {número-do-pedido} [--dry-run]`. Nenhuma dessas conferências cria nova cobrança.

## Frete sob consulta: quando a cobrança começa?

Ao solicitar uma cotação, o cliente **não paga ainda**, e o total não está pronto. O administrador publica o frete, o cliente revisa os valores e clica **Aceitar frete e ir para pagamento**. Só nesse momento o sistema pode preparar o checkout hospedado do Asaas.

O sistema registra uma tentativa de pagamento e reutiliza a mesma tentativa enquanto ela estiver pendente. Não gera uma segunda cobrança por cliques repetidos. O Asaas deve informar o resultado oficial por webhook; voltar do navegador ou clicar em “pagar” não aprova a venda.

**Webhook e fila:** o Asaas envia eventos para a URL pública da loja, mas os eventos são processados pela fila Laravel. Quando `QUEUE_CONNECTION=database`, é necessário manter **`php artisan queue:work`** em execução (por exemplo, via Supervisor) e o agendador **`php artisan schedule:run`** a cada minuto. Se o worker parar, a cobrança pode aparecer como paga no Asaas, mas ainda pendente na loja. Não é necessário Redis.

**Checkout com resultado incerto:** uma falha de rede pode acontecer depois de o Asaas ter recebido o pedido de criação. Nessa situação o sistema mantém a cobrança em revisão e **não repete o POST automaticamente**. O administrador deve conferir a cobrança no painel Asaas e resolver a pendência antes de oferecer nova tentativa. Isso evita cobrança duplicada.

Para ambiente local/Sandbox, configure uma URL HTTPS de teste acessível externamente. O webhook e o retorno do Asaas não funcionam plenamente em `http://localhost` sem túnel HTTPS.

## Cliente retomando o pagamento

Na área **Minha conta**, em **Meus pedidos** e no acompanhamento, o cliente pode clicar **Pagar pedido** quando o pedido estiver aberto e sem bloqueio de frete ou revisão financeira.

- Se a cobrança ainda estiver válida, o sistema reaproveita o mesmo checkout do Asaas, sem criar outra cobrança.
- Se a cobrança anterior venceu, o sistema primeiro consulta o Asaas. Se o pagamento já tiver sido confirmado, ele aplica a confirmação ao pedido sem criar outra cobrança. Se não houver pagamento confirmado, tenta cancelar a cobrança antiga e só depois gera uma nova cobrança para o mesmo pedido, mantendo o valor registrado na compra.
- Se a consulta ou o cancelamento da cobrança antiga não for confirmado, o sistema **não** cria outra cobrança e sinaliza o pagamento para revisão. Confira a cobrança no painel Asaas (ou use **Conferir no Asaas**) antes de orientar o cliente.
- Pedido em análise de pré-venda, aguardando cotação de frete ou com outra revisão financeira não mostra o botão de pagar.

## Como verificar o pagamento de um pedido

1. Abra **[Pedidos](/admin/orders)** e encontre a compra.
2. Veja o status operacional e o **status do pagamento**, que são conceitos separados.
3. Consulte o histórico do pedido e dados de pagamentos.
4. Se o comprador afirma que pagou, mas o pedido ainda consta recebido, confira a transação na conta Asaas, a entrega/validação do webhook e, em **Meios de Pagamento → Últimas cobranças Asaas**, use **Conferir no Asaas** na cobrança pendente. Essa ação apenas consulta o provedor e aplica a confirmação, se existir; não cria nova cobrança.
5. Não altere manualmente o status para Pago sem confirmação autoritativa do gateway.
6. Se a confirmação existir no Asaas mas não aparecer na lista administrativa, verifique se o worker da fila (`php artisan queue:work`) e o agendador (`php artisan schedule:run`) estão rodando.

## Cancelamento e revisão

Em **Meios de Pagamento → Últimas cobranças Asaas** aparecem cobranças e sinalizações como **Requer revisão**. Para cobranças pendentes elegíveis com checkout identificado existem as ações **Conferir no Asaas** (consulta o status atual sem criar cobrança) e **Solicitar cancelamento** (pede o cancelamento remoto ao Asaas).

> **Solicitar cancelamento não significa cancelar instantaneamente nem liberar estoque/cupom.** O sistema aguarda confirmação definitiva do Asaas. **Cancelar um pedido não é automaticamente reembolso**. O estorno/reembolso, quando aplicável, deve ser tratado como procedimento financeiro próprio e confirmado no Asaas.

### Pré-venda paga em revisão

1. Em **Vendas → Pedidos**, abra o pedido e confira o aviso **Pré-venda em revisão financeira**. O recebimento do pagamento não autoriza a preparação, emissão de etiqueta, envio ou retirada enquanto a revisão estiver aberta.
2. Com a permissão **Configurações — Meios de pagamento (Asaas)**, use **Tentar recuperar capacidade** enquanto o pedido estiver em **Pedido recebido**. Nenhuma nova cobrança será feita. Se não houver unidades suficientes, o pedido continua em revisão.
3. Se a venda não puder ser atendida, use **Cancelar pedido**. A capacidade de uma pré-venda paga permanece retida até a conclusão da tratativa financeira. Confira também se há etiqueta ativa; o cancelamento comercial não cancela a etiqueta.
4. Após concluir a tratativa fora da loja, volte ao pedido cancelado, use **Registrar resolução financeira externa** e preencha **Referência externa** (por exemplo, o número do comprovante) e **Motivo**. Use a mesma permissão de pagamentos do passo 2. Não inclua dados de cartão, credenciais ou tokens. O registro libera a capacidade somente se não houve expedição e não há outra cobrança aprovada, pendente ou em revisão.

**Registrar a resolução não pede, executa nem confirma um estorno no Asaas.** Confira o resultado diretamente no meio de pagamento antes de comunicá-lo ao cliente.

## O que ainda não é equivalente a pagamento real?

- **Mercado Pago** aparece como desativado para novas compras, com registros/código anteriores preservados.
- **Efí** não está implementado nesta versão.
- Não confunda checkout simulado ou testes Sandbox com cobrança efetiva de produção.

## Teste mínimo antes de ativar cobranças reais

Valide pagamento aprovado, pagamento cancelado, expiração de checkout, duplicidade de notificação, recuperação após erro e bloqueio de pedidos sem pagamento. Não salve credenciais em notas públicas nem as envie por mensagens sem proteção.
ARTICLE_PAGAMENTOS_END,
            'painel' => <<<'ARTICLE_PAINEL_END'
## Como ler o Dashboard

O painel inicial consolida informações comerciais e operacionais da loja. Não é um extrato bancário nem um demonstrativo contábil completo.

### Indicadores comuns

- **Total de pedidos:** quantidade de compras registradas no período aplicável.
- **Faturamento pago:** indicadores calculados a partir de pedidos/pagamentos aprovados; isso não equivale ao saldo disponível no banco.
- **Ticket médio:** valor médio dos pedidos segundo o critério usado pelo widget.
- **Pedidos que exigem ação:** compras que ainda precisam de tratamento operacional, como pagamentos confirmados aguardando preparação.
- **Gráfico por status:** distribuição do andamento dos pedidos.
- **Entregues versus cancelados:** comparação de desfechos operacionais em seus respectivos períodos.
- **Produtos mais vendidos:** itens mais vendidos conforme pedidos aprovados no recorte considerado.
- **Aniversariantes do mês:** clientes que preencheram a data de nascimento, útil para ações de relacionamento.

## Rotina diária recomendada

1. Entre no painel e veja se existem **pedidos que exigem ação**.
2. Abra **[Pedidos Kanban](/admin/orders-kanban)** para visualizar as etapas operacionais.
3. Priorize pedidos **pagos** que ainda não foram para **preparação**.
4. Confira remessas com etiquetas pendentes, operações em verificação e entregas ainda sem confirmação.
5. Examine pagamentos **Requer revisão** em **[Meios de Pagamento](/admin/payment-methods)**.
6. Verifique mensagens de clientes e pedidos de **frete sob consulta** aguardando proposta.
7. Confira itens com baixo estoque e produtos desativados que precisem de atualização.
8. Avalie as métricas semanalmente, não apenas diariamente, evitando tirar conclusões de amostras pequenas.

## Como usar gráficos e valores corretamente

**Venda**, **cobrança aprovada**, **pedido enviado**, **lucro** e **dinheiro disponível na conta** são conceitos diferentes. O painel não conhece automaticamente suas despesas, impostos, custos totais, adiantamentos e extratos de liquidação. Consulte o banco, gateway e sua contabilidade para decisões financeiras.

## Aniversários e privacidade

Não é obrigatório o cliente informar sua data de nascimento. Se esse campo estiver vazio, ele não aparecerá no widget de aniversariantes. Utilize essas informações apenas para finalidades comerciais legítimas e sem expor dados pessoais em canais públicos.
ARTICLE_PAINEL_END,
            'pedidos' => <<<'ARTICLE_PEDIDOS_END'
## Onde acompanhar

Use **[Vendas → Pedidos](/admin/orders)** para ver detalhes, pagamento, valores, itens, endereço, cotação, rastreio e histórico. Use **[Pedidos Kanban](/admin/orders-kanban)** para acompanhar visualmente as etapas operacionais. Não arraste pedidos para status arbitrários: o sistema valida transições permitidas.

Para acompanhar lotes, filtre **Pré-venda → Com pré-venda** e use **Período de expedição da pré-venda** para recortar a lista pela data prevista no pedido. O filtro **Pré-venda com revisão financeira pendente** localiza os pedidos que ainda exigem conferência. Enquanto estiverem em análise, não confirme uma expedição nem peça ao cliente que pague novamente.

## Entenda os status — e quando mudar

| Status exibido | O que significa | Ação usual |
| --- | --- | --- |
| **Pedido recebido** | Pedido criado; pagamento ainda pode estar pendente. | Aguardar pagamento ou cotar o frete sob consulta. |
| **Pedido pago** | Pagamento aprovado/confirmado pela integração. | Clicar **Iniciar preparação**. |
| **Em preparação** | Separação, conferência e embalagem. | Preparar etiqueta/envio ou preparar retirada. |
| **Pronto para envio** | Etiquetas geradas; produto ainda não foi necessariamente postado. | Postar mercadorias; acompanhar confirmação da transportadora. |
| **Enviado** | Remessa postada/confirmada ou envio manual registrado. | Acompanhar transporte até entrega. |
| **Pronto para retirada** | Pedido preparado para o cliente buscar. | Entregar fisicamente e concluir. |
| **Entregue** | Entrega/retirada concluída. | Encerrar acompanhamento. |
| **Cancelado** | Venda encerrada dentro das regras de cancelamento. | Conferir separadamente reembolso e etiqueta, se houver. |

## Fluxo especial: frete sob consulta

Um pedido pode aparecer como **Pedido recebido** e com **Frete: A definir**. Isso não é erro e não significa que foi pago. O administrador informa o valor em **Informar cotação de entrega**; o total é atualizado no **mesmo pedido**. Em seguida, compartilha o link com o cliente (cópia, WhatsApp manual ou envio por e-mail com SMTP configurado).

O cliente aceita a proposta e é encaminhado ao checkout hospedado do Asaas. **Somente a confirmação do provedor** transforma o status comercial em **Pedido pago**. Quando a cobrança estiver pendente, **não altere o frete nem cancele comercialmente o pedido liberando estoque**; solicite o cancelamento da cobrança no Asaas e espere o webhook terminal.

Ações e estados detalhados, com exemplos, estão em **Frete sob consulta e negociação** nesta central de Ajuda.

## Fluxo normal de entrega automática

1. O cliente escolhe produto, endereço, frete e finaliza a compra.
2. O gateway processa a cobrança. O retorno do navegador **não basta** para confirmar pagamento: a integração recebe evento do provedor.
3. Quando aprovado, o pedido fica **Pedido pago**.
4. Clique em **Iniciar preparação** no pedido.
5. Confira itens/quantidades, embalagens e dados do remetente.
6. Clique em **Gerar etiqueta** e conclua as etapas do Melhor Envio, quando aplicável.
7. Com etiquetas geradas, o pedido fica **Pronto para envio**. **Imprima, fixe e poste** a encomenda.
8. O status **Enviado** depende da confirmação logística do provedor. Acompanhamento/rastreio atualiza a jornada.
9. A confirmação de entrega conclui o pedido.

## Fluxo de retirada no local

**Pedido recebido → Pedido pago → Em preparação → Pronto para retirada → Entregue**. Retirada não necessita gerar etiqueta nem código de rastreio. Só conclua como entregue depois de efetivamente entregar o item ao comprador.

## Fluxo de envio manual

Na etapa de preparação, a ação **Marcar enviado** solicita transportadora e permite código/link de rastreio quando disponíveis. Utilize-a **somente para serviço manual**, não para simular a confirmação de uma etiqueta automática.

## Cancelar pedido: o que acontece?

- O cancelamento comercial possui confirmação e motivo interno opcional, dentro dos status permitidos.
- **Cancelar pedido não estorna pagamento automaticamente.** Se já pagou, trate o reembolso também junto ao meio de pagamento e acompanhe seu processamento.
- **Cancelar pedido não cancela uma etiqueta automaticamente.** Se já há frete comprado, examine **Cancelar etiqueta** quando permitido.
- Não use cancelamento comum em pedido enviado/entregue; esses são estados terminais ou exigem outro fluxo comercial.

## Conferência do pedido

Abra o detalhe e confira: número, data, dados de contato, documento do comprador, endereço de entrega, produtos, variações, quantidades, preços, cupom/desconto, total, forma de entrega, pagamento, envios e histórico. O pedido registra valores e dados contratados no momento da compra; editar o produto posteriormente não reescreve o pedido antigo.

## Exemplo guiado: um pedido do começo ao fim

**Dia 1 — Cliente comprou e pagou:** abra **Pedidos**, selecione a compra e confira se o status realmente está **Pago**. Um pedido “Recebido” ainda pode estar aguardando confirmação; não envie sem confirmação financeira.

**Dia 1 — Preparação:** clique **Iniciar preparação**, se a ação estiver disponível. Separe os produtos, confira quantidade, variação e embalagem.

**Dia 1 — Etiqueta:** se o frete foi contratado por Melhor Envio, siga o assistente **Gerar etiqueta**. Informe NF-e ou declaração de conteúdo somente quando apropriado. Imprima o documento e fixe corretamente. Se o transporte for manual, siga o fluxo de envio manual. Se for retirada, prepare o pedido para o balcão.

**Dia 2 — Postagem:** entregue o pacote à transportadora ou ponto indicado, guarde o comprovante e acompanhe o rastreio. Não confunda a simples impressão da etiqueta com a postagem.

**Após a entrega:** acompanhe a confirmação do transporte. Se houver atraso, busque informações no serviço de entrega antes de alterar qualquer status.

### Checklist de conferência antes de preparar

- O pagamento está confirmado pelo sistema e, se necessário, pelo Asaas?
- O cliente informou dados de contato e endereço completo?
- Itens, quantidades e variações correspondem ao que foi comprado?
- O desconto e o frete constam do resumo do pedido?
- A embalagem e os documentos de transporte estão corretos?

### Pedido preso em uma etapa

Primeiro abra os detalhes e leia a mensagem de erro/histórico. Depois consulte o tutorial específico de **Pagamentos**, **Etiquetas** ou **Frete sob consulta**. **Nunca mude um status só para esconder uma falha de integração.**

## Pedidos feitos com cupons de influenciadores

Quando um cliente conclui uma compra com um cupom vinculado a um influenciador, o sistema registra a atribuição ao parceiro. Enquanto o pagamento não estiver confirmado, a comissão é **pendente**; depois da confirmação, aparece como **prevista**. A equipe Administradora faz a aprovação e o repasse manual, em **Vendas → Comissões de influenciadores**. O pedido continua seguindo os status operacionais normais. Consulte **[Influenciadores, cupons e comissões](/admin/ajuda?topico=influenciadores)**.
ARTICLE_PEDIDOS_END,
            'pos-venda' => <<<'ARTICLE_POS_VENDA_END'
## O pós-venda começa antes de marcar um pedido como entregue

Depois de confirmar o pagamento, a equipe deve preparar, conferir, enviar e acompanhar o pedido. **Concluir a venda no painel não garante que o cliente recebeu o produto correto**, por isso mantenha uma rotina de conferência e atendimento.

## Cliente informa que pagou, mas pedido continua recebido

1. Abra o pedido em **[Vendas → Pedidos](/admin/orders)** e confira número, documento, total e data.
2. Consulte a cobrança correspondente na **[configuração de pagamentos](/admin/payment-methods)** e no painel do Asaas.
3. Confirme se o ambiente é o mesmo: Sandbox não equivale a Produção.
4. Se o Asaas indicar pagamento e o SABA não, **não force a mudança de status**. Solicite revisão do webhook pelo responsável técnico.
5. Evite iniciar separação, compra de frete ou envio até esclarecer a aprovação do pagamento.

## Pedido cancelado: o dinheiro foi devolvido?

**Não necessariamente.** O status comercial **Cancelado** indica o encerramento do pedido no SABA. Ele **não é comprovante de estorno** no banco ou no Asaas.

1. Verifique no pedido o status do pagamento e o motivo do cancelamento.
2. Se a cobrança foi paga, consulte no Asaas quais operações de estorno estão disponíveis para o método utilizado.
3. Execute e acompanhe o procedimento financeiro na plataforma apropriada, conforme sua política e legislação aplicável.
4. Registre internamente a data, o valor, o comprovante e o andamento do estorno.
5. Confirme ao cliente somente depois de verificar o resultado real do provedor; prazos de devolução variam por método de pagamento.

> Não faça uma segunda cobrança para “compensar” uma cobrança anterior sem diagnóstico. Não presuma que cancelar o pedido estorna automaticamente o cartão ou Pix.

## Cliente quer cancelar depois que a etiqueta foi comprada

1. Abra o pedido e verifique se existe **etiqueta** associada.
2. Consulte as ações **Verificar envio** e **Cancelar etiqueta**, conforme disponíveis no caso concreto.
3. Se o pacote já foi postado ou a etiqueta está em fase não cancelável, a logística pode exigir outro procedimento com o provedor.
4. Confirme separadamente o cancelamento comercial, a situação do frete e o eventual reembolso do cliente.
5. Guarde protocolos do transportador e do gateway.

**Cancelar pedido, cancelar etiqueta e reembolsar pagamento são três operações diferentes.** Uma não deve ser inferida da outra.

## Produto com defeito, troca ou devolução

Esta versão do SABA **não apresenta um fluxo completo de RMA/devolução e troca com etiqueta reversa automática** no painel. Por isso:

1. Localize o pedido original e confira o item exato, variação e data.
2. Registre o motivo relatado pelo cliente, evidências e condições de recebimento, usando o procedimento interno autorizado.
3. Verifique a política aplicável e os direitos do consumidor; não prometa prazos fora das regras vigentes.
4. Avalie a logística reversa e a disponibilidade de troca com o transportador e o responsável comercial.
5. Se for necessário estorno ou cobrança adicional, trate diretamente no provedor financeiro, sem alterar o valor histórico do pedido.
6. Não marque o pedido original como “cancelado” ou “entregue” apenas para simular um processo de troca.

## Encomenda extraviada ou sem atualização

- Confirme o **código de rastreio** e consulte a transportadora/Melhor Envio.
- Verifique se a encomenda foi realmente **postada**: etiqueta impressa não significa pacote coletado.
- Abra solicitação com a transportadora dentro dos prazos e mantenha o cliente informado.
- Evite gerar outra etiqueta para o mesmo pacote antes de entender o status da primeira.
- Encaminhe decisões comerciais de reenvio ou reembolso ao responsável pela operação.

## Checklist para encerrar o atendimento

- [ ] Pedido e documento do cliente foram confirmados.
- [ ] Status no SABA foi confrontado com gateway e transportadora.
- [ ] Cliente recebeu orientação clara, sem promessa de reembolso ou entrega não confirmados.
- [ ] Operações adicionais foram registradas internamente.
- [ ] Evidências necessárias foram preservadas com acesso restrito.
ARTICLE_POS_VENDA_END,
            'primeiros-passos' => <<<'ARTICLE_PRIMEIROS_PASSOS_END'
## Para que serve este painel?

O painel é o centro de operação da sua loja: **Catálogo** organiza produtos, **Conteúdo** gerencia o blog, **Vendas** acompanha clientes, cupons e pedidos, **Configurações** cuida de identidade da loja, banners, frete, pagamentos e IA. **Ajuda** reúne os procedimentos de uso. O painel não é um sistema de emissão de notas fiscais nem substitui o financeiro da sua empresa.

## Ordem recomendada para abrir a loja

1. Vá a **Configurações → Configurações da loja** e preencha nome comercial, contato, WhatsApp, endereço e **CEP de origem do frete**. Confira CNPJ, razão social e dados de remetente.
2. Na mesma página, envie seu logotipo e ajuste cores, se desejar. As cores mudam o **site**, não a área administrativa.
3. Vá a **Catálogo → Categorias** e crie suas categorias antes de cadastrar os produtos.
4. Em **Catálogo → Produtos**, inclua pelo menos um produto completo: título, categoria, preço de venda, disponibilidade, fotos, peso e todas as dimensões da embalagem.
5. Em **Configurações → Banners**, publique uma imagem para a página inicial, se desejar.
6. Em **Configurações → Meios de Entrega**, configure **Melhor Envio** e/ou **retirada na loja**. Use o Sandbox até validar o fluxo de frete.
7. Em **Configurações → Meios de Pagamento**, conecte e teste a conta **Asaas**. Teste em Sandbox antes de habilitar cobranças reais.
8. Faça uma compra completa de teste: produto → carrinho → endereço → frete → checkout → recebimento de pagamento → preparação → envio/retirada → entrega.
9. Confira na loja pública as páginas de produto, carrinho, contato e seus dados comerciais.

### Onde encontro cada coisa?

| Quero fazer... | Acesse |
| --- | --- |
| Criar categoria | [Catálogo → Categorias](/admin/categories) |
| Cadastrar, editar ou consultar produto | [Catálogo → Produtos](/admin/products) |
| Criar banner | [Configurações → Banners](/admin/banners) |
| Alterar logo, cores, dados e blog | [Configurações da loja](/admin/store-settings) |
| Criar cupom | [Vendas → Cupons de desconto](/admin/coupons) |
| Escrever conteúdo | [Conteúdo → Postagens do blog](/admin/blog-posts) |
| Listar pedidos | [Vendas → Pedidos](/admin/orders) |
| Acompanhar por colunas | [Vendas → Pedidos Kanban](/admin/orders-kanban) |
| Configurar frete | [Meios de Entrega](/admin/shipping-methods) |
| Configurar pagamento | [Meios de Pagamento](/admin/payment-methods) |
| Ativar IA | [Inteligência Artificial](/admin/ai-settings) |

> **Atenção:** o visual da loja (template 1 ou 2) é selecionado pela equipe técnica, fora do painel. O lojista pode alterar sua marca e cores, mas não trocar o template.

## Três conceitos que evitam erros

- **Salvar não é necessariamente publicar.** Um produto inativo, cupom inativo ou artigo em rascunho continua no painel, mas não fica disponível para compras ou leitura pública.
- **Pedido pago não significa pedido enviado.** A aprovação do pagamento, a preparação da mercadoria, a geração de etiqueta e a postagem são etapas diferentes.
- **Conta de testes não é conta real.** Sandbox de Asaas e Melhor Envio usa credenciais próprias; valide as integrações antes de ativar produção.

## Quando pedir suporte técnico?

Procure o responsável técnico se aparecer falha de servidor (erro 500), suspeita de webhook não recebido, cobrança duplicada, etiqueta paga com resultado incerto, perda de acesso administrativo ou necessidade de alterar o template. Para erros de cadastro, consulte primeiro a seção correspondente deste manual.
ARTICLE_PRIMEIROS_PASSOS_END,
            'problemas' => <<<'ARTICLE_PROBLEMAS_END'
## Antes de procurar suporte: diagnóstico rápido

### Produto cadastrado não aparece na loja

1. Confira o produto **Ativo**.
2. Confira a **categoria** ativa e correta.
3. Confirme que o produto não está **Indisponível**.
4. Abra a URL do produto diretamente ou faça uma busca pelo nome/SKU.
5. Caso esteja em promoção, confirme preço promocional válido (maior que zero e inferior ao normal).

### Foto não aparece

- Confira extensão JPG, PNG ou WebP e tamanho de até 5 MB.
- Verifique se a associação de imagem foi salva e se existe foto principal.
- Se várias imagens de toda a loja não aparecem, o armazenamento público pode precisar de ajuste técnico (`storage:link`, permissões ou servidor web). Não mova imagens manualmente para lugares desconhecidos.

### Banner não aparece ou parece “cortado”

- Confira **Ativo**, início/fim e link de mídia.
- Refaça arte de desktop em proporção horizontal recomendada (referência 1600×600), e use imagem mobile adaptada.
- O sistema não exige medidas exatas; altere a composição da arte quando a proporção não corresponder à área de exibição.

### Frete retorna indisponível

1. Confira **CEP de origem** da loja e CEP de destino.
2. Confira **peso em kg** e as três dimensões em cm.
3. Verifique se o serviço/transportadora está habilitado e atendendo a região.
4. Se o item for muito grande, veja restrições de tamanho e peso.
5. Use frete sob consulta, quando oferecido, sem inventar valor de frete nem medidas.

### Cupom não funciona

- Confira código, datas, ativo, limite e subtotal mínimo.
- Veja se a categoria/produto está contemplado e se itens promocionais são permitidos.
- Verifique se o CPF/CNPJ já usou o cupom ou possui reserva pendente.
- Não altere tabelas de cupons diretamente para liberar uso.

### Pagamento consta pendente, mas cliente pagou

1. Consulte a cobrança no painel **Asaas**.
2. Confira **Meios de Pagamento → Últimas cobranças** e o status do pedido.
3. Confira se a URL e token de webhook estão corretos, além do ambiente Sandbox/Produção.
4. **Não marque como pago manualmente** apenas com foto de comprovante: solicite diagnóstico técnico da confirmação.

### Etiqueta não foi gerada

- Confira pedido pago, modo de frete, documento fiscal/de conteúdo, chave de NF-e e medidas.
- Rejeição 422 exige correção dos dados indicados.
- Compra de resultado incerto exige **Verificar envio** antes de qualquer nova tentativa.
- Em Sandbox, algumas impressões/formatos podem não estar disponíveis.

### IA apresenta erro

- Faça **Salvar e testar conexão** na página de IA.
- Confira chave, modelo, ativação e limite mensal interno.
- Se a resposta estiver ruim, forneça dados técnicos melhores e revise manualmente.

### Blog ou seção “Últimas do Blog” não aparece

- Em **Configurações da loja → Blog**, ative o blog.
- Ative separadamente **Exibir “Últimas do Blog”**.
- Confirme que existem artigos com status publicado e data válida.

### Trocar o visual do template

O administrador **não troca templates**. Ele altera logo e cores em Configurações da loja. Para mudar o template inteiro, fale com a equipe técnica da instalação.

## Quando a situação exige suporte técnico

- Erros HTTP 500, páginas em branco, arquivos internos expostos.
- Cobrança/estorno duplicado, webhook suspeito ou pedido marcado pago incorretamente.
- Resultado incerto de compra de etiqueta ainda não resolvido por **Verificar envio**.
- Inconsistência de estoque, documento fiscal incorreto ou violação de autorização de dados.
- Ambiente de testes ligado em loja que deveria cobrar de verdade.

Guarde número do pedido, data/hora, tela da operação e mensagem de erro **sem expor chaves, senhas, tokens ou documentos completos**.

### Logo nova faz upload, mas abre 404 após copiar o sistema para outra loja

Isso pode acontecer quando `public/storage` ficou apontando para o diretório da instalação antiga ou quando o servidor não publica os arquivos desse diretório.

1. Confirme que o técnico configurou o domínio correto em `APP_URL` e que o endereço da loja aponta para a pasta `public` do seu próprio projeto.
2. Peça que o técnico execute `php artisan loja:diagnosticar` **na pasta de cada loja** e compare os resultados. O comando é somente leitura.
3. O arquivo precisa existir em `storage/app/public/store/branding` e ser acessível pelo link `public/storage` **da mesma loja**.
4. Não apague a pasta de imagens. Se o problema for um link simbólico antigo, remova somente o link após confirmar seu destino e refaça-o com `php artisan storage:link`.
5. Depois da correção, atualize a página forçando a recarga. Caso persista, o servidor pode estar bloqueando o acesso a links simbólicos.

### Admin retorna 403 depois de criar uma segunda loja

O erro 403 é uma **negação de acesso**, não um erro da logo. No sistema atual, somente usuários associados a grupos administrativos podem entrar no `/admin`.

1. Primeiro, faça login novamente em uma janela privativa, no domínio correto.
2. Solicite ao técnico uma comparação dos arquivos `.env` **sem revelar senhas**: as duas lojas devem possuir `APP_URL`, banco e cookie de sessão adequados a cada instalação.
3. Execute `php artisan loja:diagnosticar` nas duas pastas. Verifique se o grupo Administrador existe e se há contas sem grupo.
4. Se o usuário estiver sem grupo, somente o responsável técnico deve restaurar o grupo correto da conta legítima, depois de conferir o banco. Não desligue a proteção do Filament para contornar o erro.
5. **Não execute `migrate:fresh` nem `key:generate` como tentativa de correção**: podem causar perda de dados ou invalidar credenciais criptografadas.

### Como o responsável técnico atualiza uma loja sem apagar os dados de outra?

Para quem mantém várias instalações deste e-commerce, existe o comando seguro `php artisan project:clone`. Ele substitui a cópia manual de uma pasta inteira com `cp -R`, que pode sobrescrever logos, arquivos e sessões de outra empresa.

1. O responsável técnico entra **na pasta que contém a versão atualizada** do e-commerce.
2. Para conferir o que mudaria, usa `php artisan project:clone ../pasta-da-outra-loja/ --dry-run`.
3. Para aplicar, executa `php artisan project:clone ../pasta-da-outra-loja/`.
4. O comando mantém o `.env`, as imagens enviadas, os backups, a pasta de dependências e o banco da outra loja. Se encontrar um link antigo em `public/storage`, corrige o link para apontar para os uploads **daquela própria instalação**, sem excluir imagens.
5. O comando cria backup dos arquivos de código substituídos e tenta limpar o cache da loja atualizada.
6. Se houver migrations ou dependências diferentes, o responsável técnico recebe um aviso para aplicar os passos necessários no **destino**. Isso não é feito automaticamente, pois exige revisão e backup do banco.

**Atenção:** este procedimento é para quem administra o **servidor**; o lojista não precisa rodar comandos para usar o catálogo, o checkout ou o painel. Uma loja nova ainda precisa ter `.env`, banco, domínio e configurações próprios. Nunca copie chaves de pagamento ou a chave de aplicação de outro cliente. Consulte o arquivo `CLONAR-LOJAS-LEIA-ME.md` entregue com o projeto para todos os cuidados.
ARTICLE_PROBLEMAS_END,
            'produtos' => <<<'ARTICLE_PRODUTOS_END'
## Como cadastrar um produto na loja

Este tutorial mostra o cadastro **do começo ao fim**, inclusive as **variações simplificadas**. Não importa o que sua loja vende: equipamentos, cosméticos, alimentos, roupas, peças, ferramentas ou outro tipo de produto. Os nomes das opções são definidos por você.

Para começar, abra **[Catálogo → Produtos](/admin/products)** e clique em **Novo produto**. Você pode voltar a editar depois; o importante é conferir todos os dados antes de disponibilizar a venda.

## Antes de começar: o que separar

Tenha em mãos o nome, a categoria, fotos, preço real, disponibilidade, quantidade em estoque (se houver controle), peso e medidas **do pacote pronto para envio**. Se o cliente precisa escolher alguma opção, anote os valores possíveis. Por exemplo: Voltagem 110 V ou 220 V, Volume 500 ml ou 1 L, Modelo A ou B.

**Dica:** se a categoria ainda não existe, crie primeiro em **[Catálogo → Categorias](/admin/categories)**. O produto precisa estar vinculado a uma categoria.

## Passo 1 — Informações do produto

Na seção **Informações**, preencha:

1. **Nome:** escreva o que o comprador receberá. Exemplo: “Furadeira de impacto 650 W”. Evite títulos vagos como “Produto novo”.
2. **Slug:** é a parte do endereço da página do produto. Pode ficar vazio na criação; o sistema gera um endereço a partir do nome. Evite alterar o slug depois de divulgar o link.
3. **SKU:** código interno de identificação, opcional. Se usado, precisa ser diferente do SKU de outros produtos. Exemplo: `FUR-650-001`.
4. **Categoria:** selecione uma categoria cadastrada. O campo permite pesquisar pelo nome.
5. **Descrição curta:** explique em poucas frases o que é o produto e seu principal uso.
6. **Descrição:** detalhe materiais, medidas do produto, o que acompanha a embalagem, modo de uso, compatibilidade e cuidados. Use os botões do editor para **títulos, negrito, listas e links**.

**Atenção:** especificações técnicas devem ser verdadeiras. Não diga que um produto é bivolt se o fabricante não informa isso. O editor aceita formatação, mas não scripts nem anexos inseridos no texto.

### Exemplo de descrição

**Nome:** Garrafa térmica 1 litro.

**Descrição curta:** Garrafa térmica para armazenar bebidas quentes ou frias, com capacidade de 1 litro.

**Descrição completa:** Material, instruções de limpeza, dimensões do produto, prazo de garantia e conteúdo da embalagem — **somente se essas informações estiverem confirmadas**.

## Passo 2 — SEO (opcional)

SEO ajuda os buscadores a entenderem sua página.

- **Título SEO:** título exibido, quando aplicável, nos resultados de busca. Procure ser claro; cerca de 60 caracteres é uma referência, não uma obrigação.
- **Descrição SEO:** resumo da página para os buscadores. Cerca de 160 caracteres costuma funcionar bem.

Se deixar esses campos vazios, o site utiliza informações do próprio cadastro. Não é necessário preencher SEO para concluir o produto.

## Passo 3 — Fotos e vídeo

Na seção **Mídia**:

1. Clique em **Adicionar fotos**.
2. Selecione uma ou mais imagens em **JPG, PNG ou WebP**, com até **5 MB por foto**.
3. Salve o produto para adicionar as imagens à galeria. A primeira foto enviada vira a principal inicialmente.
4. Quando estiver **editando** um produto salvo, encontre a **Galeria de fotos** para usar **Definir principal**, **Alterar ordem** ou excluir uma foto da galeria.
5. Se existir um vídeo demonstrativo, coloque a URL do **YouTube** em **Vídeo demonstrativo do YouTube**. É opcional.

Use fotos reais e legíveis. Se mostrar acessórios que não acompanham o produto, deixe isso claro na descrição. Para fotos aparecerem publicamente, o armazenamento público da instalação precisa estar corretamente configurado.

## Passo 4 — Preços e promoção

Na seção **Comercial**, informe:

| Campo | O que significa | Exemplo |
| --- | --- | --- |
| Preço de custo | Quanto custa à loja; uso interno, não mostrado ao comprador. É obrigatório preencher, podendo ser zero se não há custo controlado. | R$ 70,00 |
| Preço de venda | Valor normal cobrado do cliente. Deve ser maior que zero. | R$ 120,00 |
| Preço promocional | Opcional. **Deixe vazio ou 0,00 para não ter promoção.** Se houver oferta, ela deve ser menor que o preço de venda. | R$ 99,90 |

Os campos de dinheiro utilizam entrada em **centavos**: ao digitar `9990`, confira se aparece **R$ 99,90**. Antes de salvar, confira a formatação na tela.

**Para retirar uma promoção:** apague o valor do campo Preço promocional ou informe `0,00` e clique em Salvar. O produto será vendido pelo preço normal. Isso também funciona no campo promocional próprio de cada combinação.

**Promoção não é cupom:** um preço promocional aparece no anúncio do produto; um cupom é um código aplicado no checkout e tem regras próprias.

## Passo 5 — Variações do produto (quando o cliente precisa escolher)

Este é o fluxo simplificado do cadastro, semelhante à ideia de opções e combinações da Shopee. **Não está limitado a Cor ou Tamanho.** Você define livremente os nomes das características e os valores.

**Quando usar?** Use variações quando o mesmo produto é vendido com escolhas diferentes, como **Voltagem**, **Capacidade**, **Fragrância**, **Material**, **Modelo**, **Acabamento**, **Peso da opção**, **Quantidade por pacote** ou outras.

**Quando não usar?** Se o produto é vendido em uma única configuração — por exemplo, uma furadeira que existe somente em 220 V —, informe essa característica na descrição e deixe a seção de variações vazia.

### Etapa A — Cadastrar as características e os valores

1. Abra **Variações do produto**.
2. Clique em **Adicionar característica**.
3. Em **Nome da característica**, digite o que o comprador escolherá: por exemplo, `Voltagem`.
4. Em **Valores**, digite `110 V` e pressione **Enter**; depois `220 V` e **Enter** novamente.
5. Se houver outra escolha, clique em **Adicionar característica** de novo. Exemplo: `Capacidade`, com valores `3 L` e `5 L`.

### Como retirar todas as variações e vender como produto simples

1. No produto, abra **Variações do produto**.
2. Clique em **Remover todas as variações** e confirme. Isso limpa as características e a tabela da tela. Como alternativa, remova a última característica e clique **Gerar / atualizar combinações**.
3. Confira o **Preço de venda** e o **Estoque** gerais, que passarão a valer para o produto sem opções.
4. Clique em **Salvar**. Só então as opções antigas deixam de ser oferecidas na loja.
5. Abra a página pública do produto e confira se aparece **Adicionar ao carrinho** sem pedir seleção.

As combinações antigas são **desativadas**, e o histórico de pedidos permanece disponível. Se existir **reserva ativa em um pedido**, o sistema não permitirá retirar essa combinação; primeiro resolva o pedido ou aguarde a liberação da reserva. Não é necessário excluir o produto inteiro.

### Etapa B — Gerar automaticamente as combinações

Clique em **2. Gerar / atualizar combinações**. No exemplo, o sistema cria quatro linhas:

| Combinação | Preço próprio | Estoque | SKU |
| --- | --- | --- | --- |
| 110 V / 3 L | opcional | opcional | opcional |
| 110 V / 5 L | opcional | opcional | opcional |
| 220 V / 3 L | opcional | opcional | opcional |
| 220 V / 5 L | opcional | opcional | opcional |

O botão **Gerar / atualizar combinações** prepara a tabela, **mas ainda não salva o produto**.

### Etapa C — Definir preço, estoque e SKU

Na tabela **3. Preço, estoque e SKU de cada opção**:

- **Combinação:** mostra automaticamente a escolha do comprador; não é necessário escrever uma por uma.
- **Preço próprio:** deixe vazio para usar o preço geral do produto; preencha se aquela combinação tiver preço diferente.
- **Estoque:** deixe vazio para usar o estoque geral **compartilhado** do produto; preencha uma quantidade se a combinação tiver estoque próprio. **0 significa sem estoque**, não “sem controle”.
- **SKU:** código opcional da combinação, útil para separar versões na separação do pedido.
- **Ativa:** desligue para impedir a venda daquela combinação específica.

**Atenção ao estoque compartilhado:** se o produto tem 10 unidades no estoque geral, duas variações com estoque vazio **compartilham as mesmas 10 unidades**. Não são 10 unidades para cada uma.

### Preencher vários preços ou estoques de uma vez

Se várias linhas terão o mesmo preço ou estoque, clique em **Aplicar preço / estoque a todos**. Informe somente os campos que deseja preencher e confirme.

- Esse comando **preenche todas as combinações** que aparecem na tabela. Revise antes de salvar.
- Deixe um campo vazio na ação para **não alterar** aquele dado.
- Ao aplicar um **novo preço próprio a todas**, eventuais promoções próprias anteriores das combinações são removidas; revise descontos depois.

### Promoção e embalagem específicas de uma combinação

Em uma linha, abra o ícone de **ajustes/detalhes**:

- **Preço promocional próprio:** opcional, deve ser menor que o preço válido daquela combinação.
- **Peso, Altura, Largura e Comprimento:** preencha **os quatro juntos**, apenas se aquela combinação for enviada em uma embalagem diferente. Se não precisar, deixe **todos vazios** para usar as medidas gerais do produto.

Se houver preço próprio, a combinação não herda automaticamente a promoção geral. Confira o preço final mostrado na página pública.

### Exemplo para outros segmentos

| Produto | Características | Resultado |
| --- | --- | --- |
| Ferramenta elétrica | Voltagem: 110 V, 220 V; Potência: 500 W, 800 W | 4 combinações |
| Creme cosmético | Fragrância: Lavanda, Neutra; Volume: 200 ml, 500 ml | 4 combinações |
| Conector industrial | Material: Aço, Inox; Rosca: 1/4, 1/2 | 4 combinações |
| Alimento embalado | Peso: 250 g, 500 g, 1 kg | 3 combinações |
| Camiseta | Tamanho: P, M, G; Cor: Preto, Branco | 6 combinações |

Os exemplos são ilustrativos. **Você pode inventar qualquer nome de característica necessário ao catálogo**, desde que represente uma escolha real de compra.

### Limites e alterações posteriores

O editor aceita até **5 características** e até **150 combinações** por produto. Cada nome/valor pode ter até **120 caracteres**.

Ao editar valores já cadastrados:

1. Altere os valores na parte superior.
2. Clique novamente em **Gerar / atualizar combinações**.
3. Confira a tabela antes de salvar. As combinações que continuam iguais preservam seus dados existentes; combinações que saem do conjunto podem ser **desativadas**.
4. Se houver combinação reservada em um pedido, algumas alterações serão bloqueadas para proteger a compra em andamento.
5. Clique em **Salvar**.

**Se aparecer um aviso para gerar as combinações:** você mudou características ou valores, mas ainda não atualizou a tabela. Clique no botão **Gerar / atualizar combinações** antes de salvar.

Para mais exemplos e regras, consulte **[Variações, medidas e estoque](/admin/ajuda?topico=variacoes)**.

## Passo 6 — Tabela de medidas do produto (opcional)

Use a seção **Tabela de medidas (opcional)** quando o comprador precisar consultar medidas por tamanho. Ela é independente das variações, dos SKUs, dos preços e do estoque. Escolha uma das três modalidades:

- **Sem tabela de medidas:** não mostra uma tabela na página do produto.
- **Tabela personalizada:** este produto guarda e edita sua própria tabela.
- **Tabela reutilizável:** selecione uma tabela cadastrada em **[Catálogo → Tabelas de medidas](/admin/size-guides)**. Alterações nessa tabela aparecem em todos os produtos vinculados.

Para uma tabela personalizada, preencha os dados abaixo. Você também pode **Salvar tabela personalizada como reutilizável** para dar um nome e compartilhá-la com outros produtos. Na modalidade reutilizável, **Cadastrar nova tabela reutilizável** cria uma tabela sem sair do produto.

1. Em **O que as medidas representam**, escolha **Medidas da peça** para dimensões do produto pronto ou **Medidas corporais** para dimensões do corpo.
2. Em **Como medir**, explique o método quando isso ajudar. Por exemplo, uma peça pode ser medida estendida sobre uma superfície plana, se esse for o método confirmado para ela.
3. Em **Tolerância informada pelo fabricante**, informe centímetros somente quando o fabricante ou fornecedor tiver confirmado esse valor. Deixe vazio quando não houver tolerância conhecida.
4. Em **Tamanhos e medidas**, clique em **Adicionar tamanho**, escreva o tamanho e adicione uma ou mais medidas com nome e valor em centímetros. Repita para cada tamanho.
5. Clique em **Salvar**. Ao editar uma tabela reutilizável no cadastro próprio, a mudança é compartilhada com os produtos vinculados.

Ao trocar uma personalizada por uma reutilizável, confirme a substituição: o conteúdo personalizado atual será substituído pela tabela escolhida. Para sair de uma tabela reutilizável e manter as medidas, use **Desvincular e editar cópia personalizada**; o formulário copia a versão atual antes de desvincular. A opção **Sem tabela de medidas** pede confirmação e remove a tabela deste produto quando salvar. Essas ações não excluem tabelas reutilizáveis.

Na página do produto, **Tabela de medidas** aparece recolhida perto das opções de compra. O comprador pode abri-la por teclado ou toque; em telas estreitas, a tabela pode ser deslizada dentro da própria área sem alargar a página. O link não aparece quando não há uma tabela válida.

**Erros comuns:** cada tamanho precisa ter pelo menos uma medida; os valores devem ser maiores que zero e ter no máximo duas casas decimais; não repita o mesmo tamanho nem o nome de uma medida na mesma linha. Não confunda medidas da peça com medidas corporais e não publique números estimados. Produtos sem tamanho ou sem dados confirmados podem deixar toda a seção vazia.

Veja o passo a passo do cadastro compartilhado em **[Tabelas de medidas reutilizáveis](/admin/ajuda?topico=tabelas-de-medidas)**.

## Passo 7 — Disponibilidade e estoque geral

Na seção **Disponibilidade**:

- **Disponibilidade imediata:** produto para venda com entrega conforme estoque e frete.
- **Sob encomenda:** exige prazo efetivo maior que zero. Sem ele, o produto não pode ser comprado, mesmo se já estiver em um carrinho.
- **Indisponível:** não permite comprar enquanto estiver nessa condição.
- **Pré-venda:** vende durante um período definido, para expedição em data prevista. O limite da pré-venda é separado do estoque físico.
- **Em breve:** mantém o produto ativo, público e acessível pela página, mas não permite compra. A loja mostra “Lançamento em breve”, mantém preço e variações informativas visíveis e não cria estoque nem reserva. A seleção de variação não é necessária para consultar a página; cotação pelo WhatsApp também fica oculta enquanto estiver Em breve. Para abrir a venda, edite a disponibilidade para **Disponibilidade imediata** ou **Sob encomenda** somente quando o produto puder ser comercializado.

### Cadastrar uma pré-venda

1. Em **Catálogo → Produtos**, crie ou edite o produto. Em **Disponibilidade**, selecione **Pré-venda**.
2. Informe a **Data prevista de expedição**. Se quiser delimitar a venda, preencha **Início da pré-venda** e/ou **Fim da pré-venda** no fuso exibido. Quando ambos forem preenchidos, o fim deve ser posterior ao início. A expedição não inclui o prazo da transportadora.
3. Informe o **Limite de unidades da pré-venda** para o lote (por exemplo, 40 unidades no total, somando tamanhos e cores). Só marque **Pré-venda sem limite de unidades** quando a loja puder atender sem limite. Não use o campo Estoque para controlar esse lote.
4. Confira preço, variações e embalagem. Salve e confira a página pública: ela mostra o período e a data prevista, sem exibir estoque físico nem oferecer cotação do produto pelo WhatsApp. Fora da janela ou se o lote acabar, o produto não pode ser adicionado ao carrinho.

### Prazo de preparação

1. Em **Configurações → Configurações da loja → Frete**, informe o prazo padrão em dias úteis após a confirmação do pagamento, se houver um prazo comum.
2. No produto, em **Disponibilidade**, preencha **Prazo individual de preparação** quando precisar substituir o padrão. Em branco herda; `0` significa sem preparação adicional, não ausência de configuração.
3. Salve e confira a página e o checkout. O transporte começa depois da preparação; a loja envia os itens juntos, usando o maior prazo de preparação conhecido quando todos estão configurados. Pedidos existentes conservam o prazo anterior.

Pedidos com preparação positiva ou pré-venda só oferecem entrega, inclusive sob consulta. Não informe zero apenas para liberar retirada. Lojas que não usam retirada podem desativá-la em **Configurações → Meios de Entrega**.

### Interessados no lançamento

1. No produto **Em breve**, verifique o formulário **Avise-me no lançamento** e o link da política de privacidade. Publique o texto aprovado e valide o e-mail e a fila em homologação antes de captar contatos.
2. Em **Catálogo → Interessados no lançamento**, pesquise ou filtre por produto e estado. A paginação mostra a contagem para o filtro. Apenas o administrador ou um grupo com a permissão de interessados pode consultar, exportar, cancelar ou notificar.
3. Quando o produto estiver comprável, clique em **Notificar lançamento**, selecione o produto e confirme. O envio não acontece ao mudar a disponibilidade. **Aceito pelo transporte** não significa entregue.
4. Antes de tentar falhas novamente, confira o provedor. Um registro parado em **Em processamento** exige suporte técnico; não tente reenviar sem esclarecer o primeiro resultado. Para cancelar antes do envio, confirme a identidade do solicitante pelo atendimento e use **Cancelar solicitação**. O próprio e-mail também contém um link de cancelamento.
5. Se precisar exportar o resultado filtrado, use **Exportar resultados (CSV)**. Restrinja acesso e descarte a cópia conforme a política interna; não use a lista para campanhas.
- **Estoque:** quantidade geral do produto. Se não houver controle de saldo, o campo pode ficar vazio; isso não é o mesmo que informar zero.

**Se você usa variações:** o estoque geral pode ser compartilhado pelas combinações cujo campo Estoque esteja vazio. Não confunda estoque geral com estoque individual de cada combinação.

## Passo 8 — Dados para entrega (frete)

Na seção **Dados para entrega**, preencha o peso e as dimensões da **unidade embalada para envio**:

- **Peso embalado:** em **quilogramas (kg)**. Exemplo: para 1 kg e 250 g, informe `1,250`, conforme o formato aceito pelo campo.
- **Altura da embalagem:** em **centímetros (cm)**.
- **Largura da embalagem:** em **centímetros (cm)**.
- **Comprimento da embalagem:** em **centímetros (cm)**.

Não use apenas as dimensões do produto fora da caixa. O sistema e as transportadoras precisam das **medidas reais do pacote**. Dados ausentes ou incorretos podem impedir a cotação automática ou produzir um frete errado.

**Se uma variação usa embalagem diferente**, preencha os quatro campos dela nos detalhes da combinação; caso contrário, as medidas gerais serão usadas.

## Passo 9 — Publicação

Na seção **Publicação**, confira:

- **Ativo:** habilita a exibição pública do produto. Deixe desligado enquanto o cadastro ainda não estiver pronto.
- **Produto em destaque:** permite aparecer nas vitrines de destaque da loja.
- **Permitir cotação pelo WhatsApp:** mostra a opção de contato comercial, conforme as configurações de WhatsApp da loja.

Clique em **Salvar**. Se acabou de criar o produto, a tela abrirá a edição para você poder organizar a galeria e continuar o cadastro.

## Assistente de IA — como melhorar os textos

Nas telas de criação e edição, use o botão **Assistente de IA**, no topo da página.

1. Informe os dados verdadeiros que você já conhece sobre o produto.
2. Peça, por exemplo: *“Melhore a descrição desta furadeira. Ela tem potência de 650 W e é vendida em 110 V e 220 V. Não invente dados técnicos.”*
3. Leia as sugestões de **nome, descrição curta, descrição, SEO e categoria**.
4. Selecione somente os campos que deseja aplicar.
5. Confira o texto no formulário e **clique em Salvar**. A IA não salva nem publica sozinha.

A IA **não deve definir preço, custo, estoque, SKU, peso, dimensões ou especificações não fornecidas**. O administrador configura a integração com Groq; o operador autorizado apenas utiliza a ferramenta. Saiba mais em **[Inteligência Artificial](/admin/ajuda?topico=inteligencia-artificial)**.

## Exemplos de cadastro completo

### Exemplo A — Produto sem variações

Uma **espátula de aço de 20 cm**, vendida somente nesse tamanho:

1. Cadastre nome, categoria, fotos e descrição.
2. Informe custo, preço de venda, disponibilidade, estoque e medidas da embalagem.
3. **Deixe Variações do produto vazia**: o comprador não precisa escolher outra versão.
4. Confira Ativo e salve.

### Exemplo B — Produto com variações

Uma **máquina** disponível em 110 V e 220 V:

1. Cadastre o produto principal e o preço geral.
2. Em **Variações do produto**, adicione **Voltagem** com `110 V` e `220 V`.
3. Clique em **Gerar / atualizar combinações**.
4. Se a versão 220 V custa mais, informe o **Preço próprio** apenas nessa linha.
5. Se as versões possuem estoques separados, preencha o estoque de cada uma. Se compartilham o estoque, use o estoque geral.
6. Informe peso e dimensões gerais ou, se forem diferentes, os quatro dados em **Detalhes** de cada linha.
7. Salve e teste a seleção de voltagem na página pública.

## Como editar um produto existente

1. Acesse **[Produtos](/admin/products)** e encontre o produto pelo nome ou SKU.
2. Clique no botão de editar.
3. Altere apenas o que for necessário. Para mudar opções de compra, **regenere as combinações e confira a tabela**.
4. Salve e abra a página pública para confirmar o resultado.
5. Para pausar a venda, desative **Ativo** ou escolha **Indisponível**, conforme a necessidade. Evite excluir produtos com histórico de pedidos.

Alterar o preço atual do produto **não altera os valores já registrados em pedidos anteriores**.

## Clonar um produto

Na lista de produtos ou na edição, clique em **Clonar produto**. Marque as informações que deseja copiar e confirme. A opção de imagens começa desligada; quando ligada, cria arquivos independentes. A pré-venda também começa desligada. Revise e salve a cópia antes de ativá-la.

O novo cadastro recebe nome com indicação de cópia, slug exclusivo, SKU vazio, fica inativo e sem destaque, com estoque do produto e das variações em zero. Variações ativas podem ser copiadas sem os SKUs. Preços e promoção atual são copiados se essa opção for mantida; revise os valores antes de ativar. A tabela reutilizável mantém o vínculo compartilhado; a personalizada vira uma cópia independente.

Não são copiados pedidos, reservas, vendas ou históricos, estoque reservado, identificadores externos nem quantidades de pré-venda já vendidas. Se optar por copiar uma pré-venda ainda válida, confira novamente as datas e o limite. Uma janela encerrada é removida da cópia. A clonagem nunca altera o produto original.

## Problemas comuns e como resolver

| O que aconteceu? | O que verificar? |
| --- | --- |
| O produto não aparece na loja | **Ativo** ligado, categoria ativa, disponibilidade e endereço correto. |
| Não consigo salvar | Veja os avisos de validação: categoria, preço, SKU duplicado, promoção inválida ou variações sem regenerar. |
| A IA sugeriu informação incorreta | Não aplique; revise manualmente e use apenas dados confirmados. |
| Uma opção não aparece para comprar | Confira se a combinação foi gerada, está **Ativa** e tem disponibilidade. |
| O estoque de duas opções parece igual | Estoque vazio na variação significa **compartilhar estoque geral**. |
| O frete não aparece | Confira peso e as três dimensões da **embalagem** e as configurações de entrega. |
| A foto não aparece | Confira se o upload foi salvo, qual foto está principal e se o armazenamento público funciona. |
| Retirei a última característica, mas a linha continua aparecendo | Clique em **Gerar / atualizar combinações**, ou use **Remover todas as variações**. Depois salve o produto. |
| Não consigo excluir/alterar uma variação | Pode haver reserva ativa em pedido. Não force a operação; revise o pedido. |
| Preço promocional 0,00 gerou erro anteriormente | A partir desta versão, o campo vazio ou 0,00 significa sem promoção. Salve novamente. |

## Checklist final antes de divulgar

- [ ] Nome, categoria e descrição estão corretos.
- [ ] Fotos principais e galeria mostram o produto real.
- [ ] Custo, preço e eventuais descontos foram conferidos.
- [ ] As variações, **se existirem**, foram geradas, revisadas e salvas.
- [ ] Preços e estoques por combinação estão corretos; não há confusão entre estoque próprio e compartilhado.
- [ ] Disponibilidade, peso e medidas da **embalagem** estão corretos.
- [ ] Produto e categoria estão ativos.
- [ ] A página pública foi aberta e, se necessário, testada com uma seleção de variação, carrinho e CEP.

**Regra de ouro:** você só precisa preencher as opções que fazem sentido para o produto, mas preço, disponibilidade e condições reais de entrega precisam estar corretos antes de colocar a loja para vender.
ARTICLE_PRODUTOS_END,
            'quem-somos' => <<<'ARTICLE_QUEM_SOMOS_END'
# Quem somos: editar a página institucional

Use este recurso para atualizar o texto da página pública **Quem somos** sem alterar o código do site. A página continua no mesmo endereço e mantém o cabeçalho, o rodapé e o visual do tema escolhido.

## Antes de começar

- Tenha em mãos o texto aprovado da sua loja.
- Combine o conteúdo com a identidade do seu negócio: história, diferenciais, atendimento e compromissos reais.
- Não invente prêmios, prazos, garantias ou informações que a loja não pode cumprir.

## Como acessar

1. Entre no painel administrativo.
2. No menu lateral, abra **Conteúdo da loja**.
3. Clique em **Quem somos**.

## Campos disponíveis

| Campo | Para que serve |
|---|---|
| **Título público** | Título principal exibido na página e na aba do navegador. Obrigatório. |
| **Conteúdo institucional** | Texto formatado da página, com títulos, parágrafos, listas, citações e links. |
| **Título SEO** | Opcional. Título usado por buscadores e compartilhamentos. Se ficar vazio, o título público é usado. |
| **Descrição SEO** | Opcional. Resumo usado por buscadores e compartilhamentos. Se ficar vazio, o site usa a descrição padrão. |

## Como editar o conteúdo

1. Altere o **Título público**.
2. No editor de conteúdo, escreva ou cole o texto.
3. Use os botões do editor para aplicar títulos, negrito, itálico, listas, citações e links.
4. Preencha **Título SEO** e **Descrição SEO** somente se quiser controlar a aparência da página em buscadores. São campos opcionais.
5. Clique em **Salvar conteúdo**.
6. Confira a mensagem de sucesso e a data exibida em **Última atualização**.
7. Clique em **Abrir página no site** para conferir o resultado em `/quem-somos`.

As alterações aparecem imediatamente na página pública depois de salvar.

## Exemplo de conteúdo

```text
Título público: Quem somos

Conteúdo:
Nossa loja nasceu para facilitar a escolha de produtos adequados a cada necessidade.

O que você encontra aqui
- Produtos organizados por categoria.
- Atendimento para tirar dúvidas antes da compra.
- Informações claras sobre opções, medidas e condições.

Fale com a nossa equipe
Estamos disponíveis pelos canais de contato da loja.
```

Adapte o exemplo ao seu segmento. Uma loja de equipamentos pode destacar assistência técnica e aplicações; uma loja de roupas pode falar de tecidos, modelagem e trocas; uma papelaria pode explicar kits e atendimento a escolas.

## Conteúdo padrão e conteúdo personalizado

Enquanto nenhum conteúdo for salvo, o site mostra o texto padrão que já acompanha a instalação. Ao salvar pela primeira vez, o conteúdo personalizado passa a substituir o padrão. Nada é apagado do restante da loja.

## Segurança do editor

O editor aceita formatação segura. Scripts, estilos, imagens, iframes e trechos de HTML maliciosos são removidos automaticamente ao salvar. Links inseguros, como `javascript:`, também são descartados. Por isso, use os botões do editor em vez de colar código HTML.

## Erros comuns

- **Título público obrigatório:** preencha o título antes de salvar.
- **Texto não aparece no site:** confira se clicou em **Salvar conteúdo** e se a mensagem de sucesso foi exibida.
- **Link não funciona:** selecione o texto e use o botão de link do editor com um endereço iniciado por `https://`, `http://`, `mailto:` ou `tel:`.
- **Apareceu um aviso de segurança:** algum trecho de código foi removido. Copie apenas o texto e formate novamente pelos botões do editor.
- **Descrição diferente no Google:** a descrição SEO é opcional; sem ela, o site usa a descrição padrão da loja.

## Avisos importantes

- Este recurso edita somente a página **Quem somos**. A **Política de trocas e devoluções** possui um editor próprio no mesmo grupo **Conteúdo da loja**.
- Não há envio de imagens nesta tela.
- A página pública não é redesenhada: o tema ativo continua responsável pelo cabeçalho, rodapé, cores e layout.
- Se a loja tiver mais de um operador, apenas os grupos com permissão de **Conteúdo — Páginas institucionais** conseguem abrir e salvar esta página.
ARTICLE_QUEM_SOMOS_END,
            'politica-de-trocas-e-devolucoes' => <<<'ARTICLE_POLITICA_DE_TROCAS_E_DEVOLUCOES_END'
# Política de trocas e devoluções: editar a página institucional

Use este recurso para publicar a página pública **Política de trocas e devoluções** sem alterar o código do site. A página mantém o cabeçalho, o rodapé, as cores e o layout do tema ativo.

## Antes de começar

- Reúna o texto da política aprovado pelo responsável legal ou comercial da loja.
- Confirme prazos, custos de transporte, canais de atendimento e condições de reembolso que a loja realmente pratica.
- Não invente prazos, garantias ou exceções. As informações são institucionais e devem refletir a operação real.
- Trate produtos sob encomenda e personalizados de acordo com os direitos do consumidor aplicáveis; não presuma exclusão automática.

## Como acessar

1. Entre no painel administrativo.
2. No menu lateral, abra **Conteúdo da loja**.
3. Clique em **Política de trocas e devoluções**.

## Campos disponíveis

| Campo | Para que serve |
|---|---|
| **Título público** | Título principal exibido na página e na aba do navegador. Obrigatório. |
| **Conteúdo institucional** | Texto formatado da política, com títulos, parágrafos, listas, citações e links. |
| **Título SEO** | Opcional. Título usado por buscadores e compartilhamentos. Se ficar vazio, o título público é usado. |
| **Descrição SEO** | Opcional. Resumo usado por buscadores e compartilhamentos. Se ficar vazio, o site usa a descrição padrão. |

A tela também mostra a data da **Última atualização** depois que o conteúdo é salvo.

## O que incluir no conteúdo

Organize o texto com títulos claros para facilitar a leitura. Uma política completa costuma explicar:

- Direito de arrependimento e prazo legal aplicável.
- Condições de troca e devolução, inclusive produto sem uso e com embalagem.
- Procedimento para produtos com defeito.
- Prazos e forma de solicitação.
- Custos de transporte na troca ou devolução.
- Condições e prazos de reembolso.
- Canais de atendimento para abrir a solicitação.
- Condições específicas de produtos sob encomenda e pré-venda.

## Como editar e publicar

1. Altere o **Título público**, se necessário.
2. No editor de conteúdo, escreva ou cole o texto aprovado.
3. Use os botões do editor para aplicar títulos, negrito, itálico, listas, citações e links.
4. Preencha **Título SEO** e **Descrição SEO** somente se quiser controlar a aparência da página em buscadores.
5. Clique em **Salvar conteúdo**.
6. Confira a mensagem de sucesso e a data exibida em **Última atualização**.
7. Clique em **Abrir página no site** para conferir o resultado em `/politica-de-trocas-e-devolucoes`.

As alterações aparecem imediatamente na página pública depois de salvar.

## Enquanto a política não for cadastrada

A página pública existe em `/politica-de-trocas-e-devolucoes`, mas mostra um aviso neutro informando que a política ainda está em preparação e orienta o cliente a falar com o atendimento. Nenhum texto jurídico fictício é exibido. Para remover esse aviso, cadastre e salve o conteúdo definitivo.

## Segurança do editor

O editor aceita formatação segura. Scripts, estilos, imagens, iframes e trechos de HTML maliciosos são removidos automaticamente ao salvar. Links inseguros, como `javascript:`, também são descartados. Use os botões do editor em vez de colar código HTML.

## Erros comuns

- **Título público obrigatório:** preencha o título antes de salvar.
- **Página ainda mostra o aviso de preparação:** o conteúdo definitivo não foi salvo ou o campo de conteúdo está vazio.
- **Texto não aparece no site:** confira se clicou em **Salvar conteúdo** e se a mensagem de sucesso foi exibida.
- **Link não funciona:** selecione o texto e use o botão de link com um endereço iniciado por `https://`, `http://`, `mailto:` ou `tel:`.
- **Descrição diferente no Google:** a descrição SEO é opcional; sem ela, o site usa a descrição padrão da loja.

## Avisos importantes

- Este recurso edita somente a página **Política de trocas e devoluções**. Ele não cria regras automáticas de troca, logística reversa ou reembolso no sistema.
- A consulta durante o checkout abre a política em uma nova aba, preservando os dados já preenchidos no pedido.
- O link para esta página aparece no rodapé dos templates e no checkout.
- Se a loja tiver mais de um operador, apenas os grupos com permissão de **Conteúdo — Páginas institucionais** conseguem abrir e salvar esta página.
- A definição do texto definitivo permanece pendente da configuração comercial da loja (CFG-02) e não é criada automaticamente por este recurso.
ARTICLE_POLITICA_DE_TROCAS_E_DEVOLUCOES_END,
            'politica-de-privacidade' => <<<'ARTICLE_POLITICA_DE_PRIVACIDADE_END'
# Política de privacidade: editar a página institucional

Use este recurso para publicar a página pública **Política de privacidade** sem alterar o código do site. A página mantém o cabeçalho, o rodapé, as cores e o layout do tema ativo.

## Antes de começar

- Reúna as informações aprovadas pelo responsável pelo tratamento de dados da loja.
- Confirme quais dados pessoais são realmente coletados, em quais formulários e para quais finalidades.
- Verifique os fornecedores realmente utilizados, como meios de pagamento, transportadoras, hospedagem, e-mail e atendimento. Não cite empresas que a loja não usa.
- Não invente prazos de retenção, bases legais, certificações ou promessas de conformidade integral com a LGPD.
- A política definitiva deve ser revisada pelo responsável jurídico ou de privacidade da loja.

## Como acessar

1. Entre no painel administrativo.
2. No menu lateral, abra **Conteúdo da loja**.
3. Clique em **Política de privacidade**.

## Campos disponíveis

| Campo | Para que serve |
|---|---|
| **Título público** | Título principal exibido na página e na aba do navegador. Obrigatório. |
| **Conteúdo institucional** | Texto formatado da política, com títulos, parágrafos, listas, citações e links. |
| **Título SEO** | Opcional. Título usado por buscadores e compartilhamentos. Se ficar vazio, o título público é usado. |
| **Descrição SEO** | Opcional. Resumo usado por buscadores e compartilhamentos. Se ficar vazio, o site usa a descrição padrão. |

A tela mostra a data de **Última atualização** e a mesma data aparece na página pública depois de salvar.

## O que incluir no conteúdo

Organize o texto com títulos claros. Uma política completa costuma informar:

- Identificação do responsável pelo tratamento de dados.
- Dados pessoais coletados em cadastro, checkout, atendimento e navegação.
- Finalidades do tratamento.
- Bases legais aplicáveis.
- Compartilhamento com terceiros.
- Serviços de pagamento e transporte efetivamente utilizados.
- Utilização de cookies e recursos externos.
- Retenção e eliminação de dados.
- Direitos dos titulares.
- Canais de atendimento relacionados à privacidade.

## Ciência não é consentimento de marketing

A consulta à política e o cadastro não devem ser condicionados a consentimento para marketing. Não crie checkboxes obrigatórios de promoções. Quando houver consentimento específico para uma finalidade opcional, ele deve ser registrado separadamente e permitir revogação.

## Como editar e publicar

1. Altere o **Título público**, se necessário.
2. No editor de conteúdo, escreva ou cole o texto aprovado.
3. Use os botões do editor para aplicar títulos, negrito, itálico, listas, citações e links.
4. Preencha **Título SEO** e **Descrição SEO** somente se quiser controlar a aparência da página em buscadores.
5. Clique em **Salvar conteúdo**.
6. Confira a mensagem de sucesso e a data em **Última atualização**.
7. Clique em **Abrir página no site** para conferir o resultado em `/politica-de-privacidade`.

As alterações aparecem imediatamente na página pública depois de salvar.

## Enquanto a política não for cadastrada

A página pública existe em `/politica-de-privacidade`, mas mostra um estado neutro informando que a política ainda está em preparação. Nenhum texto jurídico fictício é exibido. A pendência de configuração administrativa fica registrada até o conteúdo definitivo ser salvo.

## Segurança do editor

O editor aceita formatação segura. Scripts, estilos, imagens, iframes e trechos de HTML maliciosos são removidos automaticamente ao salvar. Links inseguros, como `javascript:`, também são descartados.

## Erros comuns

- **Título público obrigatório:** preencha o título antes de salvar.
- **Página ainda mostra o aviso de preparação:** o conteúdo definitivo não foi salvo ou o campo de conteúdo está vazio.
- **Texto não aparece no site:** confirme se clicou em **Salvar conteúdo** e se a mensagem de sucesso foi exibida.
- **Link não funciona:** use o botão de link com um endereço iniciado por `https://`, `http://`, `mailto:` ou `tel:`.

## Avisos importantes

- Este recurso edita a página **Política de privacidade**. O aviso de cookies é configurado em **Cookies e consentimento**.
- A política é vinculada no rodapé dos templates, no cadastro de clientes, no checkout e no aviso de cookies.
- A consulta durante o cadastro ou checkout abre a política em uma nova aba, preservando os dados já preenchidos.
- A implementação destas páginas não declara conformidade integral com a LGPD. O conteúdo e o tratamento real de dados dependem da configuração e da revisão do responsável.
- O preenchimento definitivo do texto permanece pendente da configuração institucional (CFG-02).
ARTICLE_POLITICA_DE_PRIVACIDADE_END,
            'cookies-e-consentimento' => <<<'ARTICLE_COOKIES_E_CONSENTIMENTO_END'
# Cookies e consentimento: aviso e preferências

Use este recurso para ajustar o aviso de cookies exibido no site. O aviso é compartilhado pelos cinco templates e respeita as cores do tema ativo.

## Antes de começar

- Confirme quais cookies e recursos externos a loja realmente utiliza.
- Não descreva integrações de análise, publicidade ou remarketing que não estejam ativas.
- Cookies estritamente necessários, como sessão, autenticação, proteção CSRF, carrinho, checkout e segurança, não dependem de consentimento opcional.
- A existência do aviso não declara conformidade integral com a LGPD.

## Como acessar

1. Entre no painel administrativo.
2. No menu lateral, abra **Conteúdo da loja**.
3. Clique em **Cookies e consentimento**.

## Campos disponíveis

| Campo | Para que serve |
|---|---|
| **Título do aviso** | Título exibido no aviso público. Obrigatório. |
| **Mensagem informativa** | Texto simples que explica o uso de cookies. Não aceita JavaScript ou HTML. |
| **Informações sobre as categorias** | Texto simples exibido em "O que usamos nesta loja", complementando a lista técnica de categorias ativas. |

A tela mostra a data de **Última atualização** e a **versão das informações**.

## Categorias

A configuração técnica distingue quatro categorias: estritamente necessários, funcionais opcionais, analíticos e marketing. Somente categorias ativas aparecem no aviso.

Nesta instalação, apenas os cookies estritamente necessários estão ativos. O aviso apresenta a opção **Entendi** e registra a ciência do visitante. Não são simulados controles de aceitar ou rejeitar categorias que não existem.

Se uma integração opcional real for adicionada no futuro, a categoria correspondente deve ser habilitada por um desenvolvedor e o recurso deve respeitar a preferência do visitante. O painel não permite cadastrar JavaScript arbitrário.

## Como o visitante gerencia as preferências

O rodapé de todos os templates possui o link **Gerenciar cookies**. Ele reabre o aviso sem exigir login. O visitante pode consultar as informações e registrar novamente sua ciência.

A ciência fica válida por 180 dias. O aviso não reaparece a cada navegação quando existe uma manifestação válida. Quando título, mensagem ou categorias são alterados, a versão aumenta e o visitante é convidado a se manifestar novamente.

## Como editar e publicar

1. Revise o **Título do aviso**.
2. Atualize a **Mensagem informativa** com linguagem simples e verdadeira.
3. Ajuste as **Informações sobre as categorias** conforme o uso real da loja.
4. Clique em **Salvar aviso**.
5. Confira a mensagem de sucesso, a data e a nova versão.
6. Abra o site e confira o aviso em desktop, tablet e celular.

As alterações passam a valer imediatamente. A mudança de texto ou categoria pode solicitar nova manifestação dos visitantes.

## Erros comuns

- **O aviso não muda no site:** confirme se clicou em **Salvar aviso** e se a mensagem de sucesso foi exibida.
- **O aviso voltou a aparecer:** a versão das informações mudou, a preferência expirou ou o navegador bloqueou o cookie de preferência.
- **O visitante não encontra o gerenciamento:** procure o link **Gerenciar cookies** no rodapé do template ativo.
- **Não há botão de rejeitar opcionais:** não existem categorias opcionais ativas nesta instalação.

## Avisos importantes

- Não é possível cadastrar scripts pelo painel.
- O aviso não é um gerenciador de tags e não instala Google Analytics, Meta Pixel, Google Tag Manager nem rastreamento de visitantes.
- O registro fica em um cookie criptografado e não cria tabela de visitantes.
- Cookies necessários continuam funcionando mesmo quando o visitante rejeita categorias opcionais, se elas existirem.
ARTICLE_COOKIES_E_CONSENTIMENTO_END,
            'promocoes' => <<<'ARTICLE_PROMOCOES_END'
## O que é uma promoção de produto?

É um **preço promocional cadastrado no próprio produto**. Não confunda com cupom: promoção altera o preço anunciado; cupom é um código aplicado no checkout, com regras específicas.

## Criar uma promoção

1. Abra **[Catálogo → Produtos](/admin/products)** e edite o produto.
2. Na seção **Comercial**, mantenha o **Preço de venda** normal.
3. Informe **Preço promocional** menor que o preço de venda e maior que zero.
4. Salve. O catálogo passa a poder exibir o preço anterior riscado e o valor promocional, conforme o template.
5. Confira o item na vitrine e, quando houver, no filtro/listagem **Promoções**.

**Exemplo:** preço de venda **R$ 250,00** e preço promocional **R$ 199,90**. O valor a cobrar pelo produto será R$ 199,90, antes de cupom e frete, respeitadas as regras comerciais.

## Como retirar a promoção

Edite o produto e **limpe o campo Preço promocional**; não substitua o preço normal por zero. Para destacar produtos sem dar desconto, marque **Produto em destaque**.

## Promoção versus cupom

- O preço promocional vale para todos os compradores que podem adquirir o produto naquele momento.
- Cupom exige inserir um código válido no checkout, respeitando data, limite, categoria/produto e identidade do cliente.
- Por padrão, o cupom pode **não contemplar itens já em promoção**, dependendo do campo **Permitir produtos já em promoção** no cadastro do cupom.
- Não some manualmente descontos; o sistema aplica as regras no backend.

## Como consultar

Na listagem de produtos, utilize o filtro **Em promoção** para localizar os itens com preço promocional válido. Produtos sem oferta válida não entram automaticamente na vitrine de promoções.
ARTICLE_PROMOCOES_END,
            'seo-divulgacao' => <<<'ARTICLE_SEO_DIVULGACAO_END'
## O que é SEO no e-commerce?

SEO significa melhorar a clareza e a organização das páginas para mecanismos de busca. Não existe botão que garanta primeiro lugar no Google. Um cadastro de qualidade ajuda clientes e buscadores a entenderem os produtos.

## Publicar um produto com título e descrição úteis

1. Em **[Produtos](/admin/products)**, use nome identificável: tipo, material e modelo, quando conhecidos.
2. Preencha a **Descrição curta** com o benefício principal e a finalidade do item.
3. Na **Descrição completa**, separe informações por subtítulos: aplicação, materiais, características confirmadas, cuidados e conteúdo da embalagem.
4. Não utilize medidas, potência, compatibilidade, prazo ou garantia que não foram conferidos.
5. Informe **Título SEO** e **Descrição SEO** se desejar adaptar o texto exibido na busca. Quando vazios, o sistema usa informações do produto como alternativa.
6. Associe o item à categoria correta, adicione fotos nítidas e salve.
7. Abra o produto no site e confira o resultado em celular.

### Exemplo de preenchimento

| Campo | Exemplo ilustrativo |
| --- | --- |
| Nome | Rodo para Serigrafia 20 cm |
| Descrição curta | Rodo manual para aplicação de tinta em processos de serigrafia. |
| Título SEO | Rodo para Serigrafia 20 cm — Nome da Loja |
| Descrição SEO | Conheça o rodo para serigrafia de 20 cm e confira características, fotos e condições de compra. |

O exemplo é apenas de redação. **Não afirma que um produto específico possui essas características**; confira o item real antes de publicar.

## Blog para dúvidas dos clientes

1. Acesse **[Blog](/admin/blog-posts)** e crie um artigo que responda a uma pergunta real dos clientes.
2. Escreva um título direto; use subtítulos para separar etapas ou assuntos.
3. Preencha resumo, imagem de destaque, categoria editorial e etiquetas reutilizáveis.
4. Revise as informações técnicas, especialmente quando usar o **Assistente de IA**.
5. Configure SEO, escolha rascunho ou publicação e revise o artigo na loja.
6. Para destacar artigos na home, ative **Blog** e **Últimas do Blog** em **[Configurações da loja](/admin/store-settings)**.

### Ideias que ajudam o cliente

- Como escolher um equipamento de acordo com a aplicação.
- Quais medidas conferir antes de comprar uma peça.
- Cuidados de limpeza e conservação, com orientação do fabricante.
- Comparações baseadas em especificações verificadas.
- Perguntas frequentes sobre embalagem, frete e prazo.

## Banners e campanhas

O banner é uma chamada visual. **Ele não modifica preço, estoque ou cupom.** Antes de anunciar “20% OFF”, cadastre a condição comercial verdadeira e teste a página de destino. Use **[Banners](/admin/banners)** para incluir arte desktop e mobile, link, ordem e intervalo da campanha.

## Como verificar se uma campanha funcionou

Confira pedidos aprovados, ticket médio, produtos vendidos e período no Dashboard. Não confunda um aumento de visualizações com pagamentos aprovados; nem atribua automaticamente todas as vendas ao banner. Para análise avançada de tráfego, são necessários instrumentos externos específicos que não fazem parte deste módulo.

## Cuidados ao divulgar

- Não prometa frete grátis, parcelamento ou descontos que o checkout não oferece.
- Não exponha dados pessoais de compradores em provas sociais ou imagens de pedidos.
- Não copie fotos ou textos de terceiros sem autorização.
- Evite termos absolutos como “o melhor do mercado” sem base verificável.
ARTICLE_SEO_DIVULGACAO_END,
            'variacoes' => <<<'ARTICLE_VARIACOES_END'
## Quando criar variações?

Cadastre variações quando o comprador precisa escolher uma **opção de compra**. Isso serve para qualquer segmento: equipamento `Voltagem=220 V + Capacidade=5 L`, cosmético `Fragrância=Lavanda + Volume=200 ml`, ferramenta `Material=Inox + Comprimento=30 cm` ou camiseta `Cor=Preto + Tamanho=M`. Se só existe uma configuração, **não é necessário** criar variações.

## Como cadastrar — novo formulário simples

O cadastro agora funciona em **três etapas**, parecido com o cadastro de opções da Shopee. Não é preciso escrever a mesma combinação diversas vezes.

1. Acesse **[Catálogo → Produtos](/admin/products)** e crie ou edite um produto.
2. Abra **Variações do produto**. Clique em **Adicionar característica** e informe **qualquer nome que faça sentido para o item**, por exemplo **Voltagem**. O campo é livre: não existe um catálogo fixo de nomes.
3. Em **Valores**, digite `110 V` e pressione **Enter**. Depois `220 V`. Se também houver capacidades diferentes, clique em **Adicionar característica**, informe **Capacidade** e cadastre `3 L` e `5 L`.
4. Clique em **Gerar / atualizar combinações**. O sistema cria uma tabela com 4 linhas: 110 V/3 L, 110 V/5 L, 220 V/3 L, 220 V/5 L.
5. Na tabela, informe **Preço próprio**, **Estoque**, **SKU (opcional)** e **Ativa** conforme cada combinação. Se o preço for igual ao geral do produto, deixe o campo vazio. Se as variações usarem estoque compartilhado, deixe o estoque delas vazio.
6. Se todas tiverem o mesmo preço ou estoque, clique em **Aplicar preço / estoque a todos** e preencha o que desejar. Esse botão não salva: apenas preenche a tabela. Atenção: definir um novo preço próprio para todas remove descontos promocionais próprios anteriores das combinações, para evitar preços inválidos.
7. Para informar promoção própria ou embalagem especial em uma combinação, clique no ícone de **ajustes/detalhes** da linha. Esse passo é opcional.
8. Clique em **Salvar** e confira o resultado na loja pública. **Gerar combinações, sozinho, não salva o produto.**

### Exemplos

- **Equipamento elétrico:** Voltagem 110 V/220 V × Capacidade 3 L/5 L = 4 combinações.
- **Produto de limpeza:** Fragrância Lavanda/Cítrico × Volume 500 ml/1 L = 4 combinações.
- **Alimento:** Peso 250 g/500 g/1 kg = 3 opções.
- **Peça automotiva:** Modelo A/B × Lado Esquerdo/Direito = 4 combinações.
- **Ferramenta:** Material Aço/Inox × Comprimento 30 cm/50 cm = 4 combinações.
- **Camiseta:** Tamanho P/M/G × Cor Preto/Branco = 6 combinações.

### Como alterar depois

Ao editar o produto, os tipos, valores e combinações já existentes aparecem preenchidos. Os preços, estoques, SKUs, medidas e IDs das combinações que permanecerem iguais serão preservados quando você clicar em **Gerar / atualizar combinações**.

Se acrescentar ou retirar um valor de qualquer característica, clique **Gerar / atualizar combinações** antes de salvar. Se esquecer, o sistema avisará. Combinações retiradas são **desativadas ao salvar**, e não apagadas do histórico; variações com reserva ativa não podem ser retiradas dessa forma. As variações antigas desativadas ficam arquivadas no banco para preservar pedidos e **não aparecem na tabela principal**; se precisar voltar a oferecer a mesma combinação, cadastre seus valores e clique em Gerar / atualizar combinações.

São aceitas até **5 características diferentes** e **150 combinações** por produto para preservar a velocidade do formulário. Os nomes e os valores são livres, respeitando o limite de 120 caracteres por campo.

## Como remover todas as variações de um produto

1. Abra **Catálogo → Produtos** e edite o produto desejado.
2. Vá até **Variações do produto** e clique em **Remover todas as variações**. Confirme a ação. Alternativamente, retire a última característica e clique em **Gerar / atualizar combinações**.
3. Confira o **Preço de venda** e **Estoque** gerais, que serão usados quando não houver mais opções.
4. Clique em **Salvar**. A tabela fica vazia e o comprador deixa de precisar escolher uma variação.
5. Teste a compra na loja pública.

As combinações anteriores são desativadas, não apagadas do histórico. **Não será possível removê-las enquanto houver reservas de estoque ativas em pedidos.** Nesse caso, resolva a pendência do pedido antes de tentar novamente.

**Preço promocional (produto ou combinação):** campo vazio ou `0,00` significa **sem promoção**; um desconto real precisa ser maior que zero e menor que o preço de venda.

## Como funciona a herança

| Campo da variação | Em branco | Preenchido |
| --- | --- | --- |
| Preço | Usa preço do produto principal | Usa preço da combinação |
| Estoque | Compartilha o estoque geral do produto | Usa saldo independente da combinação |
| Peso e dimensões | Usa embalagem geral | Usa embalagem própria, com os quatro dados completos |
| Promoção | Pode herdar promoção geral somente quando herda o preço | Promoção específica precisa ser menor que o preço efetivo |

**Exemplo de estoque:** produto tem 10 unidades no estoque geral. Duas cores com estoque vazio **compartilham essas mesmas 10 unidades**; não são 10 para cada cor. Se a cor Azul tem 3 unidades próprias, apenas essa combinação usa o saldo próprio.

## Reservas de estoque

O sistema considera as reservas válidas ao verificar disponibilidade. Reserva **não diminui imediatamente o estoque físico**; o consumo acontece ao confirmar pagamento no fluxo correspondente. Pedido de frete sob consulta pode reservar por 24 horas, segundo a regra do checkout assistido.

## Atenção ao editar variações

- Evite mudar características de uma combinação já usada em pedidos: pedidos guardam cópias das características contratadas.
- Remover uma variação pelo formulário a **desativa**; combinações com reserva não podem ser simplesmente redefinidas.
- Um preço próprio não herda automaticamente o desconto promocional do produto.
- Não cadastre preço/medidas diferentes sem confirmar o custo de expedição.

**Problema comum:** o cliente não consegue adicionar ao carrinho → confira se a combinação escolhida existe, está ativa, o produto está ativo e há disponibilidade.

## Característica de compra x especificação técnica

Use **Variações** apenas quando o comprador precisa **escolher entre opções vendidas** (por exemplo, 110 V ou 220 V). Se o equipamento possui somente 220 V, essa informação é uma **especificação do produto** e pode ficar na descrição. Não é necessário criar uma variação. Para peso e dimensões de transporte, use os campos de **Dados para entrega**.

O formulário não está limitado a roupas: os exemplos são sugestões, não opções fixas. Você pode criar características como `Tipo de rosca`, `Sabor`, `Gramatura`, `Espessura`, `Quantidade por pacote`, `Acabamento`, `Comprimento` ou qualquer outra relevante ao seu catálogo.
ARTICLE_VARIACOES_END,
            'analytics-visao-geral' => <<<'ARTICLE_ANALYTICS_VISAO_GERAL_END'
## Resumo da loja

Abra **Analytics → Visão geral** para saber como está a audiência e se ela está avançando para a compra. É o ponto de partida para responder “quantas pessoas acessaram hoje?”, lembrando que **Visitantes únicos** são identidades consentidas, não pessoas físicas. Em **Hoje**, o número inclui somente a parte já consolidada (normalmente a cada 15 minutos).

## Indicadores e gráficos

Sessões são visitas; visualizações somam páginas nas sessões iniciadas no recorte. Páginas por sessão e tempo médio dividem o total de visualizações e de tempo ativo, respectivamente, pelas sessões. Engajamento considera duas páginas, 10 segundos ativos ou compra; rejeição é seu complemento. A conversão divide sessões que compraram pelas sessões do recorte. Pedidos atribuídos e receita usam aprovações elegíveis na data da aprovação. Um pagamento pode entrar aqui mesmo que sua sessão original seja anterior ao recorte, sem inflar a conversão dessa população.

No gráfico de evolução, compare barras de visitantes, sessões e pedidos por data (ou mês em períodos longos); não some as barras de visitantes para obter únicos. Os rankings mostram origens, dispositivos e páginas mais vistas; o funil exige a sequência de etapas na mesma sessão. Se quiser detalhes de um segmento, abra o relatório específico. Não há uma tabela geral de pedidos individuais.

## Exemplo de decisão

Selecione **Hoje**, retire os demais filtros e anote visitantes; depois compare **Últimos 7 dias** com o intervalo anterior e filtre **Celular** se a queda só aparece nessa origem de acesso. Use [os filtros compartilhados](?topico=analytics#filtros-e-combinacoes) para cruzar campanha e dispositivo. `—` indica falta de base ou histórico; 0 compras não descarta pedidos no Financeiro. Para confirmar coleta imediata, use [Tempo real](?topico=analytics-tempo-real).
ARTICLE_ANALYTICS_VISAO_GERAL_END,
            'analytics-tempo-real' => <<<'ARTICLE_ANALYTICS_TEMPO_REAL_END'
## Ver a atividade recente

Abra **Analytics → Tempo real** para verificar se os acessos consentidos estão chegando, por exemplo, logo depois de publicar uma campanha. O painel consulta os últimos cinco minutos e se atualiza a cada 30 segundos enquanto a tela está visível. Não há seletor de período, de dimensão nem comparação com o dia anterior.

## O que a janela mostra

Visitantes online são identidades com atividade recente; sessões ativas são sessões que tiveram atividade na janela. Páginas vistas contam visualizações e eventos recentes contam ocorrências, não pessoas. Os rankings mostram páginas com mais visualizações, dispositivos e origens das sessões ativas. A tabela lista até 20 eventos recentes com nome, página e horário; não mostra pessoas, termos livres nem parâmetros de URL. Se nenhum acesso estiver habilitado ou a janela não tiver eventos, a tela pode ficar zerada mesmo com histórico em outros relatórios.

## Teste de operação

Em outro navegador, sem login administrativo, aceite **Análise**, visite a vitrine e abra um produto. Espere o envio e a atualização da tela. Uma visualização consentida recente deve ser compatível com a atividade observada. Depois olhe [Diagnóstico](?topico=analytics-diagnostico) para testar consolidação. Os relatórios consolidados têm janelas e ritmos diferentes; não compare o total de cinco minutos com a coluna **Hoje** como se fossem a mesma métrica.
ARTICLE_ANALYTICS_TEMPO_REAL_END,
            'analytics-publico' => <<<'ARTICLE_ANALYTICS_PUBLICO_END'
## Conhecer quem retorna

Abra **Analytics → Público** para planejar horários e entender a participação de novos visitantes e recorrentes. Novo é quem tem primeira visita observada no recorte; recorrente já tinha atividade no histórico anterior. Um novo navegador ou histórico expurgado pode mudar essa classificação. Não é cadastro de cliente.

## Interpretar os números

Sessões por visitante = sessões ÷ visitantes; 30 visitas de 20 identidades dão 1,5. Engajamento é a proporção de sessões engajadas (duas páginas, 10 segundos ativos ou compra). Páginas por sessão e tempo médio medem profundidade e tempo ativo por sessão, não duração da aba. A rejeição, mostrada em Visão geral e Navegação, é o complemento da taxa de engajamento. Use as barras por dia da semana e hora local para localizar picos de início de sessões, a frequência para distinguir uma visita de várias e a evolução para acompanhar mudanças no período. Não há lista individual de visitantes.

## Exemplo de decisão

Compare **Últimos 30 dias** com o período anterior. Cruze **Dispositivo** e **Origem** conforme o [guia de filtros](?topico=analytics#filtros-e-combinacoes). Se sessões móveis se concentram à noite, teste o horário de divulgação e compare engajamento depois, sem assumir causalidade. Poucas identidades, histórico curto ou falta de consentimento reduzem a amostra; o relatório consolida normalmente a cada 15 minutos.
ARTICLE_ANALYTICS_PUBLICO_END,
            'analytics-aquisicao' => <<<'ARTICLE_ANALYTICS_AQUISICAO_END'
## Descobrir de onde chegam as visitas

Abra **Analytics → Aquisição** para comparar canais e campanhas. O relatório mostra sessões, novos visitantes observados, conversão por sessão (sessões convertidas ÷ sessões) e receita atribuída. O gráfico acompanha visitantes, sessões e pedidos no tempo. Os rankings separam canal, `utm_source` (origem declarada), `utm_medium` (mídia), `utm_campaign` e domínio de referência, quando disponíveis.

## Ler a tabela de campanhas

A tabela junta sessões, pedidos, conversão e receita por `utm_campaign`. Compare volume e taxa: uma campanha pode trazer mais pedidos, outra converter melhor. Campanhas sem etiqueta não entram nessa tabela. **Direto / desconhecido** também pode ser falta de origem detectável. Receita é atribuída a compra aprovada, não a todo o tráfego ou faturamento; a sessão original pode ter começado antes do recorte.

## Exemplo de decisão

Para descobrir qual campanha gera mais compras, selecione **Últimos 30 dias**, use as colunas **Pedidos** e **Conversão**, e compare `inverno` com `volta-as-aulas`. Depois combine **Campanha + Mídia** (por exemplo, `cpc`) ou **Origem + Dispositivo** para separar públicos. Veja [como combinar filtros](?topico=analytics#filtros-e-combinacoes). Se nenhuma campanha aparecer, verifique os links divulgados, o consentimento e a última consolidação, normalmente a cada 15 minutos. O relatório não calcula custo por aquisição ou retorno sobre gasto em anúncios.
ARTICLE_ANALYTICS_AQUISICAO_END,
            'analytics-localizacao' => <<<'ARTICLE_ANALYTICS_LOCALIZACAO_END'
## Entender a origem geográfica

Abra **Analytics → Localização** ao planejar entrega, campanhas regionais ou eventos presenciais. Os cartões mostram sessões com país reconhecido, sessões sem localização, cobertura geográfica (sessões com país ÷ total) e conversão por sessão. País conhecido não garante estado ou cidade. Os rankings de país, estado/região e cidade resumem sessões, visitantes, conversão e receita dos agrupamentos conhecidos; a conversão é de sessões selecionadas que compraram, não uma taxa da população da cidade.

## Usar os recortes

Para descobrir de quais cidades vêm as visitas, mantenha o período amplo e consulte o ranking **Cidades**. Depois combine **País + Estado**, por exemplo BR e SP, ou **Cidade + Campanha** para estudar uma divulgação local. Veja [os filtros compartilhados](?topico=analytics#filtros-e-combinacoes). Compare o tamanho do grupo antes de decidir: 1 compra em 2 sessões não torna aquela cidade melhor que outra com 20 compras em 100.

## Por que a cidade é desconhecida?

Dependemos de Cloudflare autorizado no servidor e selecionado nas Configurações, além de uma origem reconhecida pelo servidor. VPNs e redes intermediárias também podem reduzir a precisão. A localização não é endereço de entrega nem GPS; não há mapa, rua ou IP no relatório. Se o ranking estiver vazio, confira cobertura e [Diagnóstico](?topico=analytics-diagnostico): a seção de geolocalização mostra se os cabeçalhos chegaram, se a origem foi confiável e se a sessão foi gravada com país, estado e cidade. Dados novos aparecem após consolidação, normalmente em até um ciclo de 15 minutos.
ARTICLE_ANALYTICS_LOCALIZACAO_END,
            'analytics-tecnologia' => <<<'ARTICLE_ANALYTICS_TECNOLOGIA_END'
## Priorizar dispositivos e navegadores

Abra **Analytics → Tecnologia** para identificar como a vitrine é acessada e onde vale testar primeiro. Sessões medem visitas; engajamento e conversão mostram, respectivamente, a proporção de sessões engajadas e de sessões que compraram; páginas por sessão mede a profundidade média. Os rankings separam dispositivo, navegador e sistema operacional. Na tabela, cada combinação identifica sessões e visitantes; uma identidade pode aparecer em mais de um agrupamento, por isso não some as linhas para obter visitantes únicos.

## Exemplo de decisão

Para investigar qual dispositivo gera mais vendas, consulte o ranking **Dispositivos**, compare receita e conversão e alterne o filtro **Dispositivo** em Conversão para conferir o cartão de pedidos atribuídos. Cruze **Celular + Navegador** e compare com computador no mesmo intervalo; use [o guia de filtros](?topico=analytics#filtros-e-combinacoes). Se o acesso móvel é alto e a conversão baixa, teste fotos, escolha de variação e checkout nesse aparelho antes de concluir que ele é a causa.

## Limites

Tipo de aparelho, sistema ou navegador podem estar não identificados. Não há medida de velocidade, modelo do celular ou lista de pessoas. Uma combinação com poucos acessos pode ter taxa instável. Os dados são consolidados normalmente a cada 15 minutos.
ARTICLE_ANALYTICS_TECNOLOGIA_END,
            'analytics-navegacao' => <<<'ARTICLE_ANALYTICS_NAVEGACAO_END'
## Descobrir como as páginas são usadas

Abra **Analytics → Navegação** para entender entradas, saídas e caminhos comuns. Os cartões mostram páginas vistas pelas sessões do recorte, páginas por sessão, sessões engajadas e taxa de rejeição. Entradas e saídas usam a primeira e a última página conhecida da sessão, não necessariamente as páginas em que o visitante decidiu entrar ou sair. O ranking de transições conta pares de páginas consecutivas observadas na mesma sessão; não reconstrói toda a jornada de uma pessoa.

## Ler permanência e próximos passos

A tabela **Permanência por página** mostra visualizações e soma do tempo ativo observado por página. Não é média de permanência nem mede o tempo total com a aba aberta. `—` indica falta de leitura de tempo ativo. Se o monitoramento estiver desligado, pode haver visualizações sem tempo medido. Páginas restritas ou fora da coleta não aparecem.

## Exemplo de decisão

Use **Últimos 15 dias + Celular** para descobrir se a página de categoria leva à página de produto; combine campanha se o problema ocorre só em um anúncio. Veja [os filtros comuns](?topico=analytics#filtros-e-combinacoes). O filtro **Evento** pode ocultar as medições de permanência se mostrar só visualizações. Muitas saídas numa página não provam erro: o visitante pode ter encontrado endereço ou telefone. O relatório é consolidado normalmente a cada 15 minutos.
ARTICLE_ANALYTICS_NAVEGACAO_END,
            'analytics-pesquisas' => <<<'ARTICLE_ANALYTICS_PESQUISAS_END'
## Medir o que os clientes procuram

Abra **Analytics → Pesquisas** para entender resultados da busca interna. Conta o envio pelo cabeçalho ou **Ver todos os resultados** do autocomplete; digitação, clique direto em um produto sugerido, recarga e reordenação de uma pesquisa não contam como novo envio. Uma nova busca intencional pelo mesmo termo conta. A pesquisa exige consentimento, navegador com o envio instrumentado e consolidação (normalmente a cada 15 minutos).

## Cartões e tabela

**Buscas** é o total de envios registrados. **Com resultado** retornou ao menos um produto; **Sem resultado** retornou zero. A taxa é `sem resultado ÷ total`: 3 de 12 = 25%. **Visitantes que buscaram** e **Sessões com busca** são distintos. A **Média de resultados** divide a soma dos resultados pela quantidade de buscas com contagem conhecida, incluindo zeros. Duas buscas com 8 e 0 produtos dão média 4. Buscas antigas sem contagem conhecida não entram nessa média.

O ranking permite ordenar e paginar termos públicos reconhecidos no catálogo. Compare **Buscas**, **Sem resultado**, **Com resultado**, média, visitantes e sessões. A tabela não precisa somar o total: consultas livres, dados pessoais e termos que não podem ser confirmados aparecem somente em **Buscas sem termo exibido** e nos demais totais. Elas não podem ser identificadas nem recuperadas pelo painel.

## Exemplo de decisão

Use **Últimos 30 dias** e deixe **Evento** em **Todos** para medir a taxa geral. Ordene **Sem resultado** para descobrir termos públicos que merecem revisão de categoria, nomes ou filtros da vitrine. Muitas buscas sem termo indicam demanda não identificável, não revelam quais produtos faltam. Combine **Dispositivo + Origem** para investigar um segmento. Ao escolher **Busca sem resultado**, o denominador passa a conter só esse evento; 100% não é a taxa geral. Busca não tem produto ou categoria associado ao evento, então esses filtros podem esvaziar a tela mesmo com resultados de catálogo. Consulte a comparação compartilhada de sessões, visitantes e ocorrências; ela não é uma série específica de buscas, salvo quando a ocorrência foi restringida pelo filtro de evento. Se estiver vazio, limpe filtros e verifique coleta e consolidação em [Diagnóstico](?topico=analytics-diagnostico).
ARTICLE_ANALYTICS_PESQUISAS_END,
            'analytics-produtos' => <<<'ARTICLE_ANALYTICS_PRODUTOS_END'
## Comparar interesse e vendas

Abra **Analytics → Produtos** para encontrar itens muito vistos e pouco comprados. Visualizações e adições são ocorrências; um visitante pode gerar várias. Pedidos com produto são pedidos aprovados distintos, enquanto unidades somam a quantidade dos itens desses pedidos. O valor dos itens usa os preços históricos, sem frete e antes do desconto do pedido; não representa margem nem receita líquida.

## Ler a tabela e os rankings

Ordene desempenho por visualizações, adições, pedidos, unidades, valor ou conversão. A conversão por produto é a proporção de sessões que compraram depois de visualizar aquele produto. A taxa combinada usa pares de produto e sessão, não a média simples das taxas de cada linha. A taxa sem visualizações aparece como `—`. Os rankings destacam visualizações, valor dos itens e ocorrências de seleção de variação por ID. Não são vendas por variação. A mesma compra com dois produtos pode aparecer nas duas linhas, mas não deve ser somada como dois pedidos distintos.

## Exemplo de decisão

Escolha **Últimos 30 dias + Categoria**, ordene por visualizações e procure itens com muitas visitas e poucos pedidos. Abra o filtro **Produto** para revisar um item; combine com **Dispositivo** para testar a escolha de variação no celular. Use [os filtros compartilhados](?topico=analytics#filtros-e-combinacoes); seleções de evento removem as demais ocorrências. Revise fotos, preço, estoque e frete antes de concluir que há problema comercial. O relatório consolida a cada 15 minutos e vendas sem atribuição não entram.
ARTICLE_ANALYTICS_PRODUTOS_END,
            'analytics-eventos' => <<<'ARTICLE_ANALYTICS_EVENTOS_END'
## Entender as interações registradas

Abra **Analytics → Eventos** para conferir se ações como visualização, clique de banner, clique no WhatsApp, busca ou tentativas de pagamento estão chegando. O total soma ocorrências; tipos conta nomes distintos; sessões com eventos conta sessões únicas. Eventos por sessão = ocorrências ÷ sessões que fizeram pelo menos uma ação registrada. Um visitante com três cliques gera três ocorrências, um visitante e, se todos forem na mesma visita, uma sessão.

## Ler a tabela sem confundir com vendas

O ranking mostra a frequência dos tipos. A tabela mostra evento, total, visitantes, sessões e último horário no recorte. A mesma pessoa pode aparecer em vários tipos. Uma impressão de banner indica exibição observada; clique no WhatsApp não confirma atendimento, mensagem enviada nem compra. A tela não calcula CTR ou receita por evento; operações técnicas de pagamento podem incluir testes. Eventos que nunca aconteceram não precisam aparecer com linha zerada.

## Exemplo de decisão

Depois de publicar um banner, escolha **Hoje + Visualização de banner** e compare com **Clique em banner** no mesmo intervalo. Use **Campanha** ou **Dispositivo** para testar um público; filtros de produto e categoria só incluem ocorrências marcadas com esses dados. Veja [o guia de filtros](?topico=analytics#filtros-e-combinacoes). Se os registros não atualizarem após o próximo ciclo de 15 minutos, confira [Diagnóstico](?topico=analytics-diagnostico).
ARTICLE_ANALYTICS_EVENTOS_END,
            'analytics-conversao' => <<<'ARTICLE_ANALYTICS_CONVERSAO_END'
## Encontrar o trecho que mais perde sessões

Abra **Analytics → Conversão** para investigar passos entre visita e compra. No funil, as barras mostram sessões que chegaram a cada etapa: visita, visualização de produto, adição, checkout, criação de pedido e compra. Uma etapa exige as anteriores na mesma sessão e em ordem. A compra deve corresponder ao pedido criado no percurso. Uma compra real atribuída em outra data pode não completar esse funil no recorte.

## Taxas, valores e abandono

Conversão por visitante ou sessão divide a população convertida pela população selecionada. Receita atribuída e pedidos usam aprovações elegíveis em produção; ticket médio divide receita pelos pedidos. O abandono estimado do carrinho ou do checkout compara sessões maduras sem criação posterior de pedido observada com a base madura (janela padrão de 24 h). Um pedido aguardando frete ou pagamento não é abandono automático. `—` indica falta de base madura ou informação insuficiente.

Rankings por origem e dispositivo e a tabela de campanhas ajudam a localizar um segmento. Ocorrências de frete, pagamento e estorno são registros técnicos e podem incluir testes. Não os some como se representassem compras.

## Exemplo de decisão

Escolha **Últimos 15 dias**, deixe **Evento** em **Todos** e compare adição ao carrinho com início de checkout. Se a perda for maior em **Celular**, teste a navegação e o frete no aparelho. Combine com **Campanha** ou **Produto**, conforme [os filtros comuns](?topico=analytics#filtros-e-combinacoes). O funil não prova a causa da saída nem identifica cada carrinho. O Financeiro pode mostrar compras sem consentimento, atribuição ou etapa observada; não tente igualar os dois totais. A atualização usual é a cada 15 minutos.
ARTICLE_ANALYTICS_CONVERSAO_END,
            'analytics-retencao' => <<<'ARTICLE_ANALYTICS_RETENCAO_END'
## Saber se as visitas voltam

Abra **Analytics → Retenção** para avaliar se as primeiras visitas resultam em retornos. A coorte reúne visitantes pela semana da primeira visita observada. D1, D7, D14 e D30 medem retorno no dia exato depois da primeira visita, não a soma dos dias anteriores. Os cartões das taxas usam visitantes com uma janela completa. Na tabela semanal, `—` significa que nem toda a coorte completou o horizonte daquela célula; não significa zero retorno.

## Distinguir retenção e recompra

A proporção de recorrentes usa quem já visitava antes do recorte. Novos são as primeiras visitas observadas naquele intervalo. Recompra divide clientes cadastrados com dois ou mais pedidos aprovados atribuídos pelos cadastrados com algum pedido atribuído. Convidados não entram. Um cliente pode voltar para navegar sem recomprar, e navegador novo pode criar outra identidade. Não há gráfico nem lista individual de compradores nesta tela.

## Exemplo de decisão

Selecione **Últimos 90 dias** e compare D7 de duas semanas maduras. Se 10 de 100 visitantes voltaram exatamente no dia sete, D7 é 10%. Use **Campanha + Dispositivo** para escolher o segmento inicial, conforme [os filtros comuns](?topico=analytics#filtros-e-combinacoes). O retorno pode ocorrer em qualquer sessão posterior observada, não precisa repetir a campanha. Espere as coortes amadurecerem antes de revisar uma ação de conteúdo. O histórico disponível e o ciclo de consolidação de aproximadamente 15 minutos afetam a leitura.
ARTICLE_ANALYTICS_RETENCAO_END,
            'analytics-configuracoes' => <<<'ARTICLE_ANALYTICS_CONFIGURACOES_END'
## Para o operador: começar ou pausar a coleta

Abra **Analytics → Configurações** com permissão de gerenciamento. Confira **Coleta técnica** e **Coleta efetiva**. Ative a opção da loja e clique em **Salvar configurações** se o servidor estiver habilitado. A coleta ainda exige que cada visitante aceite **Análise** e tenha identidade válida. Recusar ou revogar não impede compras e interrompe novos registros autorizados; não apaga automaticamente dados anteriores. Se apenas a loja foi desativada, você pode religá-la no painel; se a chave técnica estiver desligada, acione o responsável pelo servidor.

## Para o operador: entender cada opção

| Opção | Efeito |
|---|---|
| Excluir administradores | Se ligada, não registra administradores logados na vitrine. Para testar, use outra janela ou perfil sem login administrativo. |
| Ignorar robôs conhecidos | Descarta navegadores identificados como robôs, por exemplo pela identificação informada pelo navegador. Não identifica toda automação. |
| Monitorar tempo ativo | Controla eventos de medição de tempo ativo. Páginas, buscas e outros eventos continuam habilitados independentemente dessa opção. |
| Provedor de geolocalização | Desativado ou Cloudflare, quando autorizado no servidor. Se o servidor já autoriza Cloudflare, selecione Cloudflare e clique em **Salvar configurações**; a opção pode continuar como Desativado até isso ser feito. Sem origem confiável, o relatório fica sem localização, mesmo com o provedor selecionado. |
| Inatividade da sessão | Minutos sem atividade para uma nova sessão (padrão 30, faixa 5 a 120). Alterar afeta o agrupamento futuro. |
| Intervalo de envio / tamanho do lote | Segundos entre envios do coletor (15, faixa 5 a 60) e limite de eventos por envio (20, faixa 1 a 20). Não configuram a frequência do relatório. |
| Amostragem do tempo ativo | Segundos entre medições do navegador (60, faixa 15 a 90), quando habilitado. Não é duração mínima de visita. |
| Brutos / consolidados | Eventos de origem: 90 dias (30 a 365). Fatos usados em relatórios: 24 meses (6 a 36). Reduzir pode apagar dados no próximo expurgo; aumentar não recupera dados apagados. Não afeta pedidos e pagamentos. |
| Janela de abandono | Horas de espera antes de estimar abandono (24, faixa 1 a 168). Não altera reserva de estoque nem prazo de pagamento. |

Esta tela tem opções e estado técnico, não gráficos, tabela de vendas nem filtros de período. Configurações salvas valem para novas medições; consolidados continuam seguindo a rotina de cerca de 15 minutos. Para testar, salve, pesquise em navegador consentido separado e observe [Tempo real](?topico=analytics-tempo-real) e [Diagnóstico](?topico=analytics-diagnostico).

## Para o administrador do servidor

`ANALYTICS_ENABLED` é a chave técnica. Em emergência, desligue-a no ambiente do servidor e atualize o cache de configuração. Para capturar localização, `ANALYTICS_GEOLOCATION_PROVIDER=cloudflare` precisa estar ativo no servidor, o cache de configuração atualizado e a opção Cloudflare salva no painel. Cloudflare exige origem confiável: peer direto em faixas oficiais ou cabeçalho `X-Analytics-Origin` com segredo; a mera existência de `CF-Ray` ou `TRUSTED_PROXIES` não basta. Em hospedagem que restaura o IP do visitante, use o cabeçalho com segredo. Não exponha segredos nem copie credenciais para a Wiki ou para chamados. Valide o Scheduler e a configuração em `docs/analytics-maintenance.md`.
ARTICLE_ANALYTICS_CONFIGURACOES_END,
            'analytics-diagnostico' => <<<'ARTICLE_ANALYTICS_DIAGNOSTICO_END'
## Separar coleta, processamento e relatório

Abra **Analytics → Diagnóstico** quando os números não aparecem ou parecem desatualizados. A tela mostra coleta técnica e efetiva, provedor de localização, retenção, volumes brutos e consolidados, último evento recebido, primeira e última data dos fatos, tipos de evento mais comuns e atribuições pendentes. A seção **Geolocalização — última verificação** mostra o provedor no servidor, o provedor administrativo e o efetivo, se os cabeçalhos `CF-IPCountry`, `CF-Region`, `CF-Region-Code` e `CF-IPCity` chegaram, se a origem foi considerada confiável e por quê, o resultado da validação e a última sessão persistida. Esses dados são sanitizados: não exibem IP, coordenadas, cookies, tokens, segredos nem todos os cabeçalhos. Pendências são vínculos ainda não registrados como compra, não uma lista de pagamentos aprovados. Não há filtros por período, gráfico de jornada ou atualização automática; reabra ou atualize a página para conferir novos valores.

## Para o operador: verificar em ordem

1. Se a coleta efetiva está desligada, abra [Configurações](?topico=analytics-configuracoes) e confira também a chave técnica. Use um navegador sem login administrativo, aceite **Análise** e abra um produto ou envie uma busca.
2. Se o último evento recebido não mudou, verifique consentimento, exclusão de equipe, bloqueios de robôs ou do navegador. [Tempo real](?topico=analytics-tempo-real) ajuda a observar a janela de cinco minutos.
3. Se há novos brutos, mas não há fatos, confira a última consolidação. Aguarde cerca de um ciclo de 15 minutos; use o histórico disponível e limpe os filtros do relatório. Se só a tabela de termos estiver vazia, veja **Buscas sem termo exibido** em [Pesquisas](?topico=analytics-pesquisas).
4. Compare último sucesso e última falha em consolidação, reconciliação e expurgo. Registre horários e avisos para o suporte. Nenhuma dessas etapas exige ver IP, e-mail, chave ou dados do cliente.

## Para o administrador do servidor

Um comando listado no Scheduler indica que está cadastrado, não que o cron está rodando. Confirme a execução recorrente e os carimbos de sucesso. Consulte `analytics:diagnose` para inspeção e, em homologação, `analytics:consolidate` para conferir a atualização. Para ausência de cobertura geográfica, use a seção de geolocalização do Diagnóstico: confira provedor efetivo Cloudflare, presença dos quatro cabeçalhos, confiança da origem e resultado da validação. Cabeçalhos recebidos com origem não confiável ou provedor administrativo desativado explicam localização vazia. Em hospedagem que restaura o IP do visitante, use `X-Analytics-Origin` com segredo em vez do peer direto. Veja `docs/analytics-maintenance.md` para procedimentos e retenção.
ARTICLE_ANALYTICS_DIAGNOSTICO_END,
            'tabelas-de-medidas' => <<<'ARTICLE_TABELAS_DE_MEDIDAS_END'
## Tabelas de medidas reutilizáveis

Use uma tabela reutilizável quando vários produtos compartilham a mesma grade de tamanhos e medidas. Abra **[Catálogo → Tabelas de medidas](/admin/size-guides)**. O cadastro exige acesso ao módulo de produtos do catálogo.

### Criar e editar

1. Clique em **Nova tabela de medidas**.
2. Dê um nome fácil de reconhecer, como **Camiseta adulto unissex** ou **Luva de proteção tamanho padrão**.
3. Escolha se os números são **Medidas da peça** ou **Medidas corporais**.
4. Informe instruções e tolerância somente quando forem conhecidas.
5. Adicione cada tamanho e uma ou mais medidas em centímetros. Confira os números e salve.

Na lista, **Produtos vinculados** mostra quantos produtos usam a tabela. Ao editar e salvar, os dados novos aparecem em todos eles. Teste a página de um produto para confirmar que a medida e a orientação estão corretas. Como exemplos, roupas podem usar largura e comprimento; luvas podem usar circunferência da mão; calçados podem usar comprimento do pé, se essa for a medida confirmada pelo fornecedor.

### Usar em produtos

Na edição ou criação de produto, abra **Tabela de medidas (opcional)** e escolha **Usar tabela reutilizável**. Pesquise e selecione a tabela; a prévia mostra o conteúdo que será apresentado ao comprador. Salve o produto para confirmar o vínculo.

Também é possível cadastrar uma nova tabela reutilizável no próprio formulário. Preencha nome e medidas na ação **Cadastrar nova tabela reutilizável**; a tabela será criada e selecionada. Depois salve o produto para confirmar o vínculo.

Se o produto já tiver medidas personalizadas, o formulário oferece **Salvar tabela personalizada como reutilizável**. Informe um nome único. O conteúdo atual é copiado para o cadastro compartilhado e o produto passa a usá-lo.

### Desvincular, substituir ou remover

- Para ter uma cópia independente, use **Desvincular e editar cópia personalizada** no produto. A versão atual da tabela é copiada para o produto antes de remover o vínculo; mudanças futuras na tabela compartilhada não alteram essa cópia.
- Ao trocar uma personalizada por uma reutilizável, confirme a substituição. O sistema avisa que o conteúdo local será substituído; se quiser preservá-lo, salve-o como reutilizável antes.
- Para deixar o produto sem medidas, escolha **Sem tabela de medidas** e confirme. A remoção é salva junto com o produto.
- Para clonar uma tabela cadastrada, use **Clonar tabela** na lista ou na edição. A nova tabela tem nome com “Cópia” e começa sem produtos vinculados.
- Uma tabela com produtos vinculados não pode ser excluída. Desvincule ou troque cada produto primeiro; o contador ajuda a conferir.

### Erros comuns e avisos

- Cada tamanho precisa ter ao menos uma medida. Valores precisam ser maiores que zero e podem ter até duas casas decimais.
- Não repita o nome de um tamanho, nem o nome de uma medida dentro do mesmo tamanho.
- O nome da tabela precisa ser único.
- Se não selecionar uma tabela no modo reutilizável, o produto não será salvo.
- A tabela não muda variações de venda, preço, SKU, estoque ou dimensões de envio.
- Confirme as medidas com o fabricante ou fornecedor antes de publicar. A tabela pública é exibida nos cinco templates da loja.

Para atualização de código em outra instalação, faça backup conforme o procedimento normal, atualize o código e execute `php artisan migrate --force`. As migrations são incrementais e preservam as tabelas personalizadas já existentes; não há backfill. Homologue criando uma tabela, vinculando dois produtos de teste, editando a tabela, conferindo ambos no storefront, desvinculando um deles e confirmando que a cópia personalizada permaneceu após outra edição compartilhada.
ARTICLE_TABELAS_DE_MEDIDAS_END,
            'analytics-campanhas' => <<<'ARTICLE_ANALYTICS_CAMPANHAS_END'
## Para que servem campanhas de divulgação

Uma campanha organiza links que você compartilha de forma orgânica, como uma divulgação no Instagram, WhatsApp, Facebook, TikTok, YouTube, e-mail ou site parceiro. Ela não é promoção, cupom, anúncio pago nem programa de influenciadores. O sistema acrescenta identificadores ao link e reconhece a origem quando alguém aceita a categoria de cookies **Análise**.

## Cadastrar ou editar uma campanha

No painel, abra **Analytics → Campanhas**. Escolha **Nova campanha**, informe o nome e, se quiser, uma descrição e as datas de início e término. Deixe o status como **Ativa** para criar novos links. Salve. O identificador técnico é criado a partir do nome na primeira gravação; ele não muda quando você renomeia a campanha.

O acesso requer a permissão **Analytics — Gerenciar campanhas e links orgânicos**. O grupo Administrador e o grupo Operacional já têm essa permissão; em grupos personalizados, um administrador pode habilitá-la em **Acessos → Grupos**.

Para alterar uma campanha existente, escolha **Abrir**, edite os campos e salve. **Arquivar** conserva os resultados e os links já compartilhados. Links antigos continuam abrindo a página da loja; a tela não permite gerar links novos para uma campanha arquivada.

## Criar links para divulgar

Abra a campanha e, em **Novo link de divulgação**, escolha um destino. Para um produto ou categoria, use o campo de pesquisa e selecione o cadastro. Também há páginas públicas da loja e uma URL personalizada do mesmo domínio.

Escolha o canal e o local/formato, por exemplo **Instagram → Stories**, **Facebook → Grupos**, **WhatsApp → Status**, **TikTok → Vídeo**, **YouTube → Shorts**, **E-mail → Newsletter**, **Telegram → Postagem** ou **Sites parceiros → Artigo**. A identificação do conteúdo é opcional; use-a para diferenciar uma peça, como “coleção verão”. Clique em **Gerar link de divulgação** e depois em **Copiar**. Compartilhe esse endereço direto, sem remover o final que começa com `?`.

Exemplos: Instagram Stories gera origem `instagram`, mídia `social` e conteúdo `stories`; Facebook em grupo usa `facebook`, `social` e `grupo`; WhatsApp Status usa `whatsapp`, `messaging` e `status`; newsletter usa `email`, `email` e `newsletter`.

Se o mesmo link já existir na campanha, ele é reutilizado em vez de duplicado. Você pode arquivar um link sem apagar histórico ou invalidar o endereço que já foi compartilhado.

## O que significam os parâmetros

- `utm_source`: canal de origem, como `instagram`, `whatsapp` ou `email`.
- `utm_medium`: tipo de divulgação, como `social`, `messaging`, `referral` ou `email`.
- `utm_campaign`: identificador estável da campanha, criado pelo sistema.
- `utm_content`: local/formato ou identificação opcional do conteúdo.
- `utm_term`: continua sendo aceito na coleta de links existentes, mas não é necessário para criar links nesta tela.

Você não precisa editar esses códigos. Outros parâmetros que já existirem na URL são preservados; os UTMs são substituídos pelos valores da campanha para evitar duplicação.

## Consultar e interpretar resultados

Selecione uma campanha e ajuste o período. A tela apresenta visitantes únicos identificados, sessões, visualizações, adições ao carrinho, checkouts iniciados, pedidos criados, compras aprovadas, conversão e receita atribuída. Abaixo, os agrupamentos mostram o desempenho por combinação de origem/mídia/conteúdo, equivalente aos links identificáveis, e os produtos que tiveram visualizações ou adições observadas.

**Visitantes únicos** são identidades analíticas consentidas; **sessões** são visitas agrupadas; **visualizações** são páginas abertas observadas. Nenhuma delas é uma contagem de cliques externos no Instagram ou em outra plataforma. **Pedidos criados** inclui pedidos atribuídos que podem ainda não ter sido pagos. **Compras aprovadas** e **receita atribuída** vêm dos eventos de pagamento aprovado registrados pelo Analytics; a receita não é contada novamente por pedido.

Os dados consolidados podem levar cerca de 15 minutos para aparecer. Visitantes que recusaram Análise podem não estar representados. Campanhas UTM criadas fora desta página continuam aparecendo em **Analytics → Aquisição**; essa página também mostra referências sem cadastro no gerenciamento de campanhas. Aquisição reúne fontes e campanhas observadas, enquanto Campanhas ajuda a organizar links próprios e consultar seu desempenho.

Resultados dependem de consentimento, coleta ativa, navegador e dados ainda dentro do período de retenção. Uma campanha ou link sem números pode ainda não ter tráfego consentido ou consolidação concluída; não significa que houve zero cliques externos.
ARTICLE_ANALYTICS_CAMPANHAS_END,
        ];
    }

    public static function get(string $slug): ?string
    {
        return self::all()[$slug] ?? null;
    }
}

# NOKTAR — Backlog de melhorias do e-commerce

**Versão:** 1.0.0  
**Data:** 10/12/2026  
**Status:** Planejamento técnico — não implementado  
**Produto piloto:** Awaken the Beast — DROP 001  
**Loja:** https://noktar.com.br

## 1. Objetivo

Preparar o e-commerce para o pré-lançamento, a pré-venda e a venda regular da NOKTAR, melhorando a apresentação dos produtos, a clareza das informações comerciais e a conversão, sem transformar o lançamento em um projeto de reconstrução da loja.

Este documento é um backlog de referência para o responsável pelo sistema e para agentes de desenvolvimento. Não constitui autorização para implementar todas as tarefas de uma vez. Cada tarefa deve ser executada separadamente, com escopo controlado e validação das funcionalidades existentes.

### 1.1 Contexto e decisões confirmadas

- O e-commerce foi desenvolvido como uma plataforma genérica, com três variações de tema. O proprietário escolheu o tema atual para a NOKTAR.
- Manter o tema escolhido, sua identidade visual, estrutura responsiva e capacidade de atender outros segmentos. Não criar um novo tema exclusivo da NOKTAR nem modificar globalmente os demais temas.
- **SKU por variação já existe**, conforme confirmação do proprietário. Não implementar novamente, não criar tarefa de migração nem alterar sua lógica. Eventual teste de regressão é suficiente.
- Disponibilidades atualmente observadas no administrativo: Disponibilidade imediata, Sob encomenda e Indisponível.
- O primeiro produto está cadastrado e possui quatro mockups, duas cores (preto e off-white) e quatro tamanhos (P, M, G e GG).
- A Awaken the Beast terá uma única edição de quatro cores nas costas, com logotipo frontal. A Full Color foi descartada para este lançamento.
- A estratégia comercial prevista combina pré-venda para lançamentos, produção sob encomenda no catálogo e estoque físico quando aplicável.
- R$ 79,90 é o preço de lançamento em avaliação; R$ 89,90 foi considerado como possível preço regular, sem aprovação definitiva. Não automatizar preços nem criar descontos fictícios.
- O prazo de produção de sete dias úteis foi apenas uma hipótese. Não publicar como compromisso antes da validação produtiva.

### 1.2 Base e limitações

A avaliação parte dos prints desktop/mobile e do formulário administrativo fornecidos pelo proprietário, das decisões comerciais discutidas e da confirmação de SKU por variação. O código-fonte, banco de dados, integrações de pagamento, estoque e frete não foram inspecionados. Os nomes de componentes, tabelas, rotas, serviços e mecanismos de persistência deverão ser descobertos no repositório. A ausência de uma funcionalidade nos prints não prova sua ausência no sistema.

## 2. Restrições técnicas e regras de execução

1. Ler o `AGENTS.md` e a documentação existente, se presentes, antes de alterar código.
2. Identificar arquitetura, componentes do tema, estados de disponibilidade, regras de estoque, carrinho, pedidos, checkout, APIs, SEO e configurações existentes relacionadas à tarefa.
3. Reutilizar funcionalidades e componentes já implementados; evitar duplicação de regras.
4. Preservar os três temas, o comportamento dos produtos existentes, os pedidos históricos, as integrações e o SKU por variação.
5. Não alterar infraestrutura, dependências, autenticação, meios de pagamento ou regras de estoque fora da necessidade da tarefa. Não refatorar módulos não relacionados.
6. Implementar regras críticas no servidor; ocultar/desabilitar um botão no navegador não basta para impedir compras indevidas.
7. Quando mudanças de banco forem necessárias, usar migrações compatíveis com dados existentes, sem destruir registros. Analisar efeitos sobre produtos, variações, reservas e pedidos antes da mudança.
8. Não utilizar dados da NOKTAR fixos no código genérico. Textos, estados e recursos por loja/produto devem aproveitar as configurações existentes ou extensões genéricas justificadas.
9. Testar a tarefa em ambiente local/homologação, sem pedidos reais, cobranças reais ou alterações diretas em produção. Usar a suíte e as convenções do projeto.
10. Registrar arquivos modificados, comportamento antes/depois, testes executados, resultados, limitações e eventual impacto nos três temas. Se houver risco relevante ou requisito comercial não decidido, documentar e interromper apenas a parte afetada.

## 3. Resumo do backlog

| ID | Entrega | Prioridade | Situação | Dependência |
|---|---|---|---|---|
| CFG-01 | Corrigir cadastro e preço de apresentação | P0 | Pendente de conferência | Decisão comercial |
| DEV-01 | Disponibilidade Em breve | P0 | Pendente de análise do código | Estados de disponibilidade |
| DEV-02 | Melhorar apresentação da galeria de produto | P0 | Pendente | Componentes do tema |
| DEV-03 | Tabela de medidas | P0 | Pendente | Dados reais do fornecedor |
| CFG-02 | Personalizar textos institucionais | P1 | Pendente de conferência | Configurações existentes |
| DEV-04 | Avise-me no lançamento | P1 | Pendente | DEV-01 e canal de comunicação |
| DEV-05 | Modalidade de pré-venda | P1, bloqueador antes de receber pré-vendas | Pendente | Estoque, checkout, prazos e pagamentos |
| DEV-06 | Prazo de produção e expedição | P1, bloqueador antes de vender sob encomenda | Pendente de análise | Regras comerciais e frete |
| CFG-03 | Conteúdo, mídia e confiança da loja | P1 | Pendente de conteúdo | Amostras e dados comerciais |
| QA-01 | Validar jornada de compra e regressões | P0/P1 conforme etapa | Pendente | Entregas aplicáveis |
| EXIST-01 | SKU por variação | — | Existente, confirmado pelo proprietário | Nenhuma implementação |
| DEC-01 | Redesign ou novo tema | — | Fora do escopo | Não necessário para o lançamento |

**P0:** necessário para uma apresentação de pré-lançamento clara e segura.  
**P1:** importante para conversão ou operação comercial; pré-venda e prazos passam a ser obrigatórios antes da venda nas modalidades respectivas.  
**P2:** melhorias futuras opcionais, sem bloquear lançamento.

## 4. P0 — Ajustes prioritários

### CFG-01 — Revisar o cadastro do primeiro produto

**Natureza:** configuração e conteúdo, preferencialmente sem desenvolvimento.

Nos prints, o título já não menciona Essential, mas a descrição ainda contém `DROP 001 — ESSENTIAL EDITION`. O endereço e o SKU exibido também podem conter a nomenclatura anterior. O preço aparece como R$ 89,90 riscado, R$ 79,90 promocional e economia de 11%.

- [ ] Substituir o subtítulo da descrição por `DROP 001 — AWAKEN THE BEAST`.
- [ ] Conferir o nome comercial, ficha técnica, categoria, SEO e textos da galeria.
- [ ] Definir se a categoria pública ficará `Anime` ou `Dark Anime`, conforme a organização comercial da loja. `Dark Anime` é a sugestão da consultoria, não uma exigência técnica.
- [ ] Se aprovado o preço de lançamento de R$ 79,90, cadastrar como preço efetivo e retirar o preço promocional artificial e a porcentagem de economia. Não apresentar R$ 89,90 como preço anterior não praticado.
- [ ] Se o sistema permitir rótulo comercial configurável, usar `Preço de lançamento`, sem exigir uma nova funcionalidade só para esse texto.
- [ ] Manter o SKU existente e seus vínculos com as variações. Alterar nomenclaturas somente se realmente necessário e sem quebrar integrações ou históricos.
- [ ] Manter inicialmente o slug já publicado (`camiseta-awaken-the-beast-essential`). Caso seja renomeado, avaliar redirecionamento permanente para o novo endereço e atualização de links/canonical/sitemap, conforme recursos existentes.
- [ ] Confirmar que as quatro fotos correspondem ao produto e sinalizar que são mockups enquanto não houver fotos físicas.
- [ ] Conferir as oito combinações de cor/tamanho e o estado atual sem compra disponível.

**Aceitação:** página sem referência a uma segunda edição inexistente; preço exibido corresponde ao preço aprovado; nenhum desconto enganoso; links e variações continuam funcionando. Produto visível sem compra durante o pré-lançamento, se suportado.

### DEV-01 — Criar disponibilidade Em breve

**Problema:** o estado Indisponível transmite a impressão de que um produto já lançado está esgotado. O CTA de compra desabilitado e a mensagem para selecionar uma opção disponível geram confusão em um pré-lançamento.

**Objetivo:** permitir divulgação de produtos futuros sem permitir compra antecipada não autorizada.

#### Requisitos funcionais

- [ ] Adicionar `Em breve` às opções de disponibilidade do cadastro/edição, preservando as opções existentes.
- [ ] Permitir que o produto Em breve esteja ativo, publicado, em destaque e acessível diretamente, conforme as regras de publicação já existentes.
- [ ] Exibir claramente `Lançamento em breve` na página, cards e outros pontos que apresentem disponibilidade.
- [ ] Exibir fotos, descrição, ficha técnica, preço quando informado e cores/tamanhos previstos. Não exigir seleção de variação para comunicar o pré-lançamento.
- [ ] Substituir o CTA de compra por uma mensagem de lançamento. Se DEV-04 já existir, usar `Avise-me no lançamento`; caso contrário, usar texto informativo sem botão sem função.
- [ ] Não mostrar mensagens conflitantes de estoque, compra ou cotação. Não habilitar cotação do WhatsApp automaticamente; respeitar configuração existente e evitar que pareça um pedido autorizado.
- [ ] Bloquear inclusão no carrinho, compra direta, criação de reservas de compra e checkout desse produto em todas as entradas aplicáveis, inclusive requisições diretas ao backend.
- [ ] Se um produto que já estava no carrinho mudar para Em breve, revalidar na finalização, informar o motivo ao comprador e não confirmar pedido inválido.
- [ ] Não criar estoque fictício nem consumir estoque em modo Em breve.
- [ ] Ajustar filtros, serialização, validações, estados derivados e dados estruturados de disponibilidade, quando existentes. Não marcar como disponível para compra enquanto não estiver.
- [ ] Diferenciar Em breve de Indisponível em todo o fluxo. Preservar regras atuais dos produtos já cadastrados.

#### Critérios de aceitação

- Produto ativo Em breve abre normalmente em desktop e mobile, com indicação correta.
- Botão de compra não aparece como ação disponível e requisições diretas são rejeitadas com mensagem de negócio clara.
- Cores/tamanhos continuam visíveis sem estoque fictício.
- Um item Em breve não pode ser comprado em carrinho antigo ou via checkout direto.
- Produtos imediatos, sob encomenda e indisponíveis mantêm o comportamento anterior.
- Alteração de status pelo administrativo é persistida e refletida na loja; não afeta pedidos já confirmados.
- Os três temas continuam funcionando. A lógica de negócio é compartilhada conforme arquitetura existente.

### DEV-02 — Melhorar apresentação da galeria de produto

**Problema observado:** a imagem vertical ocupa uma área pequena dentro de um container branco relativamente largo. O excesso de espaço lateral reduz o destaque da estampa. Os prints não permitem determinar se a origem é CSS, dimensão intrínseca, padding, altura fixa ou margens incorporadas no arquivo.

**Objetivo:** aumentar a presença visual do produto sem mudar o tema ou cortar a arte.

- [ ] Inspecionar o arquivo original e a renderização real; identificar se o espaço vazio está na imagem ou no layout.
- [ ] Rever restrições de largura/altura, padding, proporção e comportamento responsivo da galeria no tema selecionado.
- [ ] Priorizar preservar a proporção original da imagem, sem deformação, com ajuste equivalente a `object-fit: contain` quando apropriado. Evitar recortes automáticos de estampas e rostos; não impor uma proporção universal que prejudique outros tipos de produto.
- [ ] Aproveitar melhor o espaço da coluna no desktop e a largura disponível no mobile. Não eliminar margens úteis nem prejudicar a coluna comercial.
- [ ] Preservar imagem principal, miniaturas, ordenação, troca de fotos e eventual zoom/lightbox existente.
- [ ] Se existir suporte para associar foto à variação, validar a troca pela cor; não criar essa associação sem necessidade identificada.
- [ ] Verificar formatos horizontal, vertical e quadrado, fotos únicas e múltiplas, placeholders, imagens ausentes e arquivos WebP/JPG/PNG.
- [ ] Evitar download desnecessário de imagens grandes; aproveitar otimizações, lazy loading, dimensões e atributos responsivos existentes.
- [ ] Garantir navegação por teclado, foco visível e textos alternativos adequados, conforme componentes do projeto.
- [ ] Revisar o espaço vertical excessivo entre galeria/card comercial e descrição, se for causado pelo layout. Manter respiro visual proporcional.

**Critérios de aceitação:** imagens da Awaken the Beast aparecem perceptivelmente maiores no mesmo layout, sem corte da estampa ou deformação; miniaturas funcionam; página sem rolagem horizontal em mobile; descrição não fica separada por espaço vazio injustificado; nenhum regressão nas demais proporções de fotos ou temas. Validar com capturas antes/depois em viewport desktop e mobile reais.

**Fora do escopo:** trocar a paleta, redesenhar o cabeçalho, introduzir um tema dark, alterar os três temas por preferência estética ou gerar novas artes.

### DEV-03 — Tabela de medidas do produto

**Objetivo:** ajudar o cliente a escolher corretamente o tamanho e reduzir dúvidas e trocas.

- [ ] Verificar se o sistema já possui ficha técnica, atributos, anexos, tabelas ou conteúdo rico que resolvam a necessidade. Priorizar configuração em vez de novo módulo.
- [ ] Se necessário, disponibilizar tabela de medidas opcional por produto ou modelo reutilizável, permitindo associação adequada a diferentes fornecedores/modelagens.
- [ ] Mostrar a tabela próxima à seleção de tamanho, por link/botão `Tabela de medidas`, modal acessível ou seção expansível.
- [ ] Permitir cadastrar tamanhos e medidas em centímetros conforme a modelagem real. Exemplo de estrutura: tamanho, largura da peça, comprimento e manga quando disponível. Os campos podem variar conforme o produto.
- [ ] Incluir instrução de como medir uma camiseta estendida sobre superfície plana e indicar tolerância somente quando informada pelo fornecedor.
- [ ] Não publicar números inventados. Obter tabela do fornecedor e conferir na amostra física. Diferenciar medida da peça de medida corporal.
- [ ] Se não houver dados, não exibir tabela vazia ou falsa. Permitir que produtos de outros segmentos não utilizem esse recurso.
- [ ] Garantir boa leitura mobile, sem obrigar rolagem horizontal da página.

**Critérios de aceitação:** tabela real P/M/G/GG vinculada ao modelo correto; consulta disponível perto da escolha de tamanho; produtos sem tabela funcionam normalmente; edição administrativa refletida no storefront; sem alterações no SKU ou estoque.

## 5. P1 — Conversão e operação comercial

### CFG-02 — Personalizar textos institucionais sem mudar o tema

**Decisão:** o tema atual foi escolhido pelo proprietário e deve ser mantido. A melhoria é de conteúdo/configuração, não de identidade visual estrutural.

| Local | Texto atual observado/identificado | Sugestão para NOKTAR |
|---|---|---|
| Barra superior | Mensagens genéricas de atendimento/produtos | `NOKTAR — Vista sua essência.` ou mensagem de lançamento configurável |
| Navegação de categorias | Departamentos | `Coleções`, somente se configurável e fizer sentido para o catálogo |
| Rodapé institucional | Um catálogo completo para encontrar os produtos que você procura | Texto institucional da marca (abaixo) |
| Quem somos | Não inspecionado | Apresentar marca independente, arte, anime, rock e cultura alternativa |
| Categoria | Anime | Avaliar `Dark Anime` conforme estrutura escolhida |

Texto de rodapé sugerido:

> A NOKTAR é uma marca independente de vestuário que conecta arte, anime, rock e cultura alternativa. Criada para quem busca expressar sua identidade.
>
> Vista sua essência.

- [ ] Localizar configurações existentes para textos, navegação, páginas e rodapé.
- [ ] Atualizar somente configurações da loja NOKTAR.
- [ ] Se uma mensagem não for configurável, avaliar necessidade e custo antes de criar campo genérico com valor padrão compatível. Não criar novo sistema de temas.
- [ ] Manter logotipo, cores, composição, menu e estrutura escolhidos.
- [ ] Conferir links, WhatsApp, contato, páginas institucionais e exibição desktop/mobile.

**Aceitação:** textos genéricos substituídos quando pertinente; marca reconhecível sem alteração do tema; outros temas/lojas não recebem textos fixos da NOKTAR. Itens sem configuração existente podem ser adiados.

### DEV-04 — Captação de interessados: Avise-me no lançamento

**Objetivo:** transformar o tráfego do Reel e do carrossel em interessados reais antes da abertura da venda.

#### Experiência pública

- [ ] Disponibilizar CTA `Avise-me no lançamento` em produto Em breve.
- [ ] Abrir formulário simples, inicialmente com e-mail; nome, cor e tamanho de interesse são opcionais, se úteis e aprovados. Não exigir conta de cliente.
- [ ] Informar finalidade da coleta e disponibilizar link para a política de privacidade. Definir base legal e tratamento de dados com o responsável. Se houver consentimento, registrar sua manifestação e permitir revogação. Não inscrever automaticamente em marketing geral.
- [ ] Validar dados no servidor, aplicar proteção contra abuso e evitar exposição de dados de terceiros em respostas públicas.
- [ ] Confirmar cadastro com mensagem clara, sem prometer estoque, reserva, desconto ou data não definida.
- [ ] Evitar duplicidades para o mesmo contato/produto, permitindo atualização conforme regras adotadas.
- [ ] Garantir que o formulário não crie carrinho, pedido, cobrança ou reserva de estoque.

#### Administrativo e comunicação

- [ ] Permitir visualizar interessados por produto, data, status e preferências quando coletadas. Usar autorização administrativa existente.
- [ ] Avaliar exportação CSV apenas se necessária para operação; restringir acesso e não expor dados em logs ou URLs.
- [ ] Definir canal de notificação e mecanismo de envio antes de implementar automação. Preferir infraestrutura de e-mail já disponível, se existir.
- [ ] Para primeira versão, permitir controle manual do disparo autorizado. Envio automático pode ser etapa posterior; prever deduplicação, tratamento de falhas e registro de envio.
- [ ] Definir retenção, remoção e descadastro, evitando armazenar dados indefinidamente sem finalidade.
- [ ] Registrar métricas simples de interessados por produto, sem confundir com vendas efetivas.

**Critérios de aceitação:** visitante cadastra contato válido; repetição não multiplica registros; administrador autorizado consulta interessados; dados não aparecem publicamente; nenhum pedido/estoque é gerado; opção de descadastro/remoção conforme política definida; se o envio for implementado, teste com ambiente de homologação comprova o disparo sem destinatários reais.

**Escopo inicial:** notificação do lançamento de um produto, não um CRM completo, newsletter generalizada ou integração obrigatória com ferramenta externa.

### DEV-05 — Modalidade de pré-venda

**Objetivo:** vender antecipadamente durante uma janela definida e planejar produção em lote, com informação transparente ao comprador.

**Importante:** a pré-venda é diferente de Em breve (não vende), Sob encomenda (pedido individual com prazo de produção) e Disponibilidade imediata (estoque pronto). Não tratar pré-venda apenas como etiqueta visual.

#### Decisões comerciais a confirmar antes da implementação

| Decisão | Situação |
|---|---|
| Data de início e encerramento | A definir |
| Preço da pré-venda | R$ 79,90 em avaliação |
| Prazo/data de expedição | A definir após validar fornecedor e produção |
| Capacidade máxima de vendas | A definir por disponibilidade de materiais e produção |
| Quantidade mínima de lote | A definir; não condicionar pedidos sem regras claras |
| Pagamento | A definir com base nos meios já integrados |
| Cancelamento, reembolso e atraso | A definir e comunicar antes da compra |
| Status após encerramento | A definir: indisponível, sob encomenda ou estoque imediato, conforme realidade |

#### Requisitos funcionais

- [ ] Adicionar modalidade Pré-venda, se não existir, aproveitando arquitetura de disponibilidade.
- [ ] Cadastrar janela de venda com início/fim e fuso horário explícito, data ou prazo de expedição e limite de pedidos/unidades quando aplicável. Validar datas coerentes e capacidade não negativa.
- [ ] Exibir ao cliente que se trata de pré-venda, período e previsão de expedição, separando transporte de produção. Não usar contagem regressiva fictícia.
- [ ] Antes do início, impedir compra; durante a janela, permitir compra conforme condições; após encerramento ou esgotamento da capacidade, impedir novas compras. Revalidar no servidor.
- [ ] Definir comportamento de reservas, expiração, confirmação de pagamento, cancelamento e devolução de capacidade; reutilizar mecanismos existentes e impedir venda acima do limite em requisições simultâneas.
- [ ] Separar estoque físico disponível da capacidade de pré-venda. Não declarar camisetas prontas que ainda não foram produzidas.
- [ ] Respeitar preço e variantes do produto. Se houver preço especial, usar regra real, documentada e sem histórico de desconto fictício.
- [ ] Registrar no pedido a modalidade, condições comerciais e prazo comunicado no momento da compra, para que mudanças posteriores no cadastro não alterem compromissos já assumidos.
- [ ] Exibir prazo em carrinho, checkout, confirmação e consulta do pedido. Se houver produtos de modalidades diferentes no mesmo carrinho, definir regra de expedição conjunta ou separada e comunicá-la antes do pagamento.
- [ ] Integrar ao fluxo existente de pagamento, cancelamento e atendimento sem redesenhar os meios de pagamento. Testar pagamento pendente, aprovado, recusado e cancelado, incluindo eventos repetidos quando aplicável.
- [ ] Permitir acompanhamento administrativo das unidades confirmadas, pendentes e canceladas por cor/tamanho para planejar produção.
- [ ] Encerrar a oferta sem modificar pedidos anteriores. Não converter automaticamente para estoque imediato sem quantidade real.
- [ ] Tratar atrasos e comunicação ao comprador de acordo com as condições comerciais e obrigações aplicáveis, validadas pelo responsável.

**Critérios de aceitação:** fluxo respeita início, encerramento e capacidade; compra não é autorizada fora da janela; concorrência não permite exceder limite; confirmação/cancelamento mantém consistência; prazo fica registrado no pedido e visível antes do pagamento; estoque físico e pedidos históricos permanecem consistentes; fluxo regular continua funcionando.

**Fora do escopo inicial:** campanha promocional complexa, pagamentos novos, ERP, integração com produção industrial ou automações não necessárias ao primeiro lote.

### DEV-06 — Prazo de produção e expedição

**Objetivo:** informar prazo realista para produção sob encomenda e pré-venda, separado do prazo da transportadora.

- [ ] Inspecionar como o sistema já calcula disponibilidade, expedição, frete e entrega. Reutilizar recursos existentes.
- [ ] Permitir configuração do prazo de produção por produto/modalidade, ou por variação quando a necessidade for real. Diferenciar prazo em dias úteis/corridos e data fixa de expedição na pré-venda.
- [ ] Definir início da contagem (por exemplo, confirmação do pagamento), calendário de dias úteis e feriados se aplicáveis. Não assumir que o sistema já os considera.
- [ ] Exibir prazo de produção/expedição na página, carrinho e checkout; mostrar prazo de transporte separadamente e, se calculável, previsão total. Não somar duas vezes um prazo já incluído no cálculo de entrega.
- [ ] Preservar o prazo comunicado em pedidos já realizados, mesmo se o cadastro for alterado.
- [ ] Para disponibilidade imediata, respeitar o prazo real de manuseio e expedição existente.
- [ ] Bloquear lançamento da modalidade de venda caso o prazo necessário não esteja definido; não divulgar sete dias úteis como valor confirmado sem teste da produção.
- [ ] Medir peso e dimensões do pacote externo real, além da ziplock, e preencher os dados de frete antes de vender.

**Critérios de aceitação:** cliente entende quando o pedido poderá ser enviado e qual prazo corresponde ao transporte; cálculo consistente com modalidade, confirmação de pagamento e dados reais; pedidos históricos não têm prazo alterado; integração de frete existente permanece funcional.

### CFG-03 — Conteúdo, mídia e confiança

**Natureza:** principalmente operacional e de conteúdo, não desenvolvimento.

- [ ] Produzir e aprovar amostras físicas em preto e off-white: caimento, medidas, cobertura da tinta, cura, toque, lavagem, encolhimento e resistência da estampa.
- [ ] Fotografar peças reais: frente, costas, detalhes, gola e acabamento; substituir/complementar mockups claramente identificados.
- [ ] Revisar a descrição com a ficha técnica confirmada: algodão penteado 30.1, 180 g/m², costuras, estampa de quatro cores nas costas e logo frontal. Evitar promessas não verificadas de qualidade ou durabilidade.
- [ ] Confirmar tamanho real da impressão A3, tabela de medidas e instruções de cuidado com fornecedor e tinta utilizada.
- [ ] Confirmar embalagem, stickers e custos finais antes de anunciá-los como itens inclusos.
- [ ] Publicar trailer aprovado no YouTube e utilizar o campo de vídeo já existente, se conveniente. Confirmar direitos comerciais da arte e da trilha antes da publicidade.
- [ ] Revisar políticas de troca, devolução, cancelamento, privacidade, entrega e atendimento conforme a operação e obrigações aplicáveis. Validar informações comerciais e identificação do fornecedor/loja com o responsável.
- [ ] Revisar contato/WhatsApp, páginas institucionais e links. Manter avaliações de clientes apenas quando reais; não criar depoimentos fictícios.
- [ ] Validar custo final no ChegaDePreju, incluindo fretes, insumos, perdas, mão de obra, taxas, impostos e marketing quando não contemplados, antes de confirmar preço comercial.
- [ ] Preparar carrossel e Reel com link válido para a página pública. Antes da venda, usar `Lançamento em breve`; antes de impulsionar, conferir autorizações e funcionamento da página.

**Aceitação:** conteúdo corresponde ao produto real e à modalidade atual, prazos e políticas são acessíveis antes da compra, fotos e mídias estão autorizadas, preço validado e página sem informações fictícias.

## 6. Funcionalidades existentes e itens fora do escopo

### EXIST-01 — SKU por variação

O proprietário confirmou que a funcionalidade já existe. **Não criar tarefa de implementação.**

Apenas quando executar regressão relacionada a produto/variação, conferir que SKU do produto e das variações permanecem persistidos e vinculados corretamente, que cor/tamanho são registrados no item do pedido e que alterações não comprometem pedidos ou integrações existentes. Não impor um novo padrão de SKU no código.

### DEC-01 — Identidade visual do tema

O tema escolhido foi aprovado pelo proprietário entre três variações da plataforma. Não há necessidade de criar outro tema, redesenhar a loja, trocar cores ou adotar uma interface escura. A recomendação anterior de aprimorar identidade visual foi substituída por personalização de conteúdo (CFG-02) e ajuste localizado de galeria (DEV-02).

Melhorias futuras de tema só entram no backlog mediante problema concreto de usabilidade, conversão, acessibilidade ou uma nova decisão do proprietário. Não são bloqueadoras do lançamento.

## 7. QA-01 — Plano de validação e regressão

Executar cenários aplicáveis às tarefas implementadas. Registrar evidência e resultado real; não declarar testes aprovados sem execução. Os critérios abaixo são planejados, não resultados já obtidos.

| ID | Cenário | Resultado esperado |
|---|---|---|
| QA-01.01 | Produto ativo Em breve em desktop/mobile | Página visível, status claro, sem ação de compra |
| QA-01.02 | Requisição direta de carrinho/checkout para Em breve | Backend rejeita compra, sem pedido/reserva indevidos |
| QA-01.03 | Produto no carrinho muda de disponibilidade | Revalidação impede compra não autorizada |
| QA-01.04 | Imediato, sob encomenda e indisponível existentes | Comportamento anterior preservado |
| QA-01.05 | Quatro mockups e imagens de outras proporções | Galeria funcional, sem corte indevido ou overflow |
| QA-01.06 | Tabela de medidas e produto sem tabela | Consulta correta; ausência não causa erro |
| QA-01.07 | Oito combinações de cor/tamanho e SKUs existentes | Variações e vínculos preservados |
| QA-01.08 | Cadastro de interessado válido/inválido/repetido | Validação, proteção e deduplicação corretas |
| QA-01.09 | Consulta/exportação de interessados | Apenas usuários autorizados; dados protegidos |
| QA-01.10 | Pré-venda antes, durante e após a janela | Compra permitida exclusivamente nas condições válidas |
| QA-01.11 | Últimas unidades e compras concorrentes | Capacidade não excedida |
| QA-01.12 | Pagamento pendente, aprovado, recusado e cancelado | Estado, reservas e capacidade consistentes |
| QA-01.13 | Alteração posterior de preço/prazo/modalidade | Pedidos existentes preservam condições contratadas |
| QA-01.14 | Prazo de produção + transporte e carrinho misto | Informação coerente, sem promessa conflitante |
| QA-01.15 | Checkout com endereço e frete de teste | Peso/dimensões e valores corretos, sem cobrança real |
| QA-01.16 | Três variações de tema | Ausência de regressões e conteúdo de loja isolado |
| QA-01.17 | Preço de lançamento e SEO | Sem desconto fictício, disponibilidade coerente e links válidos |
| QA-01.18 | Navegação e foco de galeria/modal/formulário | Funcional em mobile e teclado, sem bloqueios indevidos |

### Evidências esperadas por tarefa

- Resumo das alterações e arquivos afetados.
- Testes automatizados relevantes, quando aplicável, com comandos e resultados.
- Testes manuais relevantes e capturas desktop/mobile para alterações visuais.
- Validação das regras de negócio no backend para alterações comerciais.
- Limitações, testes não executados e dependências pendentes.
- Orientações de migração/publicação e rollback, se houver mudança persistente.

## 8. Ordem de execução recomendada

### Marco A — Página pública pronta para divulgação

- [ ] CFG-01: corrigir descrição/preço e conferir variações.
- [ ] DEV-01: implementar Em breve e bloqueio de compra.
- [ ] DEV-02: ajustar galeria no tema escolhido.
- [ ] DEV-03: obter medidas reais e exibir tabela.
- [ ] CFG-02: ajustar textos já configuráveis.
- [ ] QA-01: validar apresentação e bloqueio de compra, incluindo mobile.

Se ainda não houver medidas reais, manter a pendência visível no planejamento, sem inventar dados. Divulgação orgânica de teaser pode ser considerada antes da tabela completa, desde que não permita compra e não faça afirmações não comprovadas.

### Marco B — Pré-lançamento com captação

- [ ] DEV-04: captar interessados com regras de privacidade e comunicação definidas.
- [ ] CFG-03: preparar materiais, autorizações e amostras em paralelo.
- [ ] QA-01: validar formulário e página pública.

### Marco C — Abertura de pré-venda e venda regular

- [ ] Confirmar custos, preço, capacidade e prazos reais.
- [ ] DEV-05: modalidade Pré-venda e controle de capacidade.
- [ ] DEV-06: prazos e integração com entrega.
- [ ] CFG-03: finalizar fotos, tabela, políticas e dados de frete.
- [ ] QA-01: testar jornada completa em homologação, incluindo pagamentos e concorrência.
- [ ] Aprovar comercialmente a abertura da venda e publicar somente após validação.

Não é obrigatório implementar DEV-04 para publicar uma página informativa, nem abrir pré-venda para vender sob encomenda posteriormente. A ordem pode ser ajustada de acordo com o modelo comercial aprovado, mantendo os bloqueadores de cada modalidade.

## 9. Como utilizar este backlog com Codex ou outro agente

Solicitar uma tarefa por vez, usando seu ID. Exemplo de prompt:

```text
Leia o AGENTS.md, a documentação existente e NOKTAR_ECOMMERCE_BACKLOG.md.
Implemente exclusivamente DEV-01 (Disponibilidade Em breve), respeitando seus requisitos e critérios de aceitação.
Antes de alterar, verifique a arquitetura e os fluxos existentes de disponibilidade, estoque, carrinho e checkout. Reutilize a estrutura atual.
Preserve os três temas, as disponibilidades atuais, o SKU por variação e os pedidos existentes. Não altere módulos não relacionados nem faça redesign.
Implemente as validações necessárias no backend e os ajustes localizados na interface. Execute os testes relevantes em ambiente seguro.
Ao concluir, informe as alterações, arquivos afetados, testes executados, resultados e pendências. Interrompa somente em caso de risco relevante ou impedimento real.
```

Para outras tarefas, substituir o ID e as referências específicas. Não solicitar implementação integral do backlog em um único prompt.

## 10. Histórico de decisões

| Data | Decisão |
|---|---|
| 10/12/2026 | Cadastro do primeiro produto realizado, conforme informado pelo proprietário. |
| 10/12/2026 | Awaken the Beast terá apenas a edição de quatro cores; Full Color descartada para este drop. |
| 10/12/2026 | SKU por variação confirmado como existente; retirado da lista de desenvolvimento. |
| 10/12/2026 | Tema atual escolhido entre três opções; redesign retirado do escopo. |
| 10/12/2026 | Mantidas melhorias localizadas de galeria, disponibilidade, tabela de medidas, captação, pré-venda e conteúdo. |

**Princípio de execução:** melhorar o que impacta a experiência e viabiliza a venda, sem criar novas demandas técnicas desnecessárias. O objetivo é lançar a NOKTAR com segurança e rentabilidade, preservando a plataforma existente.

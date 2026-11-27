# Evolução do Sistema MOBEL

Este registro acompanha o código versionado. Dados de clientes, estoque, fotografias
enviadas e backups pertencem à instalação local e não são publicados neste repositório.

## 27/11/2026 — Reuso logístico, decisão de produção e atendimento semanal

### Logística e disponibilidade

- Pedidos consecutivos passaram a identificar quando a nova entrega depende da coleta e do retorno físico de outro pedido.
- O diagnóstico considera componentes compartilhados dos produtos compostos, respeita a ordem cronológica e sugere antecipação da coleta quando aplicável.
- A ficha operacional registra a decisão entre ajustar a logística ou produzir/substituir material; a pendência é cancelada quando datas ou estoque eliminam a falta.

### Catálogo, seleção e preços

- Filtros comerciais de categoria e subcategoria foram refinados em pedidos e orçamentos, com ícones configuráveis e imagens maiores.
- A seleção recolhe e reabre preservando o contexto da categoria, e o endereço do cliente volta a ficar disponível após o cadastro rápido.
- Na edição, o sistema informa divergência entre o preço salvo e o preço atual do catálogo, preservando a decisão comercial do usuário.

### Motor de cores e produção

- A cor escolhida no conjunto comercial é propagada aos módulos internos compatíveis.
- Mestres aprovados são recarregados após reconexão e os dados preenchidos permanecem na tela quando o salvamento falha.
- Produtos compostos válidos podem originar mestre visual, modelos inativos deixam a fila operacional e a conversão de orçamento sincroniza a forração com a produção.
- O plano de corte dos bares forrados passou a respeitar a largura útil de 1,50 m do Oxford e a somar corretamente o consumo linear.

### Atendimento

- Foi criado painel semanal com orçamentos em aberto e pedidos confirmados, navegação entre semanas e acesso direto às fichas.

Este marco continua pertencendo à **V2 em desenvolvimento**. Não representa publicação em ambiente de produção.

## 13/11/2026 — Catálogo navegável, disponibilidade composta e produção integrada

### Catálogo e seleção comercial

- Pedidos e orçamentos passaram a oferecer filtros encadeados de categoria e subcategoria nas telas de criação e edição.
- As categorias podem receber ícones editáveis e os resultados comerciais ganharam miniaturas maiores.
- A reorganização inicial separa apresentações de madeira, pretas e forradas sem criar uma classificação paralela para conjuntos.
- Componentes e serviços internos continuam fora da seleção comercial, preservando as regras existentes de produtos simples, compostos e conjuntos.

### Estoque e disponibilidade

- O resumo de disponibilidade consolida componentes de conjuntos fixos e reage à mudança de quantidade.
- Componentes compartilhados são considerados uma única vez no consumo do pedido, evitando duplicação de tampos, bases e estruturas.
- Produtos físicos inteiros recebem descrições próprias de falta; serviços sem estoque não aparecem como saldo artificial.

### Cores, mestres e produção

- A foto original do serviço é preservada quando a cor ainda não possui prévia ou quando o mestre não está aprovado.
- Famílias visuais podem ser inferidas da composição válida no primeiro salvamento do mestre.
- Pendências de produção distinguem tecido, capa, colchão e estrutura física e preservam o vínculo com o pedido de origem.
- Planos de corte e fichas de produção receberam ajustes de cálculo e apresentação, sem movimentar estoque automaticamente.

### Validação realizada

- A navegação foi validada visualmente no navegador interno do Codex em novo pedido, edição de pedido, novo orçamento e edição de orçamento.
- A categoria Bares exibiu Forrado, Madeira e Preto; os resultados respeitaram a subcategoria e preservaram os conjuntos comerciais.
- Categorias com uma única subcategoria mantiveram o seletor visível.
- Nenhum erro de console foi registrado nesses testes.

### Próximo marco

- Capturas de tela do portfólio, sem dados pessoais.
- Autenticação de usuários e revisão de segurança.
- Hospedagem e revisão responsiva para uso em celular.

## 30/10/2026 — Marco de cores, composição e produção

O trabalho desde o último commit de 13/10 concentrou-se em transformar regras
operacionais da MOBEL em fluxos editáveis. Esta etapa reúne mudanças ainda em
validação na instalação local; não representa uma versão de produção.

### Catálogo e motor de cores

- Famílias, vínculos de produtos, cores e aliases passam a ter telas de configuração.
  Produtos com capa física e móveis com forração sob demanda seguem regras distintas.
- Mestres fotográficos, máscaras, amostras e prévias têm revisão humana antes da
  publicação. A simulação não substitui automaticamente a foto do produto.
- Uma cor escolhida para forração sem capa cria uma foto contextual na linha comercial;
  o estoque continua pertencendo à estrutura física compartilhada.
- Produtos com capa cadastrada podem resolver uma cor informada na observação para
  uma variante existente. Cor nova permanece identificada para planejamento.

### Orçamentos, pedidos e disponibilidade

- Criação, edição e visualização exibem cores e prévias contextuais quando há mestre
  e amostra compatíveis, preservando a descrição livre do item.
- O resumo de disponibilidade mostra componentes limitantes e faltas, sem tratar
  consumo de tecido sob demanda como estoque fictício.
- A interface de datas e os avisos foram ajustados para não encobrir diálogos.

### Produção e corte

- Pedidos confirmados podem gerar pendências de produção para componentes/capas
  insuficientes, cores novas e serviços de forração; há também cadastro manual.
- Cada ficha possui quantidade, prazo, status e histórico. Marcar como produzida
  **não movimenta estoque**; a quantidade física conferida é registrada no produto.
- A ficha e a calculadora consultam as medidas técnicas cadastradas. O plano
  apresenta cortes, aproveitamento, sobras e metragem por quantidade. O resumo
  consolidado agrupa metragem por material e cor, sem compensar automaticamente
  retalhos entre produtos diferentes.

### Evidência e limites deste marco

- Sintaxe conferida em 52 arquivos PHP e 12 JavaScripts alterados ou novos.
- O teste de recoloração preservou madeira, transparência e sombras.
- A revisão visual e operacional continua necessária por família e no navegador.
  Serviços com apenas consumo linear cadastrado exibem referência de compra,
  não um molde detalhado.
- A instalação local contém cadastros e imagens que o Git não distribui. Uma nova
  instalação precisa de migrações, referências e fotos aprovadas próprias.

## 13/10/2026 — Conjuntos comerciais

- `c13865c`: grupos fixos e filtros encadeados no cadastro de produtos.
- `c673535`: itens fixos em pedidos e orçamentos.
- `eaa658c`: regressão dos conjuntos e contexto operacional.

## Até 31/07/2026 — Base versionada anterior

Os commits anteriores registram cadastro, composição, estoque temporal, fluxo
comercial e documentação inicial. Veja `git log` para a sequência completa;
este changelog começa nos marcos operacionais de outubro, sem reescrever datas
ou resultados dos commits antigos.

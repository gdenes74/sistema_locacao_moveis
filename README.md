📜 [Conheça a história completa do projeto](docs/negocio/historia-projeto.md)

# 🎪 Sistema Operacional de Locação para Eventos — Mobel Festas
## 🚀 Navegação Rápida

📚 [Documentação Completa](docs/README.md)

📊 [Diagramas e Blueprint](docs/diagramas/README.md)

📜 [História do Projeto](docs/negocio/historia-projeto.md)

🧩 [Motor de cores e produção](docs/arquitetura/motor-cores-e-producao.md)

🗓️ [Evolução recente](CHANGELOG.md)

🌿 [Versionamento e promoção](docs/roadmap/promocao-versoes.md)
![PHP](https://img.shields.io/badge/PHP-8%2B-777BB4?logo=php\&logoColor=white)
![MariaDB](https://img.shields.io/badge/MariaDB-003545?logo=mariadb\&logoColor=white)
![MVC](https://img.shields.io/badge/Architecture-MVC-blue)
![Status](https://img.shields.io/badge/Status-Active%20Development-success)
![Real Business](https://img.shields.io/badge/Built%20for-Real%20Business-success)
![Started](https://img.shields.io/badge/Started-2019-orange)

> Sistema desenvolvido a partir das necessidades reais da operação da Mobel Festas, empresa do segmento de locação de móveis e itens para eventos.

## Marco operacional de outubro de 2026

O catálogo passou a distinguir **componentes físicos**, **produtos comerciais
compostos** e **serviços de forração**. Famílias e vínculos do motor de cores
podem ser configurados no sistema; fotos mestre, máscaras e amostras exigem
revisão antes da publicação.

Em orçamentos e pedidos, a cor pode selecionar uma capa física cadastrada ou
servir de referência ilustrativa para uma forração sob demanda. A disponibilidade
continua baseada nos componentes reais. Pedidos confirmados podem gerar fichas
de produção para faltas, capas novas e forrações. As fichas mostram histórico e
plano de corte; concluir uma ficha não soma estoque automaticamente.

Este é um **marco de desenvolvimento local**, com validação operacional em
andamento. O Git contém o código e a documentação, enquanto as fotos enviadas,
os dados do negócio e os backups permanecem na instalação local. Consulte
[o fluxo técnico](docs/arquitetura/motor-cores-e-producao.md) e
[o registro da evolução](CHANGELOG.md) antes de instalar ou continuar a etapa.

## Marco operacional de novembro de 2026

O catálogo passou a usar filtros encadeados de categoria e subcategoria nas
telas de criação e edição de pedidos e orçamentos. As categorias podem receber
ícones editáveis e os produtos aparecem com miniaturas maiores durante a
seleção. Conjuntos comerciais permanecem na classificação de sua apresentação,
sem criar uma categoria paralela para montagem.

O resumo de disponibilidade consolida componentes compartilhados de conjuntos
fixos e reage à alteração de quantidade. Produtos físicos inteiros recebem a
descrição correta da falta; serviços sem estoque não viram saldo fictício. A
produção pendente distingue tecido, capa, colchão e estrutura física e mantém a
origem no pedido que gerou a necessidade.

Essa etapa foi validada visualmente no navegador interno em novo pedido, edição
de pedido, novo orçamento e edição de orçamento. A categoria Bares exibiu as
subcategorias Forrado, Madeira e Preto, com resultados correspondentes; uma
categoria com apenas uma subcategoria manteve o seletor visível. A revisão
visual do portfólio e a captura de telas continuam como próximo marco.

## Continuação da V2 — novembro de 2026

A disponibilidade passou a reconhecer o **reuso logístico entre pedidos**:
uma entrega pode depender da coleta e do retorno dos mesmos componentes físicos
usados por outro evento. A operação pode antecipar a coleta ou registrar a
decisão de produzir/substituir material, mantendo a origem e o histórico da
pendência sem movimentar estoque automaticamente.

O motor visual ganhou propagação de cor nos módulos de conjuntos comerciais,
recuperação após reconexão e vínculo mais estável entre mestre aprovado,
orçamento, pedido e produção. O cálculo de tecido dos bares forrados passou a
considerar corretamente a largura útil do Oxford e o consumo linear.

Também foi acrescentado um painel semanal de atendimento, reunindo orçamentos
em aberto e pedidos confirmados. Este repositório ainda representa uma **V2 em
desenvolvimento local**, com dados reais usados na homologação operacional. A
publicação como software de produção depende de autenticação, revisão de
segurança, backup, ambiente separado e implantação controlada.

---

# 📖 Sobre o Projeto

Este projeto surgiu da necessidade de transformar processos operacionais reais em uma ferramenta digital capaz de apoiar a gestão e execução das atividades da empresa.

A ideia começou em 2019 e evoluiu ao longo dos anos, combinando experiência prática no setor de eventos com conhecimentos adquiridos em desenvolvimento de sistemas, banco de dados, modelagem e análise de processos.

Hoje o sistema já é utilizado como apoio à operação e continua evoluindo conforme as necessidades da empresa.

---

# 📊 Projeto em Números

* 🏢 Baseado em uma operação real de locação para eventos
* 📅 Concebido em 2019
* 🎓 Evoluído após formação técnica em Desenvolvimento de Sistemas
* 🗄️ Mais de 30 tabelas no banco de dados
* 📦 Controle completo de orçamentos e pedidos
* ⏳ Controle temporal de estoque
* 🧩 Produtos compostos, kits e componentes
* 🖨️ Impressões operacionais
* 📚 Documentação técnica estruturada
* 📊 Diagramas e ERDs por domínio

---

# 🧭 Visão Geral

```text
Cliente
   ↓
Orçamento
   ↓
Pedido
   ↓
Produção
   ↓
Evento
   ↓
Retorno
```

O objetivo é representar digitalmente o fluxo operacional da empresa, desde o atendimento comercial até a execução e retorno dos eventos.

---

# 🚀 Principais Funcionalidades

### 👥 Clientes

* Cadastro de clientes
* Consulta e histórico

### 🪑 Produtos

* Cadastro de produtos
* Fotos
* Categorias
* Seções
* Subcategorias

### 📄 Comercial

* Orçamentos
* Conversão para pedidos
* Impressões operacionais

### 📦 Operação

* Controle de pedidos
* Controle temporal de estoque
* Reserva de itens por período
* Controle de disponibilidade

### 🧩 Produtos Compostos

* Kits
* Componentes
* Variações e acabamentos
* Grupos de composição

### 🛠️ Produção

* Fluxos operacionais
* Organização dos itens

### 🔮 Estruturas Planejadas

* Lavanderia
* Manutenção
* Ocorrências operacionais

---

# 🏗️ Arquitetura

O sistema utiliza uma arquitetura MVC simplificada desenvolvida em PHP.

```text
Usuário
   ↓
Views
   ↓
Models
   ↓
Banco de Dados MariaDB
```

Ferramentas utilizadas:

* PHP
* MariaDB / MySQL
* HeidiSQL
* HTML
* CSS
* JavaScript
* Git
* GitHub

---

# 🎯 Objetivo

Este projeto não tem como objetivo se tornar um ERP genérico ou competir com grandes plataformas empresariais.

Seu foco é atender de forma prática e eficiente as necessidades da operação da Mobel Festas, evoluindo conforme os processos reais da empresa evoluem.

O conceito adotado é:

```text
Sistema Operacional de Locação para Eventos
```

---

# 📚 Documentação

A documentação do projeto encontra-se organizada em:

```text
docs/
│
├── arquitetura/
├── banco-dados/
├── diagramas/
├── negocio/
└── roadmap/
```

Documentação principal:

* História do Projeto
* Contexto Operacional
* Regras de Negócio
* Arquitetura Geral
* Estrutura MVC
* Modelagem do Banco
* Roadmap

---

# 📊 Documentação Visual

Os diagramas do projeto estão organizados por domínio em:

```text
docs/diagramas/
```

Incluindo:

* Blueprint Geral do Sistema
* Visão Geral dos Domínios
* Fluxo Comercial
* Fluxo Operacional
* Catálogo de Produtos
* Estoque Temporal
* Produtos Compostos
* Arquitetura MVC
* ERD Comercial
* ERD Catálogo
* ERD Operação
* ERD Completo Resumido
* Roadmap Visual

---

# 🧠 Conceito

Mais do que um sistema de cadastro, este projeto busca representar o conhecimento operacional acumulado ao longo de anos de atuação no setor de eventos.

O sistema combina:

* Gestão operacional
* Regras de negócio
* Controle de estoque temporal
* Organização de eventos
* Desenvolvimento de software
* Modelagem de dados

---

# 📌 Status Atual

✅ Clientes

✅ Produtos

✅ Categorias e Subcategorias

✅ Orçamentos

✅ Pedidos

✅ Impressões

✅ Controle Temporal de Estoque

✅ Produtos Compostos

✅ Documentação Técnica

✅ Diagramas e ERDs

🔄 Cadastro completo do catálogo de produtos

🔄 Melhorias operacionais contínuas

🔄 Evolução da documentação

🔄 Autenticação de usuários, hospedagem e revisão de segurança

🔄 Capturas de tela e revisão visual responsiva

## 🖥️ Telas do sistema

As capturas de tela serão adicionadas depois da revisão visual final, sem dados
de clientes. A seleção prevista cobre o catálogo comercial, a disponibilidade
por componentes, o motor de cores e a produção com plano de corte.

---

# 📜 História do Projeto

A história completa do projeto pode ser encontrada em:

```text
docs/negocio/historia-projeto.md
```

---

# 🤝 Observação

Este projeto é desenvolvido continuamente e reflete tanto a evolução técnica quanto a evolução dos processos operacionais da empresa.

Cada nova funcionalidade implementada busca resolver problemas reais identificados no dia a dia da operação.

A documentação e os diagramas evoluem juntamente com o sistema, servindo como registro técnico e histórico do projeto.

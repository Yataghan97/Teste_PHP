# Processamento de Pagamentos - Gateway PAGCOMPLETO

Projeto em PHP para processar pagamentos de pedidos utilizando o gateway PAGCOMPLETO, conforme exercício de integração com API REST.

## Descrição

Este projeto realiza a integração com o gateway de pagamento PAGCOMPLETO para processar pedidos de lojas que utilizam esse gateway. Apenas pedidos na situação **"Aguardando Pagamento"** e com a forma de pagamento **"Cartão de Crédito"** são processados.

O sistema envia os dados do pedido e pagamento para a API do gateway, atualiza a situação do pedido conforme o resultado da transação e armazena o retorno da API na tabela `pedidos_pagamentos`.

## Tecnologias

- PHP 8.x
- PostgreSQL
- PDO para conexão com banco de dados
- cURL para requisições HTTP
- pgAdmin (opcional para administração do banco)

## Banco de Dados

O banco de dados contém as seguintes tabelas principais:

- `clientes`
- `pedidos`
- `pedidos_pagamentos`
- `formas_pagamento`
- `gateways`
- `lojas_gateway`
- `pedido_situacao`

Os scripts de criação e inserção de dados estão disponíveis na pasta `/database`.

## Configuração

1. Configure o arquivo `config.php` com os dados da conexão PostgreSQL:

```php
$dsn = 'pgsql:host=localhost;port=5432;dbname=ecompleto';
$user = 'postgres';
$password = 'sua_senha_aqui';

$pdo = new PDO($dsn, $user, $password);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
```

## Como Executar
No terminal, rode o script para processar os pagamentos:

php processa_pagamentos.php


## Estrutua do projeto
/
├── config.php
├── processa_pagamentos.php
├── teste_conexao.php
├── database/
│   ├── clientes.sql
│   ├── pedidos.sql
│   ├── pedidos_pagamentos.sql
│   └── ...
└── README.md



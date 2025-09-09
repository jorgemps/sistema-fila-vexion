# Sistema de Fila de Atendimento - Vexion

## Descrição
Sistema de gerenciamento de fila de atendimento para vendedores com integração à API da ALMODE.

## Funcionalidades
- Gerenciamento de fila de vendedores
- Registro de atendimentos
- Integração com API ALMODE para busca de vendas
- Dashboard com relatórios e estatísticas
- Sincronização automática de vendedores
- Cadastro manual de vendedores

## Estrutura do Projeto
```
fila-vexion/
├── public/           # Arquivos públicos (ponto de entrada)
├── app/
│   ├── controllers/  # Controladores da aplicação
│   ├── models/      # Modelos de dados
│   ├── views/       # Templates das páginas
│   └── config/      # Arquivos de configuração
├── assets/          # CSS, JS, imagens
├── sql/            # Scripts do banco de dados
└── README.md       # Este arquivo
```

## Configuração para Hostinger
1. Faça upload de todos os arquivos para o diretório public_html
2. Configure o banco de dados MySQL no painel da Hostinger
3. Execute o script sql/database.sql
4. Configure as credenciais no arquivo app/config/config.php

## Credenciais de Teste ALMODE
- URL: https://franquias.amctextil.com.br/
- Usuário: teste1
- Senha: teste123
- ID da Loja: 34f660f4-39e4-40e8-92bd-8a2f274a1efe


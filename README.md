# Sistema Organizador de Achados e Perdidos 📦🔍

Sistema web completo desenvolvido rigorosamente conforme as especificações descritas em [`requisitos.md`](requisitos.md), projetado para organizar de forma eficiente o fluxo de itens achados e perdidos.

---

## 🚀 Funcionalidades Principais

### 1. Perfil Perdedor / Visitante (Acesso Livre - Sem Login)
- **Catálogo Público Responsivo:** Visualização em grade e cards de todos os objetos sob custódia do setor.
- **Busca em Tempo Real & Filtros:** Filtre por termo de busca, categoria (*Eletrônicos, Documentos, Chaves, Acessórios, Roupas, Outros*) e status.
- **Canal de Reivindicação Direto:** Formulário público para entrar em contato com a equipe de achados e perdidos para reivindicar um objeto específico ou descrever algo que perdeu.
- **Detalhes Completos:** Exibição de fotos, data de localização, local exato e instruções de retirada.

### 2. Perfil Funcionário (Acesso Restrito com Login Único)
- **Autenticação Segura:** Senhas criptografadas com hash **BCrypt** (`password_hash` e `password_verify`).
- **Dashboard Administrativo:** Indicadores em tempo real (Total de itens, Aguardando reivindicação, Em análise, Devolvidos e Taxa de sucesso).
- **CRUD Completo de Itens:** Cadastro com upload de fotografias, edição, exclusão e alteração de status.
- **Registro Oficial de Devolução:** Formulário com registro obrigatório do nome e documento oficial (RG/CPF) de quem retirou o pertence.
- **Central de Atendimento:** Leitura e resposta às mensagens enviadas pelos visitantes/perdedores.
- **Página de Históricos & Logs de Auditoria:** Rastreabilidade total de cada ação efetuada por qualquer usuário (logins, cadastros, alterações, exclusões e contatos), registrando data/hora, autor, IP e detalhes para conformidade e auditorias futuras.

---

## 🛠️ Stack Tecnológico

| Camada | Tecnologia | Detalhes |
|---|---|---|
| **Backend** | PHP 8.x estruturado | Sessões nativas com proteção contra session fixation |
| **Banco de Dados** | MySQL (PDO) | Queries 100% parametrizadas (Prepared Statements contra SQL Injection) + Fallback transparente |
| **Frontend** | HTML5, PHP, Tailwind CSS | Layout 100% responsivo priorizando **Mobile-First** |
| **Interface & UX** | Notificações TOAST e MODAL | Toasts dinâmicos para feedbacks e Modais elegantes substituindo alerts/confirms nativos |

---

## 📂 Estrutura Modular do Projeto

```
organizador-achados-perdidos/
├── bd.php                  # Conexão PDO segura com MySQL (com auto-criação e fallback)
├── database.sql            # Script SQL oficial para importação MySQL / phpMyAdmin
├── index.php               # Página pública (Catálogo de itens e busca mobile-first)
├── backend/
│   ├── auth.php            # Sessões nativas, login com Bcrypt e logout
│   ├── itens.php           # Regras de negócio de itens (CRUD, fotos e devoluções)
│   ├── contatos.php        # Recebimento de mensagens de perdedores e respostas da equipe
│   └── auditoria.php       # Consulta e filtros do histórico de auditoria
├── includes/
│   ├── header.php          # Navbar responsiva, Tailwind CSS e container de Toasts
│   └── footer.php          # Rodapé e motores de Toast e Modal customizados
├── views/
│   ├── login.php           # Tela de autenticação exclusiva para funcionários
│   ├── painel.php          # Dashboard com métricas e resumos rápidos
│   ├── gerenciar_itens.php # Gestão administrativa de itens e devoluções
│   ├── item_detalhes.php   # Detalhes públicos do objeto com formulário de reivindicação
│   ├── mensagens.php       # Caixa de entrada das solicitações enviadas por perdedores
│   ├── historico.php       # Página de históricos e logs detalhados de auditoria
│   └── contato.php         # Formulário de contato para quem perdeu algo
├── uploads/                # Armazenamento das fotos enviadas
├── README.md               # Esta documentação
└── requisitos.md           # Requisitos oficiais do projeto
```

---

## 🔑 Credenciais Padrão de Acesso

Para acessar a área restrita do funcionário:
- **E-mail:** `admin@achados.com`
- **Senha:** `admin123` *(criptografada internamente com Bcrypt)*

> Visitantes e perdedores **não necessitam de login** e podem navegar e enviar mensagens diretamente.

---

## ⚡ Como Executar o Projeto

### Opção 1: Servidor Embutido do PHP (Mais Rápido)
1. Abra o terminal na pasta do projeto:
   ```bash
   cd organizador-achados-perdidos
   ```
2. Inicie o servidor PHP:
   ```bash
   php -S localhost:8000
   ```
3. Acesse no navegador:
   ```
   http://localhost:8000
   ```

*(Caso o MySQL não esteja ativo no momento, o sistema ativa um banco SQLite local automaticamente para que você possa navegar e testar todas as telas imediatamente!)*

### Opção 2: Com XAMPP / WampServer (MySQL)
1. Copie a pasta do projeto para `htdocs` (ex: `C:\xampp\htdocs\organizador-achados-perdidos`).
2. Inicie o **Apache** e o **MySQL** no painel do XAMPP.
3. Se desejar importar manualmente, acesse `http://localhost/phpmyadmin` e importe o arquivo `database.sql` (ou deixe o script `bd.php` criar o banco automaticamente na primeira execução).
4. Abra no navegador:
   ```
   http://localhost/organizador-achados-perdidos
   ```

---

## 🛡️ Atendimento às Regras Globais dos Requisitos

- ✅ **Uso obrigatório de PDO:** Todas as consultas utilizam `PDO::prepare` e `execute` com parâmetros nomeados/posicionais, blindando contra SQL Injection.
- ✅ **Separação de Camadas:** Arquivo de conexão dedicado (`bd.php`), rotinas de backend isoladas (`backend/`) e visualizações em `views/` e `index.php`.
- ✅ **Mobile-First & Tailwind CSS:** Design moderno, fluido, adaptável para celulares, tablets e telas widescreen.
- ✅ **Mensagens em TOAST:** Alertas e feedbacks visuais em balões animados (Toasts) com auto-fechamento e indicador de progresso.
- ✅ **Substituição de Caixas Nativas por MODAL:** `window.alert` e `window.confirm` tratados por Modais elegantes customizados em Tailwind.
- ✅ **Auditoria Completa:** Cada inserção, edição, devolução, mensagem e tentativa de login é auditada na tabela `logs_auditoria`.

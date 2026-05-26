# BarberPro 💈

Sistema comercial completo para gestão de barbearias em PHP + MySQL. Desenvolvido com uma interface moderna em Dark Mode, recursos de segurança robustos e portal de agendamentos online para clientes.

## 🚀 Novidades da Versão Comercial

Esta versão transforma o MVP básico em um produto SaaS/Licenciável pronto para produção:

* 🔒 **Painel de Autenticação & Níveis de Acesso (ACL):**
  * Tela de Login segura com controle de sessões e regeneração de IDs contra fixação de sessão.
  * Divisão de privilégios: **Admin** (acesso completo a relatórios, configurações e cadastros) e **Barbeiro** (acesso restrito à sua própria agenda).
* 📅 **Agenda Visual Interativa (FullCalendar.js):**
  * Calendário semanal, diário e mensal interativo para visualização rápida dos horários ocupados e livres.
  * Cores dinâmicas associadas ao status do agendamento (Pendente = Laranja, Confirmado = Verde, Cancelado = Vermelho).
* ⚡ **Validação Inteligente Anticonflito:**
  * Bloqueia automaticamente tentativas de marcar dois clientes no mesmo horário com o mesmo barbeiro.
  * Valida se a marcação respeita o expediente comercial da barbearia.
* 📱 **Portal Público do Cliente (Agendamento Online):**
  * Página externa responsiva e otimizada para celular.
  * Permite ao cliente final solicitar agendamentos livres.
  * Busca inteligente pelo CPF do cliente para evitar duplicidade ou cria um novo registro instantaneamente.
* ⚙️ **Painel de Configurações Dinâmicas:**
  * Altere o nome da barbearia, telefone, endereço e horário comercial sem mexer no código ou no banco. O header adapta o nome dinamicamente.
* 🛠️ **Banco de Dados Auto-Healing (Migrações Automáticas):**
  * O sistema atualiza o schema de dados por conta própria. Ao rodar o sistema pela primeira vez, as novas tabelas (`usuario` e `configuracao`) são criadas e populadas automaticamente no banco de dados.

---

## 🛠️ Stack Tecnológica

* **Backend:** PHP 8.0+ com PDO (Prepared Statements em 100% das queries)
* **Banco de Dados:** MySQL / MariaDB (`barber_pro`)
* **Frontend:** HTML5 + CSS3 (Glassmorphism & Micro-animações) + Vanilla JS + FullCalendar.js v6
* **Segurança:** Proteção CSRF, Proteção contra SQL Injection via PDO e sanitização de saídas com `htmlspecialchars()` contra XSS.

---

## 📦 Instalação

### 1. Configurar o Repositório e Servidor
Clone os arquivos para o seu computador e crie um link simbólico (Junction) na pasta do XAMPP/Apache (ou clone diretamente dentro de `C:\xampp\htdocs\barberpro`):
```powershell
New-Item -ItemType Junction -Path "C:\xampp\htdocs\barberpro" -Target "C:\Caminho\Do\Seu\Projeto"
```

### 2. Configurar o Banco de Dados
Acesse o phpMyAdmin, crie o banco de dados `barber_pro` e importe o arquivo de schema base:
```
sql/barberpro.sql
```

### 3. Configurar Conexão
Edite o arquivo `db.php` se necessário para ajustar suas credenciais locais do MySQL:
```php
define('DB_USER', 'root');
define('DB_PASS', ''); // sua senha do MySQL no XAMPP
```

### 4. Acessar o Painel
Abra no navegador:
```
http://localhost/barberpro/
```
*As tabelas de controle comercial (`usuario` e `configuracao`) serão criadas e populadas automaticamente no primeiro acesso.*

---

## 🔑 Credenciais de Acesso (Demonstração)

* **E-mail:** `admin@barberpro.com.br`
* **Senha:** `admin123`

---

## 📱 Portal Público de Agendamento

Para disponibilizar o agendamento online para os clientes de seus compradores:
```
http://localhost/barberpro/agendar.php
```

---

## 📂 Estrutura de Pastas Atualizada

```
barberpro/
├── db.php                  # Conexão PDO + Migrador Automático de tabelas
├── index.php               # Dashboard Administrativo com estatísticas
├── login.php               # Tela de login
├── logout.php              # Finalizador de sessão seguro
├── calendario.php          # Agenda visual semanal/diária interativa
├── agendar.php             # Portal público do cliente (Agendamento online)
├── configuracoes.php       # Painel administrativo de regras e branding
├── sql/
│   └── barberpro.sql       # Schema base + dados iniciais
├── assets/
│   ├── css/style.css       # Design System Dark Mode
│   └── js/main.js          # Máscaras de input (CPF e Telefone)
├── includes/
│   ├── auth.php            # Verificador de segurança de sessão
│   ├── header.php          # Sidebar dinâmica (Admin/Barbeiro) e topo
│   └── footer.php          # Rodapé reutilizável
├── agendamentos/
│   ├── api.php             # Retorna agendamentos em JSON para o FullCalendar
│   ├── index.php           # CRUD - Lista de agendamentos
│   ├── form.php            # CRUD - Criar/Editar com prevenção de conflitos
│   └── action.php          # CRUD - Ações de status
├── clientes/               # CRUD - Gerenciamento de clientes
├── barbeiros/              # CRUD - Gerenciamento de barbeiros
└── servicos/               # CRUD - Gerenciamento de serviços
```

---

## 📜 Licença

MIT


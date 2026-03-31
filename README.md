# 🏨 Belle Vue — Sistema de Hotelaria

Sistema de gerenciamento de hotel/pousada em PHP puro + MySQL + TailwindCSS.

---

## 📁 Estrutura de Arquivos

```
hotel/
├── index.php               → Redirecionador
├── login.php               → Tela de login
├── logout.php              → Encerra sessão
├── database.sql            → Script do banco de dados
│
├── config/
│   ├── database.php        → Configuração do MySQL
│   └── sessao.php          → Sessão e autenticação
│
├── includes/
│   ├── header.php          → Cabeçalho + Sidebar
│   └── footer.php          → Rodapé
│
└── pages/
    ├── dashboard.php       → Painel inicial
    ├── quartos.php         → Gerenciar quartos
    ├── hospedes.php        → Gerenciar hóspedes
    ├── reservas.php        → Gerenciar reservas
    ├── hospedagens.php     → Check-in / Check-out
    ├── pagamentos.php      → Pagamentos
    └── comprovante.php     → Comprovante (impressão)
```

---

## ⚙️ Instalação no Laragon

### 1. Copiar arquivos
Copie a pasta `hotel` para dentro de:
```
C:\laragon\www\
```
O sistema ficará acessível em: `http://hotel.test` ou `http://localhost/hotel`

### 2. Criar o banco de dados
Abra o **phpMyAdmin** (ou HeidiSQL no Laragon) e execute o arquivo `database.sql`.

Ou via linha de comando:
```bash
mysql -u root -p < database.sql
```

### 3. Configurar conexão (se necessário)
Edite o arquivo `config/database.php` se suas credenciais forem diferentes:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');       // Laragon padrão: sem senha
define('DB_NAME', 'hotel_system');
```

### 4. Acessar o sistema
Abra o navegador e acesse:
```
http://localhost/hotel
```

---

## 🔐 Credenciais Padrão

| Campo | Valor |
|-------|-------|
| E-mail | admin@hotel.com |
| Senha | admin123 |

---

## 🔄 Fluxo de Uso

1. **Login** → acesse com as credenciais padrão
2. **Quartos** → cadastre os quartos do hotel
3. **Hóspedes** → cadastre os hóspedes
4. **Reservas** → crie uma reserva vinculando hóspede + quarto + datas
5. **Hospedagens** → faça o Check-in (quarto fica "ocupado")
6. **Hospedagens** → faça o Check-out (calcula diárias automaticamente)
7. **Pagamentos** → registre o pagamento com forma de pagamento
8. **Comprovante** → imprima o comprovante da hospedagem

---

## 📌 Notas

- A senha do usuário admin está hasheada com `password_hash()` do PHP
- Para criar novos usuários, use o hash gerado por `password_hash('suasenha', PASSWORD_DEFAULT)`
- O sistema usa sessões PHP para autenticação
- TailwindCSS é carregado via CDN (requer internet)

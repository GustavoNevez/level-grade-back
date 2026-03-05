# level-grade-back – Documentação da Arquitetura

Documento que descreve tudo que foi implementado até o momento no projeto.

---

## 1. Visão Geral

- **Projeto**: Laravel 11 backend
- **Arquitetura**: Modular por domínio (`app/Modules/`)
- **API**: REST em `/api/v1/` (JSON)
- **Autenticação**: Laravel Sanctum (tokens)
- **Autorização**: spatie/laravel-permission (RBAC) + Policies
- **Sem Inertia**: apenas API REST, sem painel web

---

## 2. Pacotes Instalados

### Composer (produção)

| Pacote | Versão | Uso |
|--------|--------|-----|
| laravel/framework | ^11.31 | Framework base |
| laravel/sanctum | ^4.0 | Autenticação API (tokens) |
| spatie/laravel-permission | ^6.4 | RBAC (roles/permissions) |
| guzzlehttp/guzzle | ^7.10 | HTTP client |
| league/flysystem-aws-s3-v3 | ^3.32 | S3 storage |
| ramsey/uuid | ^4.9 | UUIDs |

### Autoload PSR-4

```json
"App\\": "app/",
"App\\Modules\\": "app/Modules/"
```

---

## 3. Configuração

### Autenticação (`config/auth.php`)

- **Guards**: `web` (session), `sanctum` (tokens)
- **Provider**: `users` (Eloquent, `App\Models\User`)

### Model User (`app/Models/User.php`)

- Traits: `HasApiTokens`, `HasFactory`, `HasRoles`, `Notifiable`
- Fillable: `name`, `email`, `password`
- Casts: `email_verified_at` (datetime), `password` (hashed)

### Policies

- `SchedulePolicy` registrada em `AppServiceProvider::boot()` para `Schedule`

---

## 4. Estrutura de Pastas

```
app/
├── Http/
│   ├── Controllers/
│   │   └── Controller.php          # Controller base
│   └── Middleware/
│       └── ForceJsonResponse.php   # Força Accept: application/json na API
├── Models/
│   └── User.php
├── Modules/
│   ├── Auth/
│   │   ├── Http/Controllers/Api/V1/
│   │   │   └── AuthController.php
│   │   └── Routes/
│   │       └── api.php
│   └── Schedule/
│       ├── Http/
│       │   ├── Controllers/Api/V1/
│       │   │   └── ScheduleController.php
│       │   └── Requests/
│       │       ├── CreateScheduleRequest.php
│       │       └── UpdateScheduleRequest.php
│       ├── Models/
│       │   ├── Schedule.php
│       │   └── ScheduleSlot.php
│       ├── Policies/
│       │   └── SchedulePolicy.php
│       ├── Repositories/
│       │   ├── ScheduleRepository.php
│       │   └── ScheduleSlotRepository.php
│       ├── Routes/
│       │   └── api.php
│       └── Services/
│           └── ScheduleService.php
└── Providers/
    └── AppServiceProvider.php
```

---

## 5. Rotas da API

Todas sob o prefixo `/api/v1/`:

| Método | Rota | Controller | Auth | Descrição |
|--------|------|------------|------|-----------|
| GET | `health` | Closure | Não | Health check |
| POST | `auth/login` | AuthController@login | Não | Login (email, password) |
| GET | `auth/me` | AuthController@me | Sanctum | Usuário autenticado |
| POST | `auth/logout` | AuthController@logout | Sanctum | Logout (revoga token) |
| GET | `schedules` | ScheduleController@index | Sanctum | Listar agendamentos |
| POST | `schedules` | ScheduleController@store | Sanctum | Criar agendamento |
| GET | `schedules/{id}` | ScheduleController@show | Sanctum | Ver agendamento |
| PUT | `schedules/{id}` | ScheduleController@update | Sanctum | Atualizar agendamento |
| DELETE | `schedules/{id}` | ScheduleController@destroy | Sanctum | Excluir agendamento |

---

## 6. Módulo Auth

### Controllers

- **AuthController** (`Auth/Http/Controllers/Api/V1/AuthController.php`)
  - `login(Request $request)`: valida email/password, retorna token + user
  - `me(Request $request)`: retorna usuário autenticado
  - `logout(Request $request)`: revoga token atual

### Rotas

- `POST auth/login` – sem auth
- `GET auth/me`, `POST auth/logout` – dentro de `auth:sanctum`

---

## 7. Módulo Schedule

### Models

- **Schedule** (`Schedule/Models/Schedule.php`)
  - `user_id`, `title`, `description`, `scheduled_at`, `status`
  - Relações: `user()` (belongsTo), `slots()` (hasMany)

- **ScheduleSlot** (`Schedule/Models/ScheduleSlot.php`)
  - `schedule_id`, `start_time`, `end_time`, `is_available`
  - Relação: `schedule()` (belongsTo)

### Repositories

- **ScheduleRepository**: `find`, `findOrFail`, `paginate`, `getByUserId`, `create`, `update`, `delete`
- **ScheduleSlotRepository**: `getByScheduleId`, `getAvailableByScheduleId`, `create`, `update`

### Services

- **ScheduleService**: `createSchedule`, `updateSchedule`, `getAvailableSlots`, `deleteSchedule`

### Form Requests

- **CreateScheduleRequest**: `title` (required), `description`, `scheduled_at`, `status`
- **UpdateScheduleRequest**: mesmos campos (sometimes), `authorize` via Policy

### Controllers

- **ScheduleController**: CRUD completo (index, store, show, update, destroy)

### Policies

- **SchedulePolicy**: `viewAny`, `view`, `create`, `update`, `delete` – usuário só acessa seus próprios agendamentos

---

## 8. Banco de Dados (Migrations)

| Migração | Tabela | Descrição |
|----------|--------|-----------|
| `0001_01_01_000000_create_users_table` | users, password_reset_tokens, sessions | Padrão Laravel |
| `0001_01_01_000001_create_cache_table` | cache | Padrão Laravel |
| `0001_01_01_000002_create_jobs_table` | jobs | Padrão Laravel |
| `2025_03_04_000001_create_schedules_table` | schedules | Agendamentos |
| `2025_03_04_000002_create_schedule_slots_table` | schedule_slots | Slots de horário |

### Tabela `schedules`

- `id`, `user_id`, `title`, `description`, `scheduled_at`, `status`, `timestamps`

### Tabela `schedule_slots`

- `id`, `schedule_id`, `start_time`, `end_time`, `is_available`, `timestamps`

---

## 9. Fluxo de Dados

```
Request → API Controller → Service → Repository → Model (Eloquent)
                ↓
         Form Request (validação)
                ↓
         Policy (autorização)
```

---

## 10. Setup Inicial (Primeira Vez)

```bash
composer update
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
php artisan migrate
```

---

## 11. Como Criar um Novo Módulo

1. Criar pasta `app/Modules/NomeModulo/`
2. Criar Models em `Models/` (ou usar `app/Models/` para entidades globais)
3. Criar Repositories em `Repositories/`
4. Criar Services em `Services/`
5. Criar Form Requests em `Http/Requests/`
6. Criar API Controller em `Http/Controllers/Api/V1/`
7. Criar `Routes/api.php` no módulo
8. Incluir em `routes/api.php`:

   ```php
   require base_path('app/Modules/NomeModulo/Routes/api.php');
   ```

9. (Opcional) Criar Policy e registrar em `AppServiceProvider::boot()`
10. (Opcional) Criar Jobs/Events/Listeners e registrar no `EventServiceProvider`

---

## 12. Arquivos de Referência

| Arquivo | Função |
|---------|--------|
| `routes/api.php` | Carrega rotas dos módulos (health + Auth + Schedule) |
| `config/auth.php` | Guards web e sanctum |
| `app/Models/User.php` | HasApiTokens, HasRoles |
| `app/Providers/AppServiceProvider.php` | Registro de SchedulePolicy |
| `database/factories/ScheduleFactory.php` | Factory para testes |
| `app/Models/User.php` | Traits HasApiTokens, HasRoles |

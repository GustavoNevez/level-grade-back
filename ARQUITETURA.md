# level-grade-back – Arquitetura Atual

Documento de referência do backend Laravel 11 no estado atual do projeto.

## 1. Visão geral

- API REST em `/api/v1` com resposta JSON
- Arquitetura modular por domínio em `app/Modules`
- Autenticação por token com Laravel Sanctum
- Autorização com Policies + `spatie/laravel-permission`
- Persistência principal em PostgreSQL

## 2. Stack e pacotes principais

- `laravel/framework` `^11.31`
- `laravel/sanctum` `^4.0`
- `spatie/laravel-permission` `^6.4`
- `guzzlehttp/guzzle` `^7.10`
- `league/flysystem-aws-s3-v3` `^3.32`

Autoload relevante (`composer.json`):

```json
"psr-4": {
  "App\\": "app/",
  "App\\Modules\\": "app/Modules/",
  "Database\\Factories\\": "database/factories/"
}
```

## 3. Organização por módulos

Módulos carregados em `routes/api.php`:

- `Auth`
- `School`
- `Athlete`
- `Academic` (boletins)
- `Goal`
- `Training`
- `Schedule`
- `Notification`
- `Announcement`
- `Gamification`

Estrutura padrão usada:

```text
app/Modules/NomeModulo/
├── Http/
│   ├── Controllers/Api/V1/
│   └── Requests/
├── Models/
├── Policies/
├── Repositories/
├── Routes/api.php
└── Services/
```

## 4. Bootstrap de API e autorização

- Prefixo global de API: `Route::prefix('v1')` em `routes/api.php`
- Middleware comum: `auth:sanctum` por módulo (exceto health/login/register/etc.)
- Rate limiters em `AppServiceProvider`:
  - `api`: `60/min` por usuário ou IP
  - `login`: `5 tentativas / 15 minutos` por IP
- Policies registradas em `AppServiceProvider` para:
  - `Schedule`, `School`, `Athlete`, `ReportCard`, `Goal`, `TrainingSession`, `Notification`

## 5. Setup local (primeira execução)

```bash
cp .env.example .env
composer install
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
php artisan migrate
php artisan db:seed
php artisan test
```

Seeders principais (`DatabaseSeeder`):

- `RolesAndPermissionsSeeder`
- `BadgesSeeder`
- `AdminUserSeeder`
- `TestUsersSeeder`

## 6. Tabela de rotas atual

Todas as rotas abaixo estão sob o prefixo `/api/v1`.

| Método | Rota | Módulo | Auth |
|---|---|---|---|
| GET | `/health` | Core | Não |
| POST | `/auth/login` | Auth | Não (`throttle:login`) |
| POST | `/auth/register` | Auth | Não |
| POST | `/auth/forgot-password` | Auth | Não |
| POST | `/auth/accept-invite` | Auth | Não |
| GET | `/auth/me` | Auth | Sanctum |
| POST | `/auth/refresh` | Auth | Sanctum |
| POST | `/auth/logout` | Auth | Sanctum |
| GET | `/schools` | School | Sanctum |
| POST | `/schools` | School | Sanctum |
| GET | `/schools/{school}` | School | Sanctum |
| PUT | `/schools/{school}` | School | Sanctum |
| DELETE | `/schools/{school}` | School | Sanctum |
| GET | `/athletes/{athlete}` | Athlete | Sanctum |
| PUT | `/athletes/{athlete}` | Athlete | Sanctum |
| GET | `/athletes/{athlete}/attributes` | Athlete | Sanctum |
| PUT | `/athletes/{athlete}/attributes` | Athlete | Sanctum |
| GET | `/athletes/{athlete}/report-cards` | Academic | Sanctum |
| POST | `/athletes/{athlete}/report-cards` | Academic | Sanctum |
| GET | `/athletes/{athlete}/report-cards/{report_card}` | Academic | Sanctum |
| GET | `/goals` | Goal | Sanctum |
| POST | `/goals` | Goal | Sanctum |
| GET | `/goals/{goal}` | Goal | Sanctum |
| PATCH | `/goals/{goal}/release` | Goal | Sanctum |
| GET | `/wallet/transactions` | Goal | Sanctum |
| GET | `/training-sessions` | Training | Sanctum |
| POST | `/training-sessions` | Training | Sanctum |
| GET | `/training-sessions/{training_session}` | Training | Sanctum |
| POST | `/training-sessions/{training_session}/attendance` | Training | Sanctum |
| GET | `/schedules` | Schedule | Sanctum |
| POST | `/schedules` | Schedule | Sanctum |
| GET | `/schedules/{schedule}` | Schedule | Sanctum |
| PUT | `/schedules/{schedule}` | Schedule | Sanctum |
| DELETE | `/schedules/{schedule}` | Schedule | Sanctum |
| GET | `/notifications` | Notification | Sanctum |
| PATCH | `/notifications/{notification}/read` | Notification | Sanctum |
| GET | `/announcements` | Announcement | Sanctum |
| POST | `/announcements` | Announcement | Sanctum |
| GET | `/athletes/{athlete}/xp` | Gamification | Sanctum |
| GET | `/athletes/{athlete}/badges` | Gamification | Sanctum |
| GET | `/rankings` | Gamification | Sanctum |

## 7. Contrato de autenticação para App/Web

- Roles canônicos: `admin`, `super_admin`, `coach`, `parent`, `athlete`
- Endpoints de sessão com payload padronizado: `/auth/login`, `/auth/me`, `/auth/refresh`
- `user.role` é serializado por prioridade canônica:
  - `super_admin > admin > coach > parent > athlete`
- `user.permissions` vem de `getAllPermissions()` (Spatie)

## 8. Testes e qualidade

Cobertura principal de feature:

- `tests/Feature/AuthTest.php`
- `tests/Feature/AthleteTest.php`
- `tests/Feature/TrainingTest.php`
- `tests/Feature/GoalTest.php`
- `tests/Feature/ReportCardTest.php`

Comando de validação da suíte:

```bash
php artisan test
```

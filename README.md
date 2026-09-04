# level-grade-back

Laravel 11 backend with local Docker stack (Front Next.js, Postgres, Redis, PgAdmin, MinIO) and deployment flow ready for Google Cloud Run.

## Local development

1. Copy env:

```bash
cp .env.example .env
```

2. Build and start:

```bash
cd docker
./build
```

3. Access:
- Front: `http://localhost:13000`
- API: `http://localhost:18093`
- Health check: `http://localhost:18093/api/v1/health`
- PgAdmin: `http://localhost:18094`
- MinIO API: `http://localhost:19096`
- MinIO Console: `http://localhost:19097`

## Cloud Run (without Octane)

This project runs in Cloud Run using plain Laravel (`php artisan serve`) on port `8080`.

Build and deploy manually:

```bash
gcloud builds submit --config cloudbuild.yaml \
  --substitutions=_SERVICE=level-grade-back,_REGION=us-central1,_IMAGE=gcr.io/$GOOGLE_CLOUD_PROJECT/level-grade-back
```

Set runtime environment variables in Cloud Run:
- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_KEY` (generated)
- `APP_URL` (service URL)
- `DB_*`, `REDIS_*`, `AWS_*` according to your GCP resources

## Setup (primeira vez)

1. Instalar dependências:

```bash
composer update
```

2. Publicar configs e migrations do Sanctum e spatie/permission:

```bash
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
php artisan migrate
```

3. Popular banco com roles e usuários de teste:

```bash
php artisan db:seed
```

Credenciais de teste criadas:
- `superadmin@levelgrade.test` / `123456` (`super_admin`)
- `admin@levelgrade.test` / `123456` (`admin`)
- `professor@levelgrade.test` / `123456` (`coach`)
- `aluno@levelgrade.test` / `123456` (`athlete`)
- `pai@levelgrade.test` / `123456` (`parent`)

## API

- `GET /api/v1/health` – health check

### Rotas de autenticação

- `POST /api/v1/auth/login` (throttle `login`)
- `POST /api/v1/auth/register`
- `POST /api/v1/auth/forgot-password`
- `POST /api/v1/auth/accept-invite`
- `GET /api/v1/auth/me` (auth:sanctum)
- `POST /api/v1/auth/refresh` (auth:sanctum)
- `POST /api/v1/auth/logout` (auth:sanctum)

### Rotas protegidas (`auth:sanctum`)

- School
  - `GET /api/v1/schools`
  - `POST /api/v1/schools`
  - `GET /api/v1/schools/{school}`
  - `PUT /api/v1/schools/{school}`
  - `DELETE /api/v1/schools/{school}`
- Athlete
  - `GET /api/v1/athletes/{athlete}`
  - `PUT /api/v1/athletes/{athlete}`
  - `GET /api/v1/athletes/{athlete}/attributes`
  - `PUT /api/v1/athletes/{athlete}/attributes`
- Academic
  - `GET /api/v1/athletes/{athlete}/report-cards`
  - `POST /api/v1/athletes/{athlete}/report-cards`
  - `GET /api/v1/athletes/{athlete}/report-cards/{report_card}`
- Goal
  - `GET /api/v1/goals`
  - `POST /api/v1/goals`
  - `GET /api/v1/goals/{goal}`
  - `PATCH /api/v1/goals/{goal}/release`
  - `GET /api/v1/wallet/transactions`
- Training
  - `GET /api/v1/training-sessions`
  - `POST /api/v1/training-sessions`
  - `GET /api/v1/training-sessions/{training_session}`
  - `POST /api/v1/training-sessions/{training_session}/attendance`
- Schedule
  - `GET /api/v1/schedules`
  - `POST /api/v1/schedules`
  - `GET /api/v1/schedules/{schedule}`
  - `PUT /api/v1/schedules/{schedule}`
  - `DELETE /api/v1/schedules/{schedule}`
- Notification
  - `GET /api/v1/notifications`
  - `PATCH /api/v1/notifications/{notification}/read`
- Announcement
  - `GET /api/v1/announcements`
  - `POST /api/v1/announcements`
- Gamification
  - `GET /api/v1/athletes/{athlete}/xp`
  - `GET /api/v1/athletes/{athlete}/badges`
  - `GET /api/v1/rankings`

### Contrato de autenticação (App/Web)

Roles canônicos oficiais (únicos suportados no payload):
- `admin`
- `super_admin`
- `coach`
- `parent`
- `athlete`

Regra de serialização da `role` em `/auth/login`, `/auth/me` e `/auth/refresh`:
- Prioriza roles do Spatie (`model_has_roles`) com precedência: `super_admin > admin > coach > parent > athlete`
- Se não houver role no Spatie, usa a coluna `users.role` quando estiver no conjunto canônico
- Não é necessário manter regras paralelas no App/Web para renomear perfis

Resposta padrão de sucesso (`/auth/login` e `/auth/refresh`):

```json
{
  "token": "1|...",
  "token_type": "Bearer",
  "user": {
    "id": 1,
    "name": "Nome",
    "email": "user@levelgrade.test",
    "role": "athlete",
    "permissions": []
  }
}
```

Resposta de `/auth/me`:

```json
{
  "user": {
    "id": 1,
    "name": "Nome",
    "email": "user@levelgrade.test",
    "role": "athlete",
    "permissions": []
  }
}
```

Códigos de erro de autenticação:
- `401` + `AUTH_INVALID_CREDENTIALS` em credenciais inválidas no login
- `401` em token ausente/inválido/expirado (`Unauthenticated.`)
- `422` em erro de validação de payload

## Arquitetura modular

O projeto usa módulos em `app/Modules/`. Cada módulo tem suas rotas, controllers, services, repositories e policies.

### Estrutura de um módulo

```
app/Modules/NomeModulo/
├── Http/
│   ├── Controllers/Api/V1/
│   └── Requests/
├── Routes/
│   └── api.php
├── Models/
├── Services/
├── Repositories/
├── Policies/
├── Jobs/
├── Events/
└── Listeners/
```

### Passos para criar um novo módulo

1. Criar pasta `app/Modules/NomeModulo/`
2. Criar Models em `Models/` (ou usar `app/Models/` para entidades globais)
3. Criar Repositories em `Repositories/` para acesso a dados
4. Criar Services em `Services/` com regras de negócio
5. Criar Form Requests em `Http/Requests/` para validação
6. Criar API Controller em `Http/Controllers/Api/V1/`
7. Criar `Routes/api.php` com as rotas do módulo
8. Incluir em `routes/api.php`:

```php
require base_path('app/Modules/NomeModulo/Routes/api.php');
```

9. (Opcional) Criar Policy em `Policies/` e registrar em `AppServiceProvider::boot()`:

```php
Gate::policy(Model::class, Policy::class);
```

10. (Opcional) Criar Jobs/Events/Listeners e registrar no `EventServiceProvider`

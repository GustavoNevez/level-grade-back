# level-grade-back

Laravel 11 backend with local Docker stack (Postgres, Redis, PgAdmin, MinIO) and deployment flow ready for Google Cloud Run.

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

## API

- `GET /api/v1/health` – health check
- `POST /api/v1/auth/login` – login (email, password) → retorna token
- `GET /api/v1/auth/me` – usuário autenticado (Bearer token)
- `POST /api/v1/auth/logout` – logout (Bearer token)
- `GET /api/v1/schedules` – listar agendamentos (auth)
- `POST /api/v1/schedules` – criar agendamento (auth)
- `GET /api/v1/schedules/{id}` – ver agendamento (auth)
- `PUT /api/v1/schedules/{id}` – atualizar agendamento (auth)
- `DELETE /api/v1/schedules/{id}` – excluir agendamento (auth)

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

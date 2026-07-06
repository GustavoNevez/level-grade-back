# AGENTS.md — level-grade-back

## 1. O que é esta frente

Backend Laravel 11 (PHP 8.3/8.4) do Level Grade — SaaS de desempenho esportivo + acadêmico gamificado para jovens atletas. Expõe a API REST em `/api/v1` (Sanctum + spatie/laravel-permission, Postgres 16, Redis), organizada em 13 módulos de domínio em `app/Modules`. Toda a regra de negócio do produto mora aqui; front (Next.js) e app (Flutter) apenas consomem esta API.

## 2. Estrutura

| Pasta/Arquivo | Propósito |
|---|---|
| `app/Modules/` | 13 módulos de domínio: Academic, Admin, Announcement, Athlete, Auth, Gamification, Goal, Notification, Profile, Report, Schedule, School, Training. Cada um com Controllers, Services, Repositories, Policies, Requests, Models e `Routes/api.php` próprios |
| `app/Models/` | Entidades globais (ex.: `User`) |
| `app/Jobs/` | Jobs agendados: `GoalMonitorJob` (diário), `MonthlyAttendanceXpJob` (dia 1, 06:00), `MonthlyReportJob` (dia 1, 07:00) — agendados em `routes/console.php` |
| `app/Providers/AppServiceProvider.php` | Registro de Policies (`Gate::policy`) e rate limiters (`api`, `login`) |
| `routes/api.php` | Prefixo `v1` + `require` do `Routes/api.php` de cada módulo |
| `bootstrap/app.php` | Middleware de API (`ForceJsonResponse`) e tratamento de exceções |
| `database/migrations/` | Migrations (schema completo do produto) |
| `database/seeders/` | `RolesAndPermissionsSeeder`, `BadgesSeeder`, `AdminUserSeeder`, `TestUsersSeeder` |
| `docker/` | `docker-compose.yml` + scripts `./build` e `./start` (app :18093, Postgres :15433, Redis :16380, PgAdmin :18094, MinIO :19096/:19097) |
| `tests/Feature/` | 15 arquivos de testes Feature (HTTP + RBAC + escopo) |
| `ARQUITETURA.md` | Referência da arquitetura atual e tabela de rotas |
| `ADMIN_CLASSES_CONTRACT.md`, `ADMIN_USERS_CONTRACT.md`, `BLOCO3_API_CONTRATOS.md`, `BLOCO4_API_CONTRATOS.md` | Contratos de API consumidos pelo front/app — devem refletir a API real |

## 3. Convenções obrigatórias

### Anatomia de um módulo (padrão real observado em `app/Modules/Goal`)

```
app/Modules/NomeModulo/
├── Http/
│   ├── Controllers/Api/V1/   # ex.: GoalController — HTTP fino: authorize + validated() + chama Service + JsonResponse
│   └── Requests/             # FormRequests de validação: CreateGoalRequest, UpdateGoalRequest, ReleaseGoalRequest
├── Models/                   # Eloquent do domínio (Goal, WalletTransaction)
├── Policies/                 # GoalPolicy — autorização por role + escopo (dono, parent vinculado, coach da mesma escola)
├── Repositories/             # GoalRepository — único lugar com queries Eloquent; recebe o Model no construtor
├── Routes/api.php            # Rotas do módulo, agrupadas em auth:sanctum, com Route::bind e ->where('{param}', '[0-9]+')
└── Services/                 # GoalService — regra de negócio, transições de status, notificações; orquestra Repositories
```

Responsabilidade das camadas:
- **Controller** (`Http/Controllers/Api/V1/`): recebe FormRequest, chama `$this->authorize(...)`, delega ao Service, retorna `response()->json(...)` com status explícito (`201`, `403`, `422`). Injeção via construtor com `private readonly`.
- **Service**: regra de negócio (ex.: `GoalService::releaseReward` muda status, liquida `WalletTransaction` pendente e dispara `NotificationService`). Services podem usar Services de outros módulos (ex.: `NotificationService`).
- **Repository**: todo acesso a dados (`newQuery()`, `create`, `update`, `findOrFail`). Controllers e Services não montam queries complexas diretamente.
- **Policy**: autorização por role + escopo de dados. `authorize()` dos FormRequests retorna `true` — a autorização mora na Policy/controller, o Request só valida payload.

### Naming

- Namespaces PSR-4: `App\Modules\<Modulo>\...` (registrado no `composer.json`).
- Controllers: `<Entidade>Controller` em `Http/Controllers/Api/V1/`; Requests: `Create<X>Request`, `Update<X>Request`, `<Acao><X>Request`; Policies: `<Entidade>Policy`; Services/Repositories: `<Entidade>Service`/`<Entidade>Repository`.
- Código e identificadores em inglês; mensagens de resposta em inglês; docs em PT-BR.

### FormRequests

Sempre um FormRequest por operação de escrita, com `rules()` completas (`required`, `exists:`, `in:`...). Validação = FormRequest; autorização = Policy.

### Policies (autorização onde?)

- Toda Policy é registrada em `AppServiceProvider::boot()` via `Gate::policy(Model::class, Policy::class)` (Schedule, School, Athlete, ReportCard, Goal, TrainingSession, Notification já registradas; gates avulsos via `Gate::define` quando o alvo é outro model, ex.: `viewReportCards`).
- Controller chama `$this->authorize('acao', $model)` no início de cada action.
- Padrão de escopo dentro da Policy: `admin`/`super_admin` liberados; `coach` só na própria escola (`$user->school_id === $athlete->user?->school_id`); `parent` só em atletas vinculados (`$goal->athlete->parents()->where('users.id', $user->id)->exists()`); `athlete` só nos próprios dados.
- Checagens extras de escopo que dependem do payload ficam no controller (ex.: `GoalController::store` valida vínculo parent/atleta e escola do coach antes de criar).

### Rotas versionadas

- `routes/api.php` abre `Route::prefix('v1')` e faz `require base_path('app/Modules/<X>/Routes/api.php')` para cada módulo.
- Cada `Routes/api.php` de módulo agrupa em `Route::middleware('auth:sanctum')`, usa `Route::bind` explícito para o model e restringe params numéricos com `->where('goal', '[0-9]+')`.
- Rotas públicas: apenas `GET /health` e as de Auth (login/register/forgot-password/accept-invite).

### Rate limiters

Definidos em `AppServiceProvider::boot()`: `api` = 60/min por usuário ou IP; `login` = 5 tentativas / 15 min por IP (aplicado como `throttle:login` em `POST /auth/login`).

### Como criar um módulo novo (passos do README/ARQUITETURA, confirmados no código)

1. Criar `app/Modules/NomeModulo/` com a estrutura acima.
2. Models em `Models/` (ou `app/Models/` se global) → Repositories → Services → FormRequests → Controller em `Http/Controllers/Api/V1/` → `Routes/api.php`.
3. Incluir em `routes/api.php`: `require base_path('app/Modules/NomeModulo/Routes/api.php');`
4. Criar Policy e registrar em `AppServiceProvider::boot()` com `Gate::policy(...)`.
5. Migration + (se preciso) seeder + factory.
6. Teste Feature em `tests/Feature/` cobrindo RBAC/escopo.
7. Atualizar o MD de contrato correspondente (e `ARQUITETURA.md` se a tabela de rotas mudou).

### Migrations / Seeders

- Migrations em `database/migrations/` com timestamp; nunca editar migration já aplicada — criar uma nova (`add_...`, `create_...`), como o histórico real mostra (ex.: `add_status_to_wallet_transactions_table`, `add_active_and_invite_fields_to_users_table`).
- Seeders idempotentes de base: `RolesAndPermissionsSeeder` (roles canônicos: `admin`, `super_admin`, `coach`, `parent`, `athlete`), `BadgesSeeder`, `AdminUserSeeder`, `TestUsersSeeder`.

### Filas / Jobs

- Jobs em `app/Jobs/`, agendados em `routes/console.php` via `Schedule::job(...)` (daily / monthlyOn).
- Fila via Redis em runtime; nos testes `QUEUE_CONNECTION=sync` (phpunit.xml). Em dev, `composer dev` sobe `queue:listen` junto.

## 4. Testes

- Rodar: `php artisan test` (ou `php artisan test --filter=GoalTest`). Suítes `Unit` e `Feature` no `phpunit.xml`; banco de teste é **sqlite `:memory:`** com `RefreshDatabase` — não depende do Docker.
- Padrão observado (`tests/Feature/GoalTest.php`, `AdminUsersApiTest.php`):
  - `use RefreshDatabase;` + `$this->seed(RolesAndPermissionsSeeder::class)` no `setUp()`;
  - cria usuários com factory + `assignRole('...')`;
  - autentica com `$this->actingAs($user, 'sanctum')` e chama `getJson/postJson/patchJson('/api/v1/...')`;
  - asserta status + shape (`assertJsonCount`, `assertJsonFragment`) **e** isolamento de escopo (`assertJsonMissing` para dados de outra escola) + `assertDatabaseHas` quando muda estado.
- **Regra: endpoint novo ou alterado exige teste Feature cobrindo RBAC e escopo** (pelo menos: role permitido funciona, role/escopo proibido recebe 403 ou não vê o dado).

## 5. Como rodar local

```bash
cp .env.example .env
cd docker && ./build        # primeira vez: build --no-cache + up -d
cd docker && ./start        # dias seguintes: docker compose up -d
# API: http://localhost:18093  | Health: http://localhost:18093/api/v1/health
# PgAdmin: :18094 | Postgres host: :15433 | Redis: :16380 | MinIO: :19096/:19097

# Dentro do container (ou com PHP local apontando pro Postgres):
composer install
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
php artisan migrate
php artisan db:seed         # cria roles + usuários de teste (*@levelgrade.test / 123456)
php artisan test

# Alternativa sem Docker (serve + queue + logs + vite juntos):
composer dev
```

Lint/formatação: `vendor/bin/pint` (laravel/pint está em require-dev).

## 6. Regras de ouro do backend

1. **Regra de negócio mora em Services e Policies** — nunca em controllers gordos, nunca replicada no front/app. Controller é fino: authorize → validated → service → json.
2. **Toda rota autenticada tem Policy registrada em `AppServiceProvider` (ou Gate/checagem de escopo explícita por role)**. Nenhuma action sem `$this->authorize(...)` ou verificação equivalente.
3. **Nunca expor dados de outra escola/tenant**: coach vê só `school_id` próprio, parent só atletas vinculados (`athlete_parents`), athlete só a si mesmo. Todo endpoint de listagem filtra por IDs acessíveis (padrão `resolveAccessibleAthleteIds`).
4. **Contrato de API alterado = atualizar o MD de contrato correspondente (`ADMIN_*_CONTRACT.md`, `BLOCO*_API_CONTRATOS.md`, `ARQUITETURA.md`) no mesmo dia/commit.** Os MDs são o contrato com front e app.
5. **Migration aplicada nunca é editada** — sempre nova migration incremental (padrão já usado no repo).
6. **Toda rota de API vive sob `/api/v1` e dentro do `Routes/api.php` do módulo dono** — nada de rotas soltas no `routes/api.php` central (exceto `/health`).
7. **Roles canônicos são apenas 5**: `admin`, `super_admin`, `coach`, `parent`, `athlete` — via Spatie, com precedência `super_admin > admin > coach > parent > athlete` na serialização. Não inventar roles nem strings paralelas.
8. **Todo endpoint novo/alterado entra com teste Feature de RBAC/escopo no mesmo PR** — sem exceção.

## 7. Relação com o workspace

- A governança universal, os ADRs e o backlog oficial moram na **raiz do workspace**: `../AGENTS.md` (regras gerais), `../docs/adr/` (decisões arquiteturais) e `../docs/tarefas/` (backlog em MD — **fonte de verdade**; o Linear é só histórico).
- **Regra de negócio mora AQUI no backend.** O front (Next.js, `../level-grade-front`) e o app (Flutter) apenas consomem a API `/api/v1` — se uma regra precisar existir na UI, ela primeiro existe (e é testada) aqui.

## 8. Convenção de git

- Trabalhar na branch ativa; commits locais pequenos e organizados são bem-vindos.
- **NUNCA fazer push** — o usuário revisa e sobe.
- Idioma: código e identificadores em **inglês**; docs e mensagens de commit em **PT-BR**.

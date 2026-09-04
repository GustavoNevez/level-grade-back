# Resumo geral do projeto (Back + Front)

Atualizado em: **2026-03-13 13:08 -03:00**

## 1) Backend: estado real do código

### Base técnica
- Laravel 11 com arquitetura modular em `app/Modules`.
- API versionada em `/api/v1`.
- Auth com Sanctum e RBAC com `spatie/laravel-permission`.
- Seeders, factories e suíte de Feature ativas.

### Capacidades já implementadas
- Contrato de autenticação e sessão para App/Web.
- Fluxo Pai/Responsável:
  - aceite de convite e vínculo pai-filho;
  - endpoint canônico `/parent/children`;
  - CRUD de boletins;
  - metas, monitoramento e carteira;
  - escopo de treino por filho vinculado.
- Notificações:
  - listagem;
  - contador de não lidas;
  - marcação como lida;
  - payload de deeplink por evento/perfil.
- Treinador:
  - dashboard;
  - time;
  - treinos;
  - presença/destaque;
  - avisos.
- Admin:
  - usuários e convites;
  - turmas;
  - relatórios geral/individual;
  - exportação CSV/PDF;
  - gamificação e configurações da escola.

## 2) Validação executada nesta rodada

- `php artisan test tests/Feature/Block1Lev34Test.php tests/Feature/Block1Lev35NotificationsTest.php tests/Feature/Block3Lev66Lev67Test.php tests/Feature/Block4Lev31Lev14Test.php`: **ok**
- Resultado: `14` testes de Feature cobrindo fluxo Pai, notificações, treinador, relatórios e escopo Admin.
- Observação: continuam aparecendo warnings de depreciação de `PDO::MYSQL_ATTR_SSL_CA` no ambiente PHP 8.5, sem falha funcional nesta suíte.

## 3) Status de backlog alinhado ao código

### Concluído
- **LEV-33**: contrato de autenticação e sessão.
- **LEV-34**: endpoints do fluxo Pai.
- **LEV-35**: notificações por evento e perfil.
- **LEV-14**: base de APIs Admin.
- **LEV-31**: relatórios geral/individual + exportação.
- **LEV-32**: gamificação e configurações da escola.

### O que não descreve mais o estado real
- Não é correto manter LEV-33/34/35 como “em andamento”.
- Não é correto tratar LEV-14/31/32 como pendência aberta do bloco atual.
- O backend do loop crítico do responsável e a base Admin já estão implementados e cobertos pela suíte de Feature desta rodada.

## 4) Pendências reais

- A pendência técnica explícita observada nesta rodada é a depreciação de `PDO::MYSQL_ATTR_SSL_CA` em ambiente PHP 8.5.
- Ela não bloqueou a suíte validada aqui, mas segue como dívida técnica de ambiente/runtime.

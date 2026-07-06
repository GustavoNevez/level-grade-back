@AGENTS.md

## Notas para o Claude Code

- **Testes**: `php artisan test` (suíte completa, sqlite `:memory:`, não precisa de Docker) · `php artisan test --filter=NomeDoTest` para um arquivo/caso · suítes: `--testsuite=Feature` ou `Unit`.
- **Lint/format**: `vendor/bin/pint` (rodar antes de commitar) · `vendor/bin/pint --test` para só verificar.
- **Ambiente**: `cd docker && ./start` sobe a stack (API em `http://localhost:18093`, health em `/api/v1/health`); `composer dev` roda serve + queue + logs + vite sem Docker.
- **Antes de implementar qualquer tarefa**: leia a épica correspondente em `../docs/tarefas/` — os critérios de aceite lá são o contrato do que deve ser entregue (o backlog MD é a fonte de verdade, não o Linear).
- **Decisão arquitetural nova** (novo pacote, mudança de padrão de camadas, mudança de auth/tenancy, etc.) exige um ADR em `../docs/adr/` **antes** de escrever código.
- Endpoint novo/alterado: teste Feature de RBAC/escopo obrigatório + atualizar o MD de contrato correspondente (`ADMIN_*_CONTRACT.md`, `BLOCO*_API_CONTRATOS.md`, `ARQUITETURA.md`).
- Nunca fazer `git push`; commits locais em PT-BR, código em inglês.

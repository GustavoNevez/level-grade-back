# Bloco 4 - Contratos de API (LEV-31 e LEV-14)

Documento de contratos publicados para consumo de Front e App no escopo estrito do Bloco 4.

## LEV-31 - Relatorios Admin (Back)

### Relatorio geral da escola
- `GET /api/v1/admin/reports/overview`
  - Retorna agregados de presenca, evolucao academica e XP no periodo.

### Relatorio individual do atleta
- `GET /api/v1/admin/reports/athletes/{athlete}`
  - Retorna boletins, metas, presenca e conquistas do atleta.

### Exportacoes
- `GET /api/v1/admin/reports/overview/export?format=csv|pdf`
- `GET /api/v1/admin/reports/athletes/{athlete}/export?format=csv|pdf`

### Filtros suportados
- `period` (filtro por periodo dos boletins)
- `date_from` e `date_to` (faixa de data)
- `coach_id` (recorte operacional de turma no schema atual)
- `school_id` (somente para super_admin; admin fica restrito a propria escola)

### RBAC e escopo
- Apenas `admin` e `super_admin` podem acessar os endpoints.
- `admin` nao pode consultar dados de outra escola.
- `super_admin` pode consultar globalmente ou filtrar por `school_id`.

## LEV-14 - Consolidacao do modulo Admin (Back)

No escopo do Bloco 4, o fechamento do epico inclui:
- Contratos de relatorio geral/individual e exportacoes CSV/PDF publicados.
- Validacao de permissao por papel e escopo por escola coberta por testes de API.
- Padrao de filtros e payload estavel para integracao futura do Front Admin.

## Evidencia de validacao
- Testes de feature Bloco 4: `tests/Feature/Block4Lev31Lev14Test.php`
- Comando executado:
  - `php artisan test tests/Feature/Block4Lev31Lev14Test.php`

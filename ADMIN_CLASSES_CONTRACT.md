# Contrato Oficial de Turmas Admin

Este documento formaliza o contrato canônico de turmas administrativas do `Level Grade` para `Web` e `App`.

## Decisao desta rodada

- O modulo `Schedule` permanece como base oficial de turmas Admin no Bloco 1.
- O endpoint canônico continua em `/api/v1/schedules`.
- A semantica oficial passa a ser:
  - `coach`: enxerga e edita apenas as proprias turmas
  - `admin`: enxerga e edita as turmas da propria escola
  - `super_admin`: enxerga todas as turmas e pode filtrar por `school_id`

## Escopo e RBAC

### `GET /api/v1/schedules`

Retorna pagina de turmas com `user` e `slots`.

Regras:

- `admin` recebe apenas turmas cujo `user.school_id` pertence a sua escola
- `coach` recebe apenas turmas com `user_id = auth()->id()`
- `super_admin` recebe todas, com filtro opcional por `school_id`

Query params relevantes:

- `per_page`
- `school_id` somente para `super_admin`

Exemplo de resposta:

```json
{
  "data": [
    {
      "id": 14,
      "user_id": 8,
      "title": "Turma Sub-14",
      "description": "Treinos de base da categoria.",
      "scheduled_at": "2026-03-20T00:00:00.000000Z",
      "status": "confirmed",
      "user": {
        "id": 8,
        "name": "Coach Pedro",
        "email": "coach@levelgrade.test",
        "school_id": 3
      },
      "slots": []
    }
  ]
}
```

### `POST /api/v1/schedules`

Cria turma vinculada ao usuario autenticado (`user_id` interno).

Campos aceitos:

- `title`
- `description`
- `scheduled_at`
- `status` em `pending|confirmed|cancelled|completed`

Observacao:

- nesta onda, `user_id` nao eh aceito do cliente; o responsavel inicial da turma e o proprio ator autenticado

### `PUT /api/v1/schedules/{id}`

Edita turma existente conforme RBAC do contrato acima.

Campos aceitos:

- `title`
- `description`
- `scheduled_at`
- `status`

### `DELETE /api/v1/schedules/{id}`

Remove turma existente conforme RBAC do contrato acima.

## Observacoes para clientes

- `Web` e `App` devem tratar `user` como o responsavel atual da turma nesta versao do contrato.
- O contrato de turmas Admin deixa de ser heuristico: a listagem oficial e sempre `/schedules`.
- Quando o cliente estiver autenticado como `admin`, nao deve tentar fallback para agenda pessoal fora desse contrato.

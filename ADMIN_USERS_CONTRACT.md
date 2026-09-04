# Contrato Admin Users e Invites

Data de referência: 14 de março de 2026.

## Objetivo

Eliminar fallback do Admin Web/App para `/schedules` e publicar um contrato oficial para:

- listagem de usuários administrativos por escola;
- ativação e desativação de usuários;
- criação de convites para `coach` e `admin`;
- aceite do convite com token de setup.

## Endpoints oficiais

### `GET /api/v1/users`

Lista usuários visíveis para `admin` ou `super_admin`.

Filtros suportados:

- `school_id` para `super_admin`
- `role` em `admin|coach|parent|athlete`
- `q` para nome/e-mail
- `active` em `true|false`
- `per_page` até `100`

Exemplo de resposta padrão:

```json
[
  {
    "id": 10,
    "name": "Coach Silva",
    "email": "coach@school.test",
    "role": "coach",
    "school_id": 3,
    "active": true,
    "status": "active",
    "invite_expires_at": null
  }
]
```

`status` pode ser:

- `active`
- `inactive`
- `invited`

### `GET /api/v1/users?role=parent`

Quando o filtro `role=parent` é informado, o contrato mantém os campos já consumidos pelo Admin Web e adiciona dados reais de vínculo e histórico básico de convite.

Exemplo de resposta:

```json
[
  {
    "id": 18,
    "name": "Maria Souza",
    "email": "maria@school.test",
    "role": "parent",
    "school_id": 3,
    "active": true,
    "status": "active",
    "invite_expires_at": null,
    "registered_at": "2026-04-10T12:00:00.000000Z",
    "accepted_at": "2026-04-10T12:15:00.000000Z",
    "link_status": "accepted",
    "children": [
      {
        "id": 44,
        "name": "Ana Souza",
        "email": "ana@school.test",
        "link_status": "accepted",
        "linked_at": "2026-04-10T12:15:00.000000Z",
        "accepted_at": "2026-04-10T12:15:00.000000Z"
      }
    ],
    "invite_history": [
      {
        "status": "accepted",
        "source": "parent_invite_accept_new",
        "occurred_at": "2026-04-10T12:15:00.000000Z",
        "athlete_id": 44,
        "athlete_name": "Ana Souza",
        "athlete_email": "ana@school.test"
      }
    ]
  }
]
```

Campos adicionais para `parent`:

- `registered_at`: data de cadastro da conta do responsável
- `accepted_at`: primeiro aceite conhecido do vínculo pai-filho
- `link_status`: leitura operacional consolidada do vínculo do responsável
- `children`: filhos atualmente vinculados com status e marcos do vínculo
- `invite_history`: histórico básico de convite/aceite/revogação retornado pelo backend

Regras de `link_status`:

- `pending`: existe convite pendente para a conta do responsável e ainda não há vínculo aceito
- `accepted`: há vínculo pai-filho aceito e operacional
- `revoked`: o último marco operacional registrado para o vínculo foi revogação de acesso
- `inactive`: fallback para contas/vínculos legados inativos sem evento explícito de revogação

Compatibilidade:

- os campos antigos (`id`, `name`, `email`, `role`, `active`, `status`, `invite_expires_at`) continuam presentes
- o Admin Web pode substituir placeholders por `children`, `link_status`, `accepted_at` e `invite_history` sem refatoração estrutural grande

### `PATCH /api/v1/users/{id}`

Atualiza o estado operacional do usuário.

Payload:

```json
{
  "active": false
}
```

Regras:

- `admin` atua apenas na própria escola;
- `super_admin` atua em qualquer escola;
- não é permitido desativar a própria conta;
- convites pendentes não devem ser ativados manualmente, e sim aceitos pelo fluxo de convite.

### `POST /api/v1/users/invite`

Cria ou renova convite para `coach` ou `admin`.

Payload:

```json
{
  "email": "novo-coach@school.test",
  "role": "coach"
}
```

Para `super_admin`, `school_id` é obrigatório.

Exemplo de resposta:

```json
{
  "message": "Invite created successfully.",
  "data": {
    "user": {
      "id": 21,
      "name": "Novo Coach",
      "email": "novo-coach@school.test",
      "role": "coach",
      "school_id": 3,
      "active": false,
      "status": "invited",
      "invite_expires_at": "2026-03-21T03:00:00.000000Z"
    },
    "invite_token": "ABCD1234...",
    "invite_expires_at": "2026-03-21T03:00:00.000000Z",
    "accept_endpoint": "/api/v1/auth/accept-user-invite"
  }
}
```

### `POST /api/v1/auth/accept-user-invite`

Aceita convite de `coach` ou `admin`.

Payload:

```json
{
  "token": "ABCD1234...",
  "name": "Coach Silva",
  "password": "secret123",
  "password_confirmation": "secret123"
}
```

Resposta:

- payload de autenticação padrão com `token`, `token_type` e `user`
- `user` agora inclui `school_id` e `active`

## Compatibilidade com clientes

- Front e App devem consumir apenas `/users`, `/users/{id}` e `/users/invite` para o fluxo administrativo.
- Não usar fallback para `/schedules` para montar listagem de usuários.
- O payload de auth inclui `school_id`, permitindo seleção correta da escola atual no cliente.

# Bloco 3 - Contratos de API (LEV-66 e LEV-67)

Documento de contratos publicados para consumo de Front e App no escopo estrito do Bloco 3.

## LEV-66 - Treinador (Back)

### Dashboard e Meu Time
- `GET /api/v1/coach/dashboard`
  - Retorna: `upcoming_trainings`, `academic_alerts`, `presence_alerts`, `latest_achievements`.
- `GET /api/v1/coach/team?position=&q=&per_page=`
  - Retorna lista paginada de atletas por escola com filtros.
- `GET /api/v1/coach/team/{athlete}`
  - Retorna perfil de leitura do atleta para visão do treinador.

### Treinos e Presença
- `GET /api/v1/training-sessions?status=&date_from=&date_to=`
  - Lista sessões com filtro mínimo por status e intervalo de data.
- `POST /api/v1/training-sessions`
  - Cria sessão.
- `PATCH /api/v1/training-sessions/{training_session}`
  - Edita dados da sessão (`date`, `time`, `location`, `notes`).
- `PATCH /api/v1/training-sessions/{training_session}/status`
  - Atualiza status (`scheduled|completed|cancelled`).
- `POST /api/v1/training-sessions/{training_session}/attendance`
  - Lança/corrige presença com `present`, `justified`, `is_highlight`.

### Regras críticas implementadas
- Cancelamento só permitido antes do início da sessão.
- Correção de presença bloqueada após 24h do início da sessão.
- Notificação para pais/atletas disparada em criação e cancelamento de sessão.

### Comunicação (Avisos)
- `GET /api/v1/announcements`
- `POST /api/v1/announcements`
- `PATCH /api/v1/announcements/{announcement}`
- `PATCH /api/v1/announcements/{announcement}/pin`
- `PATCH /api/v1/announcements/{announcement}/unpublish`

## LEV-67 - Atleta (Back)

### Consumo App por perfil
- `GET /api/v1/athlete/dashboard`
  - XP, nível, próximo treino, última conquista e alerta de meta.
- `GET /api/v1/athlete/profile`
  - Dados básicos, atributos e estatísticas.
- `GET /api/v1/athlete/achievements?per_page=`
  - Histórico de XP paginado + badges desbloqueadas/bloqueadas.
- `GET /api/v1/athlete/achievements/badges/{badge}`
  - Detalhe de badge e status de desbloqueio.
- `GET /api/v1/athlete/evolution`
  - Evolução pessoal por mês (sem comparação direta com outros atletas).
- `GET /api/v1/athlete/trainings?scope=future|past|all&per_page=`
  - Lista paginada de treinos com estado de presença.
- `GET /api/v1/athlete/trainings/{training_session}`
  - Detalhe de treino com presença/destaque.

## Evidência de validação
- Testes de feature Bloco 3: `tests/Feature/Block3Lev66Lev67Test.php`
- Comando executado:
  - `php artisan test tests/Feature/Block3Lev66Lev67Test.php`

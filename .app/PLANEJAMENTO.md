# Horas PJ: API para o app mobile (planejamento do backend)

> **Para o agente que vai trabalhar no backend:** este documento reúne **só o que diz respeito à API** (`/api/v1`) e às mudanças no Laravel necessárias para o app mobile.
>
> - **Este repositório (`horas-pj`)**: backend Laravel 12 + PHP 8.4 + Sanctum 4. Siga o `CLAUDE.md` da raiz (arquivos criados sempre com `php artisan make:*`, mensagens em português com acentuação, testes Pest).
> - **App**: repositório `horas-pj-mobile` (Expo + React Native). A especificação do app (telas, design, splash, offline no aparelho) fica em `horas-pj-mobile/PLANEJAMENTO.md`. A seção 12 daquele documento lista o que o app espera de cada item deste (IDs `B*`/`T*`).
> - **Este documento é a fonte da verdade do contrato da API** (seção 2). Se mudar algum endpoint, payload ou código de erro, atualize aqui **e** avise para atualizar a cópia da seção 11 do documento do app.
> - Registre decisões e divergências na seção 7.

## Sumário
1. Contexto e decisões
2. Contrato da API
3. Trabalho no backend
4. Versão do app (backend)
5. Sincronização offline: o que a API precisa garantir
6. Roadmap do backend
7. Registro de decisões e divergências
8. Definição de pronto (backend)

---

## 1. Contexto e decisões

O app mobile é um cliente da API `/api/v1` autenticado com **token Sanctum** (Bearer), emitido por um login próprio para o app. Ele replica o **Dashboard Beta** (`TimeEntryController@beta`, `resources/views/dashboard-beta.blade.php`) e precisa funcionar **offline**, sincronizando depois.

| # | Decisão | O que significa para a API |
|---|---|---|
| D1 | A assinatura **não é vendida no app**, só na web (AbacatePay) | Nenhum endpoint de checkout para o app. `is_premium` em `/me` reflete a assinatura feita na web |
| D2 | O app fica num **repositório separado** (`horas-pj-mobile`) | O contrato precisa ser estável e versionado (`/api/v1`). Mudanças incompatíveis → `/api/v2` ou `min_version` (seção 4) |
| D3 | **E-mail não verificado bloqueia o app** | Toda a API (exceto as rotas da seção 3.1, B2) responde 403 `email_unverified` |
| D4 | MVP enxuto: projetos e empresas só leitura no app | Os endpoints de escrita já existem, já com os limites do plano free (T11) |
| D7 | O app **verifica a versão de produção** | `app_versions` + `GET /app/config` + 426 `update_required` (seção 4) |
| D8 | O app **funciona offline** e sincroniza depois | Idempotência (`client_uuid`, `Idempotency-Key`), deletes tolerantes, horários vindos do aparelho (seção 5) |

**Princípios**
- Controllers da API são **finos**: delegam para Services compartilhados com a web. **Nunca duplicar regra de negócio** entre `App\Http\Controllers\*` e `App\Http\Controllers\Api\V1\*`.
- Todo dado é filtrado pelo usuário do token (`forUser`). Nunca aceitar `user_id` vindo do cliente.
- Respostas sempre por API Resources, com números como número e datas em ISO 8601.

---

## 2. Contrato da API

**Base:** `{API_URL}/api/v1` · Header `Authorization: Bearer {token}` · `Accept: application/json` · `Content-Type: application/json` · `X-App-Version: {versão}` · `X-Platform: ios|android`.
**Rate limit:** 60 req/min por usuário (`throttle:api`). Em `429`, respeitar o `Retry-After`.

### 2.1 Envelope e erros
```jsonc
{ "data": { ... } }                                  // sucesso
{ "data": [ ... ], "meta": { "current_page": 1, ... } } // paginado
{ "message": "...", "errors": { "campo": ["msg"] } } // 422 validação
{ "message": "..." }                                 // 401/403/404/409/429/500
{ "error": "premium_required", "message": "..." }    // 403 premium
{ "error": "email_unverified", "message": "..." }    // 403 e-mail (novo, ver 3)
{ "error": "update_required", "message": "...", "min_version": "1.2.0", "store_url": "..." } // 426 (seção 4)
```
Como o app trata cada erro (o backend precisa respeitar esses códigos):
| Status | Classe | Ação global |
|---|---|---|
| 401 | `UnauthorizedError` | Logout local + login |
| 403 `premium_required` | `PremiumRequiredError` | Abrir sheet premium |
| 403 `email_unverified` | `EmailUnverifiedError` | Ir para verify-email |
| 422 | `ValidationError` (`errors`, `message`) | Formulário mostra |
| 426 `update_required` | `UpdateRequiredError` | Pausa a sincronização e vai para `/update-required` (seção 4) |
| 429 | `RateLimitError` | Toast "Muitas requisições. Tente em instantes." (na sincronização: respeita `Retry-After`) |
| 5xx / rede | `ApiError` / `NetworkError` | Toast genérico "Algo deu errado. Tente de novo." |

### 2.2 Endpoints existentes hoje (`routes/api.php`)
| Método | Rota | Ability | Observação |
|---|---|---|---|
| GET | `/me` | — | `{ id, name, email, is_premium, plan }`. **Ampliar** (3.2) |
| GET | `/time-entries?month=` | `time-entries:read` | Paginado (50). **Corrigir** o mês padrão (3.3) |
| GET | `/time-entries/stats?month=` | `time-entries:read` | `getMonthlyStats` |
| POST | `/time-entries` | `time-entries:write` | **Corrigir** sobreposição/ciclo (3.3) |
| DELETE | `/time-entries/{id}` | `time-entries:write` | |
| GET | `/projects` | `projects:read` | Só ativos |
| POST/PUT/DELETE | `/projects[/{id}]` | `projects:write` | v1.1. POST acima do limite do plano free → 403 `premium_required` |
| GET | `/companies`, `/companies/{id}` | `companies:read` | |
| POST/PUT/DELETE | `/companies[/{id}]` | `companies:write` | v1.1. POST acima do limite do plano free → 403 `premium_required` |
| GET/PUT | `/settings` | `settings:read/write` | |
| GET | `/tracking` | `tracking` | **Alinhar com a web** (3.3) |
| POST | `/tracking/start`, `/tracking/stop` | `tracking` | **Alinhar com a web** (3.3) |
| GET | `/on-call?month=`, `/on-call/stats` | `on-call:read` + premium | **Corrigir** o ciclo (3.3) |
| POST/PUT/DELETE | `/on-call[/{id}]` | `on-call:write` + premium | **Corrigir** valor/hora e vínculos (3.3) |

### 2.3 Endpoints novos (a criar no backend, seção 3)

**Auth (sem `auth:sanctum`, com throttle próprio)**
```http
POST /api/v1/auth/login
{ "email": "a@b.com", "password": "...", "device_name": "iPhone 15 (ios)" }
→ 200 { "data": { "token": "1|abc...", "user": UserPayload } }
→ 200 { "data": { "two_factor_required": true, "challenge": "uuid", "expires_in": 600 } }
→ 422 { "message": "E-mail ou senha inválidos.", "errors": { "email": ["E-mail ou senha inválidos."] } }

POST /api/v1/auth/two-factor        { "challenge": "uuid", "code": "123456", "device_name": "..." } → 200 { data: { token, user } } | 422
POST /api/v1/auth/two-factor/resend { "challenge": "uuid" } → 200 { message } | 429/422
POST /api/v1/auth/register          { name, email, phone, tax_id, password, password_confirmation, device_name, accepted_terms: true }
                                     → 201 { data: { token, user } }   (user.email_verified = false)
POST /api/v1/auth/forgot-password   { email } → 200 { message }  (resposta sempre igual)
```
**Autenticado (`auth:sanctum`; `verified` exceto onde indicado)**
```http
POST   /api/v1/auth/logout                        (sem verified) → 204, revoga o token atual
POST   /api/v1/email/verification-notification     (sem verified) → 200 { message } (throttle 1/min)
GET    /api/v1/me                                  (sem verified) → UserPayload
DELETE /api/v1/me  { password }                    (sem verified) → 204 | 422 { errors: { password } } | 429 (5/min)
GET    /api/v1/app/config?platform=ios|android     (público) → AppConfig (seção 4.2)

GET    /api/v1/dashboard?month=YYYY-MM             → DashboardPayload
PUT    /api/v1/time-entries/{id}                   → TimeEntry (v1.1, mas criar já)
PUT    /api/v1/monthly-adjustments/{month}         { hourly_rate, extra_value, discount_value } → { data: { stats } }
POST   /api/v1/on-call/recalculate?month=          → { data: { periods_updated } }
POST   /api/v1/tracking/start { started_at?, client_uuid }   → aceita horário do aparelho (offline, seção 5.3)
POST   /api/v1/tracking/stop  { stopped_at?, client_uuid?, save: false }   → encerra sem auto-save (seção 5.1)
POST   /api/v1/devices  { token, platform }        (v1.1)
DELETE /api/v1/devices/{token}                     (v1.1)
```

### 2.4 Tipos (TypeScript)
```ts
export type UserPayload = {
  id: number; name: string; email: string;
  email_verified: boolean;
  is_premium: boolean; plan: 'premium' | 'free';
  is_trial: boolean; trial_ends_at: string | null;        // ISO
  two_factor_enabled: boolean;
  features: { on_call: boolean; analytics: boolean; multiple_projects: boolean; multiple_companies: boolean };
};

export type MonthOption = { value: string /* YYYY-MM */; label: string };

export type Stats = {
  total_hours: number; hourly_rate: number; extra_value: number; discount_value: number;
  total_revenue: number; total_with_extra: number; total_final: number;
  company_revenues: { id: number; name: string; cnpj: string | null; revenue: number }[];
  unassigned_revenue: number;
  on_call_hours: number; on_call_revenue: number; total_final_with_on_call: number;
};

export type CycleDay = {
  key: string /* YYYY-MM-DD */; day: number; weekday: string /* 'seg.' */; label: string /* 'Segunda-feira, 03/11' */;
  hours: number; weekend: boolean; today: boolean; future: boolean; projected: boolean; on_call: boolean;
};

export type TimeEntry = {
  id: number; client_uuid: string | null; date: string; start_time: string /* HH:MM */; end_time: string; hours: number;
  description: string; project_id: number | null; project_name: string | null; on_call_period_id: number | null;
};

export type OnCallPeriod = {
  id: number; client_uuid: string | null; start_datetime: string; end_datetime: string; hourly_rate: number;
  total_hours: number; worked_hours: number; on_call_hours: number;
  project_id: number | null; project_name: string | null; description: string | null;
};

export type Projection = {
  current_revenue: number; weekdays_worked: number; elapsed_weekdays: number; remaining_weekdays: number;
  total_weekdays: number; daily_average_revenue: number; daily_average_hours: number;
  projected_total: number; remaining_dates: string[]; is_past: boolean;
};

export type Project = { id: number; name: string; is_default: boolean; default_description: string | null };

export type DashboardPayload = {
  current_month: string; current_label: string; months: MonthOption[];
  cycle_start: string; cycle_end: string; is_current_cycle: boolean; workdays_left: number;
  today_hours: number; days_worked: number; entries_count: number;
  stats: Stats; days: CycleDay[];
  entries_by_day: { date: string; total_hours: number; entries: TimeEntry[] }[];   // ordenado desc
  on_call_periods: OnCallPeriod[];            // [] se não puder usar
  projection: Projection | null;              // null se não premium
  permissions: { is_premium: boolean; can_use_on_call: boolean; can_project: boolean };
  standard_day: { periods: { start: string; end: string }[]; project_id: number | null; description: string };
  auto_save_tracking: boolean;
  projects: Project[]; default_project_id: number | null;
};

export type TrackingStatus =
  | { active: false }
  | { active: true; client_uuid: string | null; date: string; start_time: string; started_at: string /* ISO 8601 com fuso */ };

export type TrackingStopResult = {
  end_time: string; stopped_at: string; tracking: { date: string; start_time: string; started_at: string };
  crossed_midnight: boolean;   // passou da meia-noite
  auto_saved: boolean; entries: TimeEntry[];   // 0, 1 ou 2 (dividido na meia-noite); vazio com save: false
};
```
Regra: **todos os números como `number`** (não string), datas em ISO 8601. Os API Resources do backend garantem isso (cast `(float)`).

### 2.5 Abilities do token mobile
O login emite o token com: `time-entries:read`, `time-entries:write`, `projects:read`, `projects:write`, `companies:read`, `companies:write`, `settings:read`, `settings:write`, `tracking`, `on-call:read`, `on-call:write`, `analytics:read`, `dashboard:read`, `adjustments:write`, `devices:write`. Nome do token: `mobile:{device_name}`. O token aparece na tela "Tokens de API" da web e pode ser revogado por lá.

---

## 3. Trabalho no backend (Laravel, repositório `horas-pj`)

> Regras do projeto: criar arquivos **sempre com `php artisan make:*`**; mensagens em português; testes Pest em `tests/Feature/Api/`; **não duplicar lógica**: controllers da API são finos e delegam a Services. Rodar `php artisan test` ao final de cada bloco.

### 3.1 Auth mobile
- **B1** `Api\V1\AuthController` (`login`, `twoFactor`, `twoFactorResend`, `register`, `forgotPassword`, `logout`).
  - `login`: validar credenciais com `Auth::validate` (sem sessão). Throttle `5/min` por `email|ip` (`RateLimiter`, mesma chave do `LoginRequest`). Se `two_factor_enabled`: gerar `challenge` (UUID guardado em cache por 10 min → `user_id`) e chamar `TwoFactorController::sendCode($user)`. Respeitar `isLocked()`. Senão: `createToken('mobile:'.$device, MOBILE_ABILITIES)`.
  - `twoFactor`: reaproveitar a lógica de `TwoFactorController::verify` (3 tentativas, bloqueio de 10 min, expiração). **Extrair para `App\Services\TwoFactorService`** e usar na web e na API.
  - `register`: extrair a criação de `RegisteredUserController@store` para `App\Actions\RegisterUser` (cria o usuário, `createTrialSubscription()`, `event(new Registered)`). No app **não há reCAPTCHA**. Compensar com throttle `3/h` por IP + `accepted_terms` obrigatório. Avaliar Play Integrity / App Attest na v1.1.
  - `forgotPassword`: `Password::sendResetLink`, resposta sempre igual.
  - `logout`: `$request->user()->currentAccessToken()->delete()`.
- **B2** Middleware de e-mail verificado para a API: criar `EnsureEmailIsVerifiedApi` (ou usar `verified` e tratar em `withExceptions`) que responde `403 { error: 'email_unverified' }`. Aplicar a todo o grupo, exceto `me`, `logout`, `verification-notification` e `DELETE me`.
- **B3** `POST /email/verification-notification` (throttle `1,1`).
- **B4** `DELETE /me`: exige `password` (`current_password` rule); apaga o usuário. Conferir se as FKs com `cascade` cobrem todos os dados e os arquivos em storage (XMLs `invoices/{user}`); revogar os tokens. Criar a página web pública "Como excluir sua conta" (exigência do Google Play).
- **B5** `sanctum.expiration`: hoje é `null`. Definir tokens mobile com `expires_at` = 180 dias (`createToken(..., now()->addDays(180))`); `GET /me` renova (emitir um novo token quando faltarem < 30 dias e devolver no header `X-New-Token`; o app troca no SecureStore). Opcional no MVP, obrigatório antes da v1.1.

### 3.2 `/me` e `/app/config`
- **B6** Ampliar o `MeController` para o `UserPayload` da seção 2.4 (`email_verified`, `is_trial`, `trial_ends_at`, `two_factor_enabled`, `features`).
- **B7** `GET /app/config` público: `min_version` e `latest_version` vindos do `config/mobile.php` (env `MOBILE_MIN_VERSION`), URLs de privacidade e termos.

### 3.3 Correções na API atual (divergências encontradas entre a API e a web)
| # | Problema | Correção |
|---|---|---|
| **T1** | `Api\TimeEntryController@store` **não verifica sobreposição** | Usar `TimeCalculatorService::hasOverlappingEntry` → 422 "Já existe um lançamento neste horário." |
| **T2** | `store` calcula `month_reference` com `substr(date,0,7)`, **ignorando o `billing_cycle_day`** | Usar `getPeriodForDate($date, $cycleDay)` como a web |
| **T3** | `index`/`stats`: mês padrão `now()->format('Y-m')` em vez do ciclo atual | Usar `getCurrentPeriod($userId)` |
| **T4** | `Api\TrackingController@start` cria `ActiveTracking` só com `started_at` (sem `date`/`start_time`) e responde 409 se já existir; a web usa `ActiveTracking::startForUser` | Usar `startForUser` e devolver `{ active, date, start_time, started_at(ISO) }`. Se já houver um ativo, devolver 200 com o existente (idempotente) |
| **T5** | `stop` da API **não faz auto-save** e devolve outro formato | Extrair a lógica do `TrackingController@stop` (web) para `App\Services\TrackingService::stop($user)`, usada pelos dois, com a resposta `TrackingStopResult` |
| **T6** | Cronômetro que atravessa a meia-noite gera `end_time < start_time` | No `TrackingService::stop`, se a data mudou: dividir em dois lançamentos (até 23:59 e a partir de 00:00) no auto-save; sem auto-save, devolver `crossed_midnight: true` |
| **T7** | `status` não devolve `date`/`start_time`; `started_at` serializado sem padronizar | Formato `TrackingStatus` (ISO 8601 com offset) |
| **T8** | `Api\OnCallController@store`: `hourly_rate` nulo **não usa fallback** (pode gravar nulo) e **não vincula lançamentos existentes** (`linkExistingEntries`); usa `diffInMinutes` | Extrair a lógica da web para `App\Services\OnCallService` (create/update/delete/recalculate) e usar nos dois controllers |
| **T9** | `Api\OnCallController@index` usa `forMonth($month)` **sem `cycleDay`** e mês padrão `now()` | `forMonth($month, $cycleDay)` + `getCurrentPeriod` |
| **T10** | `update` de sobreaviso usa `array_merge($data, …)` com `hourly_rate` possivelmente nulo | Mesmo tratamento do T8 |
| **T11** | API de projetos/empresas não aplica os limites do plano free (1 projeto/1 empresa)? **Verificar** contra o `SettingsController` web | Aplicar a mesma regra (necessário antes do CRUD da v1.1) |
| **T12** | Respostas devolvem o model cru (`json(['data' => $model])`): números como string, campos internos expostos | Criar API Resources (3.5) |

### 3.4 Endpoint do Painel
- **B8** Criar `App\Services\CycleDashboardService::build(User $user, ?string $month): array`, movendo **toda** a montagem do `TimeEntryController@beta` (linhas ~110–215), incluindo `getAvailableMonths`.
- **B9** Refatorar `TimeEntryController@beta` para usar o serviço (a view continua recebendo as mesmas variáveis; não pode haver regressão visual no Beta).
- **B10** `Api\V1\DashboardController@show` + `DashboardResource` no formato `DashboardPayload` (snake_case). Mês inválido ou fora do histórico permitido → usar o ciclo atual (como a web).
- **B11** `PUT /monthly-adjustments/{month}` na API: extrair a validação para `UpdateMonthlyAdjustmentRequest` (artisan) e reaproveitar no controller web.
- **B12** `POST /on-call/recalculate` na API (via `OnCallService`).
- **B13** `PUT /time-entries/{id}` com sobreposição (`excludeId`) e recálculo do ciclo.

### 3.5 Padronização
- **B14** `php artisan make:resource Api/...`: `UserResource`, `TimeEntryResource`, `ProjectResource`, `CompanyResource`, `OnCallPeriodResource`, `StatsResource`, `DashboardResource`, `TrackingResource`. Casts numéricos explícitos.
- **B15** Constante `App\Support\MobileAbilities::ALL` com as abilities da seção 2.5; adicionar `dashboard:read`, `adjustments:write`, `devices:write` às rotas.
- **B16** Log/metadado de `X-App-Version` e `X-Platform` (para saber quais versões estão em uso).
- **B17** Documentar os endpoints novos em `resources/views/api-docs.blade.php`.

### 3.5.1 Versão do app e sincronização offline (MVP), detalhes nas seções 4 e 5
- **B20** Migration `app_versions` (`platform` ios|android unique, `latest_version`, `min_version`, `store_url`, `release_notes` text, timestamps) + model + seeder. Tela no **painel admin** ("Versões do app": editar por plataforma, layout `admin`, sempre escuro). `GET /app/config` lê dessa tabela (cache de 5 min, limpo ao salvar).
- **B21** Comando `php artisan mobile:release {platform} {version} {--min=} {--notes=}` (o CI roda depois que a versão é aprovada e publicada na loja).
- **B22** Middleware `EnsureMobileAppVersion` no grupo `api/v1`: se vierem `X-Platform` e `X-App-Version` e a versão for menor que `min_version` → `426 { error: 'update_required', message: 'Atualize o Horas PJ para continuar.', min_version, store_url }`. Rotas isentas: `/app/config` e `/auth/logout`. Sem esses headers (integrações por token), não bloqueia.
- **B23** Coluna `client_uuid` (uuid, nullable) em `time_entries` e `on_call_periods`, com índice **único (`user_id`, `client_uuid`)**. Em `POST /time-entries` e `POST /on-call`: se já existir um registro do usuário com o mesmo `client_uuid` → devolve **200 com o registro existente** (idempotência). Os Resources passam a devolver `client_uuid`.
- **B24** Middleware `Idempotency` para os demais POST/PUT/DELETE da API: header `Idempotency-Key` (uuid da operação) → guarda a resposta em cache por 24 h por `user_id + key`. Repetição devolve a mesma resposta sem reexecutar.
- **B25** `DELETE /time-entries/{id}` e `DELETE /on-call/{id}` de recurso inexistente → `404` (o app trata como sucesso). Criar também `DELETE /time-entries/by-client-uuid/{uuid}` e `DELETE /on-call/by-client-uuid/{uuid}` (quando o app só conhece o `client_uuid`).
- **B26** `TrackingService::start(user, ?startedAt, clientUuid)`: aceita `started_at` do aparelho se não estiver no futuro (tolerância de 2 min) nem tiver mais de 7 dias. Se já houver cronômetro ativo com outro `client_uuid` → `409 { error: 'tracking_conflict', active: TrackingStatus }`; com o mesmo `client_uuid` → 200 (idempotente). Guardar `client_uuid` em `active_trackings` (migration).
- **B27** `TrackingService::stop(user, ?stoppedAt, save)`: `stopped_at` > `started_at` e não no futuro; `save=false` só encerra. Sem cronômetro ativo → `404` (o app trata como sucesso).
- **B28** (v1.1, junto com a edição) `PUT /time-entries/{id}` e `PUT /on-call/{id}` aceitam `If-Unmodified-Since` (o `updated_at` que o app tinha). Se o registro mudou depois disso → `409 { error: 'stale', current: Resource }`.
- **B29** Header de resposta `X-Server-Time` (ISO 8601) em toda a API, para o app detectar relógio do aparelho muito errado (seção 5.4).
- Testes: `AppVersionTest` (426, isenções, admin, comando), `IdempotencyTest` (repetir o POST com o mesmo `client_uuid`/`Idempotency-Key` não duplica), `OfflineTrackingTest` (`started_at`/`stopped_at` do cliente, limites, conflito entre aparelhos).

### 3.6 Push (v1.1)
- **B18** Migration `device_tokens` (`user_id` FK cascade, `token` unique, `platform`, `last_seen_at`) + `DeviceController`.
- **B19** Job `SendDailyReminder` (seg–sex, 18h, só para quem não lançou horas no dia e ativou o lembrete) e `NotifyLongRunningTracking` (cronômetro > 10 h), usando a Expo Push API. Agendar em `routes/console.php`.

### 3.7 Testes de backend (Pest, `tests/Feature/Api/`)
`AuthTest` (login, credenciais erradas, throttle, 2FA completo, register cria trial, logout revoga), `EmailVerificationTest` (403 `email_unverified`), `DashboardTest` (formato, ciclo com `cycle_day = 15`, free sem projeção, histórico limitado), `TrackingApiTest` (start idempotente, stop com e sem auto-save, meia-noite), `TimeEntryApiTest` (sobreposição, `month_reference` com ciclo), `OnCallApiTest` (fallback de valor/hora, vínculo automático, recalcular, premium 403), `AccountDeletionTest`.

---

## 4. Versão do app (backend)

O app compara a própria versão com a de produção e bloqueia (abaixo de `min_version`) ou sugere (abaixo de `latest_version`) a atualização. O comportamento no app está em `horas-pj-mobile/PLANEJAMENTO.md`, seção 20. Aqui fica o que o backend fornece.

### 4.1 Fonte da verdade da versão de produção
- Tabela `app_versions` no backend (B20), uma linha por plataforma, editada no **painel admin → "Versões do app"** ou pelo comando `php artisan mobile:release ios 1.3.0 --min=1.1.0 --notes="..."` (B21), que o CI roda **depois** que a versão é aprovada e liberada na loja.
- Por que não consultar a loja direto: o Google Play não tem API pública de versão; o `itunes.apple.com/lookup` tem atraso de cache; e liberações graduais (rollout por porcentagem) fariam o app pedir uma atualização que o usuário ainda não consegue baixar. O backend permite controlar o momento exato.
- **Regra operacional:** só atualizar `latest_version` quando a versão estiver 100% liberada na loja. Só subir `min_version` quando houver mudança incompatível na API ou um bug crítico.

### 4.2 `GET /api/v1/app/config?platform=ios|android` (público, sem token)
```jsonc
{
  "data": {
    "platform": "android",
    "latest_version": "1.3.0",
    "min_version": "1.1.0",
    "store_url": "https://play.google.com/store/apps/details?id=br.com.horaspj.app",
    "release_notes": "Cronômetro mais rápido e correções no sobreaviso.",
    "privacy_url": "https://.../privacidade",
    "terms_url": "https://.../termos",
    "server_time": "2026-12-19T14:03:00-03:00"
  }
}
```
```ts
export type AppConfig = {
  platform: 'ios' | 'android'; latest_version: string; min_version: string;
  store_url: string | null; release_notes: string | null; privacy_url: string; terms_url: string; server_time: string;
};
```
- iOS `store_url`: `https://apps.apple.com/app/id{APP_ID}`; para abrir direto na App Store use `itms-apps://apps.apple.com/app/id{APP_ID}`. Android: `market://details?id=br.com.horaspj.app` com fallback para a URL https.

### 4.3 Bloqueio no servidor (B22)
Mesmo que o app esteja offline ou ignore a verificação, toda chamada de uma versão abaixo de `min_version` recebe **426** e o app vai para `/update-required`. Isso garante que versões antigas não gravem dados num formato incompatível.

---

## 5. Sincronização offline: o que a API precisa garantir

O app guarda as alterações feitas sem internet numa fila local (outbox) e as envia depois, **em ordem, uma por vez**, possivelmente **repetindo** uma requisição que já chegou ao servidor (a conexão caiu antes da resposta). A API precisa tornar isso seguro.

### 5.1 Operações que o app envia
| Operação no app | Requisição | Tratado como sucesso pelo app |
|---|---|---|
| Criar lançamento | `POST /time-entries` com `client_uuid` | 201, ou **200 se o `client_uuid` já existir** (B23) |
| Excluir lançamento | `DELETE /time-entries/{id}` ou `DELETE /time-entries/by-client-uuid/{uuid}` | 200, ou **404** (já excluído) (B25) |
| Criar sobreaviso | `POST /on-call` com `client_uuid` | 201 / 200 (B23) |
| Editar sobreaviso | `PUT /on-call/{id}` | 200 |
| Excluir sobreaviso | `DELETE /on-call/{id}` ou `/on-call/by-client-uuid/{uuid}` | 200 / 404 (B25) |
| Recalcular sobreaviso | `POST /on-call/recalculate?month=` | 200 |
| Ajustes do ciclo | `PUT /monthly-adjustments/{month}` | 200 (última escrita vence) |
| Iniciar cronômetro | `POST /tracking/start { client_uuid, started_at }` | 201 / 200 com o mesmo `client_uuid` (B26) |
| Parar cronômetro | `POST /tracking/stop { client_uuid, stopped_at, save: false }` | 200, ou **404** (já parado ou outro cronômetro ativo) (B27) |

- Toda requisição de escrita leva `Idempotency-Key: {uuid da operação}` (B24): a mesma chave nunca pode ser executada duas vezes.
- O app trata **409/422** como conflito (mostra a `message` ao usuário para corrigir ou descartar). Por isso, as mensagens de erro precisam ser **claras e em português**, como já são nos Form Requests.
- **401** pausa a fila até o usuário entrar de novo; **426** pausa até atualizar o app; **429** respeita o `Retry-After`; **5xx** tenta de novo com backoff.
- O app **não usa o auto-save do servidor** ao parar o cronômetro: ele chama `stop` com `save: false` e cria o lançamento com `client_uuid`. O auto-save continua existindo para a web.

### 5.2 Horários vindos do aparelho
- `started_at`, `stopped_at`, `date`, `start_time` e `end_time` chegam no **horário local do usuário**. Confirmar que `APP_TIMEZONE` é `America/Sao_Paulo` e tratar os valores como horário local.
- Limites (B26/B27): `started_at` não pode estar no futuro (tolerância de 2 min) nem ter mais de 7 dias; `stopped_at` > `started_at`.
- Lançamentos criados offline podem chegar **dias depois** e em ordem diferente da criação: a regra de sobreposição e o vínculo de sobreaviso (`TimeEntryObserver`) precisam funcionar normalmente nesse caso.

### 5.3 Cronômetro entre aparelhos
- Um cronômetro por usuário (`active_trackings`). Se o app enviar `start` com um `client_uuid` diferente do ativo → `409 { error: 'tracking_conflict', active: TrackingStatus }` (o usuário escolhe no app qual manter).
- Meia-noite (T6): no auto-save da web, dividir em dois lançamentos; no app, a divisão é feita no aparelho.

### 5.4 Relógio
- Header `X-Server-Time` (B29) em todas as respostas e `server_time` em `/app/config`. O app usa para detectar relógio do aparelho errado (> 5 min) e corrigir os horários enviados.

---

## 6. Roadmap do backend

> IDs usados nos commits/PRs (`[B8] ...`). O documento do app (seção 12.3) tem a ordem de que o app precisa.

### Fase 1: Base da API para o app (≈ 2 semanas): implementada em 2026-12-19
- [x] **B14, T12** API Resources
- [x] **B1, B2, B3, B6, B15** Auth mobile (login, 2FA, cadastro, esqueci a senha, logout), bloqueio por e-mail, `/me` ampliado, abilities
- [x] **B8, B9, B10** `CycleDashboardService` + refatorar o Beta (sem regressão visual) + `GET /dashboard`
- [x] **T1–T10** Correções da API (extrair `TrackingService` e `OnCallService`)
- [x] **B11, B12** Ajustes do ciclo e recalcular sobreaviso na API
- [x] Testes Pest escritos em `tests/Feature/Api/` (seção 3.7). **Pendente: rodar `php artisan test`**

### Fase 1b: Versão e offline (≈ 1 semana): implementada em 2026-12-20
- [x] **B7, B20, B21, B22** `GET /app/config`, `app_versions`, tela no admin, comando `mobile:release`, middleware 426
- [x] **B23, B24, B25** `client_uuid`, idempotência, deletes tolerantes
- [x] **B26, B27, B29** Cronômetro com horário do cliente, `save=false`, `X-Server-Time`
- [x] Testes Pest correspondentes (`IdempotencyTest`, `OfflineTrackingTest`, `AppVersionTest`)

### Antes de publicar o app
- [x] Páginas públicas `/privacidade` e `/termos`
- [ ] Preencher `LEGAL_NAME`, `LEGAL_DOCUMENT`, `LEGAL_EMAIL` e `LEGAL_FORUM` em produção e revisar os textos com um advogado
- [x] Distribuição do APK pelo site (`/baixar-app`), com o arquivo colocado na pasta `storage/app/private/apk-uploads` do servidor e validado no painel admin
- [ ] Link da App Store no painel admin (depende do APP_ID)
- [x] **B4** Exclusão de conta (`DELETE /me`) + página pública `/excluir-conta` (testes em `AccountDeletionTest`)
- [x] **B16** Registro de `X-App-Version`/`X-Platform` no token + "Versões em uso" no painel admin (testes em `AppVersionUsageTest`)
- [ ] **B17** Documentação em `resources/views/api-docs.blade.php`
- [ ] Usuário demo premium com e-mail verificado na homologação (para a revisão da Apple e os testes E2E)

### v1.1
- [x] **T11** Limites do plano free em projetos/empresas pela API (antecipado; testes em `PlanLimitsTest.php`)
- [ ] Endpoints de lookup de CNPJ/CEP na API (hoje só existem na web: `/cnpj/{cnpj}` e `/cep/{cep}`)
- [ ] **B13, B28** Editar lançamento + `If-Unmodified-Since`
- [ ] **B5** Expiração e renovação do token
- [ ] **B18, B19** Tokens de push + lembrete diário + aviso de cronômetro esquecido

---

## 7. Registro de decisões e divergências

| Data | Decisão / divergência | Motivo |
|---|---|---|
| 2026-12-19 | D1–D8 (seção 1) | Definidas com o responsável pelo produto |
| 2026-12-19 | T1–T12 (seção 3.3) identificadas na API atual | Comparação entre `Api\V1\*` e os controllers web |
| 2026-12-19 | Versões de produção gerenciadas no painel admin (`app_versions`) em vez de consultar as lojas | O Google Play não tem API pública de versão; a da Apple tem atraso de cache; liberações graduais |
| 2026-12-19 | O app cria o lançamento ao parar o cronômetro (`save: false`) | Um único fluxo online/offline |
| 2026-12-19 | Documentação dividida: API em `horas-pj/.app/PLANEJAMENTO.md`, app em `horas-pj-mobile/PLANEJAMENTO.md` | Repositórios separados |
| 2026-12-19 | Fase 1: `POST /tracking/stop` aceita `save` (padrão `true`) e devolve `entries[]` + `crossed_midnight` em vez de `entry` | A divisão na meia-noite (T6) pode gerar dois lançamentos |
| 2026-12-19 | Fase 1: `POST /tracking/start` é idempotente (200 com o cronômetro existente; 201 quando cria) | Reenvio seguro pelo app |
| 2026-12-19 | Fase 1: `project_id` de lançamentos e sobreaviso só aceita projetos do próprio usuário (web e API) | Falha de segurança: antes aceitava o id de qualquer projeto |
| 2026-12-19 | Fase 1: o recalcular sobreaviso da web passou a respeitar o dia de início do ciclo (via `OnCallService`) | Mesma regra da listagem do painel |
| 2026-12-19 | Fase 1: projetos, empresas e configurações da API passaram a responder via Resources (números como número, sem `user_id`) | T12; pode afetar integrações que liam strings |
| 2026-12-19 | Fase 1: limites de taxa `mobile-auth` (10/min por IP), `mobile-register` (3/h por IP), `mobile-verification` (1/min por usuário) e 5 tentativas de login por e-mail+IP | Cadastro sem reCAPTCHA e proteção contra força bruta |
| 2026-12-20 | B24: só respostas de sucesso ficam guardadas por 24 h | Uma operação recusada (409/422) pode ser corrigida e reenviada com a mesma chave |
| 2026-12-20 | B24: mesma chave com dados diferentes → 422; mesma chave ainda em processamento → 429 com `Retry-After` | Não descartar uma edição em silêncio; o app já respeita o 429 |
| 2026-12-20 | B24 vale para todas as escritas com e-mail verificado, inclusive as que têm `client_uuid` | Uma regra só; o `client_uuid` cobre o reenvio depois de 24 h |
| 2026-12-20 | B26: cronômetro iniciado na web (sem `client_uuid`) também gera 409 para o app | É outro cronômetro; o usuário escolhe qual manter |
| 2026-12-20 | B27: `stopped_at` igual ao `started_at` é aceito | Iniciar e parar no mesmo segundo não deve virar conflito |
| 2026-12-20 | B27: `POST /tracking/stop` aceita `client_uuid`; se o cronômetro ativo for outro → 404 | Uma parada offline atrasada não pode encerrar o cronômetro iniciado depois |
| 2026-12-20 | B20: sem seeder; plataforma ainda não cadastrada usa os valores de `config/mobile.php` (1.0.0) | Funciona em produção sem passo extra |
| 2026-12-20 | B22: a versão é conferida antes da autenticação; versão em formato desconhecido não bloqueia | O login de uma versão antiga já recebe 426 |
| 2026-12-20 | `store_url` pode vir `null` em `/app/config`; `privacy_url` e `terms_url` apontam para `/privacidade` e `/termos` | O link da App Store depende do APP_ID |
| 2026-12-20 | Android distribuído por APK pelo próprio site, sem lojas por enquanto. `store_url` (em `/app/config` e no 426) aponta para `/baixar-app`; se o admin preencher o link da loja, ele passa a valer | Pedido do responsável pelo produto |
| 2026-12-20 | A versão em produção do Android vem do APK publicado no painel; `mobile:release android` só funciona com o link da loja preenchido | Evitar anunciar uma versão sem arquivo |
| 2026-12-20 | O APK precisa ser release, do pacote `br.com.horaspj.app`, com assinatura v2/v3 válida, mesmo certificado e `versionCode` e versão maiores que os atuais. Publicar exige a senha do admin | O Android recusa atualização com outro certificado ou versionCode menor; evita distribuir arquivo adulterado |
| 2026-12-20 | O APK é colocado manualmente em `storage/app/private/apk-uploads`; o painel só valida e publica. O envio pelo navegador, em partes, foi removido | O envio falhou em produção ("failed to fetch", APK de 113 MB); decisão do responsável pelo produto, por enquanto |
| 2026-12-20 | O pacote aceito na publicação do APK vem de `MOBILE_APK_PACKAGE` (padrão `br.com.horaspj.app`); no sandbox é `br.com.horaspj.app.teste` | O app de teste tem identidade própria; cada servidor distribui só o seu |
| 2026-12-20 | B4: site e API usam o mesmo `AccountDeletionService`, que também apaga arquivos, tokens, sessões e pedidos de redefinição de senha | Essas partes não saem pela cascata do banco |
| 2026-12-20 | B4: `payment_logs` é mantido sem vínculo com o usuário | Registros de pagamento, como informa a política de privacidade |
| 2026-12-20 | B4: `DELETE /me` funciona em versão bloqueada do app e aceita qualquer token do usuário, pois exige a senha | Excluir a conta não pode depender de atualizar o app |
| 2026-12-20 | B16: plataforma e versão ficam em `personal_access_tokens` (`app_platform`, `app_version`), gravadas só quando mudam | Cada login do app tem o seu token; sem histórico nem tabela extra |
| 2026-12-20 | B16: uma versão bloqueada (426) não atualiza o registro, pois a recusa vem antes da autenticação | Continua valendo a última versão aceita; some da lista após 30 dias sem uso |

---

## 8. Definição de pronto (backend)

1. Arquivos criados com `php artisan make:*`; controllers da API finos, com regra de negócio em Services compartilhados com a web.
2. Resposta via API Resource, no formato exato da seção 2.4 (números como número, datas ISO, snake_case).
3. Mensagens de validação e erro em português, com acentuação correta.
4. Middleware e abilities corretos (`auth:sanctum`, `throttle:api`, `ability:*`, `premium:*`, verificação de e-mail, versão).
5. Isolamento por usuário testado (um usuário não acessa dados de outro).
6. Repetir a mesma requisição de escrita não duplica nada (seção 5).
7. Testes Pest novos passando e `php artisan test` sem regressões.
8. A web (incluindo o Dashboard Beta) continua funcionando igual.
9. Contrato alterado? Atualizar a seção 2, o `api-docs.blade.php` e avisar para atualizar a seção 11 do documento do app.

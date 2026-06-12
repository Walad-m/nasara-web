# Nasara Implementation Checklist

This checklist maps the current starter-kit codebase to a safe rollout for Nasara's orchestrated healthcare workflow.

## Current Baseline (Verified)

- Routing is currently starter-kit only: home, dashboard, settings.
- Domain models are currently minimal (user only).
- No healthcare domain tables, services, events, or policies exist yet.
- Existing tests mainly cover auth/settings baseline behaviors.

## Phase 1 - Domain Foundations (FHIR-aligned contracts + audit shape)

### 1.1 Create core domain tables

- [ ] Create migration: `database/migrations/*_create_patient_profiles_table.php`
- [ ] Create migration: `database/migrations/*_create_health_folders_table.php`
- [ ] Create migration: `database/migrations/*_create_agent_interactions_table.php`
- [ ] Create migration: `database/migrations/*_create_order_requests_table.php`
- [ ] Create migration: `database/migrations/*_create_safety_alerts_table.php`

Acceptance:
- `agent_interactions` stores who/what/when/why and correlation IDs.
- `order_requests` uses external order IDs (not personal identifiers).

### 1.2 Add Eloquent models and casts

- [ ] Create model: `app/Models/PatientProfile.php`
- [ ] Create model: `app/Models/HealthFolder.php`
- [ ] Create model: `app/Models/OrderRequest.php`
- [ ] Create model: `app/Models/SafetyAlert.php`
- [ ] Create model: `app/Models/AgentInteraction.php`
- [ ] Update: `app/Models/User.php` with relationships and role/permission fields only if required.

### 1.3 Establish agent contracts (no business logic yet)

- [ ] Create interface: `app/Agents/Contracts/OrchestratorAgent.php`
- [ ] Create interface: `app/Agents/Contracts/TriageAgent.php`
- [ ] Create interface: `app/Agents/Contracts/SafetyAgent.php`
- [ ] Create interface: `app/Agents/Contracts/PrivacyAgent.php`
- [ ] Create DTOs: `app/Agents/DTO/*` for standardized payloads.

### 1.4 Wire service container bindings

- [ ] Update: `app/Providers/AppServiceProvider.php` to bind agent interfaces to null/skeleton implementations.
- [ ] Add config file: `config/agents.php` for timeouts, retries, and feature flags.

### 1.5 Test coverage for phase 1

- [ ] Add test: `tests/Feature/Domain/DatabaseSchemaTest.php`
- [ ] Add test: `tests/Unit/Agents/ContractPayloadShapeTest.php`
- [ ] Add test: `tests/Feature/Audit/AuditLogMinimumFieldsTest.php`

## Phase 2 - Privacy + Safety Gate Pipeline (mandatory blockers)

### 2.1 Introduce privacy-minimization middleware

- [ ] Create middleware: `app/Http/Middleware/EnforceDataMinimization.php`
- [ ] Register middleware in: `bootstrap/app.php`.
- [ ] Add allowed-field maps in: `config/privacy.php`.

Acceptance:
- Downstream payload excludes non-required PHI.
- External routing uses generated order ID, not patient identity.

### 2.2 Implement privacy and safety services

- [ ] Create service: `app/Services/Privacy/OrderIdService.php`
- [ ] Create service: `app/Services/Privacy/PayloadMinimizer.php`
- [ ] Create service: `app/Services/Safety/InteractionChecker.php`
- [ ] Create service: `app/Services/Safety/DosageGuard.php`
- [ ] Create service: `app/Services/Safety/AllergyGuard.php`

### 2.3 Build orchestrated case evaluation endpoint

- [ ] Create request: `app/Http/Requests/Cases/StoreCaseRequest.php`
- [ ] Create controller: `app/Http/Controllers/Cases/CaseIntakeController.php`
- [ ] Add route group: `routes/web.php` (or `routes/api.php` if API-first) under authenticated middleware.

### 2.4 Add hard-stop conflict protocol

- [ ] Create domain action: `app/Actions/Safety/HandleIgnoredSafetyWarning.php`
- [ ] Add event: `app/Events/SafetyWarningIgnored.php`
- [ ] Add listener(s): `app/Listeners/*` to cancel, block, reroute, and audit.

### 2.5 Test coverage for phase 2

- [ ] Add feature test: `tests/Feature/Cases/CaseIntakePrivacyTest.php`
- [ ] Add feature test: `tests/Feature/Cases/CaseIntakeSafetyBlockTest.php`
- [ ] Add unit test: `tests/Unit/Privacy/PayloadMinimizerTest.php`
- [ ] Add unit test: `tests/Unit/Safety/DosageGuardTest.php`
- [ ] Add unit test: `tests/Unit/Safety/InteractionCheckerTest.php`

## Phase 3 - Provider + Logistics orchestration (SLA and reassignment)

### 3.1 Add assignment and SLA tracking tables

- [ ] Create migration: `database/migrations/*_create_provider_assignments_table.php`
- [ ] Create migration: `database/migrations/*_create_delivery_assignments_table.php`
- [ ] Create migration: `database/migrations/*_create_sla_breaches_table.php`

### 3.2 Add orchestration services

- [ ] Create service: `app/Services/Orchestration/ProviderRouter.php`
- [ ] Create service: `app/Services/Orchestration/RiderRouter.php`
- [ ] Create service: `app/Services/Orchestration/SlaMonitor.php`

### 3.3 Configure async processing

- [ ] Define jobs in: `app/Jobs/*` for routing, reminders, and reassignment.
- [ ] Add queue config updates in: `config/queue.php` only if required.
- [ ] Ensure `composer dev` queue listener remains enough for local iteration.

### 3.4 Add notifications/events

- [ ] Create events: `app/Events/ProviderStalled.php`, `app/Events/RiderStalled.php`
- [ ] Create listeners: `app/Listeners/ReassignProvider.php`, `app/Listeners/ReassignRider.php`

### 3.5 Test coverage for phase 3

- [ ] Add feature test: `tests/Feature/Orchestration/ProviderSlaReassignmentTest.php`
- [ ] Add feature test: `tests/Feature/Orchestration/RiderSlaReassignmentTest.php`

## Phase 4 - Patient and Provider UX surfaces (minimal, not redesign)

### 4.1 Add domain pages without replacing starter auth/dashboard

- [ ] Create page: `resources/js/pages/cases/new.tsx`
- [ ] Create page: `resources/js/pages/cases/show.tsx`
- [ ] Create page: `resources/js/pages/provider/queue.tsx`
- [ ] Create page: `resources/js/pages/admin/alerts.tsx`

### 4.2 Add shared frontend contracts

- [ ] Add type files: `resources/js/types/cases.ts`, `resources/js/types/safety.ts`
- [ ] Update app bootstrap only if needed: `resources/js/app.tsx`

### 4.3 Add localized explanation layer

- [ ] Create service endpoint: `app/Http/Controllers/PatientEducationController.php`
- [ ] Add translation scaffolding: `lang/en/*.php` and localized files as needed.

### 4.4 Test coverage for phase 4

- [ ] Add feature test: `tests/Feature/Pages/CasesPageTest.php`
- [ ] Add feature test: `tests/Feature/Pages/ProviderQueuePageTest.php`

## Phase 5 - Outbreak analytics from anonymized data

### 5.1 Create aggregation pipeline

- [ ] Create table migration: `database/migrations/*_create_outbreak_signals_table.php`
- [ ] Create service: `app/Services/Outbreak/ClusterDetector.php`
- [ ] Create scheduled job: `app/Jobs/GenerateOutbreakSignals.php`
- [ ] Register schedule in: `routes/console.php`

### 5.2 Add monitoring endpoints/pages

- [ ] Create controller: `app/Http/Controllers/Admin/OutbreakController.php`
- [ ] Create page: `resources/js/pages/admin/outbreak.tsx`

### 5.3 Test coverage for phase 5

- [ ] Add unit test: `tests/Unit/Outbreak/ClusterDetectorTest.php`
- [ ] Add feature test: `tests/Feature/Admin/OutbreakDashboardTest.php`

## Cross-cutting rules to enforce in code review

- [ ] Triage output never names a specific disease.
- [ ] Safety red flags always block fulfillment and trigger reroute flow.
- [ ] Privacy layer never sends full patient folder to external participants.
- [ ] Every agent interaction writes an audit record with actor, reason, and timestamp.
- [ ] Do not add duplicate auth/login/dashboard systems.

## Suggested first PR sequence

1. PR-1: migrations + models + agent contracts + base tests.
2. PR-2: privacy middleware + safety guards + case intake endpoint + tests.
3. PR-3: orchestration jobs/events + SLA reassignment + tests.
4. PR-4: pages and patient/provider UI integration + tests.
5. PR-5: outbreak analytics + dashboard + tests.

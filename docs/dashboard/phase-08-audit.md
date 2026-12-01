# Dashboard Phase 08 audit

## Repository findings

- The AI foundation already contains provider/model registries, server-side credential references, conversations/messages, streaming chat, generation and usage records, knowledge bases/documents/chunks, prompt/brand records, approvals, agent definitions and versions, bounded agent runs, tool definitions/executions, execution events, and AI budget/settings tables.
- `AdminAiController` already exposes provider verification, model configuration, private conversations, streaming chat, knowledge upload/search, approvals, usage, agent versioning/publish/pause, bounded runs, decisions, and execution events.
- `AgentRuntimeService` and AI tool definitions are the existing execution boundary. The new executive page does not create another runtime and does not execute actions.
- Business Intelligence, Marketing Intelligence, Finance, CRM, Project, CDP, and workforce dashboards already provide authoritative domain metrics. The executive endpoint reads those source tables directly for a small cross-domain snapshot and keeps source definitions visible.
- Existing RBAC includes `ai.dashboard.view`, `ai.assistant.use`, agent, provider, knowledge, usage, approval, and audit permissions. Conversation ownership is already enforced in the AI controller.

## Implemented

- Added `GET /api/admin/ai/executive` protected by `ai.dashboard.view`.
- Added `/admin/ai/executive` with period filters, business KPI cards, currency-grouped confirmed cash and receivables, marketing ROAS, AI execution/usage posture, provider status, and evidence boundaries.
- Added explicit states for verified/available/no-data/disabled provider sources. No model call, external publication, payment, budget mutation, or production action is triggered by the dashboard.
- Kept provider-attributed ROAS separate from accounting revenue and avoided an overall business-health score.
- Added focused feature coverage for actual campaign metrics, AI agent publication state, and usage cost records.

## Known limitations kept explicit

- Executive “recognized revenue,” causal marketing lift, forecasts, and strategic objective progress remain unavailable unless an authoritative source exists; the dashboard does not infer them.
- AI cost is an estimate from recorded usage and is not a provider invoice.
- Model/provider capabilities, streaming, and external actions remain subject to existing configuration, entitlement, permission, approval, and runtime limits.
- No raw credentials, private conversation content, hidden model reasoning, unrestricted tools, or arbitrary SQL/shell execution is exposed.

## Verification

- `DashboardPhaseEightTest` verifies real business metrics, ROAS calculation, published agent count, and recorded AI usage cost.
- No migration or destructive database operation was required.

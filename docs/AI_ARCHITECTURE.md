# AI architecture

The AI layer is split into four boundaries:

1. Admin HTTP controllers validate input, permissions, client scope, and approval decisions.
2. AiGenerationService owns generation records, budget checks, status transitions, and usage records.
3. AiProviderContract isolates provider-specific request and stream behavior.
4. Persistent AI models retain auditable state without exposing credentials.

The default adapter is configured by AI_DRIVER and selected through AiProviderFactory. The fake adapter is test-only. The OpenAI adapter uses the Responses API and never returns the raw API key.

Conversation records belong to the authenticated administrator. Client-scoped records carry client_id and must be filtered by authorized scope before use.


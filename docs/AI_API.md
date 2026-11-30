# AI API

Admin AI routes are under /api/admin/ai and require Sanctum authentication plus the matching ai.* permission.

Core routes include:

- GET dashboard, providers, conversations, usage, settings
- POST provider verification, conversations, chat, chat/stream, generate
- POST knowledge bases, document uploads, approvals, approval decisions, feedback
- POST and GET brand profiles and knowledge search

The streamed assistant endpoint returns text/event-stream. Events are stream-open, delta, completed, or error. A completed event is emitted only after the provider returns response.completed and the generation record is persisted.


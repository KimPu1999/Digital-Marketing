# AI database schema

The Phase 15 migration creates additive tables for:

- providers and models
- conversations, messages, and generations
- prompt templates and brand profiles
- knowledge bases, documents, and chunks
- approvals, usage records, budgets, and feedback
- agents, agent runs, tool executions, and settings

Foreign keys use restrictive or cascading behavior according to ownership. Provider credentials are represented by an environment variable name and configuration status; plaintext API keys are not stored in database rows.

The migration is safe to run on an existing installation and is covered by the backend regression suite.


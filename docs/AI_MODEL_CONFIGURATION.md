# AI model configuration

Models are persisted in ai_models and belong to an ai_providers record. A model has an identifier, display name, capability list, active flag, default use case flag, context limit, and JSON pricing metadata.

The generation service selects an active requested model when supplied. Otherwise it selects the active default-use-case model for the configured provider, then falls back to OPENAI_MODEL.

Pricing is used only for local estimated usage and budget checks. It is not provider billing and must be reviewed against the provider invoice before financial reporting.


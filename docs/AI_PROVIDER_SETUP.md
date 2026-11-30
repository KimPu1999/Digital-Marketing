# AI provider setup

Copy the relevant backend environment example into the deployment configuration and set values through the secret manager.

Required live-provider values:

- AI_DRIVER=openai
- AI_DEFAULT_PROVIDER=openai
- OPENAI_API_KEY
- OPENAI_MODEL

Streaming controls:

- OPENAI_TIMEOUT=30
- OPENAI_CONNECT_TIMEOUT=10
- OPENAI_STREAM_TIMEOUT=180
- OPENAI_STREAM_READ_TIMEOUT=60

After changing environment values, clear cached configuration with php artisan config:clear and verify the provider from the admin AI Providers view. The verification response reports configuration status and capabilities without returning the key.

Do not commit a real key, print it in logs, or place it in frontend environment variables.


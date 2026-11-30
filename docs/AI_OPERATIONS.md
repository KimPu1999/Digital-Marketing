# AI operations

Monitor request counts, successful and failed generations, provider verification state, stream disconnects, duration, estimated usage, pending approvals, queue health, and storage growth.

When a provider stream fails, inspect the Laravel log and the generation error record. Retry only with an idempotency strategy that prevents duplicate assistant messages or consequential actions.


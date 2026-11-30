# AI streaming

The OpenAI adapter reads SSE incrementally and keeps an incomplete chunk in a buffer until a full event boundary is available. This prevents JSON parsing from losing events when a network packet splits an SSE message.

The backend sends no-cache and no-transform headers, disables the PHP execution limit for the request, and emits an initial stream-open comment. Provider read and overall stream timeouts are configurable.

If the upstream closes before response.completed, the generation is marked failed, usage is recorded as failed, and the client receives an error event. The frontend reader also reports a retryable disconnect message when the browser stream itself closes unexpectedly.


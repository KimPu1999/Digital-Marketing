# Frontend performance

The admin API already deduplicates concurrent GETs, bounds request time, retries transient GET failures once, and prevents unmounted views from committing state. The client API now provides the same in-flight deduplication principle for portal reads, while allowing navigation-owned cancellation with AbortSignal.

This does not replace server authorization or create a client-side source of truth.

# AI tool registry

Tool executions are auditable records, not a live external tool integration. A production registry should define tool name, version, input schema, output schema, permission, timeout, idempotency behavior, and approval requirement.

Unknown tools, malformed inputs, and repeated idempotency keys must fail closed.


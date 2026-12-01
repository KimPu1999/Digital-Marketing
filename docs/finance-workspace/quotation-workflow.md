# Quotation Workflow

Current verified path: create a draft quotation with server-calculated subtotal, discount, tax, and total; list it with authorized filters; update eligible draft/commercial status fields through the existing admin route; expose approved/sent/accepted records through the scoped Client Portal; accept a current approved/sent version from the client.

The current schema contains a quotation version table, but a complete immutable versioning service and approval history are not yet wired. Internal notes and legal acceptance evidence must not be inferred from the current basic status update endpoint.

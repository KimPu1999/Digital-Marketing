# AI vector search

The application currently supports private keyword search over stored chunks. A vector index is not enabled and no semantic relevance score is fabricated.

A production vector implementation should keep tenant and client filters in the database query, store embedding model and dimensions, and provide a rebuild path when the embedding model changes.


# AI RAG architecture

The current foundation provides the storage boundary for retrieval augmented generation: knowledge bases, documents, chunks, visibility, client scope, and checksum based idempotency.

Retrieval context should be assembled only from authorized knowledge bases and should retain source document ids. The current keyword search endpoint is a deterministic foundation; semantic retrieval requires a separately approved embedding and vector storage implementation.


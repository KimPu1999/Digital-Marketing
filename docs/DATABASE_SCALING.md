# Database Scaling and Integrity

PostgreSQL is the production target in environment examples and CI. Transactional writes, payments, permissions, commission balances, payout reservations, and subscription state remain on the primary database. Read replicas are suitable only for explicitly stale-tolerant reports and exports after lag monitoring and read-after-write routing are implemented.

Before adding pooling, replicas, partitioning, or indexes, capture query plans and connection/lock metrics in staging. Financial tables must not be partitioned or moved to replicas by checklist alone. Current repository evidence does not prove production query latency, connection utilization, replica lag, or failover time.


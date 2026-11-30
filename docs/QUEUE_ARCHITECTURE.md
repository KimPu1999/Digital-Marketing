# Queue Architecture

The configured local queue is `sync`, so no worker backlog exists locally. Laravel queue configuration already supports database and Redis drivers; production should route notifications, integrations, analytics, reports, media, and maintenance to appropriate queues with idempotent jobs.

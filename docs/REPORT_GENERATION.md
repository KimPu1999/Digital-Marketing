# Report Generation

Report runs use `queued`, `processing`, `completed`, and `failed` states. The current bounded local implementation executes synchronously and stores an expiring JSON result; large reports should use the existing Laravel queue when enabled.

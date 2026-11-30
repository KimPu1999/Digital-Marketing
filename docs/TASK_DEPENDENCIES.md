# Task Dependencies

Dependencies are stored in `task_dependencies` with a dependency type. Before insertion, the API walks the dependency graph and rejects self-links and cycles with HTTP 422. A task cannot be completed while a dependency is still open.

The current API supports dependency management and validation. A visual Gantt editor and automatic schedule recalculation are follow-up features.

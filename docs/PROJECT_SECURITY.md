# Project Security

All project API routes are inside the existing Sanctum administrator boundary. Mutating requests use the shared CSRF cookie/session flow. Validation prevents cross-project parent tasks, milestones, task links, time entries and issues. Private document paths are never returned to the browser.

Project data is scoped at the query layer. Sensitive completion exceptions require a permission and a reason. Version fields on projects and tasks provide optimistic concurrency checks for supported updates. File uploads have size and extension limits; production deployments should add malware scanning and object-storage policies.

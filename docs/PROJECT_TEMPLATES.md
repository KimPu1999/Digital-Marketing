# Project Templates

Active templates are available through `GET /api/admin/projects/templates`. A manager can create a template with objectives, deliverables and starter tasks using `POST /api/admin/projects/templates`.

When a project is created with `template_id`, the API clones each template task into the project with a new task identifier and backlog status. Template tasks are source definitions; later edits to a project task do not change the template.

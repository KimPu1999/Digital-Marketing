# Page builder

The admin page builder is available at `/admin/pages`. It persists page metadata and section configuration through the Laravel API. Sections can be added from the registry, configured as validated JSON, enabled or disabled, moved up/down, saved as a draft, and published only with `pages.publish` permission.

The current builder uses accessible move-up/move-down controls. Drag-and-drop, autosave, preview tokens, undo/redo, and viewport simulation are deferred until their persistence and concurrency behavior is implemented.

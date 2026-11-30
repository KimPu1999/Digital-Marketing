# Client Portal Architecture

The portal uses `/dashboard` and `/portal/{section}` in the existing Next frontend and `/api/client/*` in Laravel. It shares the existing session/CSRF authentication infrastructure while keeping portal navigation and data queries separate from Admin.

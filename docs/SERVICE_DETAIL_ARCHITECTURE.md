# Service Detail Architecture

`/services/[slug]` is a reusable dynamic route backed by the public Laravel service endpoint. It renders title, description, benefits, deliverables, process, FAQ content when present, and quote CTAs. Invalid or unavailable records render an explicit error state rather than the first preview service.


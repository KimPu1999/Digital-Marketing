# Section component registry

Supported types are `hero`, `heading`, `text`, `image`, `service-grid`, `portfolio-grid`, `blog-grid`, `faq`, `cta`, `divider`, and `spacer`.

The backend accepts only these identifiers and filters configuration to approved keys. The public renderer skips unknown or invalid optional sections safely. Arbitrary scripts, event handlers, unsafe CSS, and unsupported embed code are not stored or executed.

# Marketing Architecture

The marketing domain is separated into campaigns, SEO, social/content, advertising-ready records, email, automation, integrations, metrics, reporting and settings. `AdminMarketingController` provides the protected API while the Next `MarketingWorkspace` provides shared dashboard, lists, detail and connection-required states.

Campaign records link to existing clients and projects. Provider metrics retain channel, source, currency, date and synchronization metadata, so incompatible platform values are not silently combined.

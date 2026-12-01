# Phase 26 — Social media control plane

## Delivered

- Reused the existing `social_accounts`, `social_posts`, marketing integrations, media references, campaign links, and publication guard.
- Added a provider capability registry for Facebook, Instagram, YouTube, TikTok, LinkedIn, X, Pinterest, Threads, Telegram, and LINE. Providers start as `configuration_required` with no fabricated capabilities.
- Added social account verification and synchronization records without storing credentials.
- Added social listening mention records with provider IDs, source URLs, review status, and unclassified sentiment by default.
- Added an influencer prospect CRM record with client association and platform profiles.
- Added social post approval state and an editorial submission flow; publication remains blocked until approval and provider confirmation.
- Added `/admin/social`, social permissions, APIs, tests, and an operational safety boundary in the UI.

## Deliberate boundaries

OAuth, token storage, official provider adapters, publishing, replies, messaging, analytics synchronization, sentiment classification, influencer discovery, contracts, payments, and automated moderation remain configuration-required. No follower counts, reach, engagement, mentions, sentiment, or provider publication results are fabricated.

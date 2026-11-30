# Platform feature matrix

| Area | Current state | Source | Priority |
| --- | --- | --- | --- |
| Home | Implemented with preview content and API hooks | `frontend/src/app/page.tsx` | High: connect CMS settings fully |
| About | Implemented as a public route | `frontend/src/app/about/page.tsx` | Medium |
| Services | List/detail routes and public API | `frontend/src/app/services` | High: replace preview fallback before launch |
| Portfolio / case studies | List/detail route and public API foundation | `frontend/src/app/portfolio` | High |
| Pricing | Public page and packages API | `frontend/src/app/pricing/page.tsx` | High |
| Blog | List/detail routes and public API | `frontend/src/app/blog` | High |
| Testimonials | Public component/data foundation | `backend/app/Http/Controllers/Api/PublicContentController.php` | Medium |
| Team | Public route | `frontend/src/app/team/page.tsx` | Medium: CMS model not present |
| Contact Us | Form and lead API | `frontend/src/app/contact/page.tsx` | High: verify mail and queue |
| Start a Project / consultation | Quote form and quote API | `frontend/src/app/get-a-quote/page.tsx` | High |
| FAQ | Public route and API | `frontend/src/app/faq/page.tsx` | Medium |
| Careers | No dedicated route or backend model found | repository audit | Medium |
| Privacy / Terms | Public routes | `frontend/src/app/privacy-policy`, `terms` | High: legal review before launch |
| Navigation/footer/contact settings | Admin API and admin screens exist; platform synchronization is partial | `AdminSettingsController`, `AdminShell` | High |
| Analytics/SEO | Consent-aware analytics and SEO endpoints exist | `frontend/src/components/analytics.tsx`, `docs/seo.md` | High: configure verified production values |

All public content must be checked against the published/visible contract before production. Preview fixtures remain a launch blocker until verified CMS content is available.

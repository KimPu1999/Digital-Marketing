# Platform routes — Phase 02

| Route | State | Data source |
| --- | --- | --- |
| `/` | Implemented; CMS hooks and preview fallback | services, packages, portfolio, blog, FAQ APIs |
| `/about` | Implemented | Static foundation; CMS about settings are not yet rendered |
| `/services` | Implemented | Published services API with preview fallback |
| `/services/[slug]` | Implemented | Published service API |
| `/portfolio` | Implemented | Published portfolio API |
| `/portfolio/[slug]` | Implemented | Published portfolio API |
| `/pricing` | Implemented | Published packages API |
| `/blog` | Implemented | Published blog API |
| `/blog/[slug]` | Implemented | Published blog API |
| `/contact` | Implemented | Lead submission API |
| `/get-a-quote` | Implemented | Quote submission API and private attachments |
| `/faq` | Implemented | Published FAQ API |
| `/team` | Implemented as preview content | No team model/API yet |
| `/privacy-policy` | Implemented | Static legal content; owner review required |
| `/terms` | Implemented | Static legal content; owner review required |
| `/thank-you` | Implemented | Static confirmation |
| `/admin/*` | Implemented | Sanctum-protected API |

Client login, careers, consultation booking, newsletter, cookie policy, and maintenance mode remain unimplemented because no verified backend contract exists for them.

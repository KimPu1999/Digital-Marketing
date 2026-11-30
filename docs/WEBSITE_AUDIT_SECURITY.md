# Website Audit Security

Audit intake accepts only HTTP(S) URLs and rejects localhost, `.local` hosts, private IPs and reserved IPs before any crawl work. The current record is `awaiting_authorization`; it does not claim that an external site was crawled. A future bounded crawler must add DNS-rebinding checks, redirect validation, response limits, timeouts and authorized-domain controls.

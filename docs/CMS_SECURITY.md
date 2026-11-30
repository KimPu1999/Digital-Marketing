# CMS security

Page slugs are normalized and checked against reserved application routes. Section types and configuration keys are allowlisted. Public delivery filters status and visibility and reads published snapshots only. Admin mutations require Sanctum, administrator access, granular permissions, validation, transactions, and audit records. No arbitrary scripts or unsafe CSS are rendered.

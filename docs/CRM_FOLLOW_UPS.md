# CRM follow-ups

Follow-ups store related lead/client/deal, owner, due time, reminder time, priority, status, notes, completion time, and reminder delivery timestamp. The API supports protected list/create/update operations. `crm:mark-overdue-follow-ups` runs hourly through Laravel's scheduler, delivers one database notification for each due reminder, and changes pending due records to `overdue` with one database notification for the assigned owner. A queue worker is not required for the database channel; email or push reminder delivery still requires a configured provider.

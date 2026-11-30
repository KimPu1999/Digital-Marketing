# CMS roles and permissions

Added `pages.read`, `pages.manage`, and `pages.publish`. Content Editor receives page read/manage access; Content Publisher receives page read/manage/publish access; Super Admin receives all seeded permissions. Publishing is enforced in the backend route middleware and customer accounts cannot enter the admin route group.

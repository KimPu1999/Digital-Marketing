# Admin Action Icons

The shared implementation is `frontend/src/components/admin-crud.tsx`.

`AdminRowActions` supports View, Edit, Delete, Archive, Restore, Duplicate, Download, History, and More actions. Every icon button has an accessible label, a tooltip title, focus styling, disabled styling, and a stable 15px icon size.

Only actions supplied by the resource page are rendered. The component does not infer permission from the browser; Laravel authorization remains mandatory for every mutation.

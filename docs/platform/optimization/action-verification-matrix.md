# Action verification matrix

| Action | Protection | Evidence |
|---|---|---|
| Client project publish/revoke | projects.read + projects.manage | Client portal visibility feature test |
| Performance dashboard reads | Performance dashboard/view permissions | Phase 12 performance test |
| Alert rule creation | Alert-management permission and validation | Phase 12 performance test |
| Launch readiness writes | Launch-readiness management permission | Phase 20 operations test |

Destructive queue actions and worker controls are not exposed by this Phase 09 slice.

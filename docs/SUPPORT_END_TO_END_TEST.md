# Support end-to-end test status

Automated coverage confirms:

- pending memberships receive `MEMBERSHIP_PENDING` and cannot create tickets;
- active memberships with no ticket history are eligible;
- membership diagnostics expose only authorized organizations;
- existing admin activation lifecycle coverage records actor and history.

The full browser workflow (admin activation, customer refresh, ticket submission, staff reply, and customer reply) remains pending local browser/process availability. It must be executed against isolated records before being reported as complete.

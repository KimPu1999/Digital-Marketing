# Task Management

Tasks belong to a project and may have a parent task, milestone, assignees, dates, estimate, customer visibility, labels and a completion percentage. Statuses include backlog, to do, in progress, in review, blocked, completed and cancelled.

The task update endpoint checks the optimistic `version` when supplied, requires a reason for blocked status, records status history and sets completion metadata. A task can only reference a parent or milestone in the same project.

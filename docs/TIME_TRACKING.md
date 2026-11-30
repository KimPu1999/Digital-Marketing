# Time Tracking

Users may create manual time entries or start one active timer. The API prevents overlapping active timers per user, validates that any task belongs to the selected project, and persists duration in minutes. Stopping a timer creates a draft time entry and clears the timer.

Time entries carry billable and approval fields. Approved hours feed the dashboard and project reporting summaries.

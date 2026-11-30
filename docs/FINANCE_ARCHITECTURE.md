# Finance Architecture

Laravel owns financial calculations and state transitions. The frontend reads typed JSON through the centralized API client. Finance tables use `finance_` prefixes and connect to existing clients, companies, projects, campaigns, packages, services, users, quotations, and contracts. All totals are decimal strings and reports group amounts by currency.

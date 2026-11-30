# Bug Fix Report

P13-001 was caused by collection components assuming `response.data` was always an array. Laravel paginator envelopes and malformed/empty responses could produce an object, leading to `rows.map is not a function`. Project, marketing, security, finance, and client portal collection paths now normalize only arrays and render empty states otherwise.

P13-002 added an evidence-based QA Center so missing test/coverage artifacts are visible as `not_recorded` instead of being represented by fabricated success numbers.

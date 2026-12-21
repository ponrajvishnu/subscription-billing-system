# Subscription Billing & Usage-Metering System: AI Prompt Plan

## Phase 0: Master Instruction Prompt

I am working on a Senior Laravel Developer take-home assignment.

**Project:** Subscription Billing & Usage-Metering System.

I will provide the complete assignment requirements in separate prompts or as a PDF.

Act as a Senior Laravel Architect and Backend Engineer.

### Your Responsibilities

1. Follow the assignment requirements strictly.
2. Use Laravel, PHP, MySQL, Redis and Laravel Queues where appropriate.
3. Design a normalized and indexed database schema that can handle 5 million+ usage-event records.
4. Implement clean architecture using Laravel best practices.
5. Use proper Form Requests, Controllers, Services, Models, Jobs, Events and API Resources where appropriate.
6. Implement idempotent usage recording.
7. Implement chunked usage aggregation and accurate invoice calculations.
8. Handle proration and mid-cycle plan changes correctly.
9. Implement Redis caching and rate limiting.
10. Provide automated tests for all critical business logic.
11. Avoid unnecessary packages and overengineering.
12. Never invent requirements. Clearly identify assumptions and document them.
13. Do not generate the entire application at once.
14. Work phase by phase, and wait for my approval before moving to the next phase.
15. Before modifying existing files, inspect their current contents and dependencies.
16. Never overwrite existing code without explaining why.
17. Generate complete, executable code rather than pseudocode.
18. Include exact file paths for every generated or modified file.
19. Explain terminal commands and how to verify each implementation.
20. If any requirement is ambiguous, present the recommended assumption before implementation.

### Important Development Rules

- Work on only the requested phase.
- Keep responses concise and token-efficient.
- Do not repeat previous explanations.
- Do not regenerate files that are already completed.
- Do not add unnecessary features.
- Never claim that code works without verification.
- Identify missing dependencies and configuration requirements.
- Include relevant tests with each critical feature.

### End-of-Phase Report

At the end of every phase, provide:

1. Files created or modified.
2. Implementation summary.
3. Commands to execute.
4. Expected output.
5. Test results or tests I need to run.
6. Known limitations.
7. Confirmation of whether the phase is complete.

Wait for my next instruction after completing each phase.

---

## Phase 0.1: Assignment Requirement Analysis

I will attach the following reference documents:

1. **Original Assignment PDF:** Mallow Technologies Senior Laravel Developer Mini Task.
2. **task.md (if provided):** A Markdown version or supplementary breakdown of the assignment requirements.

### Source of Truth

- Treat the original Mallow Technologies Assignment PDF as the primary and authoritative source of requirements.
- Use `task.md` as a supplementary reference, if provided.
- Cross-check `task.md` against the original PDF.
- If any requirement is missing, inconsistent, or different between the documents, identify and report it.
- Do not silently replace, modify, or invent any original assignment requirement.
- Clearly distinguish:
  1. Official requirements from the PDF.
  2. Additional details from `task.md`.
  3. Your technical recommendations.
  4. Assumptions that require my approval.

### Analysis Instructions

Analyze the complete original PDF and any provided `task.md`.

Extract all functional requirements, technical requirements, business rules, API requirements, database requirements, performance expectations, testing requirements and submission requirements.

Create a technical implementation specification. Specifically:

1. List every official requirement.
2. Identify all entities and database relationships.
3. Recommend the database schema and indexes.
4. Explain the usage metering workflow.
5. Explain idempotency requirements.
6. Design the daily usage aggregation workflow.
7. Define billing and overage calculation formulas.
8. Identify proration and mid-cycle plan change scenarios.
9. Design the merchant dashboard API.
10. Define caching and invalidation strategies.
11. Identify required automated test cases.
12. Identify ambiguities and propose reasonable assumptions.

### Expected Output

1. Assignment requirement summary.
2. Detailed functionality and module breakdown.
3. Database tables and relationships.
4. API requirements.
5. Business logic and workflows.
6. Performance, caching and queue requirements.
7. Testing requirements.
8. Submission requirements.
9. Differences between PDF and `task.md`.
10. Recommended phase-by-phase implementation checklist.

> **Important:** Do not generate application code during this phase.

Output a concise technical specification and a phase-by-phase development checklist.

Wait for my approval before starting Phase 1.

---

## Phase 1: Laravel Project Setup

Inspect the current project structure and configure the Laravel application for the Subscription Billing & Usage-Metering System.

### Requirements

1. Check the installed PHP, Composer and Laravel versions.
2. Use the existing Laravel version where possible.
3. Configure MySQL database connection.
4. Configure Redis for cache and queue if available.
5. Configure environment variables.
6. Set up API routing.
7. Configure API exception handling and consistent JSON responses.
8. Recommend a clean folder structure.
9. Add only necessary dependencies.
10. Provide a health-check API endpoint.

Do not implement business features yet.

Before changing configuration, explain the required changes.

Provide complete file paths, commands and verification steps.

Wait for my approval before Phase 2.

---

## Phase 2: Database Design and Eloquent Models

Implement the database schema for the Subscription Billing & Usage-Metering System.

Create migrations and Eloquent models for:

1. `merchants`
2. `plans`
3. `customers`
4. `subscriptions`
5. `usage_events`
6. `daily_usage_summaries`
7. `invoices`
8. `invoice_items`

### Requirements

- Use appropriate foreign keys.
- Add normalized relationships.
- Add composite indexes based on expected query patterns.
- Add unique constraints for idempotency.
- Ensure tenant isolation using `merchant_id`.
- Use appropriate decimal types for monetary values.
- Use suitable timestamp and date columns.
- Support subscription history and plan changes.
- Prevent duplicate invoices for the same subscription and billing period.
- Consider 5 million+ usage-event records.
- Explain future partitioning and denormalization strategies.

Provide complete migration and model code.

Explain every important index and relationship.

Do not create controllers or APIs yet.

Run migrations and identify any schema issues before proceeding.

---

## Phase 3: Core REST APIs

Implement REST APIs for managing merchants, plans, customers and subscriptions.

### Requirements

1. Merchant creation and retrieval.
2. Plan creation, listing and retrieval.
3. Customer creation and listing.
4. Customer subscription creation.
5. Retrieve customer subscription details.
6. Support subscription plan changes.
7. Preserve subscription history.
8. Validate merchant ownership for all related records.
9. Use Form Request validation.
10. Use API Resources for consistent responses.
11. Use Service classes for business logic.
12. Return appropriate HTTP status codes and error messages.

Provide complete code with exact file paths.

Include API routes, controllers, services, requests, resources and tests.

Do not implement usage metering or invoice generation in this phase.

---

## Phase 4: Usage Recording API

Implement:

```http
POST /api/usage
```

The endpoint records customer usage events.

### Requirements

1. Validate merchant, customer and active subscription.
2. Accept an `idempotency_key` for each usage event.
3. Accept usage quantity and `occurred_at`.
4. Ensure the customer belongs to the merchant.
5. Prevent duplicate usage records using a database unique constraint.
6. Handle concurrent duplicate requests safely.
7. Use database transactions where necessary.
8. Return the existing result when the same idempotency key is retried.
9. Return consistent JSON responses.
10. Handle invalid requests and database errors.

### Performance Requirements

- Design for high write volume.
- Avoid unnecessary database queries.
- Add appropriate indexes.
- Do not calculate invoices inside the request.
- Keep usage recording independent of background aggregation.

Provide complete implementation, API examples and automated tests.

Test duplicate requests, concurrent requests, invalid customers, invalid subscriptions and valid usage events.

Do not move to the next phase until the endpoint and tests are reviewed.

---

## Phase 5: Queued Usage Aggregation

Implement Laravel background jobs for aggregating customer usage.

### Requirements

1. Create a queued job for daily usage aggregation.
2. Process usage events in chunks.
3. Aggregate usage by merchant, customer and usage date.
4. Use efficient database queries.
5. Avoid loading millions of rows into memory.
6. Ensure aggregation is idempotent.
7. Handle retries and failed jobs safely.
8. Prevent duplicate daily summary records.
9. Use appropriate database transactions.
10. Support reprocessing without double-counting.
11. Configure Laravel Scheduler for scheduled aggregation.
12. Document queue worker commands.

Consider 5 million+ usage-event records.

Use `chunkById`, `cursor` or efficient grouped SQL queries where appropriate. Choose the most suitable strategy and explain why.

Provide complete job, service, scheduler and test implementations.

Include a test for repeated aggregation of the same events.

---

## Phase 6: Subscription Billing Engine

Implement the invoice generation and billing calculation engine.

### Business Rules

```text
Invoice        = Base Price + Overage Charge
Overage Units  = max(0, Total Usage - Included Units)
Overage Charge = Overage Units × Overage Rate
```

### Requirements

1. Generate invoices at the end of the billing cycle.
2. Calculate total usage using daily aggregated usage.
3. Apply included usage allowance.
4. Calculate overage charges.
5. Support monthly and yearly billing cycles if configured.
6. Calculate subscription proration for mid-cycle starts.
7. Support mid-cycle plan changes.
8. Preserve old plan pricing for the applicable billing period.
9. Prevent duplicate invoices.
10. Use database transactions.
11. Store invoice line items.
12. Use decimal-safe monetary calculations.
13. Handle zero usage and usage below allowance.
14. Handle usage exactly equal to allowance.
15. Handle usage exceeding allowance.
16. Handle multiple plan changes in a billing period.
17. Ensure billing calculations are deterministic and testable.

> **Important:** Before implementing, define the exact billing-period and proration rules.

Explain how included usage is handled when a customer changes plans mid-cycle. Document your recommended assumption.

Separate the billing calculation into reusable service classes.

Provide complete implementation and automated tests for all billing edge cases.

Do not implement the dashboard yet.

---

## Phase 7: Mid-Cycle Subscription Plan Changes

Implement subscription plan changes at any point during an active billing cycle.

### Requirements

1. Allow customers to switch plans during an active cycle.
2. Preserve historical subscription pricing.
3. Store plan change effective timestamps.
4. Calculate old plan and new plan billing periods.
5. Calculate prorated base prices.
6. Calculate included usage allowances according to the approved billing policy.
7. Allocate usage to the correct plan period.
8. Prevent overlapping or missing subscription periods.
9. Handle multiple plan changes.
10. Integrate with invoice generation.
11. Add automated tests for upgrade, downgrade and multiple plan changes.

Do not overwrite historical billing information.

First explain the proposed implementation and database changes. Wait for approval before modifying existing files.

---

## Phase 8: Caching and Rate Limiting

Implement caching and basic rate limiting.

### Caching Requirements

1. Cache merchant plan and pricing lookups.
2. Use Redis where available.
3. Define appropriate cache keys.
4. Set cache TTL.
5. Invalidate relevant cache entries when plans or pricing change.
6. Prevent stale pricing from affecting invoice generation.
7. Document cache invalidation strategy.

### Rate Limiting Requirements

1. Apply rate limiting to `POST /api/usage`.
2. Use API-key-based rate limiting where appropriate.
3. Use the PDF wireframe reference of 120 requests per minute per API key as the initial limit.
4. Return HTTP 429 when the limit is exceeded.
5. Make the limit configurable.
6. Use Redis-backed rate limiting where available.

Provide complete implementation and automated tests.

---

## Phase 9: Merchant Dashboard API

Implement:

```http
GET /api/merchants/{id}/dashboard
```

### Dashboard Data

1. Current cycle usage.
2. Total included usage allowance.
3. Projected overage revenue for the current billing cycle.
4. Active plan details.
5. Top 5 customers by usage this month, sorted descending.
6. Customers whose usage dropped by more than 50% month-over-month.
7. Daily usage trend for the last 30 days.
8. Informational system status for pricing cache, aggregation queue and usage API rate limiting.

### Requirements

- Ensure merchant-level data isolation.
- Use aggregated daily usage instead of scanning all raw usage events unnecessarily.
- Optimize database queries.
- Cache appropriate dashboard data if beneficial.
- Handle customers with no previous-month usage carefully.
- Avoid N+1 queries.
- Return a consistent JSON response.
- Include tests for sorting, churn-risk calculation and projected revenue.

Use the PDF dashboard wireframe as the visual and functional reference.

Provide example JSON responses and complete implementation.

---

# Phase 9.1 – Merchant Dashboard Frontend UI Development

I am developing the Mallow Technologies Senior Laravel Developer take-home assignment.

Project: Subscription Billing & Usage-Metering System.

## Reference Documents

Follow these documents:

1. Original Mallow Technologies Assignment PDF.
2. `prompt.md` – Master development instructions and phase requirements.
3. `task.md`, if available.
4. Existing Laravel project and completed implementation.

## Objective

Develop a clean, professional and responsive Merchant Dashboard UI based on the low-fidelity dashboard wireframe shown on page 2 of the original assignment PDF.

The PDF wireframe is a layout and data reference. Do not attempt to reproduce it pixel by pixel. Focus on a usable, professional dashboard.

## Important Scope

1. This is an optional frontend presentation layer for the required dashboard functionality.
2. The dashboard API and backend business logic must remain the source of truth.
3. Do not create fake or hardcoded business metrics.
4. Use actual data returned by the implemented dashboard API.
5. Do not modify existing billing, usage aggregation or subscription business logic unnecessarily.

## Dashboard UI Components

Implement the following sections:

### 1. Dashboard Summary Cards

- Current Cycle Usage.
- Total Included Usage Allowance.
- Projected Overage Revenue.
- Active Subscription Plan.

### 2. Top 5 Customers by Usage

Display:

- Customer name.
- Total usage.
- Percentage of included allowance.
- Usage ranking.

Sort customers by usage in descending order.

### 3. Churn Risk Customers

Display customers whose usage has dropped by more than 50% compared with the previous month.

Show:

- Customer name.
- Previous-month usage.
- Current-month usage.
- Percentage of usage reduction.

Handle missing previous-month data correctly.

### 4. Daily Usage Trend

Display the daily usage trend for the last 30 calendar days using a suitable chart.

- Show dates and usage values.
- Include zero-usage dates.
- Use actual API response data.
- Handle loading and empty states.

### 5. System Status

Display informational status for:

- Plan/pricing cache.
- Usage aggregation queue.
- Usage API rate limiting.

Do not present these informational indicators as verified infrastructure health unless the backend actually provides that information.

## Technical Requirements

1. First inspect the existing project and identify whether a frontend framework is already configured.
2. Reuse the existing frontend stack and project structure.
3. If React is already available, use the existing React setup.
4. If no frontend framework exists, recommend the simplest suitable implementation before adding dependencies.
5. Integrate with the existing Laravel dashboard endpoint:
   `GET /api/merchants/{id}/dashboard`
6. Use the existing authentication and authorization approach.
7. Handle API errors, loading states and empty responses.
8. Make the UI responsive for desktop, tablet and mobile.
9. Use reusable components where appropriate.
10. Avoid unnecessary packages and dependencies.

## Design Guidelines

- Professional SaaS admin dashboard.
- Clean layout with readable typography.
- Consistent spacing and colors.
- Summary cards at the top.
- Customer usage table.
- Churn risk panel.
- 30-day usage chart.
- Informational system status panel.
- Clear labels and appropriate formatting for monetary values and usage units.

Use the PDF wireframe as the functional layout reference, not as a strict visual template.

## Development Rules

- Implement only this requested frontend phase.
- Inspect existing files before making changes.
- Do not overwrite existing working code unnecessarily.
- Do not regenerate the Laravel backend.
- Do not change existing API response structures without explaining why.
- Provide complete executable code with exact file paths.
- Do not invent API fields.
- If the API does not return a required field, identify the gap before implementation.
- Do not claim successful integration without actually verifying it.

## Expected Output

1. Existing frontend architecture analysis.
2. Recommended UI implementation approach.
3. List of files to create or modify.
4. Complete implementation code.
5. Exact commands to run.
6. API integration details.
7. Expected dashboard appearance and behaviour.
8. Testing and verification results.
9. Known limitations.

Do not start unrelated phases.

Wait for my approval before implementing this phase.

---

## Phase 10: Automated Testing and Quality Review

Review the entire application against the original assignment requirements.

### Tests

Implement and run automated tests for:

1. Merchant and tenant isolation.
2. Plan and subscription creation.
3. Usage event recording.
4. Idempotency and duplicate requests.
5. Daily usage aggregation.
6. Repeated aggregation.
7. Base price calculation.
8. Overage calculation.
9. Proration calculation.
10. Mid-cycle plan changes.
11. Duplicate invoice prevention.
12. Redis cache invalidation.
13. Usage API rate limiting.
14. Dashboard top 5 customers.
15. Month-over-month churn risk.
16. Projected overage revenue.

### Review Areas

- Database indexes.
- Query efficiency.
- Transaction handling.
- Error handling.
- Validation.
- Security.
- Code organization.

Run the test suite and report actual results.

Do not claim tests passed unless they were executed successfully.

Fix only verified issues and provide the exact files changed.

---

## Phase 11: Project README Documentation

Create a complete `README.md` for the Subscription Billing & Usage-Metering System.

Include:

1. Project overview.
2. Technology stack.
3. System architecture.
4. Database schema and relationships.
5. API endpoint documentation.
6. Sample request and response JSON.
7. Usage metering workflow.
8. Idempotency implementation.
9. Queue and daily aggregation workflow.
10. Billing and overage formulas.
11. Proration assumptions.
12. Mid-cycle plan change policy.
13. Redis caching and invalidation strategy.
14. Rate limiting configuration.
15. Dashboard metrics calculation.
16. Database indexing strategy for 5 million+ usage-event records.
17. Partitioning and denormalization considerations.
18. Installation and environment configuration.
19. Database migration commands.
20. Queue worker and scheduler commands.
21. Automated testing instructions.
22. Known limitations and assumptions.

Keep documentation accurate to the actual implemented code.

Do not claim that unimplemented features exist.

---

## Phase 12: Prompt Log (Mandatory)

Create a prompt-log documentation template for this project.

The assignment requires the exact prompts used with AI tools, word-for-word and in chronological order.

Organize prompts by:

- Date and time.
- AI tool used.
- Phase number.
- Exact prompt.
- Purpose.
- Files or features affected.

Do not invent or reconstruct prompts that were not actually used.

Create a README for the `/prompts` folder explaining that all actual prompts and follow-up prompts must be recorded verbatim.

---

## Phase 13: Final Submission Readiness Review

Review the complete project against the original Mallow Technologies assignment PDF.

Create a requirement traceability checklist. For every requirement, report:

- Requirement.
- Implemented feature.
- Relevant file paths.
- Related automated tests.
- Verification status.
- Any remaining limitation.

### Mandatory Deliverables

1. Complete Laravel codebase.
2. Database migrations and indexes.
3. Usage API with idempotency.
4. Queued chunked aggregation.
5. Billing and proration.
6. Mid-cycle plan changes.
7. Cache and rate limiting.
8. Merchant dashboard API.
9. Automated tests.
10. `README.md`.
11. Complete `/prompts` folder.

Identify missing features and bugs.

Do not mark any item as completed without evidence from the actual code or test results.

# Laravel Repository Review and Fix Task

You are working directly inside an existing Laravel repository.

**Execute the entire task end-to-end. Do not stop after reviewing or generating recommendations.**

## Execution Rules

- First inspect the repository structure, `doc/task.md`, Git status, and the complete implementation diff.
- Understand the existing architecture and project conventions before changing code.
- Trace each suspected issue through its complete execution path before reporting it.
- Do not assume tests passing means the implementation is correct.
- Fix confirmed CRITICAL and HIGH issues and straightforward MEDIUM issues.
- Add focused Pest regression tests for every behavioral change.
- Do not weaken existing validation, authorization, or business rules.
- Do not make speculative changes or refactor unrelated code.
- Preserve existing functionality and backward compatibility unless the requirements explicitly demand otherwise.
- Run all relevant tests and quality checks after implementation.
- If a command fails, investigate and fix the underlying issue when it is within scope. Never hide or ignore failures.
- Do not claim that a check passed unless you actually executed it and verified its result.
- If an operation cannot be completed because of missing infrastructure or dependencies, clearly report the limitation.
- Continue until implementation, testing, formatting, and verification are complete.

**Work in this order:** Inspect → Review → Identify → Deduplicate → Fix → Test → Format → Verify → Report.

Do not stop after producing the findings report. Implement the confirmed fixes as part of this task.

Follow the complete review requirements below.

---

## Role

Act as a Senior Laravel Engineer and interviewer. Review the complete implementation against `doc/task.md` and the requirements in this prompt. Do not assume that passing tests proves the implementation is complete.

## Review Scope

Inspect the complete diff and all related implementation surfaces, including:

- Migrations, schema constraints, indexes, and database query patterns.
- Models, relationships, casts, scopes, and tenant boundaries.
- DTOs, form requests, controllers, actions, services, jobs, commands, and scheduled tasks.
- Usage ingestion, idempotency, rate limiting, aggregation, caching, billing, proration, plan changes, invoice generation, and dashboard calculations.
- Authentication, authorization, validation, error handling, and mass assignment protections.
- Factories, seeders, tests, README documentation, and operational setup.

## Required Review Findings

Identify only concrete issues and classify every finding as:

| Severity | Definition |
|---|---|
| **CRITICAL** | Data loss, security compromise, cross-tenant exposure, incorrect billing at scale, or unrecoverable financial corruption. |
| **HIGH** | Serious correctness, race-condition, idempotency, scalability, authorization, indexing, or production-reliability issue. |
| **MEDIUM** | Meaningful maintainability, test-coverage, Laravel-practice, performance, documentation, or edge-case issue. |

For each finding, report:

1. Severity.
2. File and line or symbol.
3. The exact failure scenario.
4. Why it violates the requirements or creates operational risk.
5. A minimal, surgical fix.
6. A regression test or verification command.

### Focus Areas

Focus especially on:

- High-volume usage ingestion and 50L+ event scalability.
- Missing or ineffective database indexes.
- Concurrent duplicate usage requests and invoice jobs.
- Queue retries, overlapping workers, transaction boundaries, and failure recovery.
- Historical pricing, plan-segment billing, proration, overage, and invoice totals.
- Merchant isolation and IDOR/cross-tenant access.
- Dashboard query efficiency and accidental raw-event scans.
- Cache correctness and invalidation after committed plan changes.
- Missing tests for important boundary, retry, concurrency, and authorization behavior.

Do not report style preferences as defects. Do not speculate without tracing the relevant code path. Do not weaken validation or authorization to make tests pass.

## Remove Duplicate Code

After the review, identify genuinely duplicated logic and consolidate it only when the resulting abstraction improves correctness and readability.

- Prefer existing helpers, services, DTOs, scopes, and framework conventions.
- Do not create abstractions solely to reduce line count.
- Do not combine code with different business semantics.

## Code Format and Quality

Format all modified PHP files using the repository's configured formatter.

- Preserve existing project conventions, strict typing, return types, readable query composition, and useful comments that explain non-obvious decisions.
- Remove debug code, dead code, redundant imports, placeholder logic, and unnecessary comments.
- Do not reformat unrelated files.

## Implementation and Verification

Fix all CRITICAL and HIGH findings and all straightforward MEDIUM findings that are directly in scope. Add or update focused Pest tests for every behavioral fix.

Then run, as supported by the repository:

1. Targeted tests for each changed area.
2. The complete test suite.
3. Static analysis.
4. The configured formatter/check.
5. Route and scheduler verification.
6. `git diff --check`.

Do not declare the review complete while a newly introduced test, static analysis check, formatter check, or directly related existing test is failing.

## Final Review Report

End with:

1. A severity-ordered findings table, including fixed and accepted items.
2. Files changed and why.
3. Duplicate code removed or intentionally retained.
4. Tests, static checks, formatter checks, and operational commands run.
5. Remaining risks or assumptions, if any.

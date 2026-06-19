**Purpose**: Future features and improvements prioritized by value  
**Last Updated**: 2026-06-19

# Feature Backlog

> **Status**: Core app (Phases 1–5) is **implemented**. Items below are enhancements or net-new scope beyond the current deduction/payroll/dashboard/API baseline. See `docs/architecture.md` for what exists today.

## Implemented (reference — do not re-plan)

- Session auth + RBAC (admin, hr_staff, viewer)
- HERO sync (employees, projects, departments)
- Deduction categories + deductions CRUD + per-employee view + Excel export
- Payroll report upload (dual format) + dashboard Yearly/Monthly tabs + API v1 + API keys
- Ant Design UI with dark mode default

## Next Sprint (High Priority)

### Production HERO + payroll validation

- **Description**: Configure live HERO credentials; upload payroll Excel in `docs/employee-count-nilai-by-klasifikasi.md` format; confirm pivot table, dashboard Yearly/Monthly tabs, and headcount charts.
- **User Value**: End-to-end data path for go-live.
- **Effort**: Small
- **Dependencies**: HERO access, sample payroll file.

### Employee advance request (original product vision)

- **Description**: Employees submit advance requests (amount, reason, optional installment plan); system validates eligibility.
- **User Value**: Self-service without HR spreadsheets.
- **Effort**: Large
- **Dependencies**: Auth ✅, employee profile data ✅, RBAC ✅; new advance schema.

### Multi-level approval workflow

- **Description**: Configurable approval chain (supervisor → HR → finance) with status transitions and comments.
- **User Value**: Audit trail and policy compliance.
- **Effort**: Large
- **Dependencies**: Advance request module, notifications.

## Upcoming Features (Medium Priority)

### Koperasi MAJU API integration

- **Description**: Sync or post cooperative deductions instead of manual OFF-SLIP entry.
- **Effort**: Medium
- **Value**: Reduces manual HR data entry (noted in brainstorming).

### Advance limits & policy engine

- **Description**: Rules by grade, location, or contract type (max amount, frequency, blackout periods).
- **Effort**: Medium
- **Value**: Reduces manual HR review.

### Notifications

- **Description**: Email/in-app on deduction changes, sync failures, payroll upload complete.
- **Effort**: Small–Medium
- **Value**: Faster turnaround.

## Ideas & Future Considerations (Low Priority)

### Disbursement integration

- **Concept**: Export bank file or hook to payment gateway for approved amounts.
- **Potential Value**: Closes loop from approval to cash.
- **Complexity**: High.

### Mobile-friendly employee portal

- **Concept**: Responsive or PWA for request status on mobile.
- **Potential Value**: Field staff access.
- **Complexity**: Medium (Ant Design is responsive; dedicated mobile UX TBD).

### Multi-company / tenant

- **Concept**: Separate advances per legal entity in one install.
- **Potential Value**: Group HRIS deployments.
- **Complexity**: High.

## Technical Improvements

### Performance & code quality

- Remove unused Breeze components (`TextInput`, `PrimaryButton`, `AuthenticatedLayout`) — Effort: Small
- Deduplicate `package.json` React 18/19 and Inertia 2/3 entries — Effort: Small
- Remove `daisyui` dependency — Effort: Trivial
- Add feature tests for deductions, payroll upload, API auth — Impact: High
- Code-split Dashboard/recharts bundle — Impact: Medium

### Infrastructure

- Redis for cache/queue in staging/production — Effort: Small
- CI pipeline (Pint, PHPUnit) — Effort: Small
- Replace stock `README.md` with emp-adv setup — Effort: Small

### Developer experience

- System `prefers-color-scheme` as optional theme source alongside manual toggle — Effort: Small

# Employee Advance App — API Guide

Manual reference for the public REST API. Use this document when integrating external systems (payroll dashboards, reporting tools, etc.) with Employee Advance.

## Base URL

```
{APP_URL}/api/v1
```

Example (local): `http://127.0.0.1:8000/api/v1`

All endpoints return JSON. Requests and responses use UTF-8.

---

## Authentication

Every API request must include a valid API key. Keys are managed in the web app under **Admin → API Keys** (requires the `admin.api-keys` permission).

### Sending the key

Use either header:

```http
X-API-Key: YOUR_API_KEY
```

or

```http
Authorization: Bearer YOUR_API_KEY
```

The plain key is shown **once** when an admin creates it. Store it securely; it cannot be retrieved later.

### Key lifecycle

| Property | Description |
|----------|-------------|
| `name` | Label for the integration (e.g. "Payroll Dashboard") |
| `is_active` | Inactive keys are rejected immediately |
| `expires_at` | Optional expiry; `null` means no expiration |
| `last_used_at` | Updated automatically on each successful request |

---

## Response envelope

Successful responses:

```json
{
  "status": "success",
  "data": { ... },
  "meta": { ... }
}
```

- `data` — payload (array or object depending on endpoint)
- `meta` — contextual filters, IDs, or aggregates (varies by endpoint)

Error responses:

```json
{
  "status": "error",
  "message": "Human-readable description"
}
```

Validation errors (422) follow Laravel's standard format with an `errors` object keyed by field name.

---

## Error codes

| HTTP | Meaning |
|------|---------|
| 401 | Missing API key, invalid key, inactive key, or expired key |
| 404 | Employee, deduction, or payroll report not found |
| 422 | Invalid query parameters |

---

## Endpoints overview

| Method | Path | Description |
|--------|------|-------------|
| GET | `/employees/{nik}/deductions` | List deductions for an employee |
| GET | `/employees/{nik}/deductions/{id}` | Single deduction with category |
| GET | `/payroll-reports` | List uploaded payroll reports |
| GET | `/payroll-reports/summary` | Yearly monthly totals (dashboard data) |
| GET | `/payroll-reports/{id}/lines` | Line items for one report |

---

## Employee deductions

### List deductions

```http
GET /api/v1/employees/{nik}/deductions
```

**Path parameters**

| Name | Type | Required | Description |
|------|------|----------|-------------|
| `nik` | string | yes | Employee NIK (must exist in HERO sync data) |

**Query parameters** (all optional)

| Name | Type | Description |
|------|------|-------------|
| `month` | integer | Filter by period month (1–12) |
| `year` | integer | Filter by period year (e.g. 2026) |
| `type` | string | Filter by deduction category type (see below) |

**Deduction category types**

| Value | Label |
|-------|-------|
| `on_slip` | ON-SLIP |
| `off_slip_personal` | OFF-SLIP Personal |
| `off_slip_cooperative` | OFF-SLIP Cooperative |

**Example request**

```bash
curl -H "X-API-Key: YOUR_API_KEY" \
  "http://127.0.0.1:8000/api/v1/employees/13100/deductions?month=5&year=2026&type=on_slip"
```

**Example response**

```json
{
  "status": "success",
  "data": [
    {
      "id": 42,
      "employee_id": 15,
      "deduction_category_id": 3,
      "amount": "500000.00",
      "total_installments": 10,
      "paid_installments": 2,
      "period_month": 5,
      "period_year": 2026,
      "notes": null,
      "created_by": 1,
      "created_at": "2026-05-01T08:00:00.000000Z",
      "updated_at": "2026-05-01T08:00:00.000000Z",
      "category": {
        "id": 3,
        "name": "Koperasi",
        "type": "on_slip",
        "is_active": true,
        "sort_order": 1
      }
    }
  ],
  "meta": {
    "nik": "13100",
    "employee": {
      "nik": "13100",
      "fullname": "John Doe",
      "project_code": "000H"
    },
    "period": {
      "month": 5,
      "year": 2026
    }
  }
}
```

**Deduction object fields**

| Field | Type | Description |
|-------|------|-------------|
| `amount` | decimal | Installment amount for the period |
| `total_installments` | integer | Total planned installments |
| `paid_installments` | integer | Installments already paid |
| `period_month` / `period_year` | integer | Deduction period |
| `category` | object | Nested `DeductionCategory` (name, type, etc.) |

---

### Get single deduction

```http
GET /api/v1/employees/{nik}/deductions/{id}
```

Returns one deduction with its category. Returns **404** if the deduction does not belong to the given employee.

**Example request**

```bash
curl -H "X-API-Key: YOUR_API_KEY" \
  "http://127.0.0.1:8000/api/v1/employees/13100/deductions/42"
```

**Example response**

```json
{
  "status": "success",
  "data": {
    "id": 42,
    "employee_id": 15,
    "deduction_category_id": 3,
    "amount": "500000.00",
    "total_installments": 10,
    "paid_installments": 2,
    "period_month": 5,
    "period_year": 2026,
    "notes": null,
    "category": {
      "id": 3,
      "name": "Koperasi",
      "type": "on_slip",
      "is_active": true,
      "sort_order": 1
    }
  }
}
```

---

## Payroll reports

Payroll reports are uploaded via the web UI (**Payroll Reports → Upload**). Each upload creates one `PayrollReport` record with many `PayrollReportLine` rows.

### Report formats

Each report has a `report_format` indicating how the source Excel was structured:

| Value | Description |
|-------|-------------|
| `project_by_klasifikasi` | Rows grouped by project, then classification |
| `klasifikasi_by_project` | Pivot layout: classifications as rows, projects as columns (includes `employee_count`) |

---

### List payroll reports

```http
GET /api/v1/payroll-reports
```

**Query parameters** (optional)

| Name | Type | Description |
|------|------|-------------|
| `year` | integer | Filter by `period_year` |
| `month` | integer | Filter by `period_month` |

Results are ordered by `uploaded_at` descending (newest first).

**Example request**

```bash
curl -H "X-API-Key: YOUR_API_KEY" \
  "http://127.0.0.1:8000/api/v1/payroll-reports?year=2026&month=5"
```

**Example response**

```json
{
  "status": "success",
  "data": [
    {
      "id": 7,
      "period_month": 5,
      "period_year": 2026,
      "uploaded_by": 1,
      "original_filename": "payroll-may-2026.xlsx",
      "file_path": "payroll-reports/abc123.xlsx",
      "uploaded_at": "2026-06-01T10:30:00.000000Z",
      "report_format": "project_by_klasifikasi",
      "created_at": "2026-06-01T10:30:00.000000Z",
      "updated_at": "2026-06-01T10:30:00.000000Z"
    }
  ],
  "meta": {
    "year": 2026,
    "month": 5
  }
}
```

---

### Get report lines

```http
GET /api/v1/payroll-reports/{id}/lines
```

Returns all line items for the report. Each line is a project × classification row with monetary breakdown.

**Example request**

```bash
curl -H "X-API-Key: YOUR_API_KEY" \
  "http://127.0.0.1:8000/api/v1/payroll-reports/7/lines"
```

**Example response**

```json
{
  "status": "success",
  "data": [
    {
      "id": 101,
      "payroll_report_id": 7,
      "project_code": "000H",
      "classification": "Staff",
      "employee_count": null,
      "salary": "759980811.00",
      "compensation": "0.00",
      "tax": "57682294.00",
      "total": "817663105.00"
    },
    {
      "id": 102,
      "payroll_report_id": 7,
      "project_code": "000H",
      "classification": "Non Staff",
      "employee_count": null,
      "salary": "58342895.00",
      "compensation": "3932634.00",
      "tax": "187908.00",
      "total": "62463437.00"
    }
  ],
  "meta": {
    "report_id": 7,
    "period_month": 5,
    "period_year": 2026
  }
}
```

**Line object fields**

| Field | Type | Description |
|-------|------|-------------|
| `project_code` | string | HERO project code (e.g. `000H`, `017C`) |
| `classification` | string | Employee classification (Staff, Non Staff, Daily Casual, etc.) |
| `employee_count` | integer \| null | Headcount; populated for `klasifikasi_by_project` uploads |
| `salary` | decimal | Gaji |
| `compensation` | decimal | Kompensasi |
| `tax` | decimal | Pajak |
| `total` | decimal | Row total |

To get project/month aggregates, sum `total` (and other columns) client-side, or use the summary endpoint below.

---

### Payroll summary (yearly dashboard data)

```http
GET /api/v1/payroll-reports/summary
```

Returns monthly totals for a calendar year — the same aggregate view used on the web dashboard.

**Query parameters**

| Name | Type | Default | Description |
|------|------|---------|-------------|
| `year` | integer | current year | Calendar year to summarize |

**Example request**

```bash
curl -H "X-API-Key: YOUR_API_KEY" \
  "http://127.0.0.1:8000/api/v1/payroll-reports/summary?year=2026"
```

**Example response**

```json
{
  "status": "success",
  "data": {
    "year": 2026,
    "monthly": [
      { "month": 1, "total": 12500000000.0 },
      { "month": 5, "total": 13200000000.0 }
    ],
    "ytd_total": 25700000000.0
  }
}
```

- `monthly` — one entry per uploaded report month (months without uploads are omitted)
- `ytd_total` — sum of all monthly totals for the year

---

## Quick start checklist

1. Log in as an admin and open **Admin → API Keys**.
2. Create a key and copy the plain value immediately.
3. Test authentication:

   ```bash
   curl -i -H "X-API-Key: YOUR_API_KEY" \
     "http://127.0.0.1:8000/api/v1/payroll-reports/summary?year=2026"
   ```

4. Expect `HTTP/1.1 200 OK` with `"status": "success"`. A `401` response means the key is missing, wrong, inactive, or expired.

---

## Related documentation

- [`docs/architecture.md`](architecture.md) — system overview and route map
- [`docs/project-payroll-by-clasifikasi.md`](project-payroll-by-clasifikasi.md) — sample payroll pivot data
- [`docs/employee-count-nilai-by-klasifikasi.md`](employee-count-nilai-by-klasifikasi.md) — employee count pivot format reference

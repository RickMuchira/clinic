# Security audit

## Purpose

Failed-login auditing records unsuccessful authentication attempts for later
review, while the security report lets authorized facility staff review those
attempts alongside recent audit events. This helps a clinic investigate
authentication activity without exposing unknown usernames in the report or
showing another facility's records.

## What was built

- `AuthenticateUser` records `login.failed` for `unknown_facility`,
  `unknown_branch`, `unknown_user`, `bad_password`, and
  `branch_access_denied`.
- `StationRooms` records `room.viewed` when a user opens a specific room from a
  station queue. The subject is the room, and metadata contains its ID, room
  type, and station. Each user-room pair is recorded once per session; the
  default all-rooms view is not logged.
- `login.failed` is an `audit_logs.event` value, not a separately dispatched
  Laravel event. The row has a UUID `id`, nullable `facility_id` and `user_id`,
  event name, nullable subject fields, JSON metadata, IP address, user agent,
  and timestamps. Its metadata contains `facility_code`, `branch_code`, and
  `reason`, plus either:
    - `username` when a user resolves (trimmed submitted value, up to 64
      characters); or
    - `username_hash` and `username_masked` when no user resolves.
- The anonymous-audit migration makes `audit_logs.facility_id` and
  `audit_logs.user_id` nullable so attempts with no matching facility or user
  can still be recorded. An unknown facility has neither association.
- Authenticated `GET /reports/security` requires `reports.view`. The controller
  returns up to 100 newest events for the signed-in user's facility.
- Inertia shares `auth.canViewSecurityReports`; the sidebar shows
  **Security report** after Pharmacy and before Users when that flag is true.
- Identifier redaction: resolved users retain the trimmed submitted username,
  capped at 64 characters. Unresolved users store no raw username; the hash is
  `substr(hash('sha256', strtolower(trim($username))), 0, 16)` and the mask is
  the first two characters of the trimmed username followed by `***`.
  Facility and branch codes retain their trimmed submitted text (not hashed
  or masked), capped at 64 characters. Passwords are not included.

## Flow

Login attempt → Fortify calls `AuthenticateUser` → an unresolved facility,
branch, or user, bad password, or denied branch access selects a reason code →
`RecordAuditEvent` writes the `login.failed` row to `audit_logs` →
`SecurityReportController` queries the current facility's records →
`reports/security` renders the report.

A facility administrator with report access can see `unknown_branch`,
`unknown_user`, `bad_password`, and `branch_access_denied` rows associated
with that facility. An `unknown_facility` row has no `facility_id` and is
hidden by the report's facility scoping.

## Files changed

| Path                                                                     | Layer           | Purpose                                                                                     |
| ------------------------------------------------------------------------ | --------------- | ------------------------------------------------------------------------------------------- |
| `app/Actions/Audit/RecordAuditEvent.php`                                 | Action          | Persists audit events with actor/facility association and request context.                  |
| `app/Actions/Fortify/AuthenticateUser.php`                               | Action          | Resolves login credentials, records failure reasons, and redacts unresolved usernames.      |
| `app/Http/Controllers/SecurityReportController.php`                      | Controller      | Authorizes and returns facility-scoped audit rows, including masked identifiers and hashes. |
| `app/Http/Middleware/HandleInertiaRequests.php`                          | Middleware      | Shares the `canViewSecurityReports` authorization flag.                                     |
| `database/migrations/2026_12_29_000001_allow_anonymous_audit_events.php` | Migration       | Allows audit rows without a resolved facility or user.                                      |
| `database/seeders/PhaseOneDemoSeeder.php`                                | Seeder          | Grants `reports.view` to the seeded Admin role.                                             |
| `resources/js/components/app-sidebar.tsx`                                | Page/navigation | Adds the permission-gated Security report sidebar entry.                                    |
| `resources/js/pages/reports/security.tsx`                                | Page            | Displays failed attempts, masked usernames, and correlation hashes.                         |
| `resources/js/types/auth.ts`                                             | Page types      | Types the shared security-report permission flag.                                           |
| `routes/web.php`                                                         | Route           | Registers the authenticated, permission-protected report route.                             |
| `tests/Feature/Auth/FailedLoginAuditTest.php`                            | Test            | Covers failure reasons, identifier redaction, and password exclusion.                       |
| `tests/Feature/Reports/SecurityReportTest.php`                           | Test            | Covers report permission, facility scope, Admin access, and redacted identifiers.           |

## Permissions and roles

Permissions are stored on facility roles. `PhaseOneDemoSeeder` includes
`reports.view` in its seeded Admin permissions. The `Gate::before` hook delegates
dotted permissions to `User::hasPermissionTo`; that method requires an active
user and a role in the same facility, then grants every permission to the
`Admin` role regardless of its permission list. Other roles need
`reports.view` explicitly. The route middleware and controller both authorize
the report.

## Known limitations

- Rate-limited login attempts are rejected before `AuthenticateUser` reaches
  its audit call.
- `branch_access_denied` is logged as a distinct reason code after the password
  is verified.
- Deactivated accounts do not resolve as users and are recorded as
  `unknown_user`.
- Unknown-user identifiers are stored as hash plus masked value, not raw text.
- There is no retention or rotation policy for `audit_logs` yet.

## How to verify

Use a disposable local database. The test configuration targets the MySQL
database named `clinic_test`; do not point it at a database containing clinic
records.

```bash
php artisan migrate --no-interaction
npm run build
php artisan test --compact --filter="a failed login is audited" tests/Feature/Auth/FailedLoginAuditTest.php
php artisan test --compact --filter="the security report" tests/Feature/Reports/SecurityReportTest.php
php artisan db:seed --class=PhaseOneDemoSeeder
```

In the local browser:

1. Sign in as `demo.admin` at facility `DEMO-SS-01`, branch `MAIN` (the
   PhaseOneDemoSeeder demo password is `1234`). Confirm **Security report**
   appears in the sidebar and opens.
2. Sign out and sign in as `demo.reception` at the same facility and branch.
   Confirm the sidebar entry is absent; opening `/reports/security` directly
   returns 403.
3. Sign back in as `demo.admin`. Submit a failed login using a facility code
   that does not exist. Reopen the report and confirm that attempt is not
   listed for this clinic.

Run the seeder and browser checks only on a disposable local database.

## Next steps

Room queue-view auditing is now built. Module entitlement and security-report
retention remain open product decisions.

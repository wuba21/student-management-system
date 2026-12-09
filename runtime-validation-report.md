# Runtime Validation Report

**Generated:** 2026-12-09
**Target:** `D:\school-management-system`

## Summary

| Area | Status | Evidence |
|---|---|---|
| Application startup | Partial | Laravel 13.46.0 starts with PHP 8.3.14 on `127.0.0.1:8001`; `/login` returns 200. The existing server on port 8000 uses PHP 7.4.33 and returns 500 because Composer requires PHP 8.3 or newer. |
| Automated tests | Pass | PHPUnit: 45 tests, 124 assertions. |
| Dependency checks | Pass | `composer validate` succeeds with a package-version warning; `composer audit --locked` reports no advisories. |
| Browser checks | Partial | Login page and public admissions index render. The Grade 9 route now returns to the admissions index with a clear warning instead of looping. The authenticated dashboard now renders successfully after correcting its log-viewer sidebar route. Other role-specific controls remain unverified. |
| Data-changing actions | Not run | The requested test scope was read-only. No application forms were submitted and no records were changed. |

## Read-only Route Checks

| Route | Result | Notes |
|---|---:|---|
| `/login` | 200 | Login form renders. |
| `/forgot` | 200 | Forgot-password page renders. |
| `/captcha/default` | 200 | CAPTCHA image endpoint responds. |
| `/admissions` | 200 | Grade 9, continuing-student, and transfer links render. |
| `/admissions/grade-9` | 302 | Redirects to `/admissions` with a warning when no active academic year is available. |
| `/admissions/transfer` | 302 | Redirects to `/admissions` with a warning when no active academic year is available. |
| `/admissions/continuing` | 401 | Protected route correctly denies a guest. |
| `/dashboard` | 200 (authenticated) | Dashboard renders for the signed-in user on port 8001. Fixed the sidebar to use the registered `log-viewer.index` route while retaining the `app_log` permission check. |
| `/logs` | 401 | Protected route correctly denies a guest. |

The Grade 9, transfer, and continuing-student form controllers now handle the missing-year validation error by redirecting to the admissions index with a warning. Verify the active academic year in the application's configuration before submitting an application.

## Runtime and Environment

- Docker: unavailable (`docker` command not found).
- Node.js: available (`v22.18.0`).
- The PHP 8.3 server on port 8001 was started separately; the existing PHP 7.4 process on port 8000 was left untouched.
- The signed-in browser session now displays the dashboard successfully. Role-specific dashboards and individual buttons remain unverified.
- No project testing-strategy artifact was found in the searched `.github` location.

## Issues Found

- Fixed `Route [app_log] not defined` in the dashboard sidebar by linking to the registered `log-viewer.index` route and showing the link only to users with the existing `app_log` permission. Verified the authenticated dashboard in the browser and confirmed all 45 PHPUnit tests pass (124 assertions).
- Earlier live application logs reported a missing `enrollment_applications` table. No migration was run because testing is read-only; verify the migration status before using admission-application features.

## Remaining Checks

1. Restart the normal port-8000 server with PHP 8.3 or newer.
2. Set or verify an active academic year, then recheck the Grade 9 and transfer forms.
3. Repeat read-only checks for administrator, registrar, student, teacher, parent, librarian, accountant, and receptionist accounts.
4. Verify the admission-application migration on a disposable database before applying it to the live database.
5. Test create/update/delete buttons only against disposable records with explicit approval; those actions were outside the read-only scope used here.

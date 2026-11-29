# MedTrack Security Test Report — Stage 11

**Date:** 2026-11-26  
**Environment:** Local development server, PHP 8.5.13, configured MySQL/MariaDB connection  
**Scope:** Authentication boundaries, CSRF middleware, security headers, session cookie flags, SQL injection handling, existing validation/rate-limit checks, and source review of role and ownership checks.

## Safety and test data

No database records were created, updated, or deleted during this run. The database connectivity check executes `SELECT 1`; the SQL injection probe performs a parameterized identity lookup and prints only whether it matched. No credentials, session IDs, patient records, or database errors are included in this report.

The configured database was not verified as an isolated security-test database, and no separate simulated Admin, Doctor, and Patient credentials were supplied for this run. Authenticated, cross-account, and state-changing tests are therefore marked **Belum diuji** rather than inferred from the interface or source review.

## Executed results

| ID | Control | Test and actual result | Status |
|---|---|---|---|
| AUTH-03 | Authentication boundary | Unauthenticated `GET /admin`, `/doctor`, `/patient`, and `/admin/users` each returned `303` to `/login`. | Lulus |
| CSRF-01 | CSRF enforcement | `POST /login` and `POST /patient/schedules/1/confirm` without a token each returned `419`; the router rejected them before invoking a handler. | Lulus |
| SEC-HEADERS-01 | Response headers | `/login` returned CSP, `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, Referrer-Policy, Permissions-Policy, and `Cache-Control: no-store, private`. | Lulus |
| SESS-04-HTTP | Session cookie flags | Local HTTP response set `HttpOnly` and `SameSite=Lax`. `Secure` was absent on HTTP, as configured. HTTPS cookie behavior was not exercised. | Lulus terbatas |
| SQLI-01 | SQL injection | The non-destructive login identity payload `' OR '1'='1` was treated as a literal parameter; the lookup returned no match. | Lulus |
| XSS-01 | Output encoding | Existing `e()` helper test encoded `<script>alert(1)</script>` as text. Stored-payload behavior was not tested against a database record. | Lulus terbatas |
| BRUTE-01 | Login rate limiter | Built-in test exercised the limiter with a temporary test file and verified threshold enforcement and reset. No repeated requests were sent to the configured login endpoint. | Lulus terbatas |
| INPUT-01 | Input validation | Built-in tests covered malformed date/time, oversized confirmation note, invalid schedule days, and out-of-range schedules. | Lulus |
| DB-01 | Database availability | `php scripts/check_database.php` completed successfully. It only executes `SELECT 1`. | Lulus |
| BUILD-01 | Code quality checks | 34 built-in checks passed; all PHP files passed `php -l`; `node --check public/assets/js/app.js` passed; `git diff --check` passed. | Lulus |
| HTTP-01 | Public routes | Local smoke requests to `/` and `/login` returned HTTP 200. | Lulus |

## Follow-up implementation validation — 2026-11-27

After the audit fixes, the updated repository was checked separately from the Stage 11 HTTP security run above:

| Check | Result |
|---|---|
| Modular unit suites | 39 checks passed across 6 suites |
| PHP syntax and JavaScript syntax | All PHP files passed php -l; node --check public/assets/js/app.js passed |
| Compose configuration and PHP-FPM image | Compose config validation and the PHP-FPM Docker image build passed |
| Migration and schema checker | A temporary MariaDB instance recognized the canonical schema, then successfully applied migration 004 to a simulated Stage 3 schema; the checker found 13 required application tables |
| HTTP smoke test against temporary schema | /, /login, /forgot-password, /health, favicon, and Apple touch icon returned HTTP 200 |
| Backup CLI | A temporary schema dump completed and the generated SQL file had mode 0600 |
| Docker database account | The MySQL initializer created an app account with CRUD permissions; a CREATE TABLE attempt was denied |
| Report and reminder queries | Audit CSV selection, doctor-scoped adherence summaries, and an empty reminder run completed against temporary MariaDB |
| SMTP transport | A local mock SMTP server accepted a message; no external email was sent |
| Configured local MariaDB | The system MariaDB service was inactive during this follow-up. The configured local database was not backed up or migrated. |

No real email was sent. SMTP delivery requires deployment credentials and was not exercised against an external relay. Authenticated role workflows and IDOR coverage remain open as listed below.

## Source review

- Mutating routes are registered as `POST`, and the router validates the CSRF token before calling handlers.
- Protected routes apply server-side role middleware. Repositories scope patient and doctor reads through the authenticated profile or assignment relation.
- SQL values are bound with PDO prepared statements. Dynamic `LIMIT` values found in repositories are clamped to fixed numeric bounds before interpolation.
- PHP templates use the `e()` HTML escaping helper for user-controlled output; JavaScript uses `textContent`, with no `innerHTML` use found in application assets.
- Session startup enables strict mode, cookie-only sessions, `HttpOnly`, `SameSite=Lax`, and idle timeout handling. Login regenerates the session ID and logout destroys the session.
- Login uses password hashes, a generic credential error, and a rate limiter. Session rotation and login behavior were reviewed in source but not exercised with a user account.

## Findings

No confirmed vulnerability was found in the executed checks. This is a scoped result, not a claim that the application is fully secure. The remaining items below are test coverage gaps, not confirmed vulnerabilities.

| ID | Coverage gap | Needed setup | Status |
|---|---|---|---|
| OPEN-01 | Valid and invalid login, role-specific access matrix, and session rotation after login/logout | Isolated database with simulated Admin, Doctor, and Patient accounts | Belum diuji |
| OPEN-02 | Doctor A versus Patient B and Patient A versus Patient B IDOR/BOLA requests | Two Doctors, two Patients, assignments, and sample records | Belum diuji |
| OPEN-03 | Stored XSS in profile/therapy/confirmation content | Simulated records plus browser inspection | Belum diuji |
| OPEN-04 | Valid-CSRF mutation, invalid business values, duplicate/future confirmation, and audit rollback | Isolated database with simulated schedules and accounts | Belum diuji |
| OPEN-05 | HTTP-level brute-force threshold and session idle expiry | Isolated test account and disposable session/rate-limit storage | Belum diuji |
| OPEN-06 | `Secure` session cookie over HTTPS and responsive role workflows | HTTPS staging and separate simulated role accounts | Belum diuji |

## Retest procedure

1. Configure a separate development database and create the Stage 11 simulated accounts and relationships.
2. Run the `AUTH`, `AUTHZ`, `IDOR`, `CSRF`, `SESS`, `AUD`, and `ADH` scenarios in [security-checklist.md](security-checklist.md).
3. Capture sanitized status codes and screenshots; redact account identities, cookies, tokens, and patient data.
4. Record any failure as a finding with impact and priority, fix it, and rerun the failed case.

## Conclusion

Automated checks, read-only local HTTP checks, one parameterized SQL injection probe, and source review passed for the scope above. Do not use this report as evidence that authenticated cross-role, cross-patient, HTTPS, or browser-based security scenarios have passed.

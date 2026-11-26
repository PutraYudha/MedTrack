# MedTrack security checks

Run these checks only with simulated data in an isolated development database. Never use real patient records for demonstrations or security testing.

| ID | Check | Expected result |
|---|---|---|
| ST-01 | Open `/admin`, `/doctor`, and `/patient` in a private browser window without logging in. | Each protected route redirects to `/login`. |
| ST-02 | Submit more than five failed login attempts from one client within 15 minutes. | Further attempts are rate limited; the UI does not reveal whether an account exists. |
| ST-03 | Use a login value such as `' OR 1=1 --` with an incorrect password. | Login fails; the input is handled as a bound value, not executable SQL. |
| ST-04 | Create a simulated patient with a name containing `<script>alert(1)</script>`, then view it as a doctor assigned to that patient. | The value is displayed as text and no script runs. |
| ST-05 | Submit a state-changing POST after removing its `_csrf` field. | The server rejects it with HTTP 419 and changes no data. |
| ST-06 | Sign in as a patient and POST to an Admin or Doctor route. Repeat with other role combinations. | Server-side role checks return HTTP 403. Hiding menu items alone is not sufficient. |
| ST-07 | As a doctor, change a patient ID in `/doctor/patients/{id}` to an unassigned patient. As a patient, change a schedule ID in the confirmation route. | No other patient's information is returned and no unauthorized log is inserted. |
| ST-08 | Compare the session cookie before and after login; inspect cookie attributes; leave a session idle past its configured timeout. | The session ID changes after login, cookies use HttpOnly/SameSite and Secure under HTTPS, and idle sessions expire. |
| ST-09 | Submit invalid roles, dates, times, and oversized values directly in POST requests. | Server validation rejects the input; JavaScript validation is not relied upon. |
| ST-10 | Perform account, therapy, schedule, and confirmation actions; inspect Admin audit logs. | Important activity is recorded without password, session token, database credential, or other authentication secret. |

## Stage 6 authentication and RBAC cases

Run these cases with simulated accounts in an isolated development database. Use separate Admin, Doctor, and Patient accounts and create both assigned and unassigned patient records.

| ID | Check | Expected result |
|---|---|---|
| AUTH-01 | Sign in with a valid username and password, then with a valid email and password. | Both identities authenticate and redirect to the dashboard for the database role. |
| AUTH-02 | Sign in with an incorrect password or an unknown identity. | Login is rejected with the same generic credential error. |
| AUTH-03 | Mark an account inactive, then attempt to sign in. | Login is rejected and no authenticated session is created. |
| AUTH-04 | Open an internal route while signed out. | The request redirects to `/login`. |
| AUTH-05 | Open an Admin route as a Patient or Doctor. | The server returns HTTP 403. |
| AUTH-06 | Open a Patient route as an Admin or Doctor. | The server returns HTTP 403. |
| AUTH-07 | As a Patient, change a patient or schedule ID in a URL or request body. | No other patient's data is returned or changed. |
| AUTH-08 | As a Doctor, open a patient or therapy outside the Doctor's assignments. | Access is denied without disclosing the patient's data. |
| AUTH-09 | Compare the session ID before and after login; then change that user's role in the isolated database and make another protected request. | The session ID rotates after login and after a role change; authorization uses the new database role. |
| AUTH-10 | Log out, then reopen a protected route using the same browser session. | The request redirects to `/login`. |
| AUTH-11 | Inspect the test user's `password_hash` database field. | It contains a `password_hash()` value, not the plaintext password. |
| AUTH-12 | Submit a login or state-changing POST without a valid CSRF token. | The server rejects the request with HTTP 419 and makes no change. |

## Stage 7 users, assignments, medication catalog, and audit cases

Run these cases with simulated accounts in an isolated development database. Do not use real patient records.

| ID | Check | Expected result |
|---|---|---|
| USER-01 | As Admin, create a Doctor account with a unique doctor code. | The user and Doctor profile are both created, with a password hash, in one transaction. |
| USER-02 | As Admin, create a Patient account with a unique patient code. | The user and Patient profile are both created, with a password hash, in one transaction. |
| USER-03 | Submit duplicate username/email, invalid role, invalid profile fields, and a short password. | The server rejects invalid input and creates no partial account/profile. |
| USER-04 | As Doctor or Patient, directly request Admin account, assignment, and medication catalog endpoints. | The server denies access with HTTP 403. |
| USER-05 | As Admin, change a user's password or role. | The new password works, the old password fails, the role change audit records old/new roles, and the next protected request uses the database role. |
| ASSIGN-01 | As Admin, assign an active Patient profile to an active Doctor profile. | The assignment is recorded with the Admin actor in the same transaction as its audit entry. |
| ASSIGN-02 | Create the same assignment twice or submit IDs belonging to the wrong roles/inactive accounts. | No duplicate or invalid assignment is created. |
| ASSIGN-03 | As Doctor or Patient, submit an assignment create/revoke request directly. | The server denies the request; only Admin can change assignments. |
| ASSIGN-04 | As Admin, revoke an assignment, then have the Doctor request that Patient's therapy. | Access is denied and the revocation remains in the audit log. |
| MED-01 | As Admin, add a medication catalog entry, then edit its name or description. | Valid changes are saved and each change is audited. Duplicate names are rejected. |
| MED-02 | As Doctor, add a catalog medicine to a therapy for an assigned Patient. | The therapy references the selected catalog row; dosage and schedule details remain in `therapy_medications`. |
| MED-03 | As Patient, submit a request to add or edit a catalog medicine. | The server denies the request. |
| AUDIT-01 | Inspect logs after account/profile, role, status, assignment, and catalog changes. | Each action records its actor and entity; role changes identify old and new roles. |
| AUDIT-02 | Search audit descriptions after creating or changing accounts. | No password, password hash, session token, CSRF token, or database credential is present. |

## Stage 8 therapy and schedule cases

Run these cases using simulated data in an isolated development database. Review the schedule rows and audit entries after each state-changing test.

| ID | Check | Expected result |
|---|---|---|
| THER-01 | As Doctor, create a therapy for an assigned Patient. | The therapy is saved with the Doctor and Patient profiles from the verified session/assignment, and its audit entry is committed with it. |
| THER-02 | As Doctor, submit a Patient ID that is not assigned to that Doctor. | No therapy is created. |
| THER-03 | As Patient, submit a therapy create/update request directly. | The server denies the request with HTTP 403. |
| THER-04 | As Admin, submit a therapy update request directly. | The server denies the request with HTTP 403. |
| THER-05 | Submit an impossible date or an end date earlier than the start date. | Validation rejects the request and leaves no partial data. |
| THER-06 | As Doctor, attach an ID that does not exist in the medication catalog. | The request is rejected and no therapy medication row is created. |
| SCH-01 | Generate daily and weekly schedules with valid dates, days, and times. | One row exists for each selected date/time event, stored in the configured application timezone. |
| SCH-02 | Submit an invalid time, malformed time value, invalid weekday, or empty weekly weekday list. | Validation rejects the entire schedule request; invalid values are not silently dropped. |
| SCH-03 | Force a database error during a multi-row schedule batch. | The batch and its audit entry roll back together; no partial schedule rows remain. |
| SCH-04 | Generate the same schedule range twice, then generate an overlapping range with new events. | Existing date/time rows are not duplicated; audit records only newly inserted rows. |
| SCH-05 | As Patient, request a schedule ID belonging to another Patient. | No other Patient's schedule is shown or confirmed. |
| SCH-06 | As Doctor, open a therapy for a Patient outside the Doctor's assignments. | Access is denied and no clinical data is returned. |
| THER-07 | Narrow a therapy's dates so existing medicine periods or scheduled events fall outside the new range. | The update is rejected; create a new therapy for a changed regimen instead. |
| AUD-01 | Create/update a therapy and generate schedules. | Each successful operation has an audit entry in the same transaction as the data change. |
| AUD-02 | Cancel a therapy or inspect old schedules with confirmation logs. | Existing schedule and confirmation records remain in the database; clinical values are not copied into audit descriptions. |

## Stage 9 confirmation and adherence cases

Run these cases with simulated patient, doctor, and schedule records in an isolated development database. Confirmation entries are reports submitted by the patient, not proof that medicine was physically taken.

| ID | Check | Expected result |
|---|---|---|
| LOG-01 | As a Patient, confirm an owned schedule whose date and time have passed with `taken`. | One log is inserted with server time, and the audit entry identifies the `taken` status in the same transaction. |
| LOG-02 | Repeat with `skipped` on another due schedule. | The status is saved and the audit entry identifies `skipped`. |
| LOG-03 | Submit another patient's schedule ID. | No log is inserted; the response does not disclose another patient's schedule. |
| LOG-04 | Submit confirmation as a Doctor or Admin. | Role middleware denies the request. |
| LOG-05 | Submit a future schedule or an invalid status. | No log is inserted. |
| LOG-06 | Submit a second confirmation for an already logged schedule. | The original log remains unchanged and no duplicate is created. |
| LOG-07 | Submit the confirmation without a valid CSRF token. | The server returns HTTP 419 and does not change the log or audit tables. |
| LOG-08 | Submit a note longer than 500 characters. | Validation rejects it and no data is written. |
| ADH-01 | Compare due schedules with `taken`, `skipped`, and no log over the displayed period. | All due schedules count in the denominator; only `taken` counts in the numerator. `skipped` and unconfirmed counts remain separate. |
| ADH-02 | Add a future schedule and refresh both dashboards. | It is absent from due, taken, skipped, and pending counts. |
| ADH-03 | Use an account with no due schedules. | The percentage is shown as unavailable and no division-by-zero error occurs. |
| ADH-04 | As a Patient, inspect dashboard, schedules, and history. | Only that patient's data appears, and the confirmation timestamp is displayed. |
| ADH-05 | As a Doctor, inspect an assigned patient's list and detail; then try an unassigned patient. | Assigned patients show due/taken/skipped/pending/percentage metrics; the unassigned patient's data is denied. |
| AUD-03 | Force an audit insert failure during a confirmation in an isolated database. | Both the medication log and its audit entry roll back together. |

## Stage 10 frontend cases

Run these checks in a browser using separate simulated Admin, Doctor, and Patient accounts. Keep the direct-request security cases from the earlier sections; a hidden menu is not an authorization control.

| ID | Check | Expected result |
|---|---|---|
| FE-01 | Sign in as Admin. | Admin dashboard shows account totals and recent activity; navigation exposes Admin pages only. |
| FE-02 | Sign in as Doctor. | Doctor dashboard shows assigned-patient adherence metrics; only assigned patient details are reachable. |
| FE-03 | Sign in as Patient. | Dashboard shows today's schedules, confirmations, due-but-unconfirmed schedules, active therapies, and the configured adherence period. |
| FE-04 | Open each role's pages at desktop and mobile widths. | Navigation and tables remain usable; there is no horizontal page overflow. |
| FE-05 | Submit a patient confirmation, then cancel the browser confirmation prompt and submit again. | Cancel sends nothing; accepting shows processing feedback and the result appears only after the backend response. Repeated clicks do not send a second request. |
| FE-06 | Submit a form with missing or invalid values. | Browser hints help where available; backend errors return safe feedback and no invalid data is saved. |
| FE-07 | Display simulated user content containing HTML tags. | Tags appear as text and do not execute. |
| FE-08 | Remove the CSRF token from a state-changing request. | Backend rejects the request and no data changes. |

## Environment-dependent checks

The current development environment needs the PHP `pdo_mysql` extension and a running MySQL/MariaDB server before these end-to-end checks can run. The built-in PHP checks in `run.php` do not require a database.

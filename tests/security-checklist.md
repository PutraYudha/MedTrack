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

## Environment-dependent checks

The current development environment needs the PHP `pdo_mysql` extension and a running MySQL/MariaDB server before these end-to-end checks can run. The built-in PHP checks in `run.php` do not require a database.

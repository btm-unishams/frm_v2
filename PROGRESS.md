# FRM v2 Progress Report

## Current position

The admissions portal foundation and initial applicant flows are present in the
repository. The full application journey still needs implementation and live
verification. This report reflects inspection of the local source and Git state;
implemented features below are not a claim that production testing has passed.

## Implemented in the current source

- Portal entry point, explicit route whitelist, legacy page mappings, and error views.
- Welcome page, UniSHAMS branding assets, shared theme, and Malay/English language support.
- Registration screens and handlers, including IC/passport checks, input validation,
  database transactions, and registration ID locking.
- Login/logout handlers, session helpers, and authenticated route handling.
- Applicant dashboard and application history queries scoped to the logged-in applicant.
- Intake and programme selection handlers, pending selection confirmation, and
  application record creation/update logic.
- Shared PDO database adapter, output escaping, CSRF helpers, and error logging.
- `health.php`, which returns a basic `OK` response. It does not check database health.

## GitHub and VS Code setup confirmed

- Local project: `D:\EasyPHP-DevServer-14.1VC11\data\localweb\frm_v2`.
- Existing Git repository; cloning or initialising it again is unnecessary.
- Remote `origin` uses `https://github.com/btm-unishams/frm_v2.git` for fetch and push.
- Local branch `main` tracks `origin/main`.
- Latest locally recorded commit: `475add1` (`Create health.php`), following
  `0033620` (`Build UniSHAMS admissions portal v2`).
- Working tree was clean before adding this report. No remote fetch, push, or
  GitHub authentication test was performed during this review.
- VS Code instructions provided: open the existing folder and use Source Control
  to commit and sync changes. Opening VS Code and signing in have not been verified.

## Remaining work

- Implement the routes that currently use the generic layout: survey, biodata,
  programme choice, education, language, attachments, declaration, application
  status, and offer acceptance.
- Verify the shared `user_frmv2.php` database configuration and required schemas
  in the intended runtime environment.
- Test registration, existing-account login, logout, intake/programme confirmation,
  and application history against the intended database using controlled test data.
- Check browser layouts, validation messages, language switching, and session flows.
- Target PHP 8.4, as confirmed by the user for this project's server.
- Verify deployment and end-to-end application submission once remaining modules
  are complete.

## Reapplication correction

- Removed the permanent lock caused by any previously assigned application number.
- Applicants can select an open intake once all previous assigned intakes have
  ended, based on their recorded closing dates. Closing today still counts as open.
- Reapplication copies personal details into a new application with status `INC`;
  previous application numbers, outcomes, and programme choices remain intact.
- Duplicate submissions for the same intake/programme reuse the saved application;
  another programme cannot create a second application in that intake.
- Eligibility and application ownership are checked in the database, including
  during submission. Unknown historical closing dates require administrative review.
- PHP 8.4.24 lint passed for the changed PHP source. Nine offline SQLite regression
  test groups passed via `php tests/intake_reapply_test.php`, covering preservation,
  date boundaries, duplicate requests, target eligibility, rollback, and ownership.
- Live MySQL locking, actual applicant records, and browser submission have not
  been verified. These changes have not been deployed or pushed.

## Intake page presentation

- Replaced the long programme table and repeated Apply buttons with a compact
  intake/programme selection form and one Continue action.
- Automatically selects the intake when only one is available. Changing intake
  resets the programme choice and displays the corresponding closing date.
- Long selected programme names appear below the field in wrapping text.
- Added mobile layout rules and retained the existing server submission checks.
- PHP lint, CLI view rendering, and the existing nine reapplication regression
  groups passed. Browser preview could not connect to the local development server;
  visual and interactive browser verification remains pending.

## Initial documentation review

Git status, remote configuration, tracked files, commit history, and relevant
source files were inspected. No application execution, PHP lint, database writes,
browser testing, deployment, or remote synchronisation was performed for this
documentation update. Existing functional behaviour remains unverified here.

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
- Separate intake selection and ranked programme choices (1 to 4), with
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
  language, attachments, declaration, application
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
- Repeated intake selection reuses the saved application number, even when no
  programme has been selected. Programme choices never allocate application numbers.
- Eligibility and application ownership are checked in the database, including
  during submission. Unknown historical closing dates require administrative review.
- PHP 8.4.24 lint passed for the changed PHP source. Fourteen offline regression
  test groups passed via `php tests/intake_reapply_test.php`, covering preservation,
  date boundaries, duplicate requests, target eligibility, rollback, and ownership.
- Live MySQL locking, actual applicant records, and browser submission have not
  been verified. These changes have not been deployed or pushed.

## Confirmed intake and programme workflow

- The first dashboard section lists open intakes and the programmes offered in
  each intake. Programme names here are informational, with no programme selection.
- Selecting an intake immediately submits the selection with CSRF protection,
  allocates and saves its corresponding `siri_mohon`, and displays the number.
- No intake is selected automatically, even if only one is available.
- Next is a navigation link to the programme page. It does not allocate a number
  or save programme choices.
- The separate programme page provides choices 1 through 4, populated only from
  the saved application's intake. Choice 1 is required; choices 2 to 4 are optional.
- Programme submissions check ownership, intake availability, eligibility,
  preference order, and duplicate programmes, and save against the existing number.
- Offline coverage includes both views, immediate allocation, repeated selection,
  four ranked choices, historical preservation, validation and transaction rollback.
- Browser preview could not connect to the local development server during the
  earlier check; live browser and MySQL verification remain pending.

## Academic information (Maklumat Akademik)

- Implemented the education route with local PHP 8.4/PDO code based on the legacy
  `frm/form_edu_norm.php`, `form_edunorm_other.php`, `form_edunorm_int.php`,
  `form_edu_medic.php`, the medical reference selectors, and `sem_result.php`.
- Uses the existing `iform_edu`, `iform_edusubjek`, and `result_sem` records and
  reference data in `kuinselect`; no table changes or FRM runtime dependency added.
- Retains applicant-level academic records across intakes, with ownership checks
  on every load, update, and delete. Application status changes are limited to the
  current application, preserving historical outcomes and `TRANSFER` status.
- Includes SPM/SPM(V), STPM, STAM, higher education, international qualifications,
  and the medical school/pre-university/diploma/degree categories. Medical mode is
  detected from the current application's ISMPB programme choice.
- Supports examination year, school/institution, country, qualification/programme,
  overall result, CGPA/percentage, field of study, subject results and semester GPA.
- SPM grade references follow the examination year; required subjects, score
  ranges, duplicate subjects, duplicate semesters and matriculation fields are
  checked against the corresponding legacy reference data.
- Saved school qualifications load into the editor. Other qualifications support
  multiple records. Deleting a qualification also deletes its linked results.
- Each academic section now saves independently; Next validates saved information
  before moving to Language. Medical continuation requires school plus a higher qualification.
  Language remains a separate unfinished module.
- Fourteen academic regression groups passed, including ownership, CSRF, stale
  application sessions, year-specific grades, international/medical cases, linked
  deletion, rollback, escaped view rendering, and Save/Next handling. The existing
  fourteen intake/programme regression groups also passed. PHP 8.4 lint passed.
- Actual server schema compatibility, MySQL concurrency/transaction behaviour,
  browser interactions and deployment remain unverified. No live applicant data
  was changed, and no commit, push or deployment was performed for this module.

## Academic qualification selection and details redesign

- The education entry page now identifies qualifications only: always-visible
  SPM/SPM(V), STPM and STAM checkboxes, plus a reference-backed qualification
  dropdown with Add/Remove actions. Existing nationality/medical availability is
  retained; no new mandatory-SPM admission rule was introduced.
- The details page contains only the selected qualifications, ordered SPM, STPM,
  STAM, then other qualifications in the selected order. It uses collapsible sections
  and the extracted existing academic form, rather than a replacement save engine.
- Existing validation and save functions, grade schemes, subject/semester results,
  ownership checks and next-step routing remain in use. The existing editor helper
  now also accepts an isolated request context for each accordion section.
- Labels Not started / Incomplete / Complete derive from saved data and real
  validation. A valid section can save independently while an incomplete section
  remains a session draft; Next requires all selected sections to be saved and valid.
- Selection and unsaved drafts are scoped by applicant and application in the PHP
  session. Saved database records seed the choices when a new session starts.
  Unsaved choices/drafts are not durable across logout or session expiry.
- Unticking SPM/STPM/STAM now asks for confirmation and restores the tick on
  cancellation. Confirmation uses the same protected deletion as the explicit trash
  action on higher-qualification cards, deleting the owned record,
  its subject results and semester results in a transaction. Saved records that
  remain can be selected again without duplication. Multiple records of the same qualification
  type remain supported, with confirmation before adding another instance.
- No database structure changes were made. Browser language switching preserves
  the selection/details step through the existing `step` navigation parameter.
- Eight new workflow regression groups cover persistence, duplicate handling,
  non-destructive deselection, validation-based statuses, incremental saves, grade
  refresh, scoped accordion fields, bilingual rendering, and invalid submissions.
  The fourteen existing academic backend groups continue to pass.
- Live browser interactions and the actual MySQL database remain unverified.
- Higher-qualification choices use selected cards with accessible trash icons.
  Newly added unsaved cards are removed after confirmation; server-held choices
  use a CSRF-protected POST. Other choices currently on the page are retained,
  deleting the last choice is supported, and failure rolls back linked deletions.
  Seven deletion regression groups and four checkbox interaction checks passed,
  including cancellation, exam cascades and preservation of other qualifications.

## Independent academic updates

- Qualification details have their own Save/Update action scoped to `iform_edu`;
  subject and semester rows are left intact. Qualification details can be saved
  before compulsory subject grades are entered.
- Persisted subjects display their names as text. Each row offers grade-only
  Update and Delete actions using its stored `id_daftar`. Changing a subject code
  on an existing row is rejected; corrections use Delete followed by Add.
- New subjects are checked for duplicates on the server while holding the owner
  and qualification locks. Subject ownership, saved examination year and valid
  grades are verified for every row action.
- Required subjects use a soft highlighted background and a Compulsory/Wajib label.
  Removing a compulsory result makes the qualification incomplete until replaced.
- Semester results have an independent save action scoped to `result_sem`.
- The global combined Save action was removed. Next performs completeness checks
  and navigation without silently saving qualification or result changes.
- Existing session drafts are upgraded with saved subject row identities while
  retaining any edited grades. No database structure changes were required.
- Eight new offline update regression groups cover isolated writes, immutable
  subjects, duplicates, ownership, required subjects, saved-year grades, semester
  saves, rendered row actions, and session compatibility. Live MySQL concurrency
  and browser verification remain pending.

## Academic achievement layout based on the supplied sketch

- Qualification buttons now appear across the top of the detail page. Exactly
  one qualification panel is visible at a time, with keyboard navigation support.
- Existing validation-based statuses drive green Complete, amber Partially complete,
  and red Not complete indicators; matching text labels remain visible.
- Achievement details remain visible in the active panel. Subject results are
  collapsed behind a clickable heading that shows the number of saved subjects.
  Higher qualifications show semester results in place of the subject list.
- Add Subject opens a text-search picker using the existing reference choices.
  Saved subjects appear with an Already added label; choosing an existing or pending
  compulsory subject focuses its grade row instead of creating a duplicate. New subjects are added
  to the existing row form, preserving the independent Add/Update/Delete actions.
- Switching qualification panels only changes visibility. Existing row identities,
  input values, ownership checks, grade mapping, save functions and validations
  remain unchanged. Validation errors reveal the relevant qualification/results.
- Thirty PHP regression groups and eight JavaScript unit checks passed, alongside
  PHP/JavaScript syntax checks. Live browser and production database verification
  remain pending; no deployment was performed.

## ISMPB and international academic view review

- Reviewed local ISMPB, international non-medical and international ISMPB paths
  against the legacy medical qualification/subject selectors and international form.
- Corrected medical matriculation/foundation so school/pre-university subject
  results and their numeric scores remain visible, instead of semester-only content.
- School/pre-university medical certificates do not require a programme name.
  Existing hidden programme/field values are retained when their fields are hidden.
- Medical equivalents prefer their own O-Level/A-Level subject/grade reference
  rows, retaining the prior mapped reference fallback where dedicated rows are absent.
- Compulsory subjects are shared between form rendering and validation, including
  the legacy medical school/pre-university reference subjects.
- International institution countries remain selectable and scores follow the
  qualification's CGPA/percentage metadata. Semester entry is shown for higher
  qualifications; previously saved semester rows remain accessible.
- Six pathway regression groups passed, together with the previous 37 academic
  groups, and PHP 8.4 lint. These are offline fixtures/render checks; actual server
  reference data and signed-in browser flows remain unverified.

## Initial documentation verification

Git status, remote configuration, tracked files, commit history, and relevant
source files were inspected. No application execution, PHP lint, database writes,
browser testing, deployment, or remote synchronisation was performed for this
documentation update. Existing functional behaviour remains unverified here.

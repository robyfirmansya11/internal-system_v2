# Workflow email notifications

Email notifications use the company SMTP configured in `.env`. Never commit SMTP credentials.

## Delivery rules

- A new request sends a confirmation to its owner, including auto-approved requests.
- A status or approval-stage change sends an update to the owner.
- Only users eligible to act at the current stage receive an action notification.
- Leave requests follow manager, Finance Manager, and HRD rules from the model.
- Meal claims notify Finance Operations for receipt handling, Finance Manager for approval,
  and Finance Accounting Tax for payment, using the existing authorization checks.
- Editing a description or saving unchanged workflow fields does not resend email.
- Recipients are deduplicated by email for each event. There is no broadcast to all employees.

Covered modules: late permits, overtime, leave, business travel, stamp applications,
loan notes, payment applications, expense reimbursement, and meal claims. Model events
cover TailAdmin, Filament, and API writes using the normal Eloquent workflow. Bulk SQL
updates bypass these events and must not be used to transition workflow status.

## Configuration

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=notifications@example.com
MAIL_PASSWORD=your-secret
MAIL_FROM_ADDRESS=notifications@example.com
MAIL_FROM_NAME="Internal System"
MAIL_TIMEOUT=30
QUEUE_CONNECTION=database
WORKFLOW_EMAIL_ENABLED=true
APP_URL=https://internal.example.com
```

Use the SMTP provider's port/TLS settings (`MAIL_SCHEME=smtps` for implicit TLS when
required). `APP_URL` must be reachable by recipients; local `.test` addresses work only
on machines configured for that development site. After configuration changes:

```bash
php artisan config:clear
php artisan queue:restart
```

## Worker

Run a supervised, persistent worker on the application host:

```bash
php artisan queue:work database --queue=notifications --sleep=3 --tries=3 --timeout=60
```

Use Supervisor/systemd on Linux or a service/Task Scheduler on Windows to restart the
worker after reboot. A worker started during a development session is not a deployment
service. The database queue's retry_after must exceed the worker timeout.

Notifications are queued after the database transaction commits. SMTP failures are
retried (backoff: 60, 300, 900 seconds) and then recorded in failed_jobs:

```bash
php artisan queue:failed
php artisan queue:retry <failed-job-id>
```

Investigate the SMTP error before retrying. Do not retry all jobs indiscriminately.
Delivery is at-least-once: an SMTP server accepting a message just before a worker
crashes can lead to a duplicate on retry. Already queued messages are not recalled
by setting WORKFLOW_EMAIL_ENABLED=false; that flag prevents new notifications.

Email contains the request type, ID, requester, status, and a TailAdmin module link.
Bank account details, attachments, rejection notes, and other private form contents
are excluded. Viewing or approving the request still requires authentication and
existing application permissions. Existing database notifications remain unchanged.

## Verification

Run `php vendor/phpunit/phpunit/phpunit --filter SubmissionEmailTest`.
Tests use fake notifications or an array mailer, never company SMTP.

## Email approval confirmation

New approval emails are in English and include Approve, Reject, and View request details links. Only leave emails display a deadline. Receipt handling
and payment notifications still link to the application because they are not approval
steps. Previously queued/delivered emails without action links remain valid notices.

Each link is signed and bound to the recipient's user ID. Non-leave links have no time expiry. Leave approval must complete within 24 hours of the original submission (created_at), across email, Filament, TailAdmin, and API. Moving to another approver does not restart that deadline. Overdue leave remains pending for follow-up; it is not automatically approved or rejected.
Only a token hash is stored in the database. Opening a link (GET) does not consume it
or change the request, including when a mail scanner follows it. Login preserves the
intended confirmation URL. POST requires CSRF protection, explicit confirmation, and
a rejection reason when rejecting. The current role, supervisor assignment, status,
and approval stage are checked again inside a transaction with a document row lock.
A successful workflow transition revokes all links for the previous stage, including
links sent to other eligible approvers. New links for the next stage remain usable.
Existing model methods perform the transition, so leave quotas, audit history, and
follow-up email notifications continue to apply. A used or obsolete link reports a
conflict; use the dashboard to inspect the latest status. Expired/tampered links fail
signature validation. Configure APP_URL with the externally reachable HTTPS URL in
production before sending emails.

Deploy the email_approval_links migration before restarting queue workers. Run tests
with `php vendor/phpunit/phpunit/phpunit --filter EmailApprovalTest`.

Previously delivered signed URLs retain their original signatures and expiry. New non-leave notifications contain non-expiring links.


## Document audit and verification

Submission PDFs show the final document status separately from the recorded actions. A rejected request preserves earlier reviews and approvals; unprocessed steps are marked as not processed. Each recorded action includes an audit reference and timestamp. New approval history records snapshot the actor name and position. Older records explicitly report that the historical role was not recorded.

The Verify document link requires sign-in and the same document access checks as the PDF. It displays the current system record, not proof that a downloaded PDF has not been modified. The electronic record is not a certificate-based digital signature. Deploy the approval actor snapshot migration before serving the updated application.

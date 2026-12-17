# Email

Copy the reference files into `apps/web`. Laravel discovers the command under `app/Console/Commands`. Use ApplicationMail for plain-text messages and send synchronously with `Mail::to(...)->send(...)`. Keep credentials server-side.

In `config/mail.php`, default to SMTP when MAIL_HOST is supplied and to log otherwise. Honour the explicit MAIL_MAILER override for previews. Keep the existing sender, host, port and credential mappings. Map MAIL_ENCRYPTION (default tls) to the Symfony SMTP transport: use scheme smtps for ssl, smtp for tls, and set require_tls for tls. Set the fallback for QUEUE_CONNECTION in config/queue.php to sync and retain the starter’s sync environment value. Integrate mail with the application's existing forms; no navigation entry is needed.

Run `MAIL_MAILER=log php artisan vbsmo:mail-test recipient@example.test` and check the captured message, then run `project_check block-check email` before reporting done.

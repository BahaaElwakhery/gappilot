# GapPilot Account Mail Worker

This worker is dedicated to transactional account notifications.

Production configuration:

QUEUE_CONNECTION=database
QUEUE_FAILED_DRIVER=null
DB_QUEUE_RETRY_AFTER=90

Run the worker using the production backend directory:

php artisan queue:work database \
  --queue=account-mail \
  --sleep=3 \
  --tries=3 \
  --timeout=30 \
  --max-time=3600

Run under the application owner using a dedicated systemd
service or an existing process supervisor.

Do not start the worker until the production mail transport
has been configured and tested.

Do not use the log mailer for real account recovery.

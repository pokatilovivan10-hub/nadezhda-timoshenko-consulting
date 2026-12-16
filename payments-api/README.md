# T-Bank payment endpoint

Deploy `index.php`, `lib.php`, `status.php`, and `webhook.php` to `payments.nadezdnutri.ru`.

The executable configuration path is fixed in `lib.php`:
`/home/USERNAME/tbank-nadezdnutri-config.php` (three directories above the `public_html` folder).
Copy `tbank-nadezdnutri-config.php.example` there, replace `USERNAME`, fill values from T-Business, and set `storage_dir` to a private directory under `/home/USERNAME/`. It must never be under `public_html` or committed.

`index.php` accepts only the fixed tariffs, requires an e-mail for the receipt, rate-limits to five requests per minute/IP, holds an exclusive per-customer lock across dedupe/read/create/write, disables duplicate browser clicks and returns an existing bank payment link for the same package/e-mail for 15 minutes. Every OrderId is persisted as its own immutable file, so old status/webhook lookups stay valid.

`payment-status.html` is neutral. It calls `status.php`, which uses the T-Bank `GetState` method; only a `CONFIRMED` status is shown as confirmed. `webhook.php` validates the signed notification and persists its latest status. No `Confirm`, `Charge`, or refund API calls are present.

# T-Bank payment endpoint

Deploy `index.php` to a separate HTTPS PHP endpoint, for example `https://payments.nadezdnutri.ru/`.

Never commit or put these values under the web root:

- `TBANK_TERMINAL_KEY`
- `TBANK_PASSWORD`
- `TBANK_TAXATION` — confirm from T-Business (for example, `usn_income`)
- `TBANK_TAX` — confirm from T-Business (for example, `none`)
- `TBANK_SUCCESS_URL`
- `TBANK_FAIL_URL`

The endpoint sets a receipt for each payment and server-controls tariff, amount and description. It creates an `Init` payment only after a visitor submits a valid receipt e-mail. It does not call `Confirm`, `Charge` or refund methods.

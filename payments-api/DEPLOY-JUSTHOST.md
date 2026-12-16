# Развёртывание в Justhost / DirectAdmin

1. В DirectAdmin создайте поддомен `payments.nadezdnutri.ru` и включите Let's Encrypt.
2. В `domains/payments.nadezdnutri.ru/public_html/` загрузите **пять** файлов: `index.php`, `lib.php`, `status.php`, `webhook.php` и папку `tests/` (тест можно удалить после запуска). После заполнения private config выполните `php tests/token-test.php`; он не вызывает API банка.
3. Узнайте имя домашней директории из File Manager (например, `/home/username/`). В ней, **за пределами** `public_html`, создайте каталог `tbank-nadezdnutri-data` с правами 700 и файл `/home/username/tbank-nadezdnutri-config.php` из `tbank-nadezdnutri-config.php.example`.
4. Заполните в этом private-файле параметры терминала, СНО и ставку налога из Т‑Бизнеса. Файл не загружать в GitHub и не класть в public_html.
5. В настройках терминала Т‑Бизнеса укажите `NotificationURL`: `https://payments.nadezdnutri.ru/webhook.php`.
6. После HTTPS-проверки endpoint в `consultation-start.html` задайте `PAYMENT_API_URL=https://payments.nadezdnutri.ru/`, а в `payment-status.html` — `PAYMENT_STATUS_API_URL=https://payments.nadezdnutri.ru/status.php`.
7. Только затем публикуйте frontend. Проверка выполняется созданием `Init` и открытием `PaymentURL` без ввода карты.

Страница `payment-status.html` не утверждает оплату до ответа `GetState=CONFIRMED`.

# Развёртывание в Justhost / DirectAdmin

1. В биллинге Justhost открыть услугу **Elastic hosting #1259903** и нажать **«Панель управления» / «DirectAdmin»**.
2. В DirectAdmin создать поддомен `payments.nadezdnutri.ru`, включив SSL (Let's Encrypt).
3. В File Manager открыть `domains/payments.nadezdnutri.ru/public_html/` и загрузить туда `index.php` из этой папки.
4. За пределами `public_html` создать конфигурацию сервера со значениями `TBANK_TERMINAL_KEY`, `TBANK_PASSWORD`, `TBANK_TAXATION`, `TBANK_TAX`, `TBANK_SUCCESS_URL`, `TBANK_FAIL_URL`. Не загружать её в GitHub.
5. Добавить значения в PHP environment / `auto_prepend_file` через хостинг. Если в панели такой настройки нет — использовать отдельный недоступный из web-root файл; путь настроим в endpoint после определения домашней директории.
6. В REG.RU создать `A`-запись `payments` на IP хостинга из DirectAdmin, затем дождаться TLS.
7. В `consultation-start.html` заменить `window.PAYMENT_API_URL = ""` на `https://payments.nadezdnutri.ru/` и только после HTTP-проверки endpoint публиковать сайт.
8. Проверка: отправить POST с тестовым e-mail на endpoint. Endpoint создаёт только `Init`, возвращает `PaymentURL`, не вызывает `Confirm`, `Charge` или возврат. Открыть `PaymentURL` без ввода карты.

Не угадывать `TBANK_TAXATION` и `TBANK_TAX`: их нужно переписать из настроек терминала/кассы в Т‑Бизнесе.

# Web Security Lab — Killercoda + Elastic Cloud Hosted

## 1. Налаштування Fleet (у Kibana)

У політиці `Web Security Lab` додайте Apache HTTP Server (ECS). Увімкніть access та error logs, вимкніть metrics. Шляхи: `/logs/access.log` та `/logs/error.log`. Preserve original event — увімкнути для обох. Системні логи та метрики не потрібні. Збережіть політику. Fleet → Add agent → Enroll in Fleet: скопіюйте значення `--url` та `--enrollment-token` з команди встановлення (саму команду не запускайте).

## 2. Запуск у Killercoda Ubuntu Server

Перенесіть файли до VM (наприклад, через git; `.env` не комітити). У каталозі з compose.yaml:

```bash
docker compose version
cp .env.example .env
chmod 600 .env
nano .env
```

Заповніть лише `FLEET_URL` та `FLEET_ENROLLMENT_TOKEN`. Не використовуйте пароль адміністратора, Elasticsearch endpoint чи UUID токена замість його значення. Якщо `.env` вже заповнено, не перезаписуйте його.

```bash
docker compose up -d --build
docker compose ps
docker compose logs --tail=100 elastic-agent
curl -fsS http://127.0.0.1:8080/health
```

У Fleet → Agents перевірте статус Healthy. Для генерації звичайного трафіку:

```bash
for i in $(seq 1 12); do docker compose exec -T test-client scenario normal; done
docker compose exec -T elastic-agent ls -l /logs
```

У Discover виберіть `logs-apache.*-*` (або `logs-*`), останні 15 хвилин. Запит KQL: `event.dataset: "apache.access"`. Для error logs: `event.dataset: "apache.error"`. Поява подій може зайняти кілька хвилин; filestream може очікувати накопичення достатньої кількості байтів у файлі (типово 1024). Не вимикайте TLS-перевірку.

## 3. Навчальні події

```bash
docker compose exec -T test-client scenario waf
docker compose exec -T test-client scenario login --count 10
docker compose exec -T test-client scenario access
docker compose exec -T test-client scenario incident
```

Усі сценарії звертаються тільки до навчального контейнера web-server. Якщо очікуваний HTTP-статус не збігається, сценарій зупиниться; перевірте логи. Повторюйте сценарії за потреби для наповнення журналів. Усі облікові дані застосунку тестові. Не надсилайте реальні секрети в запитах.

| Файл у контейнері агента | Призначення |
|---|---|
| `/logs/access.log` | Apache combined access log |
| `/logs/error.log` | Apache error log, включно з повідомленнями ModSecurity |
| `/logs/security.json` | NDJSON-події автентифікації та авторизації |
| `/logs/modsec_audit.log` | Нативний багаторядковий аудит ModSecurity, не JSON |

На першому етапі тільки Apache Integration збирає дані. Для security.json додайте Custom Logs (Filestream) до тієї самої політики: шлях `/logs/security.json`, dataset `weblab.application`, NDJSON parser з `target: ''`, `overwrite_keys: true`, `add_error_key: true` (через налаштування парсера або advanced YAML, залежно від версії пакета). Перевірте ECS-поля та типи в Discover перед створенням правил. Не налаштовуйте нативний modsec_audit.log як NDJSON: потрібен окремий багаторядковий парсер або зміна формату джерела. На першому етапі WAF аналізується через apache.error та event.original. Повноцінні SIEM detection rules і кореляція налаштовуються в Kibana після перевірки надходження даних.

## 4. Зупинка

```bash
docker compose down
```

Томи з логами та станом агента зберігаються. Перед остаточним видаленням VM зупиніть контейнери, у Fleet виконайте unenroll агента і відкличте enrollment token, якщо більше не потрібен. `docker compose down -v` видаляє локальні логи та стан агента, але не дані в Elastic Cloud. Не запускайте повторно зі старим токеном після unenroll, якщо не бажаєте повторної реєстрації.

## Примітки

Вебпорт прив'язаний до localhost VM для безпечного навчального запуску. Для тестів використовуйте curl або test-client. Агент має окрему Docker-мережу з виходом в інтернет, спільний том журналів read-only, окремий постійний том стану. Docker socket не монтується. Не потрібні Filebeat як окремий сервіс, Logstash, локальний Elasticsearch, Kibana чи адміністративні скрипти. Образ агента відповідає версії deployment 9.5.7. Реальний запуск у Killercoda та перевірка доставки подій потребують вашого Fleet token; статичні перевірки не замінюють інтеграційного тесту.

Документація: https://www.elastic.co/docs/reference/fleet/elastic-agent-container

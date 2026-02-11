# Инструкция по запуску WordPress в Docker

## Предварительные требования

### Вариант 1: Docker Desktop (рекомендуется)

1. Скачайте [Docker Desktop](https://www.docker.com/products/docker-desktop) для macOS
2. Установите и запустите Docker Desktop
3. Дождитесь, пока Docker запустится (проверьте иконку в меню)

### Вариант 2: Colima (легче, без UI)

```bash
# Установить Colima
brew install colima

# Запустить Colima
colima start --cpu 4 --memory 8

# Проверить что работает
docker ps
```

## Запуск проекта

### 1. Проверить Docker

```bash
docker --version
docker-compose --version
docker ps
```

### 2. Перейти в директорию проекта

```bash
cd ../ordering_services_wordpress
```

### 3. Запустить контейнеры

```bash
docker-compose up -d
```

Это займёт 1-2 минуты при первом запуске (скачиваются образы).

### 4. Проверить статус контейнеров

```bash
docker-compose ps
```

Должны быть статусы:

- `wordpress_db` - Up
- `wordpress_app` - Up

### 5. Проверить логи WordPress

```bash
docker-compose logs wordpress
```

## Вход в WordPress администратор

### ✅ WordPress уже установлен и готов к использованию!

**Вход в админку:**

```
http://localhost:8080/wp/wp-admin/
```

**REST API endpoint для услуг:**

```
http://localhost:8080/wp/wp-json/wp/v2/services
```

### Управление услугами

Войдите в админку и откройте **"Услуги"** в левом меню:

1. **Создать новую услугу:**
   - Нажмите "Добавить услугу"
   - Заполните название и описание
   - Раскройте блок "Custom Fields" и добавьте метаполя:
     - `price` - цена (например: "10000 ₽")
     - `tags` - теги (например: "УТ, КА, ERP")
     - `rating` - рейтинг (например: "4.9 (208)")
     - `service_group` - категория услуги (например: "Новый функционал")
     - `demo` - есть ли демо (да/нет)
   - Нажмите "Опубликовать"

2. **Отредактировать услугу:**
   - Перейдите в список услуг
   - Нажмите на услугу
   - Отредактируйте и сохраните

3. **Удалить услугу:**
   - Из списка услуг наведите курсор на услугу
   - Нажмите "Удалить"

## Быстрый просмотр всех услуг

**Просмотреть услуги в JSON формате:**

```
http://localhost:8080/wp/wp-json/wp/v2/services
```

Это то же самое, что видит главная страница при загрузке аккордеона!

## Добавление своих услуг

### Через браузер (рекомендуется):

1. Откройте **Админку:** http://localhost:8080/wp/wp-admin/
2. Нажмите **"Услуги"** в левом меню
3. Нажмите **"Добавить новую"**
4. Заполните:
   - **Название**: название вашей услуги
   - **Содержимое**: описание услуги (опционально)
5. Прокрутите вниз и найдите блок **"Пользовательские поля"** (Custom Fields)
6. Добавьте следующие поля:

| Название        | Значение                          | Пример                                          |
| --------------- | --------------------------------- | ----------------------------------------------- |
| `price`         | Цена услуги                       | `15000 ₽`                                       |
| `tags`          | Теги (разделенные запятыми)       | `УТ, КА, ERP`                                   |
| `rating`        | Рейтинг и кол-во отзывов          | `4.9 (208)`                                     |
| `service_group` | Категория/группа услуги           | `Новый функционал` или `Работа с номенклатурой` |
| `demo`          | Есть ли демонстрация (true/false) | `true` или `false`                              |

7. Нажмите **"Опубликовать"**

Готово! Услуга появится на главной странице в аккордеоне автоматически.

### Через команду wp-cli (для батников):

```bash
docker-compose exec -T wordpress wp post create \
  --post_type=service \
  --post_title='Моя новая услуга' \
  --post_content='Описание' \
  --post_status=publish \
  --meta=price='5000 ₽' \
  --meta=tags='УТ' \
  --meta=rating='5.0' \
  --meta=service_group='Новый функционал' \
  --meta=demo='true' \
  --path=/var/www/html/wp \
  --allow-root
```

## Проверка интеграции

### 1. Откройте главную страницу

```
http://localhost:8080/
```

Должны отобразиться услуги в разделе "Услуги" в форме интерактивного аккордеона, сгруппированного по категориям.

### 2. Если услуги не загружаются:

Проверьте браузер (F12) в консоли на ошибки, или посмотрите логи:

```bash
docker-compose logs wordpress | tail -50
```

## Проверка REST API

Услуги должны быть доступны по адресу (тестируйте в браузере):

```
http://localhost:8080/wp/wp-json/wp/v2/services?per_page=10
```

Должен вернуться JSON с массивом услуг.

## Структура ответа API

Когда вы запрашиваете услуги, API возвращает JSON вроде этого:

```json
[
  {
    "id": 4,
    "title": {
      "rendered": "Учет зарплаты в 1С УТ11: начисления, удержания, выплаты, налоги"
    },
    "content": {
      "rendered": "<p>Детальный учет зарплаты...</p>"
    },
    "meta": {
      "price": "12000 ₽",
      "tags": "УТ, КА, ERP",
      "rating": "4.9 (208)",
      "service_group": "Новый функционал",
      "demo": true
    }
  }
]
```

Главная страница `index.php` парсит этот JSON и выводит услуги в аккордеон.

## Остановка контейнеров

```bash
docker-compose down
```

## Перезагрузка контейнеров

```bash
docker-compose down
```

## Перезагрузка контейнеров

```bash
docker-compose restart
```

## Просмотр логов

```bash
# Все логи
docker-compose logs

# Только WordPress
docker-compose logs wordpress

# Только БД
docker-compose logs db

# С -f флагом видно в реальном времени
docker-compose logs -f wordpress
```

## Решение проблем

### Ошибка: "Cannot connect to Docker daemon"

**Решение:**

```bash
# Убедитесь что Docker Desktop запущен или:
colima start

# Проверьте:
docker ps
```

### Ошибка: "Port 8080 is already allocated"

**Решение:** Измените порт в `docker-compose.yml`:

```yaml
ports:
  - "8081:80" # вместо "8080:80"
```

### Ошибка: "Unable to get image wordpress:latest"

**Решение:**

```bash
docker pull wordpress:latest
docker pull mysql:8.0
docker-compose up -d
```

### WordPress медленно загружается

**Причина:** Первый запуск инициализирует БД
**Решение:** Подождите 30 секунд, затем обновите страницу

### На главной не видны услуги из WordPress

**Проверьте:**

1. Создали ли вы страницу "Услуги" с slug `uslugi` в WordPress?
2. Опубликована ли страница?
3. Настроены ли постоянные ссылки?

**Для отладки:**

```bash
# Проверьте API напрямую в браузере
# http://localhost:8080/wp/wp-json/wp/v2/pages?slug=uslugi

# Или через curl
curl http://localhost:8080/wp/wp-json/wp/v2/pages?slug=uslugi
```

### Кешировать результаты API

В `api-config.php` уже есть функция `get_cached_from_wp_api()` для кеширования:

```php
$services = get_cached_from_wp_api('services', 'http://localhost:8080/wp/wp-json/wp/v2/pages?slug=uslugi', 3600);
```

## Полезные команды

```bash
# Войти в контейнер WordPress (для отладки)
docker-compose exec wordpress bash

# Войти в БД MySQL
docker-compose exec db mysql -u wordpress -pwordpress_password wordpress

# Пересобрать контейнеры
docker-compose up -d --build

# Удалить всё (контейнеры, волюмы)
docker-compose down -v

# Скопировать файл из контейнера
docker-compose cp wordpress:/var/www/html/wp/wp-config.php ./wp-config.php

# Просмотр использования ресурсов
docker stats
```

---

## Контактная информация проекта

- **Сайт**: http://localhost:8080/
- **WordPress**: http://localhost:8080/wp/
- **WordPress Admin**: http://localhost:8080/wp/wp-admin/
- **REST API**: http://localhost:8080/wp/wp-json/

**Удачи с развёртыванием!** 🚀

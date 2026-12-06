# Студия НОВА — CMS

Сайт провайдера «Студия НОВА» (Елизово): полноценная CMS на PHP 8.2 + MySQL/MariaDB
с админ-панелью для полного управления контентом.

## Возможности

- **Новости и техработы** — добавление/редактирование/удаление, обложки, категории, статус «техработы».
- **Страницы** — дерево разделов и подразделов, ЧПУ, порядок в меню, черновики.
- **Контент-блоки** — визуальный редактор страниц из блоков (тарифы, шаги подключения, FAQ, документы…).
- **Тарифы** — интернет для квартир / частного сектора / юрлиц, ТВ; цены, описания, популярность.
- **Зона покрытия** — населённые пункты и улицы, живой поиск по адресам, ссылки на карту 2ГИС.
- **Медиабиблиотека** — загрузка картинок и документов (PDF и др.), прикрепление к новостям/страницам.
- **Заявки (leads)** — форма подключения с сохранением в БД и файлы в `var/leads/`.
- **Интеграция с 2ГИС** — карточка компании, виджет оценок (iframe), чип «Мы в 2ГИС»,
  кнопки «Оценить» и «Показать на карте», deep-linkи из зоны покрытия.
- **Интеграция с MAX** — официальный чат компании (deep-link `max.ru/u/…`), плавающая кнопка,
  виджет заявки с выбором мессенджера и автокопированием подготовленного текста (API dev.max.ru).
- **Живой поиск по сайту** (Ctrl+K) — мгновенный индекс всех страниц и новостей.
- Единый администратор (без ролей), CSRF-защита, rate-limit форм, кэш контента.

## Требования

PHP 8.2 (+ pdo_mysql, mbstring, gd или imagick), MySQL 5.7+/MariaDB 10.4+, nginx.

## Установка

```bash
git clone https://github.com/iMangust/nova.git && cd nova

# 1. База данных
mysql -u root -p -e "CREATE DATABASE nova CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  CREATE USER 'nova'@'localhost' IDENTIFIED BY 'strong-password';
  GRANT ALL ON nova.* TO 'nova'@'localhost';"

# 2. Конфигурация (файл вне git!)
cp config/database.example.php config/database.php
nano config/database.php            # host / name / user / pass

# 3. Схема + перенос контента из набросков + пароль админа
php bin/install.php                 # выведет временный пароль администратора

# 4. Права на запись
chown -R www-data:www-data var public/uploads
chmod -R 775 var public/uploads
```

### nginx (DocumentRoot — каталог `public/`)

```nginx
server {
    root /var/www/nova/public;
    index index.php;
    location / { try_files $uri $uri/ /index.php?$query_string; }
    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }
    location ~ /\. { deny all; }
}
```

Админка: `https://ваш-домен/admin/` — логин `admin`, пароль из вывода установщика
(обязательно смените после первого входа).

## Структура

```
bin/install.php        установщик (схема, контент, настройки 2ГИС/MAX, админ)
config/                database.php (в .gitignore) + example
public/                webroot: index.php, /admin, /assets, /uploads
src/                   Db, Site (роутинг), render (блоки витрины),
                       Messengers (MAX/Telegram), Content, schema.sql
templates/             layout, home, section
var/                   cache, leads, logs, rl (writeable)
```

## Настройки интеграций

Всё меняется в админке → «Настройки»:

- **2ГИС**: ссылка на карточку (`gis2.url`), ID организации, город, вкл/выкл чипа,
  виджета оценок и ссылок на карту из зоны покрытия.
- **MAX**: deep-link официального чата, подпись, текст подсказки в форме заявки.

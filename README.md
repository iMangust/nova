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

### Быстрый путь — веб-установщик

Достаточно создать базу данных, настроить nginx и открыть в браузере `http://ваш-сайт/install.php`.
Установщик пошагово: проверит PHP и права на каталоги, примет данные MySQL (создаст
`config/database.php`), построит схемы, перенесёт весь контент, создаст администратора
и позволит удалить себя одним кликом.

```bash
# 1. База и пользователь (важно: два хоста — localhost И 127.0.0.1,
#    т.к. PDO при host=localhost подключается по TCP к 127.0.0.1)
mysql -u root -p -e "CREATE DATABASE nova CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  CREATE USER 'nova'@'localhost' IDENTIFIED BY 'strong-password';
  CREATE USER 'nova'@'127.0.0.1' IDENTIFIED BY 'strong-password';
  GRANT ALL ON nova.* TO 'nova'@'localhost';
  GRANT ALL ON nova.* TO 'nova'@'127.0.0.1'; FLUSH PRIVILEGES;"

# 2. Права на запись (веб-установщик тоже умеет создавать каталоги сам)
mkdir -p var/{cache,logs,leads,rl} public/uploads/{img,doc} config
chown -R www-data:www-data var config public/uploads
chmod -R 775 var config public/uploads
```

Затем откройте `http://ваш-сайт/install.php` и следуйте шагам. **После установки
обязательно удалите `public/install.php`** (кнопка на последнем шаге или
`rm public/install.php`).

### Альтернатива — консольный установщик

```bash
cp config/database.example.php config/database.php
nano config/database.php            # host / name / user / pass
php bin/install.php                 # схема + контент + временный пароль админа
```

### nginx (DocumentRoot — каталог `public/`)

Обязательны отдельные точечные блоки для `/index.php`, `/admin/index.php` и
`/install.php` — остальные `.php` исполняться не должны:

```nginx
server {
    listen 80;
    server_name ваш-домен;
    root /var/www/nova/public;
    index index.php;
    charset utf-8;
    client_max_body_size 12m;

    location ~ ^/(var|src|templates|tools|bin|config)/ { deny all; return 403; }
    location ~ /\.(git|ht) { deny all; }

    location ^~ /uploads/ {
        expires 30d; access_log off; try_files $uri =404;
        location ~ \.(php|phar|phtml)$ { deny all; return 403; }
    }
    location ^~ /assets/img/   { expires 30d;  access_log off; try_files $uri =404; }
    location ^~ /assets/fonts/ { expires 365d; access_log off; try_files $uri =404; }
    location ^~ /assets/css/   { expires -1; try_files $uri =404; }
    location ^~ /assets/js/    { expires -1; try_files $uri =404; }

    # админка
    location = /admin      { return 301 /admin/; }
    location ^~ /admin/    { try_files $uri $uri/ /admin/index.php?$query_string; }
    location = /admin/index.php {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
    }

    # сайт
    location / { try_files $uri $uri/ /index.php?$query_string; }
    location = /index.php {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
    }

    # установщик доступен только до удаления файла
    location = /install.php {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
    }

    location ~ \.php$ { deny all; return 403; }
}
```

### Частые причины 403 (и как проверить)

1. **В конфиге нет блока `location = /install.php`** — тогда запрос попадает в
   общий `location ~ \.php$ { deny all; }` и nginx отдаёт 403 ещё до PHP.
   Проверка: `nginx -T | grep -c "location = /install.php"` → должно быть ≥ 1.
2. **Файла `public/install.php` нет на сервере** — не сделали `git pull`.
   Проверка: `ls -l /var/www/new/public/install.php`.
3. **Права на чтение для пользователя PHP-FPM** (обычно `www-data`).
   Проверка: `ps -o user= -C php-fpm8.2 | sort -u`, затем
   `chmod -R a+rX /var/www/new && chmod 755 /var/www /var/www/new`.
4. **open_basedir** в `/etc/php/8.2/fpm/php.ini` ограничивает путь проектом.
   Проверка: `grep open_basedir /etc/php/8.2/fpm/php.ini`.
5. **SELinux/AppArmor** (редко на Debian/Ubuntu по умолчанию).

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

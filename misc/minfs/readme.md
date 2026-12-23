# Минимальное флеш-хранилище DD++

Скачивает ресурсы из `https://www.smeshariki.ru/fs/` по первому запросу и сохраняет их локально. Последующие запросы отдаются с диска.

## Установка

1. Создайте на сайте папку `fs`.
2. Поместите `fs.php` в папку `/fs/`.
3. Убедитесь, что включён cURL или PHP-настройка `allow_url_fopen`, а веб-серверу разрешена запись в `/fs/` и создаваемые внутри неё подпапки.
4. Убедитесь, что в Apache включён `mod_rewrite`, а для сайта разрешён `AllowOverride FileInfo` (или `AllowOverride All`). В XAMPP проверьте, что строка загрузки `rewrite_module` в `httpd.conf` не закомментирована.
5. Добавьте правила из блока ниже в корневой `.htaccess`.

```apache
<IfModule mod_rewrite.c>
RewriteEngine On

# Preserve locally uploaded files. Only proxy resources that are not on disk.
RewriteCond %{REQUEST_FILENAME} !-f
RewriteRule ^fs/(.+)![^/]*\.swf$ /fs/fs.php?filename=$1.swf [B,NC,L]

RewriteCond %{REQUEST_FILENAME} !-f
RewriteRule ^fs/(.+)![^/]*\.(png|jpe?g)$ /fs/fs.php?filename=$1.$2 [B,NC,L]

# Also support direct resource URLs without a version/hash suffix.
RewriteCond %{REQUEST_FILENAME} !-f
RewriteRule ^fs/(.+\.(swf|png|jpe?g))$ /fs/fs.php?filename=$1 [B,NC,L]

RewriteRule ^async/ServerAction$ ServerAction.php [L]
RewriteRule ^async/Ping$ ping.php [L]
RewriteRule ^logout$ logout.php [L]

</IfModule>
```

Поддерживаются `.swf`, `.png`, `.jpg` и `.jpeg`, включая вложенные каталоги. Локальные файлы имеют приоритет. Не ставьте minfs и proxyfs одновременно в одну и ту же папку `/fs/`.

Если PHP возвращает 503, проверьте cURL/ `allow_url_fopen` и права записи. Код 404 означает, что ресурс не найден на удалённом сервере.

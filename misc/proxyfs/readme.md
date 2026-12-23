# Проксирующее Flash-хранилище Шарарама

Сначала ищет файл в локальной папке `/fs/`. Если файла нет, запрашивает его из `shararam.ru/fs/` и передаёт ответ клиенту без локального кэширования.

## Формат адресов

Согласно описанию хранилища, старое имя:

`81mpriopmjrf.swf?z1q3j2`

получает в новой схеме каталог из первых двух символов. Например:

`z7f7003lie84r.swf` → `z7/f7003lie84r.swf`

Уже разделённые пути не изменяются. Старый cache-token после `?` не считается частью имени файла.

## Установка

1. Создайте на сайте папку `fs`.
2. Поместите этот `fs.php` в `/fs/fs.php`.
3. Убедитесь, что PHP имеет сетевой доступ через cURL или HTTPS-потоки (`allow_url_fopen`).
4. Включите Apache `mod_rewrite` и разрешите `AllowOverride FileInfo` (или `AllowOverride All`).
5. Добавьте правила в корневой `.htaccess`:

```apache
<IfModule mod_rewrite.c>
RewriteEngine On

# Current Shararama resources use /fs/xy/rest-of-hash.swf.
# Legacy flat hashes and old ?cacheToken URLs are handled by the PHP script.
RewriteCond %{REQUEST_FILENAME} !-f
RewriteRule ^fs/(.+\.(swf|png|jpe?g))$ /fs/fs.php?filename=$1 [B,NC,QSA,L]

RewriteRule ^async/ServerAction$ ServerAction.php [L]
RewriteRule ^async/Ping$ ping.php [L]
RewriteRule ^logout$ logout.php [L]
</IfModule>
```

Локальные файлы имеют приоритет. В отличие от minfs, proxyfs не сохраняет удалённые ответы на диск.

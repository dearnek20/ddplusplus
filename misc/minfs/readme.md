# Минимальное флеш-хранилище DD++

Скачивает исходные ресурсы Шарарама при первом запросе и сохраняет их локально. При последующих запросах Apache отдаёт сохранённый файл напрямую.

## Установка

1. Создайте на сайте папку `fs`.
2. Поместите `fs.php` из этой папки в `/fs/fs.php`.
3. Убедитесь, что PHP имеет доступ к сети через cURL или HTTPS-потоки (`allow_url_fopen`) и что веб-сервер может создавать подпапки и файлы внутри `/fs/`.
4. Включите Apache `mod_rewrite` и разрешите `AllowOverride FileInfo` (или `AllowOverride All`).
5. Добавьте правила в корневой `.htaccess`:

```apache
<IfModule mod_rewrite.c>
RewriteEngine On

# Preserve the complete filename, including both parts of hash!hash.swf.
# This also handles nested folders and direct (non-versioned) resource URLs.
RewriteCond %{REQUEST_FILENAME} !-f
RewriteRule ^fs/(.+\.(swf|png|jpe?g))$ /fs/fs.php?filename=$1 [NC,L]

RewriteRule ^async/ServerAction$ ServerAction.php [L]
RewriteRule ^async/Ping$ ping.php [L]
RewriteRule ^logout$ logout.php [L]
</IfModule>
```

## Важные детали формата хранилища

- Полное имя файла передаётся без удаления частей до или после `!`.
- Поддерживается формат `firstHash!secondHash.swf`, который встречается в ссылках Шарарама.
- Запрос пробуется на `www.smeshariki.ru/fs/`, затем на `sharaball.ru/fs/`.
- Поддерживаются вложенные пути и расширения `.swf`, `.png`, `.jpg`, `.jpeg`.
- Скачивание сначала идёт во временный файл; кэш заменяется только после успешного ответа HTTP 200.

## Диагностика

- `400`: имя ресурса некорректно.
- `404`: оба upstream-хранилища сообщили, что такого файла нет.
- `502`: upstream-хранилища недоступны или вернули неожиданный статус.
- `503`: на сервере нет ни cURL, ни включённого `allow_url_fopen`, либо нет доступа на запись.

# Минимальное Flash-хранилище Шарарама

Скачивает файлы из актуального хранилища `shararam.ru/fs/` по первому запросу и сохраняет локальную копию.

## Формат адресов

Согласно описанию хранилища, старое имя вида:

`81mpriopmjrf.swf?z1q3j2`

в новой схеме получает каталог из первых двух символов:

`z7f7003lie84r.swf` → `z7/f7003lie84r.swf`

Если клиент уже передал путь с каталогом, он используется без преобразования. Старый cache-token после `?` отделяется от имени файла и передаётся upstream как query string.

## Установка

1. Создайте на сайте папку `fs`.
2. Поместите этот `fs.php` в `/fs/fs.php`.
3. Разрешите PHP создавать файлы и подпапки внутри `/fs/`.
4. Убедитесь, что PHP имеет сетевой доступ через cURL или HTTPS-потоки (`allow_url_fopen`).
5. Включите Apache `mod_rewrite` и разрешите `AllowOverride FileInfo` (или `AllowOverride All`).
6. Добавьте правила в корневой `.htaccess`:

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

Локальные файлы имеют приоритет. Копия сохраняется только после успешного ответа HTTP 200.

## Диагностика

- `400`: некорректное имя файла или запрещённый путь.
- `404`: файл не найден в хранилище.
- `502`: источник вернул ошибку или не ответил.
- `503`: нет cURL/HTTPS-потоков или нет прав на запись.

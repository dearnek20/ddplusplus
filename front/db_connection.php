<?php
require_once __DIR__ . '/php_diagnostics.php';
ddpp_diagnostics_log('front.database.connect_start');

 /* Данные от базы */
$host = 'localhost'; // Хост
$user = 'root'; // Юзер
$password = ''; // Пароль
$dbname = 'daisy'; // Название базы данных

try
{
    // dump.sql creates the tables with utf8mb4 columns and collation.
    $dbh = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $user,
        $password
    );
    $dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    ddpp_diagnostics_log('front.database.connect_success');
}
catch(PDOException $e)
{
    ddpp_diagnostics_exception('front.database.connect_failed', $e);
    echo 'Ошибка! Попробуйте зайти в следующий раз!';
    die;
}

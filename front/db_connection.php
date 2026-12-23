<?php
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
}
catch(PDOException $e)
{
    echo 'Ошибка! Попробуйте зайти в следующий раз!';
    die;
}

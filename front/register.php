<?php
session_start();
require_once __DIR__ . '/ticket.php';
require_once __DIR__ . '/db_connection.php';
require_once __DIR__ . '/session_user.php';

if (isset($_SESSION['userId']) || isset($_SESSION['ticket'])) {
  if (ddpp_get_session_user($dbh)) {
    header("Location: /game.php");
    exit;
  }

  $_SESSION = array();
  session_regenerate_id(true);
}

function checkRegister($username, $password, $dbh) {
  if (preg_match('/\\A[a-zA-Z0-9а-яА-Я_]+\\z/uD', $username) !== 1) {
    $error = "Ваш логин содержит недопустимые символы.";
  } else if (mb_strlen($username) < 3) {
    $error = "Короткий логин";
  } else if (mb_strlen($username) > 16) {
    $error = "Длинный логин";
  } else if (mb_strlen($password) < 6) {
    $error = "Короткий пароль";
  } else if (mb_strlen($password) > 32 || strlen($password) > 72) {
    $error = "Длинный пароль";
  } else {
    $query = $dbh->prepare("SELECT ID FROM users WHERE USERNAME = :nick LIMIT 1");
    $query->bindValue('nick', $username, PDO::PARAM_STR);
    $query->execute();
    $userInfo = $query->fetch(PDO::FETCH_ASSOC);
    $error = $userInfo ? 'Игрок с таким ником уже существует' : false;
  }
  return $error;
}

if (isset($_POST['username'], $_POST['password'])) {
  if (!is_string($_POST['username']) || !is_string($_POST['password'])) {
    $error = "Неправильные данные";
  } else {
    $error = checkRegister($_POST['username'], $_POST['password'], $dbh);
  }

  if (empty($error)) {
    $ava = "IsBodyPart>true|BodyPartTypeId>5|MediaResourceID>67|LayerID>25|BodyPartId>30|Id>30|Color>NaN;IsBodyPart>true|BodyPartTypeId>6|MediaResourceID>68|LayerID>39|BodyPartId>31|Id>31|Color>16762375;IsBodyPart>true|BodyPartTypeId>7|MediaResourceID>74|LayerID>29|BodyPartId>40|Id>40|Color>NaN;IsBodyPart>true|BodyPartTypeId>8|MediaResourceID>98|LayerID>49|BodyPartId>73|Id>73|Color>NaN;IsBodyPart>true|BodyPartTypeId>2|MediaResourceID>55|LayerID>9|BodyPartId>1|Id>1|Color>NaN;IsBodyPart>true|BodyPartTypeId>3|MediaResourceID>56|LayerID>19|BodyPartId>2|Id>2|Color>16762375;IsBodyPart>false|GoodID>8712|MediaResourceID>27527|GoodTypeID>4|LayerID>45|Id>8712;IsBodyPart>false|GoodID>9235|MediaResourceID>29235|GoodTypeID>94|LayerID>57|Id>9235";
    // The starter avatar already wears good 8712 (hairstyle) and good 9235
    // (Sharafon, LayerId 57). They must also exist in INVENTORY, otherwise
    // they are missing from the wardrobe and a Sharafon cannot be re-equipped
    // after the player changes appearance. Format matches objInvToStr():
    // seven tab slots separated by ";", items inside a tab separated by "<".
    $inv = ';<ID>8712|IsUsed>1|IsLimited>0|GoodID>8712|Date>2018-12-28T19:50:31.107|MediaResourceID>27527|TextResourceID>27393;;;;;<ID>9235|IsUsed>1|IsLimited>0|GoodID>9235|Date>2018-12-28T19:50:31.107|MediaResourceID>29235|TextResourceID>29271';
    $hash = password_hash($_POST["password"], PASSWORD_DEFAULT);
    $date = date("Y-m-d") . "T" . date("H-i-s") . ".0";
    $ticket = generateTicket();
    $bginv = ';339;349;430;431;';

    $query = $dbh->prepare(
      "INSERT INTO users
       (USERNAME, PASSWORD, ROLEFLAGS, LEVEL, AVATAR, TICKET, INVENTORY, REGDATE, BGInv)
       VALUES (:nick, :pass, :role, :lvl, :ava, :ticket, :inv, :regdate, :bginv)"
    );
    $query->bindValue('nick', $_POST['username'], PDO::PARAM_STR);
    $query->bindValue('pass', $hash, PDO::PARAM_STR);
    $query->bindValue('role', 2, PDO::PARAM_INT);
    $query->bindValue('lvl', 999, PDO::PARAM_INT);
    $query->bindValue('ava', $ava, PDO::PARAM_STR);
    $query->bindValue('ticket', $ticket, PDO::PARAM_STR);
    $query->bindValue('inv', $inv, PDO::PARAM_STR);
    $query->bindValue('regdate', $date, PDO::PARAM_STR);
    $query->bindValue('bginv', $bginv, PDO::PARAM_STR);

    try {
      $inserted = $query->execute();
    } catch (PDOException $exception) {
      if ($exception->getCode() !== '23000') {
        throw $exception;
      }

      // The unique index is the final guard against two simultaneous
      // registrations choosing the same username.
      $duplicate = $dbh->prepare("SELECT ID FROM users WHERE USERNAME = :nick LIMIT 1");
      $duplicate->bindValue('nick', $_POST['username'], PDO::PARAM_STR);
      $duplicate->execute();

      if ($duplicate->fetch(PDO::FETCH_ASSOC)) {
        $error = 'Игрок с таким ником уже существует';
      } else {
        $error = 'Не удалось создать аккаунт. Повторите попытку.';
      }
      $inserted = false;
    }

    if ($inserted) {
      session_regenerate_id(true);
      $_SESSION["ticket"] = $ticket;
      $_SESSION["roleflags"] = 2;
      $_SESSION["userId"] = (int)$dbh->lastInsertId();
      header("Location: /");
      exit;
    }
  }
}
?>
<!DOCTYPE html>
<html>
   <head>
      <meta charset="utf-8" />
      <title>Создать аккаунт - DD++</title>
      <link rel="icon" type="image/png" href="/favicon.png" />
      <link rel="stylesheet" type="text/css" href="/style.css">
   </head>
   <body>
      <div class="loginbox">
         <img class="logo" src="/logo.png">
         <form action="" method="POST">
            <p class="message"><?php if (isset($error)) echo htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></p>
            <h1>Регистрация</h1>
            <input name="username" minlength="3" maxlength="16" placeholder="Логин" />
            <br/>
            <input name="password" type="password" minlength="6" maxlength="32" placeholder="Пароль" />
            <br/>
            <br/>
            <button class="meow-btn" type="submit" style="display: inline-block;" name="btnLogin">ОК</button>&nbsp;<a href="/" class="meow-btn" style="text-decoration: none; background: #ff8787; display: inline-block;">Назад</a><br/>
         </form>
      </div>
   </body>
</html>

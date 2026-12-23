<?php
require_once __DIR__ . "/db_connection.php";

if (!isset($_POST['token']) || !is_string($_POST['token'])) {
    exit;
}

$ticket = trim($_POST['token']);
if ($ticket === '' || strlen($ticket) > 255) {
    exit;
}

$fields = array(
    'bodycolor' => 'body_color',
    'earscolor' => 'ears_color',
    'ears' => 'ears',
    'eyes' => 'eyes',
    'horns' => 'horns',
    'legs' => 'legs',
    'legscolor' => 'legs_color',
    'mouth' => 'mouth',
    'nose' => 'nose',
    'peak' => 'peak'
);

$values = array();
$colorFields = array('body_color', 'ears_color', 'legs_color');

foreach ($fields as $parameter => $field) {
    if (!isset($_POST[$field]) || !is_string($_POST[$field])) {
        exit;
    }

    $rawValue = $_POST[$field];
    if (preg_match('/\\A-?[0-9]{1,10}\\z/D', $rawValue) !== 1) {
        exit;
    }

    $value = (int)$rawValue;
    if ($value < -2147483648 || $value > 2147483647) {
        exit;
    }

    if (in_array($field, $colorFields, true) && ($value < 0 || $value > 16777215)) {
        exit;
    }

    $values[$parameter] = $value;
}

$values['ticket'] = $ticket;

$query = $dbh->prepare(
    'UPDATE users
     SET BODY_COLOR = :bodycolor,
         EARS_COLOR = :earscolor,
         EARS = :ears,
         EYES = :eyes,
         HORNS = :horns,
         LEGS = :legs,
         LEGS_COLOR = :legscolor,
         MOUTH = :mouth,
         NOSE = :nose,
         PEAK = :peak
     WHERE TICKET = :ticket'
);
$query->execute($values);
?>
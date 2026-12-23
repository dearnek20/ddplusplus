<?php
/**
 * Build the LoadVars fields consumed by daisy/main.asc during account load.
 *
 * Keep the legacy camelCase houseStr alias as well as the snake_case key
 * used by other PHP consumers. LoadVars property names are case-sensitive.
 */
function ddpp_build_loadvars_user_data(array $user)
{
    $houseString = isset($user['HOUSE_STR']) ? (string)$user['HOUSE_STR'] : '';

    return array(
        'id' => $user['ID'],
        'username' => $user['USERNAME'],
        'level' => $user['LEVEL'],
        'regdate' => $user['REGDATE'],
        'roleflags' => $user['ROLEFLAGS'],
        'money' => $user['MONEY'],
        'gold' => $user['GOLD'],
        'magic' => $user['MAGIC'],
        'avatar' => $user['AVATAR'],
        'inventory' => $user['INVENTORY'],
        'isbanned' => $user['ISBANNED'],
        'bg' => $user['BG'],
        'bginven' => $user['BGInv'],
        'body_color' => $user['BODY_COLOR'],
        'legs' => $user['LEGS'],
        'legs_color' => $user['LEGS_COLOR'],
        'ears' => $user['EARS'],
        'ears_color' => $user['EARS_COLOR'],
        'eyes' => $user['EYES'],
        'nose' => $user['NOSE'],
        'mouth' => $user['MOUTH'],
        'peak' => $user['PEAK'],
        'horns' => $user['HORNS'],
        'house_id' => $user['HOUSE_ID'],
        'house_str' => $houseString,
        // daisy/main.asc currently reads this exact camelCase LoadVars name.
        'houseStr' => $houseString
    );
}

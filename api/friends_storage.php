<?php
/**
 * Pure helpers shared by the friends API and its regression tests.
 *
 * The game server talks to the friends API through Flash LoadVars, so the
 * response is a small URL-encoded text payload instead of JSON:
 *
 *   data=<row>;<row>;<row>
 *   <row> = <userId>|<username>|<extra field>
 *
 * Usernames are restricted by registration to letters, digits and underscore,
 * but the encoder still strips separators and line breaks so legacy accounts
 * with unusual names cannot corrupt the response format.
 */

/**
 * Parse a comma-separated list of positive 32-bit user IDs.
 *
 * Invalid fragments are ignored. Duplicates are removed and the result is
 * capped to keep a single request from touching an unbounded number of rows.
 */
function ddpp_friends_parse_id_list($value, $limit = 100)
{
    $ids = array();

    if (!is_string($value)) {
        return $ids;
    }

    foreach (explode(',', $value) as $fragment) {
        if (count($ids) >= $limit) {
            break;
        }

        $fragment = trim($fragment);
        if ($fragment === '' || preg_match('/\A[1-9][0-9]{0,9}\z/D', $fragment) !== 1) {
            continue;
        }

        $id = (int)$fragment;
        if ($id <= 0 || $id > 2147483647) {
            continue;
        }

        $ids[$id] = $id;
    }

    return array_values($ids);
}

/**
 * Escape LIKE wildcards using "!" as the escape character.
 */
function ddpp_friends_escape_like($value)
{
    return str_replace(
        array('!', '%', '_'),
        array('!!', '!%', '!_'),
        (string)$value
    );
}

/**
 * Encode rows (arrays of scalar fields) into the LoadVars "data" payload.
 */
function ddpp_friends_encode_rows(array $rows)
{
    $encodedRows = array();

    foreach ($rows as $row) {
        $fields = array();
        foreach ($row as $field) {
            $field = (string)$field;
            $field = str_replace(array('|', ';', "\r", "\n"), ' ', $field);
            $fields[] = $field;
        }
        if (count($fields) > 0) {
            $encodedRows[] = implode('|', $fields);
        }
    }

    return implode(';', $encodedRows);
}

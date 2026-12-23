<?php
/**
 * Validate the existing DaisyDale house serializer format:
 * objects are separated by ";", fields by "|", and key/value by ">".
 * Keep the original string unchanged because the Flash client depends on it.
 */
function ddpp_is_valid_house_string($house)
{
    if (
        !is_string($house) ||
        strlen($house) > 1048576 ||
        preg_match('//u', $house) !== 1 ||
        preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $house) === 1
    ) {
        return false;
    }

    if ($house === '') {
        return true;
    }

    $objects = explode(';', $house);
    if (count($objects) > 2000) {
        return false;
    }

    $seenIds = array();

    foreach ($objects as $object) {
        if ($object === '' || strlen($object) > 8192) {
            return false;
        }

        $attributes = array();
        foreach (explode('|', $object) as $field) {
            $separator = strpos($field, '>');
            if ($separator === false || $separator === 0) {
                return false;
            }

            $key = substr($field, 0, $separator);
            $value = substr($field, $separator + 1);

            if (
                preg_match('/\A[A-Za-z][A-Za-z0-9_]*\z/D', $key) !== 1 ||
                array_key_exists($key, $attributes)
            ) {
                return false;
            }

            $attributes[$key] = $value;
        }

        if (
            !isset($attributes['ID']) ||
            preg_match('/\A[0-9]{1,10}\z/D', $attributes['ID']) !== 1 ||
            (int)$attributes['ID'] <= 0 ||
            (int)$attributes['ID'] > 2147483647
        ) {
            return false;
        }

        $id = (string)(int)$attributes['ID'];
        if (isset($seenIds[$id])) {
            return false;
        }
        $seenIds[$id] = true;

        foreach (array('x', 'y') as $coordinate) {
            if (
                isset($attributes[$coordinate]) &&
                preg_match('/\A-?[0-9]{1,9}(?:\.[0-9]{1,6})?\z/D', $attributes[$coordinate]) !== 1
            ) {
                return false;
            }
        }
    }

    return true;
}

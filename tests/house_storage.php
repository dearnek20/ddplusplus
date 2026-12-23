<?php
require_once __DIR__ . '/../api/house_storage.php';

function check_house($condition, $message)
{
    if (!$condition) {
        fwrite(STDERR, 'FAIL: ' . $message . PHP_EOL);
        exit(1);
    }
}

$oneObject = 'ID>265650213|AObjectTypeId>1|AObjectId>3676|AObjectRefTypeId>20|MediaResourceID>10223|TextResourceID>10641|Frame>F$0|x>120.5|y>-40';
$twoObjects = $oneObject . ';ID>265650214|AObjectTypeId>1|AObjectId>8326|AObjectRefTypeId>20|MediaResourceID>26415|TextResourceID>26240|Frame>L$0|x>10|y>20';

check_house(ddpp_is_valid_house_string(''), 'empty house layout should be valid');
check_house(ddpp_is_valid_house_string($oneObject), 'one furniture object should be valid');
check_house(ddpp_is_valid_house_string($twoObjects), 'multiple furniture objects should be valid');
check_house(
    ddpp_is_valid_house_string($oneObject) && strpos($oneObject, 'Frame>F$0') !== false,
    'frame values must retain the legacy dollar separator'
);
check_house(
    !ddpp_is_valid_house_string('AObjectId>3676|x>1|y>2'),
    'object without an instance ID must be rejected'
);
check_house(
    !ddpp_is_valid_house_string('ID>0|x>1|y>2'),
    'zero object ID must be rejected'
);
check_house(
    !ddpp_is_valid_house_string('ID>12|x>not-a-coordinate|y>2'),
    'non-numeric coordinates must be rejected'
);
check_house(
    !ddpp_is_valid_house_string('ID>12|x>1|x>2|y>2'),
    'duplicate fields must be rejected'
);
check_house(
    !ddpp_is_valid_house_string('ID>12|A Object>1|x>1|y>2'),
    'invalid field names must be rejected'
);
check_house(
    !ddpp_is_valid_house_string('ID>12|x>1|y>2;'),
    'trailing empty furniture records must be rejected'
);
check_house(
    !ddpp_is_valid_house_string('ID>12|x>1|y>2;ID>12|x>4|y>5'),
    'duplicate furniture instance IDs must be rejected'
);
check_house(
    !ddpp_is_valid_house_string("ID>12|x>1|y>2\n"),
    'control characters must be rejected'
);
check_house(
    !ddpp_is_valid_house_string(str_repeat('a', 1048577)),
    'oversized house payload must be rejected'
);

$source = file_get_contents(__DIR__ . '/../daisy/main.asc');
check_house(is_string($source), 'Adobe Media Server source should be readable');
check_house(
    strpos($source, 'lv.send(msHost + "/house.php");') !== false,
    'Adobe Media Server must send house layouts to the house API'
);

$handlerStart = strpos($source, 'methodName == "_LC"');
$handlerEnd = $handlerStart === false ? false : strpos($source, 'methodName == "_SCA"', $handlerStart);
check_house($handlerStart !== false && $handlerEnd !== false, 'house layout change handler must exist');
$handler = substr($source, $handlerStart, $handlerEnd - $handlerStart);
$roomStart = strpos($handler, 'if (descr == "ROOM")');
check_house($roomStart !== false, 'room-specific house change block must exist');
check_house(
    strpos(substr($handler, $roomStart), 'updateHouse(client.ticket, client.houseStr)') !== false,
    'house layout must be saved after owner room changes'
);
check_house(
    strpos($handler, 'houseArr[i]["Frame"] = houseChange["Frame"]') !== false,
    'frame changes must be preserved alongside x/y movement'
);

check_house(
    strpos($source, 'function getOwnHomeXml()') !== false,
    'a single home XML builder must be shared by both location lookups'
);
check_house(
    strpos($source, 'function houseXmlEscape(value)') !== false,
    'house XML attributes must be escaped before they are returned to the Flash client'
);
check_house(
    strpos($source, 'var furnitureXml = houseToXML(hStrToArr(client.houseStr));') !== false,
    'saved furniture must be reconstructed from the account houseStr'
);
check_house(
    strpos($source, 'homeXml.replace("</location>", furnitureXml + "</location>")') !== false,
    'saved furniture must be included in the owner home location response'
);
check_house(
    strpos($source, 'OwnerName="zer0"') !== false &&
    strpos($source, 'houseXmlEscape(ownerName)') !== false,
    'the fixed template owner name must be replaced with the real account name'
);
check_house(
    strpos($source, 'if (i == "-1") return getOwnHomeXml();') !== false,
    'the _LGI location-info lookup must also resolve the owner-specific house'
);
check_house(
    strpos($source, 'if (arguments[1] == -1) return getOwnHomeXml();') !== false,
    'the _LG home lookup must use the same owner-specific house response'
);
check_house(
    strpos($source, 'if (o.Frame != undefined) objectXml += \' Frame="\' + houseXmlEscape(o.Frame) + \'"\';') !== false,
    'missing frame values must be omitted instead of emitting Frame="undefined"'
);

echo "House storage and server integration tests passed." . PHP_EOL;

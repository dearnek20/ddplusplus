<?php
/**
 * Builds the legacy ServerAction XML response.
 *
 * Kept separate from the HTTP/session handler so the response sections can
 * be maintained and tested independently, similar to FastDale's generator.
 */
final class ServerActionGenerator
{
    private static function rc4($key, $data)
    {
        $keyLength = strlen($key);
        if ($keyLength === 0) {
            return $data;
        }

        $state = range(0, 255);
        $j = 0;

        for ($i = 0; $i < 256; $i++) {
            $j = ($j + $state[$i] + ord($key[$i % $keyLength])) % 256;
            $tmp = $state[$i];
            $state[$i] = $state[$j];
            $state[$j] = $tmp;
        }

        $i = 0;
        $j = 0;
        $output = '';
        $dataLength = strlen($data);

        for ($position = 0; $position < $dataLength; $position++) {
            $i = ($i + 1) % 256;
            $j = ($j + $state[$i]) % 256;

            $tmp = $state[$i];
            $state[$i] = $state[$j];
            $state[$j] = $tmp;

            $keyByte = $state[($state[$i] + $state[$j]) % 256];
            $output .= chr(ord($data[$position]) ^ $keyByte);
        }

        return $output;
    }

    private static function encrypt($value)
    {
        // RC4 and this key are part of the existing Flash client protocol.
        return bin2hex(self::rc4('_level0', (string)$value));
    }

    private static function escapeAttribute($value)
    {
        return htmlspecialchars(
            (string)$value,
            ENT_QUOTES | ENT_XML1 | ENT_SUBSTITUTE,
            'UTF-8'
        );
    }

    private static function buildConfigXml()
    {
        return '<config><item Id="1" Parameter="AccessRoleFlags" Value="0" Type="number" /><item Id="3" Parameter="IsPreloaderFast" Value="0" Type="bool" /><item Id="4" Parameter="InitialVolumeValue" Value="0" Type="number" /><item Id="6" Parameter="IsPreloaderEnabled" Value="1" Type="bool" /><item Id="7" Parameter="IsStartupHomeLocation" Value="0" Type="bool" /><item Id="8" Parameter="SwfVersion" Value="" Type="string" /><item Id="9" Parameter="SynchronizeAvatarRotation" Value="1" Type="bool" /><item Id="10" Parameter="StatisticsSendInterval" Value="0" Type="number" /><item Id="12" Parameter="LanguageId" Value="1" Type="number" /><item Id="13" Parameter="SnId" Value="1" Type="number" /><item Id="14" Parameter="IsInternational" Value="0" Type="bool" /><item Id="15" Parameter="AutoServerSelectionAllowed" Value="1" Type="bool" /><item Id="16" Parameter="DaysToFullSoil" Value="28" Type="number" /><item Id="17" Parameter="DaysToHalfSoil" Value="14" Type="number" /><item Id="18" Parameter="CurrentQuest" Value="467" Type="number" /><item Id="20" Parameter="TypeWeapon" Value="0" Type="number" /><item Id="21" Parameter="SkipTutorial" Value="1" Type="bool" /><item Id="23" Parameter="CurrentQuestGroup" Value="1000" Type="string" /><item Id="24" Parameter="IsNewRegistration" Value="1" Type="bool" /><item Id="25" Parameter="IsMotivatingAdsOn" Value="1" Type="bool"/><item Id="26" Parameter="VersionMode" Value="2" Type="number" /></config>';
    }

    private static function buildServersXml($domain)
    {
        $domain = (string)$domain;
        if (strpos($domain, ':') !== false && $domain !== 'localhost' && $domain[0] !== '[') {
            $domain = '[' . $domain . ']';
        }

        return '<servers><item Id="1" TRId="1" RId="5" RTMPUrl="rtmp://' .
            self::escapeAttribute($domain) .
            ':1935/daisy" Load="0" QuestLocationLoad="0" FriendsCount="1" ClubsCount="5" Weight="0" /></servers>';
    }

    private static function buildUserXml($user, $ticket)
    {
        $banAttributes = ((int)$user['ISBANNED'] === 1)
            ? 'BanDateExpired="31-12-9999 23:59:59" BanTextResourceID="162"'
            : '';

        return '<user UserId="' . (int)$user['ID'] .
            '" hwId="' . self::escapeAttribute($ticket) .
            '" ticketId="' . self::escapeAttribute($ticket) .
            '" RoleFlags="' . (int)$user['ROLEFLAGS'] .
            '" ' . $banAttributes . '  />';
    }

    private static function buildSystemXml()
    {
        return '<system ServerDate="' . date('Y-m-d H:i:s') .
            '" RPath="fs/3p897j5lf4e0j.swf" RVersion="49" />';
    }

    public static function generate($user, $ticket, $domain)
    {
        $config = self::buildConfigXml();
        $servers = self::buildServersXml($domain);
        $userData = self::buildUserXml($user, $ticket);
        $system = self::buildSystemXml();

        return '<?xml version="1.0" encoding="utf-8"?>
<response NotAuthenticated="false">
    <promotion>
        <i MRId="20106" State="1" />
        <i MRId="30896" State="7" />
    </promotion>
    <promotion_banner>
        <i MRId="30896" />
    </promotion_banner>
    <promotion_whats_new>
        <i Id="386" TypeId="1" MRId="20143" />
        <i Id="611" TypeId="2" MRId="27179" />
        <i Id="784" TypeId="2" MRId="30841" />
        <i Id="785" TypeId="2" MRId="30895" />
        <i Id="786" TypeId="2" MRId="30897" />
    </promotion_whats_new>
    <preloader>
        <i MRId="30894" ShowTime="20;00" />
    </preloader>
    <sn_status IsBinded="1" />
    <phone>
        <messages/>
    </phone>
    <user_name Value="' . self::escapeAttribute($user['USERNAME']) . '" />
    <postcard>
        <messages/>
    </postcard>
    <licence_promotion>
        <item Id="1" GroupId="0" OrderId="0" MRId="14763" />
        <item Id="2" GroupId="0" OrderId="1" MRId="14764" />
        <item Id="3" GroupId="0" OrderId="2" MRId="14765" />
        <item Id="4" GroupId="1" OrderId="0" MRId="14766" />
        <item Id="5" GroupId="1" OrderId="1" MRId="14767" />
        <item Id="6" GroupId="1" OrderId="2" MRId="14768" />
        <item Id="7" GroupId="2" OrderId="0" MRId="20597" />
        <item Id="8" GroupId="2" OrderId="1" MRId="20598" />
        <item Id="9" GroupId="2" OrderId="2" MRId="20599" />
    </licence_promotion>
    <flags EntranceCount="2600" IsUserDetailsMissing="1" />
    <tutorial>
        <item Id="-1" State="1" />
        <item Id="1" State="1" />
        <item Id="2" State="1" />
        <item Id="3" State="1" />
        <item Id="4" State="1" />
        <item Id="5" State="1" />
    </tutorial>
    <miniquest>
    </miniquest>
    <grants ReceivingCount="0" />
    <requests ReceivingCount="0" />
    <cdata value="' . self::encrypt($config) . '" />
    <cdata value="' . self::encrypt($system) . '" />
    <cdata value="' . self::encrypt($userData) . '" />
    <cdata value="' . self::encrypt($servers) . '" />
</response>';
    }
}

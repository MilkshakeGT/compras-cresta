<?php
declare(strict_types=1);

/** Explicit civil-time boundary for reports. Odoo storage remains UTC. */
final class ReportDateTime
{
    public const ZONE='America/Guatemala';
    private const FORMAT='Y-m-d H:i:s';

    private static function parse(string $value,string $zone): DateTimeImmutable
    {
        $date=DateTimeImmutable::createFromFormat('!'.self::FORMAT,$value,new DateTimeZone($zone));
        if ($date===false || $date->format(self::FORMAT)!==$value) {
            throw new InvalidArgumentException('Fecha y hora inválidas.');
        }
        return $date;
    }

    public static function toLocal(string $utc): string
    {
        return self::parse($utc,'UTC')->setTimezone(new DateTimeZone(self::ZONE))->format(self::FORMAT);
    }

    public static function toUtc(string $local): string
    {
        return self::parse($local,self::ZONE)->setTimezone(new DateTimeZone('UTC'))->format(self::FORMAT);
    }

    public static function coverage(array $coverage): array
    {
        $result=$coverage;
        foreach (['utc_from'=>'local_from','utc_to'=>'local_to'] as $source=>$target) {
            $value=$coverage[$source]??null;
            $result[$target]=is_string($value)&&$value!==''?self::toLocal($value):null;
        }
        $result['timezone']=self::ZONE;
        return $result;
    }
}

<?php
declare(strict_types=1);
final class AlertDocumentScope
{
    public static function secret(): string
    {
        if(!isset($_SESSION['alert_document_secret']))$_SESSION['alert_document_secret']=bin2hex(random_bytes(32));
        return $_SESSION['alert_document_secret'];
    }
    public static function sign(array $order,string $secret): array
    {
        if(is_int($order['id']??null)&&$order['id']>0&&is_string($order['name']??null))
            $order['alert_document_token']=hash_hmac('sha256',json_encode([$order['id'],$order['name']],JSON_THROW_ON_ERROR),$secret);
        return $order;
    }
    public static function verify(array $q,string $secret): bool
    {
        if(!is_int($q['id']??null)||$q['id']<=0||!is_string($q['name']??null)||strlen($q['name'])>128||!is_string($q['token']??null))return false;
        return hash_equals(self::sign($q,$secret)['alert_document_token'],$q['token']);
    }
}

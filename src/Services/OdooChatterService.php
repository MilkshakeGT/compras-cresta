<?php
declare(strict_types=1);

final class OdooChatterService
{
    public static function authorizedName(array $detail, string $type): ?string
    {
        if (empty($detail['found']) || !is_array($detail['meta'] ?? null)) return null;
        $name = $detail['meta'][$type === 'sol' ? 'id' : 'oc_odoo'] ?? null;
        return is_string($name) && trim($name) !== '' ? trim($name) : null;
    }

    public static function text(mixed $value): string
    {
        if (!is_scalar($value)) return '';
        $html = preg_replace('~<(script|style)\b[^>]*>.*?</\1\s*>~is', '', (string)$value);
        $html = preg_replace('~<br\s*/?>|</(?:p|div|li|tr)>~i', "\n", $html ?? '');
        return trim(html_entity_decode(strip_tags($html ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    public static function page(callable $read, string $type, string $name, int $before = 0): array
    {
        $model = match ($type) {
            'sol' => 'purchase.request',
            'oc' => 'purchase.order',
            default => throw new InvalidArgumentException('Tipo inválido'),
        };
        $docs = $read($model, [['name','=',$name]], ['id','name'], 2, 'id asc');
        if (count($docs) !== 1 || ($docs[0]['name'] ?? null) !== $name) {
            throw new RuntimeException('Documento no identificado de forma única');
        }
        $domain = [['model','=',$model],['res_id','=',(int)$docs[0]['id']]];
        if ($before > 0) $domain[] = ['id','<',$before];
        $rows = $read('mail.message', $domain, ['id','date','author_id','body','subject','message_type','attachment_ids'], 31, 'id desc');
        $more = count($rows) > 30;
        $rows = array_slice($rows, 0, 30);
        $ids = array_map('intval', array_column($rows,'id'));
        $tracking = [];
        if ($ids) {
            $fields = ['id','mail_message_id','field_id','old_value_char','new_value_char','old_value_text','new_value_text','old_value_integer','new_value_integer','old_value_float','new_value_float','old_value_datetime','new_value_datetime'];
            $changes = $read('mail.tracking.value', [['mail_message_id','in',$ids]], $fields, 3001, 'id asc');
            if (count($changes)>3000) throw new RuntimeException('Demasiados cambios para una página');
            foreach ($changes as $change) {
                $mid = (int)($change['mail_message_id'][0] ?? 0);
                if (!in_array($mid,$ids,true)) continue;
                $values = [];
                foreach (['old','new'] as $side) {
                    $parts = [];
                    foreach (['char','text','integer','float','datetime'] as $kind) {
                        $v = $change[$side.'_value_'.$kind] ?? null;
                        if ($v !== false && $v !== null && $v !== '' && $v !== 0 && $v !== 0.0) $parts[] = self::text($v);
                    }
                    $values[$side] = implode(' · ',array_unique($parts));
                }
                $tracking[$mid][] = ['field'=>self::text($change['field_id'][1] ?? ''),'old'=>$values['old'],'new'=>$values['new']];
            }
        }
        $messages = [];
        foreach ($rows as $row) {
            $id = (int)$row['id'];
            $date = new DateTimeImmutable((string)$row['date'],new DateTimeZone('UTC'));
            $messages[] = ['id'=>$id,'date'=>$date->setTimezone(new DateTimeZone('America/Guatemala'))->format('Y-m-d H:i:s'),'author'=>self::text($row['author_id'][1] ?? ''),'subject'=>self::text($row['subject'] ?? ''),'body'=>self::text($row['body'] ?? ''),'type'=>self::text($row['message_type'] ?? ''),'changes'=>$tracking[$id] ?? [],'attachment_count'=>count((array)($row['attachment_ids'] ?? []))];
        }
        return ['ok'=>true,'messages'=>$messages,'next_before'=>$more && $ids ? end($ids) : null];
    }
}

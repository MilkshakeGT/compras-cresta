<?php
declare(strict_types=1);

/** Presentation only: never changes Odoo selection keys or business rules. */
final class ReportValueLabels
{
    public const STATES=[
        'purchase.request'=>['draft'=>'Borrador','to_approve'=>'Por aprobar','approved'=>'Aprobado','done'=>'Hecho','rejected'=>'Rechazado','cancel'=>'Cancelado'],
        'purchase.order'=>['draft'=>'Solicitud de cotización (borrador)','sent'=>'Solicitud de cotización (enviada)','to approve'=>'Para aprobar 1','approval_2'=>'Para aprobar 2','purchase'=>'Orden de compra','done'=>'Orden de compra (cerrada)','cancel'=>'Cancelado'],
    ];
    public const DISPLAY_TYPES=['line_section'=>'Sección','line_note'=>'Nota','product'=>'Producto'];
    public static function labels(array $definition): array
    {
        return match($definition['field']) {
            'state'=>self::STATES[$definition['model']]??[],
            'display_type'=>self::DISPLAY_TYPES,
            default=>[],
        };
    }
    public static function label(array $definition,mixed $value): string
    {
        if (is_array($value)) return $value['label'];
        $labels=self::labels($definition);
        if ($labels && is_string($value)) return $labels[$value]??('Estado o tipo sin traducción ('.$value.')');
        return (string)$value;
    }
}

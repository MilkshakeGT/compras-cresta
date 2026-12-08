<?php
declare(strict_types=1);

/** Internal Odoo relation contract; not an authorization or export whitelist. */
final class FieldCatalog
{
    public const RELATIONS = [
        'receipt.move' => [],
        'purchase.request' => ['line_ids' => ['purchase.request.line', true]],
        'purchase.request.line' => ['request_id' => ['purchase.request', false], 'purchase_lines' => ['purchase.order.line', true]],
        'purchase.order' => ['request_id' => ['purchase.request', false], 'order_line' => ['purchase.order.line', true], 'picking_ids' => ['stock.picking', true]],
        'purchase.order.line' => ['order_id' => ['purchase.order', false], 'purchase_request_lines' => ['purchase.request.line', true], 'move_ids' => ['stock.move', true]],
        'stock.picking' => ['purchase_id' => ['purchase.order', false], 'backorder_id' => ['stock.picking', false], 'move_ids' => ['stock.move', true]],
        'stock.move' => ['purchase_line_id' => ['purchase.order.line', false], 'picking_id' => ['stock.picking', false], 'origin_returned_move_id' => ['stock.move', false], 'move_line_ids' => ['stock.move.line', true]],
        'stock.move.line' => ['move_id' => ['stock.move', false]],
    ];

    public static function relations(string $model): array
    {
        if (!array_key_exists($model, self::RELATIONS)) {
            throw new InvalidArgumentException('Modelo relacional no admitido.');
        }
        return self::RELATIONS[$model];
    }
}

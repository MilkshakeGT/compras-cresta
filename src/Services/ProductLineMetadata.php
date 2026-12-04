<?php
declare(strict_types=1);

final class ProductLineMetadata
{
    private static function id(mixed $value): ?int
    {
        return is_int($value) && $value > 0 ? $value : null;
    }

    private static function name(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    public static function fromOdoo(array $line): array
    {
        $product = is_array($line['product_id'] ?? null) ? $line['product_id'] : [];
        $uom = is_array($line['product_uom'] ?? null) ? $line['product_uom'] : [];
        return self::fromCache([
            'product_id' => $product[0] ?? null,
            'product_name' => $product[1] ?? null,
            'uom_id' => $uom[0] ?? null,
            'uom_name' => $uom[1] ?? null,
            'subtotal' => $line['price_subtotal'] ?? null,
        ]);
    }

    public static function fromCache(array $line): array
    {
        $subtotal = $line['subtotal'] ?? null;
        return [
            'product_id' => self::id($line['product_id'] ?? null),
            'product_name' => self::name($line['product_name'] ?? null),
            'uom_id' => self::id($line['uom_id'] ?? null),
            'uom_name' => self::name($line['uom_name'] ?? null),
            'subtotal' => is_numeric($subtotal) && is_finite((float)$subtotal) ? (float)$subtotal : null,
        ];
    }
}

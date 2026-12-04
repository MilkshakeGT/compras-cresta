<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/Services/ProductLineMetadata.php';
function check(bool $condition): void {
    if (!$condition) throw new RuntimeException('Product metadata assertion failed');
}
$m = ProductLineMetadata::fromOdoo(['product_id'=>[42,'[ABC] Maíz'],'product_uom'=>[7,'kg'],'price_subtotal'=>125.25,'price_total'=>140.28]);
check($m === ['product_id'=>42,'product_name'=>'[ABC] Maíz','uom_id'=>7,'uom_name'=>'kg','subtotal'=>125.25]);
check(ProductLineMetadata::fromCache($m) === $m);
check(ProductLineMetadata::fromCache([]) === array_fill_keys(array_keys($m),null));
check(ProductLineMetadata::fromOdoo(['product_id'=>false,'product_uom'=>false,'price_total'=>100]) === ProductLineMetadata::fromCache([]));
check(ProductLineMetadata::fromOdoo(['price_subtotal'=>0])['subtotal'] === 0.0);
check(ProductLineMetadata::fromCache(['product_id'=>0,'uom_id'=>-1,'subtotal'=>'invalid']) === ProductLineMetadata::fromCache([]));
check(ProductLineMetadata::fromOdoo(['price_subtotal'=>-5])['subtotal'] === -5.0);
echo "Product line metadata OK\n";

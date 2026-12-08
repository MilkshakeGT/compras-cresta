<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/Services/Reports/RelationResolver.php';
function check(bool $ok): void { if (!$ok) throw new RuntimeException('Prueba relacional fallida.'); }
$r = new RelationResolver([
    'purchase.request' => [['id'=>1,'name'=>'PR','line_ids'=>[2]]],
    'purchase.request.line' => [['id'=>2,'request_id'=>[1,'PR'],'purchase_lines'=>[3,4,3,99]]],
    'purchase.order.line' => [['id'=>3,'purchase_request_lines'=>[2]],['id'=>4,'purchase_request_lines'=>[2]]],
]);
check(count($r->related('purchase.request.line',2,'purchase_lines')['rows'])===2);
check($r->related('purchase.request.line',2,'purchase_lines')['missing_ids']===[99]);
check($r->related('purchase.request.line',2,'request_id')['rows'][0]['id']===1);
check(count($r->referencing('purchase.order.line','purchase_request_lines',2))===2);
check($r->related('purchase.order.line',3,'order_id')['known']===false);
try { new RelationResolver(['purchase.request'=>[['id'=>1],['id'=>1]]]); throw new RuntimeException('Duplicado aceptado'); } catch (InvalidArgumentException) {}
echo "RelationResolver OK\n";

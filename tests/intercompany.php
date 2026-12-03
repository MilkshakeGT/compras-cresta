<?php
require_once __DIR__.'/../src/Services/IntercompanyExclusions.php';
function check($condition) { if (!$condition) throw new RuntimeException('Intercompany assertion failed'); }
$pr = ['id'=>'M','f_creacion_sol'=>'2026-01-01 00:00','f_aprobacion_sol'=>'2026-01-02 00:00'];
$base = ['records'=>[$pr,['id'=>'I'],['id'=>'N']], 'spend_records'=>[
['oc_odoo'=>'A','solicitud'=>'M','proveedor'=>'Internal','ym'=>'2026-01','f_creacion_oc'=>'2026-01-03 00:00'],
['oc_odoo'=>'B','solicitud'=>'M','proveedor'=>'External','ym'=>'2026-01','f_creacion_oc'=>'2026-01-05 00:00','f_creacion_sap'=>'2026-01-06 00:00'],
['oc_odoo'=>'C','solicitud'=>'I','proveedor'=>'Internal','ym'=>'2026-01']],
'oc_records'=>[['oc_odoo'=>'A'],['oc_odoo'=>'B']], 'filters'=>['proveedores'=>['Internal','External']]];
check(IntercompanyExclusions::apply($base,[]) === $base);
$r=IntercompanyExclusions::apply($base,['Internal']);
check(array_column($r['records'],'id')===['M','N']);
check(array_column($r['spend_records'],'oc_odoo')===['B']);
check($r['records'][0]['d_comprador']===3.0);
check($r['records'][0]['d_ciclo_total']===5.0);
check($r['filters']['proveedores']===['External']);
check(count($r['oc_records'])===1);
check($r['oc_stats']['2026-01']['total']===1);
echo "Intercompany tests passed\n";

$dir=sys_get_temp_dir().'/cresta-intercompany-'.bin2hex(random_bytes(8));
mkdir($dir);
try {
    $service=new IntercompanyExclusions($dir);
    check($service->names()===[]);
    $service->save('["Internal"]',$base);
    check($service->names()===['Internal']);
    check($service->catalog(['spend_records'=>[]])===['Internal']);
    try { $service->save('["Unknown"]',$base); throw new RuntimeException('Accepted unknown'); } catch (InvalidArgumentException $e) {}
    check($service->names()===['Internal']);
    $service->save('[]',$base);
    check($service->names()===[]);
} finally { if(is_file($dir.'/intercompany_exclusions.json')) unlink($dir.'/intercompany_exclusions.json'); rmdir($dir); }

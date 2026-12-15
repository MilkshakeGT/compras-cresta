<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/Security/ModulePermissions.php';

$cases = [
    [null, []],
    [['role' => 'manager'], ['cycle', 'spend', 'supplier', 'config', 'reports', 'receipts', 'alerts']],
    [['role' => 'manager', 'active' => false], []],
    [['role' => 'buyer'], ['cycle', 'spend', 'supplier']],
    [['role' => 'buyer', 'modules' => []], []],
    [['role' => 'buyer', 'modules' => ['config', 'spend', 'spend', 'invalid']], ['spend']],
    [['role' => 'buyer', 'modules' => null], []],
    [['role' => 'buyer', 'modules' => ['reports']], ['reports']],
    [['role'=>'buyer','modules'=>['receipts','reports','config']],['reports','receipts']],
    [['role'=>'buyer','modules'=>['alerts']],['alerts']],
    [['role' => 'unknown'], []],
];
foreach ($cases as $index => [$user, $expected]) {
    if (ModulePermissions::resolve($user) !== $expected) {
        throw new RuntimeException('Failed case ' . $index);
    }
    foreach (array_keys(ModuleRegistry::all()) as $module) {
        if (ModulePermissions::allows($user, $module) !== in_array($module, $expected, true)) {
            throw new RuntimeException('Failed authorization case ' . $index);
        }
    }
}
echo "8 permission cases passed\n";

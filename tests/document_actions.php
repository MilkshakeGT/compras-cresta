<?php
declare(strict_types=1);
require __DIR__.'/../src/Core/DocumentResolver.php';
require __DIR__.'/../src/Core/ActionRouter.php';
$main=['records'=>[['id'=>'SC123','comprador'=>'A'],['id'=>'SV456','comprador'=>'B'],['id'=>'P123','comprador'=>'A']], 'spend_records'=>[['oc_odoo'=>'P123','comprador'=>'A'],['oc_odoo'=>'P123','comprador'=>'A']]];
$allowed=static fn($r)=>($r['comprador']??null)==='A';
$cases=[
[' sc123 ',[['type'=>'sol','id'=>'SC123']]],
['SV456',[]],
['P123',[['type'=>'sol','id'=>'P123'],['type'=>'oc','id'=>'P123']]],
['123',[]],['',[]]
];
foreach($cases as [$q,$expected]) if(DocumentResolver::resolve($q,$main,[],$allowed)!==$expected) throw new RuntimeException('Resolver: '.$q);
session_start();
$token=CsrfProtection::token();
$buyer=['role'=>'buyer','modules'=>['spend']];
$manager=['role'=>'manager'];
$none=['role'=>'buyer','modules'=>[]];
$cases=[
[null,'search','GET',null,401],[$none,'search','GET',null,200],[$none,'detail','GET',null,200],[$none,'firm_lines','GET',null,403],[$buyer,'firm_lines','GET',null,200],[$buyer,'save_user','POST',$token,403],[$manager,'save_user','POST',null,403],[$manager,'save_user','POST',$token,200],[$manager,'save_user','GET',null,405],[$manager,'unknown','GET',null,404],[$buyer,'save_authorization_rules','POST',$token,403],[$manager,'save_authorization_rules','POST',null,403],[$manager,'save_authorization_rules','POST',$token,200]
];
foreach($cases as [$u,$a,$m,$t,$expected]) if(ActionRouter::authorize($u,$a,$m,$t)!==$expected) throw new RuntimeException('Action: '.$a);
echo "18 resolver/action cases passed\n";

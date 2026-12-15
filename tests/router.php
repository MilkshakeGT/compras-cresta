<?php
require __DIR__.'/../src/Core/Router.php';
class RouterTestAuth extends Auth {
    public function __construct(private ?array $user) {}
    public function currentUser(): ?array {return $this->user;}
}
$buyer=['role'=>'buyer','modules'=>['cycle']];
$cases=[[['role'=>'manager'],['module'=>'alerts'],200,'alerts'],[['role'=>'buyer','modules'=>['alerts']],['module'=>'alerts'],200,'alerts'],[null,[],401,null],[$buyer,[],200,null],[$buyer,['module'=>'cycle'],200,'cycle'],[$buyer,['module'=>'spend'],403,null],[$buyer,['module'=>'config'],403,null],[$buyer,['module'=>'../Auth'],404,null],[$buyer,['module'=>[]],404,null],[$buyer,['module'=>''],404,null],[['role'=>'manager'],['module'=>'config'],200,'config'],[['role'=>'buyer','modules'=>[]],[],200,null]];
foreach($cases as [$user,$query,$status,$module]) {
    if ((new Router(new RouterTestAuth($user)))->resolve($query)!==['status'=>$status,'module'=>$module]) throw new RuntimeException('Route test failed');
}
echo "10 router cases passed\n";

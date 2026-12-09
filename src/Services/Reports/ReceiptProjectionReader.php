<?php
declare(strict_types=1);
require_once __DIR__.'/../Inventory/ReceiptDashboard.php';
require_once __DIR__.'/../Inventory/ReceiptAccess.php';

/** The publisher writes metadata then rows then order_lines, atomically. One open inode per read. */
final class ReceiptProjectionReader
{
    public static function rows(string $dir,array $user,bool $withOrderLines=false): Generator {
        if(!ReceiptAccess::allowed($user))throw new DomainException('Acceso denegado.');
        $manager=($user['role']??null)==='manager';$buyers=ReceiptAccess::buyers($user);$visibleOrders=[];
        $h=fopen($dir.'/'.ReceiptDashboard::FILE,'rb');
        if(!$h)throw new RuntimeException('Recepciones no disponibles.');
        try{
            $prefix='';$marker=',"rows":[';
            while(!str_ends_with($prefix,$marker)){
                $c=fgetc($h);if($c===false||strlen($prefix)>8192)throw new RuntimeException('Cabecera inválida.');$prefix.=$c;
            }
            $meta=json_decode(substr($prefix,0,-strlen($marker)).'}',true,32,JSON_THROW_ON_ERROR);
            $stat=fstat($h);if($stat===false)throw new RuntimeException('Publicación no disponible.');
            $meta['generation']=hash('sha256',implode(':',[$stat['dev'],$stat['ino'],$stat['size'],$stat['mtime'],$stat['ctime'],$meta['published_at_utc']??'']));
            if(($meta['source']??null)!=='odoo_api'||($meta['schema_v']??null)!==2)throw new RuntimeException('Proyección inválida.');
            $first=true;$buffer='';$depth=0;$quoted=false;$escaped=false;$started=false;$ended=false;
            while(!feof($h)&&!$ended){
                $chunk=fread($h,65536);if($chunk===false)throw new RuntimeException('Lectura incompleta.');
                for($i=0,$n=strlen($chunk);$i<$n;$i++){
                    $c=$chunk[$i];
                    if(!$started){
                        if(str_contains(" \t\r\n",$c))continue;
                        if($c===']'&&$first){$ended=true;break;}
                        if($c!=='{')throw new RuntimeException('Fila inválida.');
                        $started=true;$buffer='{';$depth=1;continue;
                    }
                    $buffer.=$c;if(strlen($buffer)>1048576)throw new RuntimeException('Fila demasiado extensa.');
                    if($quoted){if($escaped)$escaped=false;elseif($c==='\\')$escaped=true;elseif($c==='"')$quoted=false;continue;}
                    if($c==='"'){$quoted=true;continue;}
                    if($c==='{'||$c==='[')$depth++;
                    if($c==='}'||$c===']')$depth--;
                    if($depth===0){
                        $row=json_decode($buffer,true,32,JSON_THROW_ON_ERROR);
                        if(!is_array($row)||!is_int($row['move_id']??null)||$row['move_id']<=0)throw new RuntimeException('Movimiento inválido.');
                        if($manager||ReceiptAccess::owns($row,$buyers)){
                            if(!$manager&&$withOrderLines)$visibleOrders[$row['order_id']]=true;
                            yield $row;
                        }
                        $buffer='';$started=false;$first=false;
                        // The next non-whitespace character is the row delimiter, possibly in a new chunk.
                        do{if(++$i>=$n){$chunk=fread($h,65536);if($chunk===false||$chunk==='')throw new RuntimeException('Proyección incompleta.');$n=strlen($chunk);$i=0;}$sep=$chunk[$i];}while(str_contains(" \t\r\n",$sep));
                        if($sep===']'){$ended=true;break;}
                        if($sep!==',')throw new RuntimeException('Separador inválido.');
                    }
                }
            }
            if(!$ended||$started)throw new RuntimeException('Proyección incompleta.');
            if($withOrderLines){
                $tail=substr($chunk,$i+1);
                while(!feof($h)){
                    $part=fread($h,65536);if($part===false)throw new RuntimeException('Lectura incompleta.');
                    $tail.=$part;if(strlen($tail)>8388608)throw new RuntimeException('Índice de líneas demasiado extenso.');
                }
                $footer=json_decode('{'.ltrim(ltrim($tail),','),true,32,JSON_THROW_ON_ERROR);
                if(!is_array($footer['order_lines']??null))throw new RuntimeException('Índice de líneas no disponible.');
                $meta['order_lines']=$manager?$footer['order_lines']:array_intersect_key($footer['order_lines'],$visibleOrders);
            }
            return $meta;
        }finally{fclose($h);}
    }
}

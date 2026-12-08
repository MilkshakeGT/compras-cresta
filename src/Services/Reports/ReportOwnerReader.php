<?php
declare(strict_types=1);

/**
 * Streaming projection of the published analytical JSON.
 * Decode only one document row at a time, skipping unrelated top-level values.
 * No temporary caches, writes or third-party dependencies.
 */
final class ReportOwnerReader
{
    private string $buffer='';
    private int $pos=0;
    private const CHUNK=65536;
    private const MAX_DEPTH=128;

    public function __construct(private mixed $handle,private bool $includeSociety=false) {}

    private function peek(): ?string
    {
        if ($this->pos>=strlen($this->buffer)) {
            $this->buffer=fread($this->handle,self::CHUNK);
            if ($this->buffer===false) throw new RuntimeException('Lectura de atribución incompleta.');
            $this->pos=0;
        }
        return $this->buffer[$this->pos]??null;
    }

    private function take(): string
    {
        $c=$this->peek();
        if ($c===null) throw new RuntimeException('JSON de atribución incompleto.');
        $this->pos++;
        return $c;
    }

    private function ws(): void
    {
        while (($c=$this->peek())!==null && str_contains(" \t\r\n",$c)) $this->pos++;
    }

    private function expect(string $c): void
    {
        $this->ws();
        if ($this->take()!==$c) throw new RuntimeException('JSON de atribución inválido.');
    }

    private function string(bool $keep): ?string
    {
        if ($this->take()!=='"') throw new RuntimeException('Cadena JSON inválida.');
        $raw=$keep?'"':'';
        while (true) {
            $c=$this->take();
            if ($keep) $raw.=$c;
            if ($c==='"') break;
            if ($c==='\\') {
                $escaped=$this->take();
                if ($keep) $raw.=$escaped;
                if (!str_contains('"\\/bfnrtu',$escaped)) throw new RuntimeException('Escape JSON inválido.');
                if ($escaped==='u') for ($i=0;$i<4;$i++) {
                    $hex=$this->take();
                    if (!ctype_xdigit($hex)) throw new RuntimeException('Escape Unicode inválido.');
                    if ($keep) $raw.=$hex;
                }
            } elseif (ord($c)<32) throw new RuntimeException('Cadena JSON inválida.');
        }
        return $keep?json_decode($raw,true,2,JSON_THROW_ON_ERROR):null;
    }

    /** Parse and discard a complete value, keeping selected scalar values only. */
    private function value(bool $keep=false,int $depth=0): mixed
    {
        if ($depth>self::MAX_DEPTH) throw new RuntimeException('JSON demasiado profundo.');
        $this->ws();$c=$this->peek();
        if ($c==='"') return $this->string($keep);
        if ($c==='{' || $c==='[') {
            if ($keep) throw new RuntimeException('Se esperaba valor escalar.');
            $this->take();$end=$c==='{'?'}':']';$this->ws();
            if ($this->peek()===$end) {$this->take();return null;}
            while (true) {
                if ($c==='{') {$this->ws();$this->string(false);$this->expect(':');}
                $this->value(false,$depth+1);$this->ws();$next=$this->take();
                if ($next===$end) return null;
                if ($next!==',') throw new RuntimeException('Separador JSON inválido.');
            }
        }
        $raw='';
        while (($c=$this->peek())!==null && !str_contains(" \t\r\n,]}",$c)) {
            if (strlen($raw)>=256) throw new RuntimeException('Escalar JSON inválido.');
            $raw.=$this->take();
        }
        $value=json_decode($raw,true,2,JSON_THROW_ON_ERROR);
        return $keep?$value:null;
    }

    private function rows(string $key): array
    {
        $rows=[];$this->expect('[');$this->ws();
        if ($this->peek()===']') {$this->take();return $rows;}
        while (true) {
            $row=[];$seen=[];$this->expect('{');$this->ws();
            if ($this->peek()==='}') $this->take();
            else while (true) {
                $this->ws();$field=$this->string(true);$this->expect(':');
                if ($field===$key || $field==='comprador' || ($this->includeSociety && $field==='sociedad')) {
                    if (isset($seen[$field])) throw new RuntimeException('Campo de atribución duplicado.');
                    $seen[$field]=true;$row[$field]=$this->value(true);
                    if (!is_string($row[$field]) && $row[$field]!==null && $row[$field]!==false) throw new RuntimeException('Atribución inválida.');
                } else $this->value();
                $this->ws();$next=$this->take();
                if ($next==='}') break;
                if ($next!==',') throw new RuntimeException('Fila de atribución inválida.');
            }
            $rows[]=$row;$this->ws();$next=$this->take();
            if ($next===']') return $rows;
            if ($next!==',') throw new RuntimeException('Lista de atribución inválida.');
        }
    }

    public function read(): array
    {
        $result=[];$meta=[];$seen=[];
        $this->expect('{');
        while (true) {
            $this->ws();$key=$this->string(true);$this->expect(':');
            if (isset($seen[$key])) throw new RuntimeException('Clave JSON duplicada.');
            $seen[$key]=true;
            if ($key==='records'||$key==='spend_records') $result[$key]=$this->rows($key==='records'?'id':'oc_odoo');
            elseif ($key==='source'||$key==='schema_v') $meta[$key]=$this->value(true);
            else $this->value();
            $this->ws();$next=$this->take();
            if ($next==='}') break;
            if ($next!==',') throw new RuntimeException('JSON de atribución inválido.');
        }
        $this->ws();
        if ($this->peek()!==null || ($meta['source']??null)!=='odoo_api' || !in_array($meta['schema_v']??null,[16,17],true)
            || !isset($result['records'],$result['spend_records'])) throw new RuntimeException('Caché de atribución inválida.');
        return $result;
    }
}

<?php
declare(strict_types=1);

final class SyncTiming
{
    private array $phases=[];
    private array $calls=[];
    private string $phase='other';

    public function measure(string $name, callable $work): mixed
    {
        $previous=$this->phase;
        $this->phase=$name;
        $start=hrtime(true);
        try { return $work(); }
        finally {
            $this->phases[$name]=(hrtime(true)-$start)/1e9;
            $this->phase=$previous;
        }
    }

    public function rpc(string $kind, callable $work): mixed
    {
        $key=$this->phase.'.'.$kind;
        $start=hrtime(true);
        try { return $work(); }
        finally {
            $this->calls[$key]['count']=($this->calls[$key]['count']??0)+1;
            $this->calls[$key]['seconds']=($this->calls[$key]['seconds']??0)+(hrtime(true)-$start)/1e9;
        }
    }

    public function report(int $started): array
    {
        return ['total_seconds'=>round((hrtime(true)-$started)/1e9,3),'phases'=>array_map(static fn($v)=>round($v,3),$this->phases),'rpc'=>$this->calls];
    }

    public function summary(array $report): string
    {
        $parts=[];
        foreach ($report['phases'] as $name=>$seconds) {
            $rpc=0.0;$count=0;
            foreach ($report['rpc'] as $key=>$entry) {
                if (str_starts_with($key,$name.'.')) {$rpc+=$entry['seconds'];$count+=$entry['count'];}
            }
            $parts[]=sprintf('%s %.2fs (API %.2fs, %d llamadas)',$name,$seconds,$rpc,$count);
        }
        return sprintf('Rendimiento: total %.2fs; %s.',$report['total_seconds'],implode('; ',$parts));
    }
}

<?php
declare(strict_types=1);

/** Last-resort JSON for PHP fatal errors during the report request. */
final class ReportResponseGuard
{
    public static function register(): void
    {
        $reserve=str_repeat(' ',262144);
        $level=ob_get_level();
        ob_start();
        register_shutdown_function(static function() use (&$reserve,$level): void {
            $reserve=null;
            $error=error_get_last();
            if (!$error || !in_array($error['type'],[E_ERROR,E_PARSE,E_CORE_ERROR,E_COMPILE_ERROR,E_USER_ERROR],true)) return;
            while (ob_get_level()>$level) ob_end_clean();
            $message=(string)($error['message']??'');
            $code=str_contains($message,'Allowed memory size')?'REPORT_MEMORY':(str_contains($message,'Maximum execution time')?'REPORT_TIMEOUT':'REPORT_FATAL');
            error_log('Cresta report_query: '.$code.' peak_bytes='.memory_get_peak_usage(true));
            if (!headers_sent()) {
                http_response_code(503);
                header('Content-Type: application/json; charset=utf-8');
                header('Cache-Control: no-store, private');
            }
            echo json_encode(['ok'=>false,'code'=>$code,'error'=>'El servidor interrumpió la consulta. Código: '.$code.'.']);
        });
    }
}

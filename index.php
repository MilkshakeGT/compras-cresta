<?php
declare(strict_types=1);

if (in_array($_GET['action'] ?? null,['report_query','report_options','report_export','report_designs','receipts_query','receipt_trace','supplier_receipts'],true)) {
    require_once __DIR__ . '/src/Services/Reports/ReportResponseGuard.php';
    ReportResponseGuard::register();
    ini_set('display_errors','0');
}
require_once __DIR__ . '/src/bootstrap.php';

$services = DashboardBootstrap::initialize(__DIR__ . '/data');
$auth = $services['auth'];
$auth->requireAuthOrRenderLogin(__DIR__ . '/views/login.php');
header('Cache-Control: no-store, private, max-age=0');
$currentUser = $auth->currentUser();
$isManager = $auth->isManager();
$allowedBuyers = $isManager ? null : $auth->getAllowedBuyers();
$processor = $services['processor'];
$odooConnector = $services['odooConnector'];
$statusConfigMgr = $services['statusConfigMgr'];
$notesMgr = $services['notesMgr'];
$route = $services['router']->resolve($_GET);

// =========================================================================
// SECCIÓN 2: ENDPOINTS AJAX PROTEGIDOS (JSON SIN CACHÉ)
// =========================================================================
$action = $_GET['action'] ?? '';

if ($action !== '') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');

    $status = ActionRouter::authorize($currentUser, $action, $_SERVER['REQUEST_METHOD'], $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
    if ($status !== 200) {
        http_response_code($status);
        echo json_encode(['ok' => false, 'error' => 'Solicitud no autorizada.']);
        exit;
    }
    try {
        if ($action==='monthly_price_audit') {
            require_once __DIR__.'/src/Services/Alerts/AlertDocumentScope.php';
            $secret=AlertDocumentScope::secret();
            if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
            try{
                $raw=file_get_contents('php://input',false,null,0,4097);
                if(!is_string($raw)||strlen($raw)>4096)throw new InvalidArgumentException();
                $q=json_decode($raw,true,16,JSON_THROW_ON_ERROR);
                if(!is_array($q))throw new InvalidArgumentException();
                $result=$odooConnector->monthlyPriceAudit($q);
                foreach($result['orders']??[] as $i=>$entry){
                    $result['orders'][$i]['order']=AlertDocumentScope::sign($entry['order'],$secret);
                    $result['orders'][$i]['history_headers']=array_map(fn($o)=>AlertDocumentScope::sign($o,$secret),$entry['history_headers']);
                }
                echo json_encode(['ok'=>true,'result'=>$result],JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE);
            }catch(InvalidArgumentException|JsonException $e){http_response_code(400);echo json_encode(['ok'=>false,'error'=>'Selecciona un mes pasado y filtros válidos.']);}
            catch(Throwable $e){http_response_code(503);echo json_encode(['ok'=>false,'error'=>'Consulta interrumpida; reintenta el lote.']);}
            exit;
        }
        if ($action==='alert_order_detail') {
            require_once __DIR__.'/src/Services/Alerts/AlertDocumentScope.php';
            try{
                $raw=file_get_contents('php://input',false,null,0,4097);
                if(!is_string($raw)||strlen($raw)>4096)throw new InvalidArgumentException();
                $q=json_decode($raw,true,16,JSON_THROW_ON_ERROR);
                if(!is_array($q)||!AlertDocumentScope::verify($q,AlertDocumentScope::secret()))throw new InvalidArgumentException();
                if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
                echo json_encode(['ok'=>true,'result'=>$odooConnector->getReceiptOrderDetail($q['name'],$currentUser,$q['id'])],JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE);
            }catch(InvalidArgumentException|JsonException $e){http_response_code(403);echo json_encode(['ok'=>false,'error'=>'Referencia no autorizada.']);}
            catch(Throwable $e){http_response_code(503);echo json_encode(['ok'=>false,'error'=>'Documento no disponible.']);}
            exit;
        }
        if ($action==='alerts_dashboard') {
            require_once __DIR__.'/src/Services/Alerts/AlertDocumentScope.php';
            $secret=AlertDocumentScope::secret();
            require_once __DIR__.'/src/Services/Alerts/AlertDashboard.php';
            try {
                $raw=file_get_contents('php://input',false,null,0,16385);
                if(!is_string($raw)||strlen($raw)>16384)throw new InvalidArgumentException();
                $input=json_decode($raw,true,32,JSON_THROW_ON_ERROR);
                if(!is_array($input))throw new InvalidArgumentException();
                if(($input['op']??'')==='references'){
                    $ids=AlertDashboard::referenceIds(__DIR__.'/data',$currentUser,$input['id']??null);
                    if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
                    $result=array_map(fn($o)=>AlertDocumentScope::sign($o,$secret),$odooConnector->alertReferenceNames($ids));
                }else {
                    $result=AlertDashboard::handle(__DIR__.'/data',$currentUser,$input);
                    foreach($result['alerts']??[] as $i=>$a)$result['alerts'][$i]['source']['order']=AlertDocumentScope::sign($a['source']['order'],$secret);
                    if(isset($result['source']['order']))$result['source']['order']=AlertDocumentScope::sign($result['source']['order'],$secret);
                }
                echo json_encode(['ok'=>true,'result'=>$result],JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE);
            }catch(InvalidArgumentException|JsonException $e){http_response_code(400);echo json_encode(['ok'=>false,'error'=>'Revisión inválida o modificada. Recarga la página.']);}
            catch(Throwable $e){http_response_code(503);echo json_encode(['ok'=>false,'error'=>'Alertas no disponibles o sincronización en curso.']);}
            exit;
        }
        if ($action==='supplier_receipts') {
            if(!$isManager){http_response_code(403);echo json_encode(['ok'=>false,'error'=>'Acceso denegado.']);exit;}
            if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
            require_once __DIR__.'/src/Services/Inventory/ReceiptTrace.php';
            require_once __DIR__.'/src/Services/Inventory/SupplierReceiptSummary.php';
            try{
                $raw=file_get_contents('php://input',false,null,0,524289);
                if(!is_string($raw)||strlen($raw)>524288)throw new InvalidArgumentException();
                $q=json_decode($raw,true,32,JSON_THROW_ON_ERROR);
                if(!is_array($q['orders']??null))throw new InvalidArgumentException();
                $scope=$q['scope']??null;
                if($scope!==null&&!is_array($scope))throw new InvalidArgumentException();
                require_once __DIR__.'/src/Services/IntercompanyExclusions.php';
                $excluded=(new IntercompanyExclusions(__DIR__.'/data'))->names();
                if($scope!==null&&empty($statusConfigMgr->getConfig()['po_included']['Orden de compra']))$scope=null;
                require_once __DIR__.'/src/Services/Reports/ReceiptProjectionReader.php';
                $result=SupplierReceiptSummary::stream(ReceiptProjectionReader::rows(__DIR__.'/data',$currentUser,true),$q['orders'],$scope,$excluded);
                echo json_encode(['ok'=>true,'result'=>$result],JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);
            }catch(InvalidArgumentException|JsonException $e){http_response_code(400);echo json_encode(['ok'=>false,'error'=>'Selección inválida.']);}
            catch(Throwable $e){http_response_code(503);echo json_encode(['ok'=>false,'error'=>'Recepciones no disponibles.']);}
            exit;
        }
        if ($action==='receipt_trace') {
            require_once __DIR__.'/src/Services/Inventory/ReceiptTrace.php';
            if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
            try{
                $mode=$_GET['mode']??'';$value=$_GET['value']??'';$offset=filter_var($_GET['offset']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
                if(!is_string($mode)||!is_string($value)||$offset===false)throw new InvalidArgumentException();
                require_once __DIR__.'/src/Services/Reports/ReceiptProjectionReader.php';
                $result=ReceiptTrace::stream(ReceiptProjectionReader::rows(__DIR__.'/data',$currentUser,$mode==='order'),$mode,$value,$offset);
                echo json_encode(['ok'=>true,'result'=>$result],JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);
            }catch(InvalidArgumentException|DomainException $e){http_response_code(400);echo json_encode(['ok'=>false,'error'=>'Consulta documental inválida o ambigua.']);}
            catch(Throwable $e){http_response_code(503);echo json_encode(['ok'=>false,'error'=>'Recepciones no disponibles.']);}
            exit;
        }
        if ($action==='receipts_query') {
            require_once __DIR__.'/src/Services/Inventory/ReceiptDashboard.php';
            if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
            try {
                $body=file_get_contents('php://input',false,null,0,65537);
                if(!is_string($body)||strlen($body)>65536)throw new InvalidArgumentException();
                $q=json_decode($body,true,32,JSON_THROW_ON_ERROR);
                if(!is_array($q)||array_is_list($q))throw new InvalidArgumentException();
                echo json_encode(['ok'=>true,'result'=>ReceiptDashboard::query(__DIR__.'/data',$q,$currentUser)],JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);
            }catch(InvalidArgumentException|JsonException $e){http_response_code(400);echo json_encode(['ok'=>false,'error'=>'Filtros inválidos.']);}
            catch(Throwable $e){http_response_code(503);error_log('Receipt dashboard: '.get_class($e));echo json_encode(['ok'=>false,'error'=>'Recepciones no disponibles. Verifica la sincronización.']);}
            exit;
        }
        if ($action==='inventory_discovery') {
            if (!$isManager) { http_response_code(403);echo json_encode(['ok'=>false,'error'=>'Acceso denegado.']);exit; }
            $model=$_POST['model']??null;
            if (!is_string($model)) {http_response_code(400);echo json_encode(['ok'=>false,'error'=>'Modelo inválido.']);exit;}
            if (session_status()===PHP_SESSION_ACTIVE) session_write_close();
            try {
                $result=$odooConnector->inspectInventory($model);
                echo json_encode(['ok'=>true,'result'=>$result],JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);
            } catch (InvalidArgumentException $e) {
                http_response_code(400);echo json_encode(['ok'=>false,'error'=>'Modelo no permitido.']);
            } catch (Throwable $e) {
                http_response_code(503);echo json_encode(['ok'=>false,'error'=>'No se pudo consultar el modelo. Verifica conexión y permisos de lectura de Odoo.']);
            }
            exit;
        }
        if (in_array($action,['report_query','report_options','report_export','report_designs'],true)) {
            require_once __DIR__ . '/src/Services/Reports/ReportController.php';
            if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
            $body = file_get_contents('php://input', false, null, 0, 65537);
            if ($action==='report_designs') {
                require_once __DIR__.'/src/Services/Reports/ReportDesignStore.php';
                try {
                    if (!is_string($body)||strlen($body)>65536) throw new InvalidArgumentException();
                    $input=json_decode($body,true,32,JSON_THROW_ON_ERROR);
                    if (!is_array($input)||array_is_list($input)) throw new InvalidArgumentException();
                    $result=['ok'=>true,'result'=>(new ReportDesignStore(__DIR__.'/data'))->handle($currentUser,$input)];
                    $status=200;
                } catch (InvalidArgumentException|JsonException $e) {
                    $status=400;$result=['ok'=>false,'error'=>'Diseño o solicitud inválidos.'];
                }
            } else {
                $repository=new CacheRepository(__DIR__.'/data/cache.json', __DIR__.'/data/details_cache.json');
                [$status,$result]=ReportController::preview($currentUser,$body,fn()=>$repository->readRelational(),$action==='report_options',fn()=>$repository->readReportOwners(),$action==='report_export',function()use($currentUser){require_once __DIR__.'/src/Services/Reports/ReceiptProjectionReader.php';return ReceiptProjectionReader::rows(__DIR__.'/data',$currentUser);});
            }
            http_response_code($status);
            echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
            exit;
        }
        if ($action === 'detail') {
            $type = $_GET['type'] ?? '';
            $id   = $_GET['id'] ?? '';
            if (!in_array($type, ['sol','oc'], true) || !is_string($id) || strlen($id) > 128) {
                http_response_code(400);
                echo json_encode(['ok'=>false,'error'=>'Documento inválido.']);
                exit;
            }

            $detail=$processor->getDocumentDetail($type,$id,$allowedBuyers,$currentUser);
            if($type==='oc'&&$isManager&&empty($detail['found'])){
                if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
                try{$detail=$odooConnector->getReceiptOrderDetail($id,$currentUser);}
                catch(Throwable $e){error_log('OC on demand: '.get_class($e));$detail=['found'=>false,'error'=>'No fue posible recuperar la OC directamente de Odoo.'];}
            }
            if($type==='oc'&&$isManager&&!empty($detail['found'])&&($detail['source']??'')!=='odoo_on_demand'){
                $missing=false;
                foreach($detail['detail']['lineas']??[] as $line)if(!array_key_exists('cantidad_recibida',$line)||$line['cantidad_recibida']===null){$missing=true;break;}
                if($missing){
                    if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
                    try{$fresh=$odooConnector->getReceiptOrderDetail($id,$currentUser);if(!empty($fresh['found'])&&isset($fresh['detail']['lineas'])){$detail['detail']=$fresh['detail'];$detail['lines_source']='odoo_on_demand';}}
                    catch(Throwable $e){error_log('OC quantities: '.get_class($e));}
                }
            }
            echo json_encode($detail,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
            exit;
        }

        if (in_array($action,['document_history','document_attachment'],true)) {
            require_once __DIR__ . '/src/Services/OdooChatterService.php';
            $type = $_POST['type'] ?? '';
            $id = $_POST['id'] ?? '';
            $before = filter_var($_POST['before'] ?? 0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
            if (!in_array($type,['sol','oc'],true) || !is_string($id) || trim($id)==='' || strlen($id)>128 || $before===false) {
                http_response_code(400);
                echo json_encode(['ok'=>false,'error'=>'Consulta inválida.']);
                exit;
            }
            $message=$attachment=null;
            if ($action==='document_attachment') {
                $message=filter_var($_POST['message']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                $attachment=filter_var($_POST['attachment']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                if ($message===false||$attachment===false) {
                    http_response_code(400);echo json_encode(['ok'=>false,'error'=>'Adjunto inválido.']);exit;
                }
            }
            $detail=$processor->getDocumentDetail($type,$id,$allowedBuyers,$currentUser);
            $name=OdooChatterService::authorizedName($detail,$type);
            if($name===null)$name=OdooChatterService::directOrderName($currentUser,$type,$id);
            if ($name===null) {
                http_response_code(403);
                echo json_encode(['ok'=>false,'error'=>'Documento no disponible.']);
                exit;
            }
            if (session_status()===PHP_SESSION_ACTIVE) session_write_close();
            try {
                echo json_encode($odooConnector->getDocumentHistory($type,$name,$before,$message,$attachment),JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);
            } catch (Throwable $e) {
                http_response_code(502);
                echo json_encode(['ok'=>false,'error'=>'No fue posible consultar el historial en Odoo.']);
            }
            exit;
        }

        if ($action === 'firm_lines') {
            echo json_encode(
                $processor->getFirmOcLines($allowedBuyers),
                JSON_UNESCAPED_UNICODE
            );
            exit;
        }

        if ($action === 'search') {
            $q = $_GET['q'] ?? '';
            if (!is_string($q) || strlen($q) > 512) {
                http_response_code(400);
                echo json_encode(['ok'=>false,'error'=>'Consulta inválida.']);
                exit;
            }

            echo json_encode(
                $processor->searchLines($q, $allowedBuyers, true),
                JSON_UNESCAPED_UNICODE
            );
            exit;
        }

        if ($action === 'get_sol_notes') {
            $allNotes = $notesMgr->getAllNotes();
            if (!$isManager) {
                $scoped = $processor->scopePayloadForUser($processor->getProcessedData(false), $currentUser);
                $ids = array_map(static fn($id) => mb_strtoupper(trim((string)$id), 'UTF-8'), array_column($scoped['records'] ?? [], 'id'));
                $allNotes = array_intersect_key($allNotes, array_fill_keys($ids, true));
            }

            echo json_encode([
                'ok'    => true,
                'notes' => $allNotes,
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($action === 'save_sol_note') {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);

                echo json_encode([
                    'ok'    => false,
                    'error' => 'Método no permitido.',
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $rawBody = (string)file_get_contents('php://input');
            $jsonIn  = json_decode($rawBody, true);

            if (!is_array($jsonIn)) {
                $jsonIn = $_POST;
            }

            $solId   = trim((string)($jsonIn['id'] ?? ''));
            $rawNote = (string)($jsonIn['note'] ?? '');

            $res = $processor->saveSolicitationNote(
                $solId,
                $rawNote,
                $currentUser ?? []
            );

            if (empty($res['ok'])) {
                http_response_code(403);
            }

            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            exit;
        }

    } catch (Throwable $e) {
        http_response_code(503);

        echo json_encode([
            'ok'    => false,
            'error' => 'No se pudo completar la consulta.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(400);
    echo json_encode(['error' => 'Acción no válida']);
    exit;
}

// =========================================================================
// SECCIÓN 3: ACCIONES ADMINISTRATIVAS (POST · EXCLUSIVAS PARA MANAGER)
// =========================================================================
if ($route['status'] !== 200) {
    http_response_code($route['status']);
    exit('Acceso no autorizado o módulo inexistente.');
}
$activeModule = $route['module'];
if ($activeModule === null && $_SERVER['REQUEST_METHOD'] === 'GET') {
    require __DIR__ . '/views/portal/index.php';
    exit;
}
if ($activeModule === null) {
    http_response_code(400);
    exit('Selecciona una aplicación.');
}
$uploadFeedback    = null;
$userAdminFeedback = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';
    if ($postAction !== '' && !in_array($postAction, ['upload_excel_files', 'upload_odoo_files'], true)) {
        $status = ActionRouter::authorize($currentUser, $postAction, 'POST', $_POST['_csrf'] ?? null);
        if ($status !== 200) {
            http_response_code($status);
            exit('Solicitud no autorizada.');
        }
    }

    if (in_array($postAction, ['sync_odoo_api','rebuild_odoo_api'], true)) {
        if (!$isManager) {
            $uploadFeedback = [
                'ok'      => false,
                'message' => 'Acceso denegado: solo el Manager puede sincronizar Odoo.',
            ];
        } else {
            try {
                $syncResult = $odooConnector->syncFromOdoo($postAction === 'rebuild_odoo_api');

                $uploadFeedback = [
                    'ok'      => !empty($syncResult['ok']) && !empty($syncResult['receipts']['ok']),
                    'message' => $syncResult['message'],
                ];
            } catch (Throwable $e) {
                $uploadFeedback = [
                    'ok'      => false,
                    'message' => 'No se completó la sincronización. Consulta el estado de las publicaciones y reintenta.',
                ];
            }
        }

        $userAdminFeedback = $uploadFeedback + ['tab'=>'sync'];
    } elseif (in_array($postAction,['sync_receipts','rebuild_receipts'],true)) {
        try {
            $r=$isManager?$odooConnector->syncReceipts($postAction==='rebuild_receipts'):['ok'=>false,'message'=>'Acceso denegado.'];
            $userAdminFeedback=['ok'=>$r['ok'],'message'=>$r['message'],'tab'=>'sync'];
        } catch(Throwable $e) {
            $userAdminFeedback=['ok'=>false,'message'=>'No se pudo iniciar la sincronización de recepciones.','tab'=>'sync'];
        }
    } elseif (in_array(
        $postAction,
        ['upload_excel_files', 'upload_odoo_files'],
        true
    )) {
        $uploadFeedback = [
            'ok'      => false,
            'message' => 'La carga manual está deshabilitada. Utiliza la sincronización de Odoo.',
        ];

    } elseif ($postAction === 'save_user') {
        if (!$isManager) {
            $userAdminFeedback = [
                'ok'      => false,
                'message' => 'Acceso denegado.',
                'tab'     => 'users',
            ];
        } else {
            $input = $_POST;
            if (($input['modules_present'] ?? '') === '1' && !array_key_exists('modules', $input)) $input['modules'] = [];
            $userAdminFeedback = $auth->saveUser($input);
            $userAdminFeedback['tab'] = 'users';
        }

    } elseif ($postAction === 'delete_user') {
        if (!$isManager) {
            $userAdminFeedback = [
                'ok'      => false,
                'message' => 'Acceso denegado.',
                'tab'     => 'users',
            ];
        } else {
            $userAdminFeedback = $auth->deleteUser(
                (string)($_POST['username'] ?? '')
            );
            $userAdminFeedback['tab'] = 'users';
        }

    } elseif ($postAction === 'save_sync_config') {
        if (!$isManager) {
            $userAdminFeedback = [
                'ok'      => false,
                'message' => 'Acceso denegado.',
                'tab'     => 'dates',
            ];
        } else {
            $userAdminFeedback = $odooConnector->saveSyncConfig($_POST);
            $userAdminFeedback['tab'] = 'dates';
        }

    } elseif ($postAction === 'save_authorization_rules') {
        try {
            $userAdminFeedback = $isManager ? $odooConnector->saveAuthorizationRules($_POST) : ['ok'=>false,'message'=>'Acceso denegado.'];
        } catch (Throwable $e) {
            $userAdminFeedback = ['ok'=>false,'message'=>'No se pudo guardar la regla: '.$e->getMessage()];
        }
        $userAdminFeedback['tab']='authorization';
    } elseif ($postAction === 'save_intercompany') {
        try {
            if (!$isManager) throw new RuntimeException('Acceso denegado');
            $services['intercompany']->save($_POST['excluded_json'] ?? null, $processor->getProcessedData(false));
            $userAdminFeedback = ['ok'=>true,'message'=>'Exclusiones guardadas.'];
        } catch (Throwable $e) {
            $userAdminFeedback = ['ok'=>false,'message'=>'No se pudieron guardar las exclusiones. Revisa la configuración y vuelve a intentar.'];
        }
        $userAdminFeedback['tab'] = 'intercompany';
    } elseif ($postAction === 'save_status_config') {
        if (!$isManager) {
            $userAdminFeedback = [
                'ok'      => false,
                'message' => 'Acceso denegado.',
                'tab'     => 'statuses',
            ];
        } else {
            $userAdminFeedback = $statusConfigMgr->saveConfig($_POST);
            $userAdminFeedback['tab'] = 'statuses';
        }
    }
}

// =========================================================================
// SECCIÓN 4: CARGA DE DATOS, FILTRADO RBAC Y VERSIONADO DE ASSETS
// =========================================================================

try {
    // Las consultas ordinarias no solicitan reconstrucciones forzadas.
    // La actualización de datos corresponde a la integración con Odoo.
    $rawPayload = in_array($activeModule,['reports','receipts','alerts'],true) ? [] : $processor->getProcessedData(false, in_array($activeModule, ['cycle','spend','supplier'], true));

    $allOdooBuyers = $rawPayload['filters']['compradores'] ?? [];

    $payload = $services['modulePayload']->build($rawPayload, $currentUser, $activeModule);

} catch (Throwable $e) {
    $payload = [
        'cutoff_date' => 'No disponible',
        'filters' => [
            'meses'        => [],
            'sociedades'   => [],
            'compradores'  => [],
            'proveedores'  => [],
            'solicitantes' => [],
        ],
        'oc_stats'          => [],
        'records'           => [],
        'oc_records'        => [],
        'spend_records'     => [],
        'team_avg_by_month' => ['ALL' => []],
        'user_context'      => [
            'role'           => $currentUser['role'] ?? 'buyer',
            'username'       => $currentUser['username'] ?? '',
            'display_name'   => $currentUser['display_name'] ?? '',
            'allowed_buyers' => $allowedBuyers ?? [],
        ],
    ];

    $allOdooBuyers = [];

    if ($uploadFeedback === null) {
        $uploadFeedback = [
            'ok'      => false,
            'message' => $e->getMessage(),
        ];
    }
}

if (in_array($activeModule, ['config','reports','receipts','alerts'], true)) $payload = ['user_context'=>['role'=>$currentUser['role'], 'username'=>$currentUser['username'], 'display_name'=>$currentUser['display_name'], 'allowed_buyers'=>[]]];
$allUsersList   = $isManager && $activeModule === 'config' ? $auth->getAllUsers() : [];
$odooConfigured = $odooConnector->isConfigured();
$odooSyncInfo   = $odooConnector->getLastSyncInfo();
$syncConfig     = $isManager && $activeModule === 'config' ? $odooConnector->getSyncConfig() : [];
$statusConfig   = $isManager && $activeModule === 'config' ? $statusConfigMgr->getConfig() : [];

$intercompanyCatalog = []; $intercompanyExcluded = []; $intercompanyError = false;
if ($isManager && $activeModule === 'config') {
    try {
        $intercompanyCatalog = $services['intercompany']->catalog($rawPayload ?? []);
        $intercompanyExcluded = $services['intercompany']->names();
    } catch (Throwable $e) { $intercompanyError = true; }
}

$assetFiles = [
    __DIR__ . '/assets/css/app.css',
    __DIR__ . '/assets/js/app.js',
    __DIR__ . '/assets/js/report_builder.js',
    __DIR__ . '/assets/js/module_receipts.js',
    __DIR__ . '/assets/js/alert_pdf.js',
    __DIR__ . '/assets/js/alert_order_detail.js',
    __DIR__ . '/assets/js/module_alerts.js',
    __DIR__ . '/assets/js/monthly_price_audit.js',
    __DIR__ . '/assets/js/receipt_presentation.js',
    __DIR__ . '/views/components/receipt_detail.php',
    __DIR__ . '/assets/js/config.js',
    __DIR__ . '/assets/js/export.js',
    __DIR__ . '/assets/js/modals.js',
    __DIR__ . '/assets/js/document_history.js',
    __DIR__ . '/assets/js/cycle_rejections.js',
    __DIR__ . '/assets/js/rejection_audit.js',
    __DIR__ . '/assets/js/module_cycle.js',
    __DIR__ . '/assets/js/product_spend.js',
    __DIR__ . '/assets/js/product_spend_view.js',
    __DIR__ . '/assets/js/module_spend.js',
    __DIR__ . '/assets/js/module_supplier.js',
    __DIR__ . '/assets/js/supplier_receipts.js',
    __DIR__ . '/assets/js/supplier_picker.js',
];

$assetVer = 1;

foreach ($assetFiles as $af) {
    if (file_exists($af)) {
        $assetVer = max($assetVer, (int)filemtime($af));
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Compras Cresta · Control de Compras y Proveedores</title>

    <!-- Configuración Progressive Web App (PWA) -->
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#1B2A4A">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Compras">

    <link rel="icon" type="image/png" sizes="192x192" href="assets/pwa/icon-192.png">
    <link rel="apple-touch-icon" href="assets/pwa/icon-192.png">

    <script>
        if (localStorage.getItem('cresta_dashboard_theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>

    <script src="https://cdn.tailwindcss.com"></script>

    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: [
                            'Verdana',
                            'Geneva',
                            'Tahoma',
                            'sans-serif'
                        ],
                    },
                    colors: {
                        cresta: {
                            navy:  '#1B2A4A',
                            blue:  '#264073',
                            red:   '#C8102E',
                            slate: '#F4F6F9',
                            ink:   '#0F172A'
                        }
                    }
                }
            }
        }
    </script>

    <?php if ($activeModule !== 'config'): ?><script src="https://cdn.jsdelivr.net/npm/apexcharts"></script><?php endif; ?>
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>

    <link rel="stylesheet" href="assets/css/app.css?v=<?= $assetVer ?>">
</head>

<body class="bg-cresta-slate text-cresta-ink dark:bg-gray-950 dark:text-gray-100 antialiased min-h-screen flex flex-col">

    <?php require __DIR__ . '/views/header.php'; ?>
    <?php if ($activeModule !== 'config' && !empty($uploadFeedback) && empty($uploadFeedback['ok'])): ?>
        <p role="alert" class="p-4 text-cresta-red font-bold">No fue posible cargar o actualizar la información sincronizada. Verifica el estado de la caché.</p>
    <?php endif; ?>

    <?php
    if ($activeModule === 'reports') {
        require __DIR__ . '/views/tab_reports.php';
    } elseif ($activeModule === 'alerts') {
        require __DIR__.'/views/tab_alerts.php';
    } elseif ($activeModule === 'receipts') {
        require __DIR__.'/views/tab_receipts.php';
    } elseif ($activeModule !== 'config') {
    $view = ['cycle'=>'tab_cycle.php','spend'=>'tab_spend.php','supplier'=>'tab_supplier.php'][$activeModule];
    require __DIR__ . '/views/' . $view;
    }
    ?>

    <?php require __DIR__ . '/views/modals.php'; ?>

    <?php if ($activeModule === 'config' && $isManager): ?>
        <?php require __DIR__ . '/views/admin_users.php'; ?>
    <?php endif; ?>

    <footer class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 mt-6 border-t border-slate-200 dark:border-gray-800 text-xs text-slate-500 dark:text-gray-400 flex flex-col sm:flex-row justify-between gap-2 w-full">

        <span>Grupo Cresta · Gerencia de Compras y Suministros</span>

        <span>
            Corte al <?= htmlspecialchars((string)($payload['cutoff_date'] ?? '—')) ?>
            · Todos los derechos reservados · Powered by
            <a href="https://mksbox.com"
               target="_blank"
               rel="noopener noreferrer"
               class="font-semibold text-cresta-navy dark:text-indigo-400 hover:underline">mksbox.com</a>
        </span>

    </footer>

    <script>
        const CRESTA_ALLOWED_MODULES = <?= json_encode($auth->getAllowedModules()) ?>;
        const CRESTA_MODULE = <?= json_encode($activeModule) ?>;
        const CRESTA_CAN_EDIT_NOTES = <?= json_encode($auth->canAccessModule('cycle')) ?>;
        const CRESTA_CSRF = <?= json_encode(CsrfProtection::token()) ?>;
        const RAW_DATA = <?= json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    </script>

    <script src="assets/js/app.js?v=<?= $assetVer ?>"></script>
    <script src="assets/js/export.js?v=<?= $assetVer ?>"></script>
    <script src="assets/js/document_history.js?v=<?= $assetVer ?>"></script>
    <script src="assets/js/modals.js?v=<?= $assetVer ?>"></script>
    <?php if ($activeModule === 'cycle'): ?><script src="assets/js/cycle_rejections.js?v=<?= $assetVer ?>"></script><script src="assets/js/rejection_audit.js?v=<?= $assetVer ?>"></script><script src="assets/js/module_cycle.js?v=<?= $assetVer ?>"></script><?php endif; ?>
    <?php if ($activeModule === 'spend'): ?><script src="assets/js/product_spend.js?v=<?= $assetVer ?>"></script><script src="assets/js/product_spend_view.js?v=<?= $assetVer ?>"></script><script src="assets/js/module_spend.js?v=<?= $assetVer ?>"></script><?php endif; ?>
    <?php if ($activeModule === 'supplier'): ?><script src="assets/js/supplier_receipts.js?v=<?= $assetVer ?>"></script><script src="assets/js/module_supplier.js?v=<?= $assetVer ?>"></script><?php endif; ?>
    <?php if ($activeModule === 'receipts'): ?><script src="assets/js/receipt_presentation.js?v=<?= $assetVer ?>" defer></script><script src="assets/js/module_receipts.js?v=<?= $assetVer ?>" defer></script><?php endif; ?>
    <?php if ($activeModule === 'alerts'): ?><script src="assets/js/alert_order_detail.js?v=<?= $assetVer ?>" defer></script><script src="assets/js/alert_pdf.js?v=<?= $assetVer ?>" defer></script><script src="assets/js/module_alerts.js?v=<?= $assetVer ?>" defer></script><script src="assets/js/monthly_price_audit.js?v=<?= $assetVer ?>" defer></script><?php endif; ?>
    <?php if ($activeModule === 'reports'): ?><script src="assets/js/report_builder.js?v=<?= $assetVer ?>" defer></script><?php endif; ?>
    <?php if (in_array($activeModule, ['cycle','spend','supplier'], true)): ?><script src="assets/js/supplier_picker.js?v=<?= $assetVer ?>"></script><?php endif; ?>

    <!-- =================================================================
         SECCIÓN 5: ARRANQUE AUTOMÁTICO DEL DASHBOARD Y REGISTRO PWA
         ================================================================= -->
    <script>
        (function bootCrestaDashboard() {
            const start = () => {
                if (typeof initFilters === 'function') {
                    const yearSel = document.getElementById('filterYear');

                    if (yearSel && yearSel.options.length === 0) {
                        initFilters();
                        restoreModuleFilters();
                        if (typeof initSearchableFilters === 'function') initSearchableFilters();
                    }
                }

                if (['config','reports','receipts','alerts'].includes(CRESTA_MODULE)) { initTheme(); return; }
                if (typeof renderDashboard === 'function') {
                    initTheme();
                    if (['cycle', 'spend', 'supplier'].includes(CRESTA_MODULE)) {
                        setMainTab(CRESTA_MODULE);
                    } else {
                        renderDashboard();
                        if (CRESTA_MODULE === 'config' && typeof openAdminUsersModal === 'function') openAdminUsersModal();
                    }
                }
            };

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', start);
            } else {
                start();
            }

            if ('serviceWorker' in navigator) {
                window.addEventListener('load', () => {
                    navigator.serviceWorker.register('./sw.js').catch(() => {});
                });
            }
        })();
    </script>

</body>
</html>

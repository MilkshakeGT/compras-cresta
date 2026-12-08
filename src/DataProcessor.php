<?php
declare(strict_types=1);

require_once __DIR__ . '/Services/ProductLineMetadata.php';

require_once __DIR__ . '/CacheRepository.php';
require_once __DIR__ . '/StatusConfig.php';
require_once __DIR__ . '/SolNotesManager.php';
require_once __DIR__ . '/Services/IntercompanyExclusions.php';

// =========================================================================
// SECCIÓN 1: PROCESADOR DE DATOS, REGLAS DE ESTATUS Y BLINDAJE CONTRA RECHAZADAS
// =========================================================================
class DataProcessor
{
    private CacheRepository $cacheRepository;
    private StatusConfig $statusConfigMgr;
    private SolNotesManager $notesMgr;
    private IntercompanyExclusions $intercompany;

    // Aprobadores retirados / inactivos que distorsionan el ranking operativo
    private array $excludedApprovers = [
        'maria isabel',
        'maría isabel',
    ];

    public function __construct(string $excelPath, string $cachePath)
    {
        date_default_timezone_set('America/Guatemala');

        // Se conserva la firma histórica para los consumidores existentes.
        $dataDir = dirname($cachePath);
        $this->cacheRepository = new CacheRepository($cachePath, $dataDir . '/details_cache.json');
        $this->statusConfigMgr  = new StatusConfig($dataDir);
        $this->notesMgr         = new SolNotesManager($dataDir);
        $this->intercompany = new IntercompanyExclusions($dataDir);
    }

    // =========================================================================
    // SECCIÓN 2: REGLAS DE ESTATUS, EXCLUSIÓN DE RECHAZADAS Y DUALIDAD ERP
    // =========================================================================
    private function isPrStatusIncluded(string $estadoSol, array $prIncluded): bool
    {
        $st = trim($estadoSol);
        if ($st === '') {
            return false;
        }

        $low = mb_strtolower($st);
        if (in_array($low, ['rechazado', 'rechazada', 'rejected'], true)) {
            return false;
        }

        if (array_key_exists($st, $prIncluded)) {
            return !empty($prIncluded[$st]);
        }
        foreach ($prIncluded as $k => $v) {
            if (mb_strtolower((string)$k) === $low) {
                return !empty($v);
            }
        }
        return true;
    }

    private function isPoStatusIncluded(string $estadoOc, array $poIncluded): bool
    {
        $st = trim($estadoOc);
        if ($st === '') {
            return false;
        }
        if (array_key_exists($st, $poIncluded)) {
            return !empty($poIncluded[$st]);
        }
        foreach ($poIncluded as $k => $v) {
            if (mb_strtolower((string)$k) === mb_strtolower($st)) {
                return !empty($v);
            }
        }
        return true;
    }

    private function isRejectedPrStatus(string $estadoSol): bool
    {
        $low = mb_strtolower(trim($estadoSol));
        return in_array($low, ['rechazado', 'rechazada', 'rejected'], true);
    }

    private function isDraftPrStatus(string $estadoSol): bool
    {
        $low = mb_strtolower(trim($estadoSol));
        return in_array($low, ['borrador', 'draft'], true);
    }

    /**
     * Toda solicitud marcada como "hecho" / "done" que no llegó a SAP
     * (tenga o no RFQ/OC en Odoo) se considera cierre administrativo/dualidad ERP
     * y no debe contar como rezago abierto pendiente de SAP ni castigar SLA.
     */
    private function isLegacyDoneWithoutSap(array $rec): bool
    {
        $solStLow = mb_strtolower(trim((string)($rec['estado_sol'] ?? '')));
        $isDonePr = in_array($solStLow, ['hecho', 'done'], true);
        $hasOcSap = !empty($rec['tiene_oc_sap']) || trim((string)($rec['f_creacion_sap'] ?? '')) !== '';

        return $isDonePr && !$hasOcSap;
    }

    private function matchesPettyCashProvider(string $provNorm, array $buyerNamesNorm, array $pettyAliasesNorm): bool
    {
        if ($provNorm === '' || $provNorm === 'sin proveedor') {
            return false;
        }
        if (isset($buyerNamesNorm[$provNorm])) {
            return true;
        }
        foreach ($pettyAliasesNorm as $aliasNorm) {
            if ($aliasNorm !== '' && ($provNorm === $aliasNorm || str_contains($provNorm, $aliasNorm))) {
                return true;
            }
        }
        return false;
    }

    /**
     * Aplica las reglas de estatus, detecta solicitudes de caja chica (activos + ex compradores),
     * inyecta las justificaciones breves por solicitud (sol_notes.json)
     * y garantiza que ninguna solicitud rechazada o "hecho" sin SAP aparezca en rezagos o métricas SLA.
     */
    private function applyStatusRulesToCache(array $cache, array $statusCfg): array
    {
        $prIncluded = is_array($statusCfg['pr_included'] ?? null) ? $statusCfg['pr_included'] : [];
        $poIncluded = is_array($statusCfg['po_included'] ?? null) ? $statusCfg['po_included'] : [];
        $allNotes   = $this->notesMgr->getAllNotes();

        $buyerNamesNorm = [];
        foreach (($cache['filters']['compradores'] ?? []) as $bName) {
            $norm = $this->normalizeForMatch((string)$bName);
            if ($norm !== '' && $norm !== 'sin asignar') {
                $buyerNamesNorm[$norm] = true;
            }
        }
        foreach (($cache['records'] ?? []) as $rItem) {
            $norm = $this->normalizeForMatch((string)($rItem['comprador'] ?? ''));
            if ($norm !== '' && $norm !== 'sin asignar') {
                $buyerNamesNorm[$norm] = true;
            }
        }

        $pettyAliasesNorm = [];
        foreach (($statusCfg['petty_cash_aliases'] ?? []) as $al) {
            $norm = $this->normalizeForMatch((string)$al);
            if ($norm !== '') {
                $pettyAliasesNorm[] = $norm;
            }
        }

        $activePoBySol    = [];
        $totalPoBySol     = [];
        $pettyCashPoBySol = [];
        $ocStatsByYm      = [];

        foreach (($cache['spend_records'] ?? []) as &$sr) {
            $ocSt     = (string)($sr['estado_oc'] ?? '');
            $solSt    = (string)($sr['estado_sol'] ?? '');
            $solRef   = (string)($sr['solicitud'] ?? '');
            $solKey   = mb_strtoupper(trim($solRef), 'UTF-8');
            $ym       = (string)($sr['ym'] ?? '');
            $ocStLow  = mb_strtolower(trim($ocSt));

            $provNorm    = $this->normalizeForMatch((string)($sr['proveedor'] ?? ''));
            $isCajaChica = !empty($sr['is_caja_chica']) || $this->matchesPettyCashProvider($provNorm, $buyerNamesNorm, $pettyAliasesNorm);
            $sr['is_caja_chica'] = $isCajaChica;

            // Inyectar nota de la solicitud origen en spend_records (clave normalizada)
            $noteObj = ($solKey !== '' && isset($allNotes[$solKey]) && is_array($allNotes[$solKey])) ? $allNotes[$solKey] : null;
            $sr['buyer_note'] = $noteObj ? (string)($noteObj['note'] ?? '') : '';
            $sr['note_by']    = $noteObj ? (string)($noteObj['updated_by'] ?? '') : '';
            $sr['note_at']    = $noteObj ? (string)($noteObj['updated_at'] ?? '') : '';

            $isRejectedPr   = $this->isRejectedPrStatus($solSt);
            $poIncludedFlag = $this->isPoStatusIncluded($ocSt, $poIncluded);
            $prIncludedFlag = ($solSt === '' || $solSt === 'OC Directa')
                ? true
                : (!$isRejectedPr && $this->isPrStatusIncluded($solSt, $prIncluded));

            $isCancelada = ($ocStLow === 'cancelado' || $ocStLow === 'cancelled') || !$poIncludedFlag;
            $isFirm      = in_array($ocStLow, ['orden de compra', 'para aprobar 1', 'para aprobar 2'], true)
                && $poIncludedFlag
                && $prIncludedFlag;
            $isRfq       = ($ocStLow === 'solicitud de cotización' || $ocStLow === 'solicitud de cotizacion')
                && $poIncludedFlag
                && $prIncludedFlag;

            $sr['is_cancelada'] = $isCancelada;
            $sr['is_firm']      = $isFirm;
            $sr['is_rfq']       = $isRfq;

            if ($solRef !== '') {
                $totalPoBySol[$solRef] = ($totalPoBySol[$solRef] ?? 0) + 1;
                if (!$isCancelada) {
                    $activePoBySol[$solRef] = ($activePoBySol[$solRef] ?? 0) + 1;
                    if ($isCajaChica) {
                        $pettyCashPoBySol[$solRef] = ($pettyCashPoBySol[$solRef] ?? 0) + 1;
                    }
                }
                if ($ym !== '') {
                    if (!isset($ocStatsByYm[$ym])) {
                        $ocStatsByYm[$ym] = ['total' => 0, 'canceladas' => 0];
                    }
                    $ocStatsByYm[$ym]['total']++;
                    if ($isCancelada) {
                        $ocStatsByYm[$ym]['canceladas']++;
                    }
                }
            }
        }
        unset($sr);

        $excludedSolIds = [];

        foreach (($cache['records'] ?? []) as &$rec) {
            $recId    = (string)($rec['id'] ?? '');
            $recKey   = mb_strtoupper(trim($recId), 'UTF-8');
            $solSt    = (string)($rec['estado_sol'] ?? '');
            $included = $this->isPrStatusIncluded($solSt, $prIncluded);

            // Inyectar comentario breve / justificación de la solicitud (clave normalizada)
            $noteObj = ($recKey !== '' && isset($allNotes[$recKey]) && is_array($allNotes[$recKey])) ? $allNotes[$recKey] : null;
            $rec['buyer_note'] = $noteObj ? (string)($noteObj['note'] ?? '') : '';
            $rec['note_by']    = $noteObj ? (string)($noteObj['updated_by'] ?? '') : '';
            $rec['note_at']    = $noteObj ? (string)($noteObj['updated_at'] ?? '') : '';

            $hasAnyPo      = ($totalPoBySol[$recId] ?? 0) > 0;
            $activeCount   = $activePoBySol[$recId] ?? 0;
            $hasActivePo   = $activeCount > 0;
            $allPoExcluded = $hasAnyPo && !$hasActivePo;
            $isDoneNoSap   = $this->isLegacyDoneWithoutSap($rec);

            $pettyCount = $pettyCashPoBySol[$recId] ?? 0;
            $rec['is_caja_chica'] = ($hasActivePo && $pettyCount === $activeCount);

            $isRejected = $this->isRejectedPrStatus($solSt);
            $isDraft    = $this->isDraftPrStatus($solSt);
            $isExcluded = $isRejected || (!$included) || $allPoExcluded || $isDoneNoSap;

            $rec['is_rechazada'] = $isRejected;
            $rec['is_borrador']  = $isDraft;
            $rec['excluida']     = $isExcluded;

            if ($isExcluded) {
                $rec['aprobada']      = false;
                $rec['d_comprador']   = null;
                $rec['d_to_sap']      = null;
                $rec['d_ciclo_total'] = null;
                if ($recId !== '') {
                    $excludedSolIds[$recId] = true;
                }
            }
        }
        unset($rec);

        if (!empty($excludedSolIds) && !empty($cache['oc_records'])) {
            $cache['oc_records'] = array_values(array_filter(
                $cache['oc_records'],
                fn($ocr) => !isset($excludedSolIds[(string)($ocr['solicitud'] ?? '')])
            ));
        }

        if (!empty($ocStatsByYm)) {
            $cache['oc_stats'] = $ocStatsByYm;
        }

        return $cache;
    }

    // =========================================================================
    // SECCIÓN 3: UTILIDADES DE NORMALIZACIÓN Y LIMPIEZA
    // =========================================================================
    private function isExcludedApprover(string $name): bool
    {
        $norm = mb_strtolower(trim($name));
        if ($norm === '' || $norm === 'sin asignar') {
            return true;
        }
        foreach ($this->excludedApprovers as $ex) {
            if (str_contains($norm, $ex)) {
                return true;
            }
        }
        return false;
    }

    private function normalizeForMatch(string $text): string
    {
        $s = mb_strtolower(trim($text));
        $s = strtr($s, [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
            'ä' => 'a', 'ë' => 'e', 'ï' => 'i', 'ö' => 'o', 'ü' => 'u',
            'ñ' => 'n'
        ]);
        return preg_replace('/\s+/', ' ', $s);
    }

    private function extractSkuCode(string $productText): string
    {
        $clean = trim($productText);
        if ($clean === '') {
            return '';
        }
        if (preg_match('/^\[([^\]]+)\]/', $clean, $m)) {
            return strtoupper(trim($m[1]));
        }
        return mb_strtoupper($clean);
    }

    private function buildAllowedBuyersLookup(?array $allowedBuyers): ?array
    {
        if ($allowedBuyers === null) {
            return null;
        }
        $lookup = [];
        foreach ($allowedBuyers as $b) {
            $norm = $this->normalizeForMatch((string)$b);
            if ($norm !== '') {
                $lookup[$norm] = true;
            }
        }
        return $lookup;
    }

    private function isBuyerAllowed(?array $allowedLookup, string $buyerName): bool
    {
        if ($allowedLookup === null) {
            return true;
        }
        if (empty($allowedLookup)) {
            return false;
        }
        return isset($allowedLookup[$this->normalizeForMatch($buyerName)]);
    }

    // =========================================================================
    // SECCIÓN 5: ENDPOINTS AJAX CON AISLAMIENTO POR COMPRADOR (RBAC) Y NOTAS
    // =========================================================================
    public function getDocumentDetail(string $type, string $id, ?array $allowedBuyers = null, ?array $user = null): array
    {
        $allowedLookup = $this->buildAllowedBuyersLookup($allowedBuyers);
        $id = trim($id);
        $details = $this->cacheRepository->readDetails();

        $mainCache = $this->cacheRepository->readMain();

        $cutoffDate = $mainCache['cutoff_date'] ?? date('Y-m-d');

        if ($type === 'sol') {
            $meta = null;
            $targetKey = mb_strtoupper($id, 'UTF-8');
            foreach (($mainCache['records'] ?? []) as $rec) {
                if (mb_strtoupper(trim((string)($rec['id'] ?? '')), 'UTF-8') === $targetKey) {
                    $meta = $rec;
                    break;
                }
            }

            if ($allowedLookup !== null) {
                if ($meta === null || !$this->isBuyerAllowed($allowedLookup, (string)($meta['comprador'] ?? ''))) {
                    return ['found' => false, 'error' => 'Documento no disponible para tu perfil de comprador.'];
                }
            }

            $noteObj = $this->notesMgr->getNoteForSol($id);
            if ($meta !== null) {
                $meta['buyer_note'] = $noteObj ? (string)($noteObj['note'] ?? '') : '';
                $meta['note_by']    = $noteObj ? (string)($noteObj['updated_by'] ?? '') : '';
                $meta['note_at']    = $noteObj ? (string)($noteObj['updated_at'] ?? '') : '';
            }

            $canEditNote = ($meta !== null)
                ? $this->notesMgr->canUserEditSol($user, (string)($meta['comprador'] ?? ''))
                : (($user['role'] ?? '') === 'manager');

            $lines = $details['sol'][$id] ?? [];
            return [
                'found'         => ($meta !== null || !empty($lines)),
                'type'          => 'sol',
                'id'            => $id,
                'cutoff_date'   => $cutoffDate,
                'meta'          => $meta,
                'lines'         => $lines,
                'can_edit_note' => $canEditNote,
            ];
        }

        if ($type === 'oc') {
            $meta = null;
            $targetOcKey = mb_strtoupper($id, 'UTF-8');
            foreach (($mainCache['spend_records'] ?? []) as $srec) {
                if (mb_strtoupper(trim((string)($srec['oc_odoo'] ?? '')), 'UTF-8') === $targetOcKey) {
                    $meta = $srec;
                    break;
                }
            }

            if ($allowedLookup !== null) {
                if ($meta === null || !$this->isBuyerAllowed($allowedLookup, (string)($meta['comprador'] ?? ''))) {
                    return ['found' => false, 'error' => 'Orden de compra no disponible para tu perfil de comprador.'];
                }
            }

            $solMeta = null;
            $solId = trim((string)($meta['solicitud'] ?? ''));
            if ($solId !== '') {
                $targetSolKey = mb_strtoupper($solId, 'UTF-8');
                foreach (($mainCache['records'] ?? []) as $rec) {
                    if (mb_strtoupper(trim((string)($rec['id'] ?? '')), 'UTF-8') === $targetSolKey) {
                        $solMeta = $rec;
                        break;
                    }
                }
                if ($allowedLookup !== null && ($solMeta === null || !$this->isBuyerAllowed($allowedLookup, (string)($solMeta['comprador'] ?? '')))) {
                    $solMeta = null;
                    $solId = '';
                }
                $noteObj = $solId !== '' ? $this->notesMgr->getNoteForSol($solId) : null;
                if ($solMeta !== null) {
                    $solMeta['buyer_note'] = $noteObj ? (string)($noteObj['note'] ?? '') : '';
                    $solMeta['note_by']    = $noteObj ? (string)($noteObj['updated_by'] ?? '') : '';
                    $solMeta['note_at']    = $noteObj ? (string)($noteObj['updated_at'] ?? '') : '';
                }
                if ($meta !== null) {
                    $meta['buyer_note'] = $noteObj ? (string)($noteObj['note'] ?? '') : '';
                    $meta['note_by']    = $noteObj ? (string)($noteObj['updated_by'] ?? '') : '';
                    $meta['note_at']    = $noteObj ? (string)($noteObj['updated_at'] ?? '') : '';
                }
            }

            $buyerForPerm = (string)($solMeta['comprador'] ?? ($meta['comprador'] ?? ''));
            $canEditNote  = ($solId !== '') && $this->notesMgr->canUserEditSol($user, $buyerForPerm);

            $ocInfo = $details['oc'][$id] ?? null;
            return [
                'found'         => ($meta !== null || $ocInfo !== null),
                'type'          => 'oc',
                'id'            => $id,
                'cutoff_date'   => $cutoffDate,
                'meta'          => $meta,
                'sol_meta'      => $solMeta,
                'detail'        => $ocInfo,
                'can_edit_note' => $canEditNote,
            ];
        }

        return ['found' => false, 'error' => 'Tipo de documento inválido'];
    }

    /**
     * Guarda una nota breve de 280 caracteres para una solicitud validando permisos RBAC.
     */
    public function saveSolicitationNote(string $solId, string $rawNote, array $user): array
    {
        $cleanId = trim($solId);
        if ($cleanId === '') {
            return ['ok' => false, 'error' => 'Solicitud no especificada.'];
        }

        $mainCache = $this->cacheRepository->readMain();

        $targetKey    = mb_strtoupper($cleanId, 'UTF-8');
        $solBuyerName = '';
        $found        = false;
        foreach (($mainCache['records'] ?? []) as $rec) {
            if (mb_strtoupper(trim((string)($rec['id'] ?? '')), 'UTF-8') === $targetKey) {
                $solBuyerName = (string)($rec['comprador'] ?? '');
                $found        = true;
                break;
            }
        }

        if (!$found && ($user['role'] ?? '') !== 'manager') {
            return ['ok' => false, 'error' => 'No se encontró la solicitud solicitada.'];
        }

        return $this->notesMgr->saveNote($cleanId, $rawNote, $user, $solBuyerName);
    }

    public function searchLines(string $rawQuery, ?array $allowedBuyers = null, bool $documents = false): array
    {
        $allowedLookup = $this->buildAllowedBuyersLookup($allowedBuyers);
        $qTrim = trim($rawQuery);
        if (mb_strlen($qTrim) < 2) {
            return ['query' => $qTrim, 'total' => 0, 'results' => []];
        }

        $normQuery = $this->normalizeForMatch($qTrim);
        $tokens = array_values(array_filter(explode(' ', $normQuery), fn($t) => $t !== ''));

        $matchesTokens = function (string $haystack) use ($tokens): bool {
            $normHay = $this->normalizeForMatch($haystack);
            foreach ($tokens as $tok) {
                if (!str_contains($normHay, $tok)) {
                    return false;
                }
            }
            return true;
        };

        $details = $this->cacheRepository->readDetails();
        $mainCache = $this->cacheRepository->readMain();
        require_once __DIR__ . '/Core/DocumentResolver.php';
        $exact = DocumentResolver::resolve($qTrim, $mainCache, $details,
            fn(?array $record): bool => $allowedLookup === null ||
                ($record !== null && $this->isBuyerAllowed($allowedLookup, (string)($record['comprador'] ?? '')))
        );
        if ($exact !== [] && !$documents) {
            return ['query'=>$qTrim, 'total'=>0, 'results'=>[], 'exact_documents'=>$exact];
        }
        $allNotes = $this->notesMgr->getAllNotes();

        $solMetaMap = [];
        foreach (($mainCache['records'] ?? []) as $rec) {
            $id = $rec['id'] ?? '';
            if ($id !== '') {
                $solMetaMap[$id] = $rec;
            }
        }

        $ocMetaMap = [];
        foreach (($mainCache['spend_records'] ?? []) as $srec) {
            $ocId = $srec['oc_odoo'] ?? '';
            if ($ocId !== '') {
                $ocMetaMap[$ocId] = $srec;
            }
        }

        $results = [];
        $maxResults = $documents ? PHP_INT_MAX : 400;

        foreach (($details['sol'] ?? []) as $solId => $lines) {
            $meta = $solMetaMap[$solId] ?? null;
            if ($allowedLookup !== null) {
                if ($meta === null || !$this->isBuyerAllowed($allowedLookup, (string)($meta['comprador'] ?? ''))) {
                    continue;
                }
            }

            $solKey      = mb_strtoupper(trim((string)$solId), 'UTF-8');
            $fecha       = $meta['fecha'] ?? '';
            $sociedad    = $meta['sociedad'] ?? 'Sin sociedad';
            $comprador   = $meta['comprador'] ?? 'Sin asignar';
            $solicitante = $meta['solicitado_por'] ?? 'Sin solicitante';
            $ocVinculada = $meta['oc_odoo'] ?? '';
            $estado      = $meta['estado_sol'] ?? '';
            $buyerNote   = ($solKey !== '' && isset($allNotes[$solKey]['note'])) ? (string)$allNotes[$solKey]['note'] : '';

            foreach ($lines as $ln) {
                $prod = (string)($ln['producto'] ?? '');
                $searchHaystack = "{$solId} {$prod} {$ocVinculada} {$buyerNote} {$comprador} {$solicitante} {$sociedad}";

                if ($matchesTokens($searchHaystack)) {
                    $results[] = [
                        'doc_type'    => 'sol',
                        'doc_id'      => (string)$solId,
                        'related_doc' => (string)$ocVinculada,
                        'fecha'       => (string)$fecha,
                        'sociedad'    => (string)$sociedad,
                        'comprador'   => (string)$comprador,
                        'solicitante' => (string)$solicitante,
                        'proveedor'   => '',
                        'sku'         => $this->extractSkuCode($prod),
                        'producto'    => $prod,
                        'cantidad'    => (float)($ln['cantidad'] ?? 0),
                        'divisa'      => '',
                        'pu'          => null,
                        'total'       => null,
                        'estado'      => (string)$estado,
                        'buyer_note'  => $buyerNote,
                    ];

                    if ($documents) break;
                    if (count($results) >= $maxResults) {
                        break 2;
                    }
                }
            }
        }

        if (count($results) < $maxResults) {
            foreach (($details['oc'] ?? []) as $ocId => $ocInfo) {
                $meta = $ocMetaMap[$ocId] ?? null;
                if ($allowedLookup !== null) {
                    if ($meta === null || !$this->isBuyerAllowed($allowedLookup, (string)($meta['comprador'] ?? ''))) {
                        continue;
                    }
                }

                $fecha        = $meta['fecha'] ?? '';
                $sociedad     = $meta['sociedad'] ?? 'Sin sociedad';
                $comprador    = $meta['comprador'] ?? 'Sin asignar';
                $solicitante  = $meta['solicitado_por'] ?? 'Sin solicitante';
                $solVinculada = (string)($meta['solicitud'] ?? '');
                $solVincKey   = mb_strtoupper(trim($solVinculada), 'UTF-8');
                $prov         = trim((string)($meta['proveedor'] ?? ($ocInfo['proveedor'] ?? 'Sin proveedor')));
                $divisa       = strtoupper(trim((string)($meta['divisa'] ?? ($ocInfo['divisa'] ?? 'GTQ'))));
                $estado       = $meta['estado_oc'] ?? '';
                $ocSap        = $meta['oc_sap'] ?? '';
                $buyerNote    = ($solVincKey !== '' && isset($allNotes[$solVincKey]['note']))
                    ? (string)$allNotes[$solVincKey]['note']
                    : '';

                foreach (($ocInfo['lineas'] ?? []) as $ln) {
                    $prod = (string)($ln['producto'] ?? '');
                    $searchHaystack = "{$ocId} {$ocSap} {$solVinculada} {$prod} {$prov} {$buyerNote} {$comprador} {$solicitante} {$sociedad}";

                    if ($matchesTokens($searchHaystack)) {
                        $results[] = [
                            'doc_type'    => 'oc',
                            'doc_id'      => (string)$ocId,
                            'related_doc' => $solVinculada,
                            'fecha'       => (string)$fecha,
                            'sociedad'    => (string)$sociedad,
                            'comprador'   => (string)$comprador,
                            'solicitante' => (string)$solicitante,
                            'proveedor'   => $prov,
                            'sku'         => $this->extractSkuCode($prod),
                            'producto'    => $prod,
                            'cantidad'    => (float)($ln['cantidad'] ?? 0),
                            'divisa'      => $divisa,
                            'pu'          => (float)($ln['precio_unitario'] ?? 0),
                            'total'       => (float)($ln['total'] ?? 0),
                            'estado'      => $ocSap !== '' ? "SAP {$ocSap}" : (string)$estado,
                            'buyer_note'  => $buyerNote,
                        ];

                        if ($documents) break;
                    if (count($results) >= $maxResults) {
                            break 2;
                        }
                    }
                }
            }
        }

        if ($documents) {
            $seen=[];
            foreach($results as $row)$seen[$row['doc_type'].':'.$row['doc_id']]=true;
            foreach($exact as $doc){
                $type=$doc['type'];$id=$doc['id'];
                if(isset($seen[$type.':'.$id]))continue;
                $meta=($type==='oc'?$ocMetaMap[$id]??null:$solMetaMap[$id]??null)??[];
                $results[]=['doc_type'=>$type,'doc_id'=>$id,'related_doc'=>$type==='oc'?($meta['solicitud']??''):($meta['oc_odoo']??''),'fecha'=>$meta['fecha']??'','comprador'=>$meta['comprador']??'','solicitante'=>$meta['solicitado_por']??'','sociedad'=>$meta['sociedad']??'','proveedor'=>$type==='oc'?($meta['proveedor']??''):''];
            }
        }
        return [
            'query'   => $qTrim,
            'total'   => count($results),
            'results' => $results,
            'exact_documents'=>$documents?$exact:[],
        ];
    }

    public function getFirmOcLines(?array $allowedBuyers = null): array
    {
        $allowedLookup = $this->buildAllowedBuyersLookup($allowedBuyers);
        $details = $this->cacheRepository->readDetails();
        $mainCache = IntercompanyExclusions::apply($this->cacheRepository->readMain(), $this->intercompany->names());

        $ocDetailMap = $details['oc'] ?? [];
        $firmLines = [];

        foreach (($mainCache['spend_records'] ?? []) as $srec) {
            if (empty($srec['is_firm'])) {
                continue;
            }
            if (!$this->isBuyerAllowed($allowedLookup, (string)($srec['comprador'] ?? ''))) {
                continue;
            }

            $ocId = $srec['oc_odoo'] ?? '';
            if ($ocId === '') {
                continue;
            }

            $ocInfo = $ocDetailMap[$ocId] ?? null;
            $lineas = $ocInfo['lineas'] ?? [];

            if (!empty($lineas)) {
                foreach ($lineas as $l) {
                    $firmLines[] = [
                        'oc_odoo'        => $ocId,
                        'solicitud'      => $srec['solicitud'] ?? '',
                        'ym'             => $srec['ym'] ?? '',
                        'fecha'          => $srec['fecha'] ?? '',
                        'sociedad'       => $srec['sociedad'] ?? '',
                        'comprador'      => $srec['comprador'] ?? '',
                        'solicitado_por' => $srec['solicitado_por'] ?? '',
                        'proveedor'      => $srec['proveedor'] ?? '',
                        'is_caja_chica'  => !empty($srec['is_caja_chica']),
                        'divisa'         => $srec['divisa'] ?? 'GTQ',
                        'en_sap'         => !empty($srec['en_sap']),
                        ...ProductLineMetadata::fromCache($l),
                        'producto'       => $l['producto'] ?? '(Sin descripción)',
                        'cantidad'       => (float)($l['cantidad'] ?? 0),
                        'pu'             => (float)($l['precio_unitario'] ?? 0),
                        'total'          => (float)($l['total'] ?? 0),
                    ];
                }
            } else {
                $firmLines[] = [
                    'oc_odoo'        => $ocId,
                    'solicitud'      => $srec['solicitud'] ?? '',
                    'ym'             => $srec['ym'] ?? '',
                    'fecha'          => $srec['fecha'] ?? '',
                    'sociedad'       => $srec['sociedad'] ?? '',
                    'comprador'      => $srec['comprador'] ?? '',
                    'solicitado_por' => $srec['solicitado_por'] ?? '',
                    'proveedor'      => $srec['proveedor'] ?? '',
                    'is_caja_chica'  => !empty($srec['is_caja_chica']),
                    'divisa'         => $srec['divisa'] ?? 'GTQ',
                    'en_sap'         => !empty($srec['en_sap']),
                    ...ProductLineMetadata::fromCache([]),
                    'producto'       => '(Sin detalle de línea)',
                    'cantidad'       => 1.0,
                    'pu'             => (float)($srec['monto'] ?? 0),
                    'total'          => (float)($srec['monto'] ?? 0),
                ];
            }
        }

        return [
            'count' => count($firmLines),
            'lines' => $firmLines,
        ];
    }

    // =========================================================================
    // SECCIÓN 6: AISLAMIENTO A NIVEL DE SERVIDOR PARA PERFIL COMPRADOR (RBAC)
    // =========================================================================
    public function scopePayloadForUser(array $payload, ?array $user): array
    {
        if ($user === null || ($user['role'] ?? '') === 'manager') {
            $payload['user_context'] = [
                'role'           => 'manager',
                'username'       => $user['username'] ?? '',
                'display_name'   => $user['display_name'] ?? 'Manager',
                'allowed_buyers' => [],
            ];
            return $payload;
        }

        $allowedBuyers = array_values(array_filter(array_map('strval', (array)($user['odoo_buyers'] ?? []))));
        $allowedLookup = $this->buildAllowedBuyersLookup($allowedBuyers);

        $teamBySocYm = [];
        $teamGlobalYm = [];
        foreach (($payload['records'] ?? []) as $r) {
            if (!empty($r['excluida']) || !empty($r['is_rechazada']) || empty($r['aprobada']) || empty($r['tiene_oc_odoo']) || $r['d_comprador'] === null) {
                continue;
            }
            $ym  = (string)$r['ym'];
            $soc = (string)$r['sociedad'];
            $val = (float)$r['d_comprador'];

            $teamGlobalYm[$ym]['sum'] = ($teamGlobalYm[$ym]['sum'] ?? 0.0) + $val;
            $teamGlobalYm[$ym]['cnt'] = ($teamGlobalYm[$ym]['cnt'] ?? 0) + 1;

            $teamBySocYm[$soc][$ym]['sum'] = ($teamBySocYm[$soc][$ym]['sum'] ?? 0.0) + $val;
            $teamBySocYm[$soc][$ym]['cnt'] = ($teamBySocYm[$soc][$ym]['cnt'] ?? 0) + 1;
        }

        $teamAvgMap = ['ALL' => []];
        foreach ($teamGlobalYm as $ym => $agg) {
            $teamAvgMap['ALL'][$ym] = $agg['cnt'] > 0 ? round($agg['sum'] / $agg['cnt'], 1) : null;
        }
        foreach ($teamBySocYm as $soc => $byYm) {
            $teamAvgMap[$soc] = [];
            foreach ($byYm as $ym => $agg) {
                $teamAvgMap[$soc][$ym] = $agg['cnt'] > 0 ? round($agg['sum'] / $agg['cnt'], 1) : null;
            }
        }

        $scopedRecords = array_values(array_filter(
            $payload['records'] ?? [],
            fn($r) => $this->isBuyerAllowed($allowedLookup, (string)($r['comprador'] ?? ''))
        ));

        $scopedOcRecords = array_values(array_filter(
            $payload['oc_records'] ?? [],
            fn($r) => $this->isBuyerAllowed($allowedLookup, (string)($r['comprador'] ?? ''))
        ));

        $scopedSpendRecords = array_values(array_filter(
            $payload['spend_records'] ?? [],
            fn($r) => $this->isBuyerAllowed($allowedLookup, (string)($r['comprador'] ?? ''))
        ));

        $socSet   = [];
        $compSet  = [];
        $solSet   = [];
        $provSet  = [];
        $mesesSet = [];
        $scopedOcStats = [];

        foreach ($scopedRecords as $r) {
            if (!empty($r['ym'])) $mesesSet[$r['ym']] = true;
            if (!empty($r['sociedad'])) $socSet[$r['sociedad']] = true;
            if (!empty($r['comprador'])) $compSet[$r['comprador']] = true;
            if (!empty($r['solicitado_por'])) $solSet[$r['solicitado_por']] = true;
        }

        foreach ($scopedSpendRecords as $sr) {
            if (!empty($sr['ym'])) $mesesSet[$sr['ym']] = true;
            if (!empty($sr['sociedad'])) $socSet[$sr['sociedad']] = true;
            if (!empty($sr['comprador'])) $compSet[$sr['comprador']] = true;
            if (!empty($sr['solicitado_por'])) $solSet[$sr['solicitado_por']] = true;
            if (!empty($sr['proveedor']) && $sr['proveedor'] !== 'Sin proveedor') {
                $provSet[$sr['proveedor']] = true;
            }

            $ym = (string)($sr['ym'] ?? '');
            if ($ym !== '') {
                if (!isset($scopedOcStats[$ym])) {
                    $scopedOcStats[$ym] = ['total' => 0, 'canceladas' => 0];
                }
                $scopedOcStats[$ym]['total']++;
                if (!empty($sr['is_cancelada'])) {
                    $scopedOcStats[$ym]['canceladas']++;
                }
            }
        }

        foreach ($allowedBuyers as $ab) {
            $compSet[$ab] = true;
        }

        $mesesList = array_keys($mesesSet);
        $socList   = array_keys($socSet);
        $compList  = array_keys($compSet);
        $provList  = array_keys($provSet);
        $solList   = array_keys($solSet);

        sort($mesesList);
        sort($socList);
        sort($compList);
        sort($provList);
        sort($solList);

        $payload['filters'] = [
            'meses'        => $mesesList,
            'sociedades'   => $socList,
            'compradores'  => $compList,
            'proveedores'  => $provList,
            'solicitantes' => $solList,
        ];
        $payload['oc_stats']          = $scopedOcStats;
        $payload['records']           = $scopedRecords;
        $payload['oc_records']        = $scopedOcRecords;
        $payload['spend_records']     = $scopedSpendRecords;
        $payload['team_avg_by_month'] = $teamAvgMap;
        $payload['user_context']      = [
            'role'           => 'buyer',
            'username'       => $user['username'] ?? '',
            'display_name'   => $user['display_name'] ?? '',
            'allowed_buyers' => $compList,
        ];

        return $payload;
    }

    // =========================================================================
    // SECCIÓN 7: CARGA PRINCIPAL DE DATOS CON REGLAS DE ESTATUS ACTIVAS
    // =========================================================================
    public function getProcessedData(bool $forceRebuild = false, bool $analytical = false): array
    {
        // El parámetro histórico se conserva por compatibilidad; nunca escribe cachés.
        return $this->applyStatusRulesToCache(
            $analytical ? IntercompanyExclusions::apply($this->cacheRepository->readMain(), $this->intercompany->names()) : $this->cacheRepository->readMain(),
            $this->statusConfigMgr->getConfig()
        );
    }
}

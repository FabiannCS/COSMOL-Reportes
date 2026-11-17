<?php
/**
 * Parcial: Vista Agrupada por Socios (Usuarios Únicos) - Chatbot WhatsApp
 * Ubicación: app/Views/reportes/partials/tabla_socios.php
 *
 * @var array    $socios            Lista de socios paginados
 * @var array    $accionesPorSocio  Detalle de acciones indexado por socio_key
 * @var int      $desde             Índice correlativo inicial
 * @var bool     $esFiltroQrActivo  Indicador si se está auditando Pagos QR
 * @var callable $getTipoBadgeClass Función para badges de tipo de evento
 */
?>

<!-- Versión Escritorio: Tabla de Alta Densidad (≥ 768px) -->
<div class="d-none d-md-block table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead style="background-color: #f8fafc; border-bottom: 1px solid #e2e8f0;">
            <tr>
                <th class="ps-3 ps-sm-4 text-center text-secondary text-uppercase fw-semibold" style="width: 60px; font-size: 0.72rem; letter-spacing: 0.05em;">#</th>
                <th class="text-secondary text-uppercase fw-semibold" style="width: 140px; font-size: 0.72rem; letter-spacing: 0.05em;">Cód. Socio</th>
                <th class="text-secondary text-uppercase fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.05em;">Titular / Solicitante</th>
                <th class="text-center text-secondary text-uppercase fw-semibold" style="width: 150px; font-size: 0.72rem; letter-spacing: 0.05em;">Total Consultas</th>
                <th class="text-center text-secondary text-uppercase fw-semibold" style="width: 160px; font-size: 0.72rem; letter-spacing: 0.05em;">Última Actividad</th>
                <th class="text-end pe-3 pe-sm-4 text-secondary text-uppercase fw-semibold" style="width: 170px; font-size: 0.72rem; letter-spacing: 0.05em;">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($socios)): ?>
                <tr>
                    <td colspan="6" class="text-center py-5 text-secondary">
                        <p class="mb-1 fw-semibold text-dark">
                            <?= $esFiltroQrActivo ? 'No se encontraron pagos por QR registrados' : 'No se encontraron usuarios' ?>
                        </p>
                        <p class="small text-muted mb-0">No existen registros que coincidan con los criterios de filtrado aplicados.</p>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($socios as $idx => $s): ?>
                    <?php 
                    $numUsuario = $desde + $idx;
                    $sKey = $s['socio_key'];
                    $misAcciones = isset($accionesPorSocio[$sKey]) ? $accionesPorSocio[$sKey] : [];
                    $totalAcciones = count($misAcciones);
                    $collapseId = 'collapse-socio-' . $idx;
                    $codSocio = !empty($s['codigo_socio']) ? htmlspecialchars($s['codigo_socio'], ENT_QUOTES, 'UTF-8') : 'S/C';
                    $terminoBusqueda = !empty($s['codigo_socio']) ? $s['codigo_socio'] : (!empty($s['telefono']) ? $s['telefono'] : '');

                    // 1. Resumen agrupado por Tipo de Consulta
                    $conteoPorTipo = [];
                    foreach ($misAcciones as $acc) {
                        $tId = isset($acc['id_tipo']) ? (int)$acc['id_tipo'] : 0;
                        $tNom = !empty($acc['tipo']) ? $acc['tipo'] : 'General';
                        if (!isset($conteoPorTipo[$tId])) {
                            $conteoPorTipo[$tId] = [
                                'id_tipo' => $tId,
                                'nombre'  => $tNom,
                                'total'   => 0
                            ];
                        }
                        $conteoPorTipo[$tId]['total']++;
                    }
                    uasort($conteoPorTipo, function($a, $b) {
                        return $b['total'] - $a['total'];
                    });

                    // 2. Auditoría de Teléfonos Consultantes
                    $telefonosConsultantes = [];
                    foreach ($misAcciones as $acc) {
                        $tel = !empty($acc['telefono']) ? trim($acc['telefono']) : 'Sin teléfono';
                        if (!isset($telefonosConsultantes[$tel])) {
                            $telefonosConsultantes[$tel] = [
                                'telefono'     => $tel,
                                'total'        => 0,
                                'ultima_fecha' => isset($acc['fecha_consulta']) ? $acc['fecha_consulta'] : '',
                                'ultima_hora'  => isset($acc['hora_consulta']) ? $acc['hora_consulta'] : '',
                            ];
                        }
                        $telefonosConsultantes[$tel]['total']++;
                    }
                    uasort($telefonosConsultantes, function($a, $b) {
                        return $b['total'] - $a['total'];
                    });

                    $totalTelefonos = count($telefonosConsultantes);
                    $primerTelefono = !empty($telefonosConsultantes) ? reset($telefonosConsultantes) : null;

                    // 3. Límite visual de consultas recientes (10)
                    $limiteConsultas = 10;
                    $consultasAMostrar = array_slice($misAcciones, 0, $limiteConsultas);
                    ?>
                    <tr class="align-middle">
                        <td class="ps-3 ps-sm-4 text-center text-muted font-monospace small">
                            #<?= $numUsuario ?>
                        </td>
                        <td>
                            <span class="font-monospace text-secondary small">
                                <?= $codSocio ?>
                            </span>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">
                                <?= htmlspecialchars(!empty($s['nombres']) ? $s['nombres'] : 'Desconocido', ENT_QUOTES, 'UTF-8') ?>
                            </div>
                            <div class="d-flex align-items-center gap-1.5 mt-0.5">
                                <?php if ($primerTelefono && $primerTelefono['telefono'] !== 'Sin teléfono'): ?>
                                    <span class="font-monospace text-secondary small" style="font-size: 0.74rem;">
                                        <i class="bi bi-whatsapp text-success me-1"></i><?= htmlspecialchars($primerTelefono['telefono'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <?php if ($totalTelefonos > 1): ?>
                                        <span class="badge bg-light text-secondary border fw-normal" style="font-size: 0.65rem;" title="Consultado desde <?= $totalTelefonos ?> números diferentes">
                                            +<?= $totalTelefonos - 1 ?> <?= ($totalTelefonos - 1 === 1) ? 'número' : 'números' ?>
                                        </span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted small" style="font-size: 0.74rem;">—</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="text-center">
                            <span class="badge bg-light text-dark border font-monospace px-2.5 py-1">
                                <?= (int)$s['total_consultas'] ?> <?= (int)$s['total_consultas'] === 1 ? 'consulta' : 'consultas' ?>
                            </span>
                        </td>
                        <td class="text-center text-muted font-monospace small">
                            <div><?= htmlspecialchars($s['ultima_fecha'], ENT_QUOTES, 'UTF-8') ?></div>
                            <div style="font-size: 0.72rem;"><?= htmlspecialchars($s['ultima_hora'], ENT_QUOTES, 'UTF-8') ?></div>
                        </td>
                        <td class="text-end pe-3 pe-sm-4 text-nowrap">
                            <button class="btn btn-sm btn-outline-primary px-3 py-1"
                                    type="button" 
                                    data-bs-toggle="collapse" 
                                    data-bs-target="#<?= $collapseId ?>" 
                                    aria-expanded="false" 
                                    aria-controls="<?= $collapseId ?>">
                                Ver consultas (<?= (int)$s['total_consultas'] ?>)
                            </button>
                        </td>
                    </tr>

                    <!-- Fila Colapsable de Acciones del Usuario -->
                    <tr class="p-0 border-0">
                        <td colspan="6" class="p-0 border-0">
                            <div class="collapse" id="<?= $collapseId ?>">
                                <div class="p-3 bg-light border-top border-bottom" style="border-color: #e2e8f0;">
                                    <div class="card border rounded-3 shadow-sm bg-white" style="border-color: #cbd5e1;">
                                        <!-- Cabecera del Panel Colapsable -->
                                        <div class="card-header bg-white py-2 px-3 d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2 border-bottom" style="border-color: #e2e8f0;">
                                            <div class="text-dark small fw-semibold">
                                                Consultas de <?= htmlspecialchars(!empty($s['nombres']) ? $s['nombres'] : 'Titular', ENT_QUOTES, 'UTF-8') ?> (Cód. <?= $codSocio ?>)
                                            </div>
                                            <span class="badge bg-light text-secondary border fw-normal">
                                                <?= $totalAcciones > $limiteConsultas ? 'Últimas ' . count($consultasAMostrar) . ' de ' . $totalAcciones . ' consultas' : $totalAcciones . ' ' . ($totalAcciones === 1 ? 'consulta' : 'consultas') ?>
                                            </span>
                                        </div>

                                        <div class="card-body p-0">
                                            <!-- Bloque 1: Resumen de Frecuencia por Tipo de Consulta -->
                                            <?php if (!empty($conteoPorTipo)): ?>
                                                <div class="p-3 border-bottom" style="background-color: #f8fafc; border-color: #e2e8f0;">
                                                    <div class="text-secondary small fw-semibold text-uppercase mb-2" style="font-size: 0.68rem; letter-spacing: 0.04em;">
                                                        Frecuencia por Tipo de Consulta
                                                    </div>
                                                    <div class="d-flex flex-wrap gap-2">
                                                        <?php foreach ($conteoPorTipo as $tInfo): ?>
                                                            <?php $badgeClass = $getTipoBadgeClass($tInfo['id_tipo']); ?>
                                                            <span class="badge border py-1.5 px-2.5 d-inline-flex align-items-center gap-1.5 <?= $badgeClass ?>" style="font-size: 0.74rem; font-weight: 500;">
                                                                <span><?= htmlspecialchars($tInfo['nombre'], ENT_QUOTES, 'UTF-8') ?></span>
                                                                <span class="badge bg-white text-dark border font-monospace ms-1" style="font-size: 0.70rem; padding: 2px 5px;">
                                                                    <?= $tInfo['total'] ?>
                                                                </span>
                                                            </span>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                            <?php endif; ?>

                                            <!-- Bloque 2: Auditoría de Números de Teléfono Consultantes -->
                                            <?php if (!empty($telefonosConsultantes)): ?>
                                                <div class="p-3 border-bottom bg-white" style="border-color: #e2e8f0;">
                                                    <div class="text-secondary small fw-semibold text-uppercase mb-2" style="font-size: 0.68rem; letter-spacing: 0.04em;">
                                                        <i class="bi bi-telephone-inbound me-1 text-primary"></i>Números Consultantes (<?= $totalTelefonos ?>)
                                                    </div>
                                                    <div class="d-flex flex-wrap gap-2">
                                                        <?php foreach ($telefonosConsultantes as $telInfo): ?>
                                                            <div class="border rounded-2 py-1 px-2.5 bg-light d-inline-flex align-items-center gap-2" style="border-color: #cbd5e1 !important;">
                                                                <i class="bi bi-whatsapp text-success" style="font-size: 0.85rem;"></i>
                                                                <div>
                                                                    <span class="font-monospace fw-semibold text-dark small" style="font-size: 0.76rem;">
                                                                        <?= htmlspecialchars($telInfo['telefono'], ENT_QUOTES, 'UTF-8') ?>
                                                                    </span>
                                                                    <span class="text-muted ms-1 small" style="font-size: 0.72rem;">
                                                                        (<?= $telInfo['total'] ?> <?= $telInfo['total'] === 1 ? 'vez' : 'veces' ?> &bull; Última: <?= htmlspecialchars($telInfo['ultima_fecha'], ENT_QUOTES, 'UTF-8') ?> <?= htmlspecialchars($telInfo['ultima_hora'], ENT_QUOTES, 'UTF-8') ?>)
                                                                    </span>
                                                                </div>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                            <?php endif; ?>

                                            <!-- Bloque 3: Tabla de Últimas 10 Consultas Detalladas -->
                                            <div class="table-responsive">
                                                <table class="table table-sm table-hover mb-0 align-middle">
                                                    <thead style="background-color: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                                                        <tr>
                                                            <th class="ps-3 py-2 text-secondary text-uppercase fw-semibold" style="width: 50px; font-size: 0.68rem;">#</th>
                                                            <th class="py-2 text-secondary text-uppercase fw-semibold" style="width: 150px; font-size: 0.68rem;">Teléfono</th>
                                                            <th class="py-2 text-secondary text-uppercase fw-semibold" style="font-size: 0.68rem;">Tipo de Consulta</th>
                                                            <th class="py-2 text-secondary text-uppercase fw-semibold" style="width: 170px; font-size: 0.68rem;">Fecha y Hora</th>
                                                            <th class="pe-3 py-2 text-end text-secondary text-uppercase fw-semibold" style="width: 150px; font-size: 0.68rem;">Atendido por</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php if (empty($consultasAMostrar)): ?>
                                                            <tr>
                                                                <td colspan="5" class="text-center py-3 text-muted small">
                                                                    No hay consultas adicionales para este socio en el filtro actual.
                                                                </td>
                                                            </tr>
                                                        <?php else: ?>
                                                            <?php foreach ($consultasAMostrar as $accIdx => $acc): ?>
                                                                <?php 
                                                                $idTipoAcc = isset($acc['id_tipo']) ? (int)$acc['id_tipo'] : 0;
                                                                $badgeClass = $getTipoBadgeClass($idTipoAcc); 
                                                                $tipoNombre = !empty($acc['tipo']) ? $acc['tipo'] : 'General';
                                                                ?>
                                                                <tr>
                                                                    <td class="ps-3 py-2 text-muted font-monospace small"><?= $accIdx + 1 ?></td>
                                                                    <td class="py-2 font-monospace small text-secondary">
                                                                        <?= !empty($acc['telefono']) ? htmlspecialchars($acc['telefono'], ENT_QUOTES, 'UTF-8') : '—' ?>
                                                                    </td>
                                                                    <td class="py-2">
                                                                        <span class="badge border fw-normal py-1 px-2 <?= $badgeClass ?>">
                                                                            <?= htmlspecialchars($tipoNombre, ENT_QUOTES, 'UTF-8') ?>
                                                                        </span>
                                                                    </td>
                                                                    <td class="py-2 text-muted font-monospace small">
                                                                        <?= htmlspecialchars(isset($acc['fecha_consulta']) ? $acc['fecha_consulta'] : '', ENT_QUOTES, 'UTF-8') ?> <?= htmlspecialchars(isset($acc['hora_consulta']) ? $acc['hora_consulta'] : '', ENT_QUOTES, 'UTF-8') ?>
                                                                    </td>
                                                                    <td class="pe-3 py-2 text-end">
                                                                        <?php if (!empty($acc['username'])): ?>
                                                                            <span class="badge bg-light text-dark border fw-normal py-1 px-2 font-monospace small">
                                                                                <?= htmlspecialchars($acc['username'], ENT_QUOTES, 'UTF-8') ?>
                                                                            </span>
                                                                        <?php else: ?>
                                                                            <span class="badge bg-primary-subtle text-primary border-primary-subtle fw-normal py-1 px-2 small">
                                                                                Chatbot
                                                                            </span>
                                                                        <?php endif; ?>
                                                                    </td>
                                                                </tr>
                                                            <?php endforeach; ?>
                                                        <?php endif; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>

                                        <!-- Bloque 4: Footer con enlace al historial completo si supera 10 consultas -->
                                        <?php if ($totalAcciones > $limiteConsultas): ?>
                                            <div class="card-footer bg-light py-2 px-3 d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 border-top" style="border-color: #e2e8f0;">
                                                <div class="text-muted small">
                                                    <i class="bi bi-info-circle me-1"></i>Mostrando las <?= count($consultasAMostrar) ?> consultas más recientes de <?= $totalAcciones ?> registradas.
                                                </div>
                                                <?php if (!empty($terminoBusqueda)): ?>
                                                    <a href="/reportes/visualizar?vista=acciones&buscar=<?= urlencode($terminoBusqueda) ?>" class="btn btn-sm btn-outline-secondary py-0.5 px-2.5 text-nowrap" style="font-size: 0.75rem;">
                                                        Ver historial completo (<?= $totalAcciones ?>) &rarr;
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Versión Móvil: Fichas de Socios Adaptadas (< 768px) -->
<div class="d-block d-md-none p-3" id="listaMobileSocios">
    <?php if (empty($socios)): ?>
        <div class="text-center py-4 text-secondary">
            <p class="mb-1 fw-semibold text-dark">
                <?= $esFiltroQrActivo ? 'No se encontraron pagos por QR registrados' : 'No se encontraron usuarios' ?>
            </p>
            <p class="small text-muted mb-0">No existen registros que coincidan con los criterios aplicados.</p>
        </div>
    <?php else: ?>
        <?php foreach ($socios as $idx => $s): ?>
            <?php 
            $numUsuario = $desde + $idx;
            $sKey = $s['socio_key'];
            $misAcciones = isset($accionesPorSocio[$sKey]) ? $accionesPorSocio[$sKey] : [];
            $totalAcciones = count($misAcciones);
            $collapseId = 'collapse-mobile-socio-' . $idx;
            $codSocio = !empty($s['codigo_socio']) ? htmlspecialchars($s['codigo_socio'], ENT_QUOTES, 'UTF-8') : 'S/C';
            $terminoBusqueda = !empty($s['codigo_socio']) ? $s['codigo_socio'] : (!empty($s['telefono']) ? $s['telefono'] : '');

            // 1. Resumen por Tipo de Consulta
            $conteoPorTipo = [];
            foreach ($misAcciones as $acc) {
                $tId = isset($acc['id_tipo']) ? (int)$acc['id_tipo'] : 0;
                $tNom = !empty($acc['tipo']) ? $acc['tipo'] : 'General';
                if (!isset($conteoPorTipo[$tId])) {
                    $conteoPorTipo[$tId] = [
                        'id_tipo' => $tId,
                        'nombre'  => $tNom,
                        'total'   => 0
                    ];
                }
                $conteoPorTipo[$tId]['total']++;
            }
            uasort($conteoPorTipo, function($a, $b) {
                return $b['total'] - $a['total'];
            });

            // 2. Teléfonos Consultantes
            $telefonosConsultantes = [];
            foreach ($misAcciones as $acc) {
                $tel = !empty($acc['telefono']) ? trim($acc['telefono']) : 'Sin teléfono';
                if (!isset($telefonosConsultantes[$tel])) {
                    $telefonosConsultantes[$tel] = [
                        'telefono'     => $tel,
                        'total'        => 0,
                        'ultima_fecha' => isset($acc['fecha_consulta']) ? $acc['fecha_consulta'] : '',
                        'ultima_hora'  => isset($acc['hora_consulta']) ? $acc['hora_consulta'] : '',
                    ];
                }
                $telefonosConsultantes[$tel]['total']++;
            }
            uasort($telefonosConsultantes, function($a, $b) {
                return $b['total'] - $a['total'];
            });

            $totalTelefonos = count($telefonosConsultantes);
            $primerTelefono = !empty($telefonosConsultantes) ? reset($telefonosConsultantes) : null;

            // 3. Límite visual de consultas recientes (10)
            $limiteConsultas = 10;
            $consultasAMostrar = array_slice($misAcciones, 0, $limiteConsultas);
            ?>
            <div class="card border rounded-3 p-3 mb-2.5 shadow-sm" style="border-color: #e2e8f0;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="font-monospace fw-bold text-muted small">#<?= $numUsuario ?> &bull; Cód. <?= $codSocio ?></span>
                    <span class="badge bg-light text-dark border font-monospace">
                        <?= (int)$s['total_consultas'] ?> <?= (int)$s['total_consultas'] === 1 ? 'consulta' : 'consultas' ?>
                    </span>
                </div>
                <div class="fw-semibold text-dark fs-6"><?= htmlspecialchars(!empty($s['nombres']) ? $s['nombres'] : 'Desconocido', ENT_QUOTES, 'UTF-8') ?></div>
                
                <div class="d-flex justify-content-between align-items-center small text-secondary mt-1">
                    <div class="d-flex align-items-center gap-1">
                        <?php if ($primerTelefono && $primerTelefono['telefono'] !== 'Sin teléfono'): ?>
                            <span class="font-monospace text-secondary" style="font-size: 0.74rem;">
                                <i class="bi bi-whatsapp text-success me-0.5"></i><?= htmlspecialchars($primerTelefono['telefono'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <?php if ($totalTelefonos > 1): ?>
                                <span class="badge bg-light text-secondary border fw-normal" style="font-size: 0.65rem;">
                                    +<?= $totalTelefonos - 1 ?>
                                </span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span>Tel: —</span>
                        <?php endif; ?>
                    </div>
                    <span class="text-muted font-monospace" style="font-size: 0.74rem;">Último: <?= htmlspecialchars($s['ultima_fecha'], ENT_QUOTES, 'UTF-8') ?></span>
                </div>

                <div class="mt-2.5 pt-2 border-top" style="border-color: #f1f5f9;">
                    <button class="btn btn-sm btn-outline-primary w-100 py-1"
                            type="button" 
                            data-bs-toggle="collapse" 
                            data-bs-target="#<?= $collapseId ?>" 
                            aria-expanded="false" 
                            aria-controls="<?= $collapseId ?>">
                        Ver consultas detalladas (<?= (int)$s['total_consultas'] ?>)
                    </button>

                    <div class="collapse mt-2" id="<?= $collapseId ?>">
                        <div class="border rounded-2 p-2.5 bg-light">
                            <!-- Resumen por Tipo de Consulta (Mobile) -->
                            <?php if (!empty($conteoPorTipo)): ?>
                                <div class="mb-2.5 pb-2 border-bottom" style="border-color: #e2e8f0;">
                                    <div class="text-secondary small fw-semibold text-uppercase mb-1.5" style="font-size: 0.65rem; letter-spacing: 0.04em;">
                                        Frecuencia de Consultas
                                    </div>
                                    <div class="d-flex flex-wrap gap-1.5">
                                        <?php foreach ($conteoPorTipo as $tInfo): ?>
                                            <?php $badgeClass = $getTipoBadgeClass($tInfo['id_tipo']); ?>
                                            <span class="badge border py-1 px-2 d-inline-flex align-items-center gap-1 <?= $badgeClass ?>" style="font-size: 0.70rem;">
                                                <span><?= htmlspecialchars($tInfo['nombre'], ENT_QUOTES, 'UTF-8') ?></span>
                                                <span class="badge bg-white text-dark border font-monospace ms-0.5" style="font-size: 0.68rem; padding: 1px 4px;">
                                                    <?= $tInfo['total'] ?>
                                                </span>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- Desglose de Teléfonos (Mobile) -->
                            <?php if (!empty($telefonosConsultantes)): ?>
                                <div class="mb-2.5 pb-2 border-bottom" style="border-color: #e2e8f0;">
                                    <div class="text-secondary small fw-semibold text-uppercase mb-1.5" style="font-size: 0.65rem; letter-spacing: 0.04em;">
                                        Teléfonos Consultantes (<?= $totalTelefonos ?>)
                                    </div>
                                    <div class="d-flex flex-column gap-1">
                                        <?php foreach ($telefonosConsultantes as $telInfo): ?>
                                            <div class="d-flex justify-content-between align-items-center py-1 px-2 rounded bg-white border" style="font-size: 0.72rem; border-color: #e2e8f0 !important;">
                                                <span class="font-monospace text-dark fw-semibold">
                                                    <i class="bi bi-whatsapp text-success me-1"></i><?= htmlspecialchars($telInfo['telefono'], ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                                <span class="text-muted">
                                                    <?= $telInfo['total'] ?> <?= $telInfo['total'] === 1 ? 'consulta' : 'consultas' ?>
                                                </span>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- Lista de Consultas Recientes (Mobile) -->
                            <div class="text-secondary small fw-semibold text-uppercase mb-1.5" style="font-size: 0.65rem; letter-spacing: 0.04em;">
                                Consultas Recientes
                            </div>
                            <?php if (empty($consultasAMostrar)): ?>
                                <div class="text-center text-muted small py-2">Sin consultas adicionales</div>
                            <?php else: ?>
                                <?php foreach ($consultasAMostrar as $acc): ?>
                                    <?php 
                                    $idTipoAcc = isset($acc['id_tipo']) ? (int)$acc['id_tipo'] : 0;
                                    $badgeClass = $getTipoBadgeClass($idTipoAcc); 
                                    $tipoNombre = !empty($acc['tipo']) ? $acc['tipo'] : 'General';
                                    ?>
                                    <div class="d-flex justify-content-between align-items-center py-1.5 border-bottom" style="border-color: #e2e8f0;">
                                        <span class="badge border fw-normal <?= $badgeClass ?>" style="font-size: 0.7rem;">
                                            <?= htmlspecialchars($tipoNombre, ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                        <div class="text-end font-monospace text-muted" style="font-size: 0.72rem;">
                                            <div><?= htmlspecialchars(isset($acc['fecha_consulta']) ? $acc['fecha_consulta'] : '', ENT_QUOTES, 'UTF-8') ?></div>
                                            <div style="font-size: 0.68rem;"><?= !empty($acc['telefono']) ? htmlspecialchars($acc['telefono'], ENT_QUOTES, 'UTF-8') : '' ?></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>

                                <?php if ($totalAcciones > $limiteConsultas): ?>
                                    <div class="pt-2 text-center">
                                        <div class="text-muted mb-1" style="font-size: 0.72rem;">
                                            Mostrando las <?= count($consultasAMostrar) ?> más recientes de <?= $totalAcciones ?> consultas.
                                        </div>
                                        <?php if (!empty($terminoBusqueda)): ?>
                                            <a href="/reportes/visualizar?vista=acciones&buscar=<?= urlencode($terminoBusqueda) ?>" class="btn btn-sm btn-outline-secondary w-100 py-1" style="font-size: 0.74rem;">
                                                Ver historial completo (<?= $totalAcciones ?>) &rarr;
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

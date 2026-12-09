<?php
/**
 * CU27 · Panel administrativo de certificados de finalización de taller
 * @var array $registros @var array $anulados @var array $resumen @var array $talleres @var int $minimo @var array $f
 */
$titulo = 'Certificados';
?>
<div class="page-head">
    <div>
        <div class="eyebrow"><?= icono('certificado', 14) ?> Clases y talleres</div>
        <h1>Certificados de finalización</h1>
        <p>Emisión y control de certificados oficiales. Requisito actual: <strong><?= $minimo ?> clase(s) asistida(s)</strong> por taller.</p>
    </div>
    <div class="row">
        <a href="/certificado/verificar" class="btn btn-outline" target="_blank" rel="noopener"><?= icono('escudo') ?> Verificador público</a>
        <?php if (Auth::puede('configuracion.gestionar')): ?>
            <a href="/configuracion" class="btn btn-ghost"><?= icono('ajustes') ?> Mínimo: <?= $minimo ?></a>
        <?php endif; ?>
    </div>
</div>

<div class="stats" data-escalonar>
    <div class="card stat lift">
        <div class="glow" style="background:var(--ok)"></div>
        <div class="ico" style="background:var(--ok-soft);color:var(--ok)"><?= icono('certificado', 22) ?></div>
        <div class="val" data-contar="<?= (int) $resumen['vigentes'] ?>"><?= (int) $resumen['vigentes'] ?></div>
        <div class="lbl">Certificados vigentes</div>
    </div>
    <div class="card stat lift">
        <div class="glow" style="background:var(--primary)"></div>
        <div class="ico" style="background:var(--primary-soft);color:var(--primary)"><?= icono('ok-circulo', 22) ?></div>
        <div class="val" data-contar="<?= (int) $resumen['elegibles'] ?>"><?= (int) $resumen['elegibles'] ?></div>
        <div class="lbl">Elegibles por emitir</div>
    </div>
    <div class="card stat lift">
        <div class="glow" style="background:var(--info)"></div>
        <div class="ico" style="background:var(--info-soft);color:var(--info)"><?= icono('reloj', 22) ?></div>
        <div class="val" data-contar="<?= (int) $resumen['en_progreso'] ?>"><?= (int) $resumen['en_progreso'] ?></div>
        <div class="lbl">En progreso</div>
    </div>
    <div class="card stat lift">
        <div class="glow" style="background:var(--danger)"></div>
        <div class="ico" style="background:var(--danger-soft);color:var(--danger)"><?= icono('x-circulo', 22) ?></div>
        <div class="val" data-contar="<?= (int) $resumen['anulados'] ?>"><?= (int) $resumen['anulados'] ?></div>
        <div class="lbl">Certificados anulados</div>
    </div>
</div>

<div class="card anim">
    <form class="toolbar" method="get" action="/certificados">
        <div class="input-icon">
            <?= icono('buscar', 17) ?>
            <input class="input" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Buscar alumno, CI, taller o código CT-…">
        </div>
        <select class="select" name="taller" data-autoenviar aria-label="Filtrar por taller">
            <option value="">Todos los talleres</option>
            <?php foreach ($talleres as $t): ?>
                <option value="<?= (int) $t['id'] ?>" <?= (int) $f['taller'] === (int) $t['id'] ? 'selected' : '' ?>><?= e($t['nombre']) ?></option>
            <?php endforeach; ?>
        </select>
        <select class="select" name="estado" data-autoenviar aria-label="Filtrar por estado">
            <option value="">Todos los estados</option>
            <option value="ELEGIBLE" <?= $f['estado'] === 'ELEGIBLE' ? 'selected' : '' ?>>Elegibles por emitir</option>
            <option value="VIGENTE" <?= $f['estado'] === 'VIGENTE' ? 'selected' : '' ?>>Vigentes</option>
            <option value="EN_PROGRESO" <?= $f['estado'] === 'EN_PROGRESO' ? 'selected' : '' ?>>En progreso</option>
            <option value="ANULADO" <?= $f['estado'] === 'ANULADO' ? 'selected' : '' ?>>Solo anulados</option>
        </select>
        <button class="btn btn-outline"><?= icono('filtro', 16) ?> Filtrar</button>
        <?php if ($f['q'] !== '' || $f['taller'] || $f['estado'] !== ''): ?>
            <a href="/certificados" class="btn btn-ghost">Limpiar</a>
        <?php endif; ?>
    </form>

    <?php if ($f['estado'] !== 'ANULADO'): ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Alumno</th>
                    <th>Taller</th>
                    <th>Asistencias</th>
                    <th>Horas</th>
                    <th>Estado</th>
                    <th style="text-align:right">Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($registros as $r):
                $tieneCert = !empty($r['certificado_id']);
                $elegible = !empty($r['elegible']);
                $asist = (int) $r['asistencias'];
                $minReq = max(1, (int) $r['minimo_requerido']);
                $pct = min(100, (int) round(($asist / $minReq) * 100));
                $horas = $tieneCert ? $r['horas_certificadas'] : $r['horas_estimadas'];
            ?>
                <tr>
                    <td>
                        <div class="user-cell">
                            <div class="avatar"><?= e(iniciales($r['alumno'])) ?></div>
                            <div>
                                <strong><a href="<?= e(url('/alumnos/ver', ['id' => $r['alumno_id']])) ?>"><?= e($r['alumno']) ?></a></strong>
                                <small><?= $r['alumno_ci'] ? 'CI ' . e($r['alumno_ci']) . ' · ' : '' ?><?= e($r['alumno_correo']) ?></small>
                            </div>
                        </div>
                    </td>
                    <td>
                        <strong><?= e($r['taller']) ?></strong>
                        <div class="faint" style="font-size:12px"><?= e(NIVELES[$r['taller_nivel']] ?? $r['taller_nivel']) ?> · <?= (int) $r['duracion_min'] ?> min/clase</div>
                    </td>
                    <td>
                        <strong><?= $asist ?> / <?= $minReq ?></strong>
                        <div class="cupo-bar" style="width:96px">
                            <i style="width:<?= $pct ?>%;<?= $elegible ? 'background:var(--ok)' : '' ?>"></i>
                        </div>
                    </td>
                    <td class="mono"><?= e(cantidad($horas)) ?> h</td>
                    <td>
                        <?php if ($tieneCert): ?>
                            <?= badge_estado_op('VIGENTE') ?>
                            <div class="mono faint" style="font-size:12px;margin-top:3px"><?= e($r['codigo']) ?> · <?= e(fecha($r['emitido_en'])) ?></div>
                        <?php elseif ($elegible): ?>
                            <?= badge('Elegible', 'badge-primary') ?>
                        <?php else: ?>
                            <?= badge('En progreso', 'badge-off') ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="actions">
                            <?php if ($tieneCert): ?>
                                <a class="btn btn-outline btn-sm" href="<?= e(url('/certificado/ver', ['id' => $r['certificado_id']])) ?>" target="_blank" rel="noopener">
                                    <?= icono('imprimir', 15) ?> Ver PDF
                                </a>
                                <form method="post" action="/certificados/anular" class="inline"
                                      data-confirm="Anular certificado <?= e($r['codigo']) ?>"
                                      data-confirm-texto="El certificado de <?= e($r['alumno']) ?> en <?= e($r['taller']) ?> quedará anulado de forma permanente y el verificador público mostrará el motivo."
                                      data-motivo="Motivo de la anulación (mínimo 5 caracteres)"
                                      data-confirm-ok="Anular certificado"
                                      data-peligro>
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $r['certificado_id'] ?>">
                                    <button class="btn btn-ghost btn-sm btn-danger-ghost" data-sin-carga="1"><?= icono('x-circulo', 15) ?> Anular</button>
                                </form>
                            <?php elseif ($elegible && $r['alumno_estado'] === 'ACTIVO'): ?>
                                <form method="post" action="/certificados/emitir" class="inline"
                                      data-confirm="Emitir certificado"
                                      data-confirm-texto="Se generará el certificado oficial de <?= e($r['taller']) ?> para <?= e($r['alumno']) ?> (<?= $asist ?> clases asistidas, <?= e(cantidad($horas)) ?> h)."
                                      data-confirm-ok="Emitir certificado">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="alumno_id" value="<?= (int) $r['alumno_id'] ?>">
                                    <input type="hidden" name="taller_id" value="<?= (int) $r['taller_id'] ?>">
                                    <button class="btn btn-primary btn-sm" data-sin-carga="1"><?= icono('certificado', 15) ?> Emitir</button>
                                </form>
                            <?php elseif ($r['alumno_estado'] !== 'ACTIVO'): ?>
                                <span class="faint" style="font-size:12.5px">Alumno inactivo</span>
                            <?php else: ?>
                                <span class="faint" style="font-size:12.5px">Faltan <?= $minReq - $asist ?> clase(s)</span>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php if (!$registros): ?>
            <div class="empty">
                <?= icono('certificado', 36) ?>
                <div><strong>No hay alumnos con asistencias para los filtros seleccionados.</strong></div>
                <p class="faint" style="margin:6px 0 0">Los alumnos aparecen aquí automáticamente al registrar sus asistencias en el calendario de clases.</p>
            </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?php if ($anulados): ?>
<div class="card mt anim">
    <div class="card-head">
        <h2>Certificados anulados</h2>
        <span class="badge badge-danger"><?= count($anulados) ?></span>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Alumno</th>
                    <th>Taller</th>
                    <th>Motivo de anulación</th>
                    <th>Anulado</th>
                    <th style="text-align:right">Acción</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($anulados as $an): ?>
                <tr>
                    <td class="mono"><strong><?= e($an['codigo']) ?></strong></td>
                    <td>
                        <strong><?= e($an['alumno']) ?></strong>
                        <?php if ($an['alumno_ci']): ?><div class="faint mono" style="font-size:12px">CI <?= e($an['alumno_ci']) ?></div><?php endif; ?>
                    </td>
                    <td>
                        <?= e($an['taller']) ?>
                        <div class="faint" style="font-size:12px"><?= (int) $an['clases_asistidas'] ?> clases · <?= e(cantidad($an['horas_totales'])) ?> h</div>
                    </td>
                    <td style="max-width:300px"><?= e($an['motivo_anulacion']) ?></td>
                    <td>
                        <div><?= e(fecha_hora($an['anulado_en'])) ?></div>
                        <small class="faint"><?= e($an['anulado_por_nombre'] ?: '—') ?></small>
                    </td>
                    <td>
                        <div class="actions">
                            <a class="btn btn-outline btn-sm" href="<?= e(url('/certificado/ver', ['id' => $an['id']])) ?>" target="_blank" rel="noopener">
                                <?= icono('ver', 15) ?> Ver PDF
                            </a>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php elseif ($f['estado'] === 'ANULADO'): ?>
<div class="card card-pad mt empty">
    <?= icono('ok-circulo', 36) ?>
    <div><strong>No hay certificados anulados</strong></div>
</div>
<?php endif; ?>

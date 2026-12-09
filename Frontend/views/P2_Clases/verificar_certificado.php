<?php
/**
 * CU27 · Verificación pública de autenticidad de certificados (SIN sesión)
 * @var string $codigo @var bool $buscado @var ?array $cert
 */
$titulo = 'Verificar certificado';
?>
<div style="max-width:760px;margin:0 auto">
    <div class="page-head" style="margin-bottom:20px">
        <div>
            <div class="eyebrow"><?= icono('escudo', 14) ?> Validación pública</div>
            <h1>Verificar certificado de taller</h1>
            <p>Consulta la autenticidad y vigencia de un certificado emitido por <?= e(config('NOMBRE_TALLER', 'Taller de Cerámica Mitsü')) ?>.</p>
        </div>
    </div>

    <form method="get" action="/certificado/verificar" class="card card-pad anim">
        <label class="field">
            <span>Código correlativo del certificado</span>
            <div class="row" style="align-items:stretch">
                <div class="input-icon" style="flex:1;min-width:220px">
                    <?= icono('buscar', 17) ?>
                    <input class="input mono"
                           type="text"
                           name="codigo"
                           value="<?= e($codigo) ?>"
                           placeholder="Ej. CT-000001"
                           maxlength="12"
                           autocomplete="off"
                           style="text-transform:uppercase;font-weight:700;letter-spacing:.05em"
                           required>
                </div>
                <button class="btn btn-primary"><?= icono('escudo', 17) ?> Verificar</button>
            </div>
            <small>El código figura en la esquina superior derecha y junto al código QR del certificado.</small>
        </label>
    </form>

    <?php if ($buscado): ?>
        <?php if ($cert && $cert['estado'] === 'VIGENTE'): ?>
            <div class="card mt anim" style="overflow:hidden;border-color:var(--ok)">
                <div class="card-pad" style="background:var(--ok-soft);border-bottom:1px solid var(--border)">
                    <div class="row" style="gap:14px">
                        <div class="modal-ico" style="background:var(--ok);color:#fff"><?= icono('ok-circulo', 24) ?></div>
                        <div>
                            <div class="row" style="gap:8px">
                                <h2 style="font-size:20px;color:var(--ok)">Certificado auténtico y vigente</h2>
                                <?= badge_estado_op('VIGENTE') ?>
                            </div>
                            <p class="m0 soft" style="font-size:14px;margin-top:3px">
                                El registro <strong class="mono"><?= e($cert['codigo']) ?></strong> coincide con un certificado válido emitido por el taller.
                            </p>
                        </div>
                    </div>
                </div>
                <div class="kv-list">
                    <div><span>Código</span><span class="mono"><strong><?= e($cert['codigo']) ?></strong></span></div>
                    <div><span>Alumno / Titular</span><span><strong><?= e($cert['alumno']) ?></strong></span></div>
                    <?php if (!empty($cert['alumno_ci'])): ?>
                        <div><span>Documento (CI)</span><span class="mono"><?= e($cert['alumno_ci']) ?></span></div>
                    <?php endif; ?>
                    <div><span>Taller cursado</span><span><strong><?= e($cert['taller']) ?></strong> (Nivel <?= e(NIVELES[$cert['taller_nivel']] ?? $cert['taller_nivel']) ?>)</span></div>
                    <div><span>Asistencias acreditadas</span><span><?= (int) $cert['clases_asistidas'] ?> clase(s) · <strong><?= e(cantidad($cert['horas_totales'])) ?> horas</strong></span></div>
                    <?php if (!empty($cert['maestras'])): ?>
                        <div><span>Maestra(s)</span><span><?= e($cert['maestras']) ?></span></div>
                    <?php endif; ?>
                    <div><span>Fecha de emisión</span><span><?= e(fecha_hora($cert['emitido_en'])) ?></span></div>
                    <div><span>Estado</span><span><?= badge_estado_op('VIGENTE') ?></span></div>
                </div>
            </div>

        <?php elseif ($cert && $cert['estado'] === 'ANULADO'): ?>
            <div class="card mt anim" style="overflow:hidden;border-color:var(--danger)">
                <div class="card-pad" style="background:var(--danger-soft);border-bottom:1px solid var(--border)">
                    <div class="row" style="gap:14px">
                        <div class="modal-ico" style="background:var(--danger);color:#fff"><?= icono('x-circulo', 24) ?></div>
                        <div>
                            <div class="row" style="gap:8px">
                                <h2 style="font-size:20px;color:var(--danger)">Certificado anulado</h2>
                                <?= badge_estado_op('ANULADO') ?>
                            </div>
                            <p class="m0 soft" style="font-size:14px;margin-top:3px">
                                El certificado <strong class="mono"><?= e($cert['codigo']) ?></strong> fue dejado sin efecto y ya no tiene validez.
                            </p>
                        </div>
                    </div>
                </div>
                <div class="card-pad" style="padding-bottom:12px">
                    <div class="alert alert-error">
                        <?= icono('alerta', 18) ?>
                        <div>
                            <strong>Motivo de la anulación:</strong> <?= e($cert['motivo_anulacion']) ?>
                            <div style="font-size:12.5px;opacity:.85;margin-top:2px">Anulado el <?= e(fecha_hora($cert['anulado_en'])) ?></div>
                        </div>
                    </div>
                </div>
                <div class="kv-list">
                    <div><span>Código</span><span class="mono"><strong><?= e($cert['codigo']) ?></strong></span></div>
                    <div><span>Titular original</span><span><?= e($cert['alumno']) ?></span></div>
                    <div><span>Taller</span><span><?= e($cert['taller']) ?></span></div>
                    <div><span>Fecha de emisión original</span><span><?= e(fecha_hora($cert['emitido_en'])) ?></span></div>
                    <div><span>Estado actual</span><span><?= badge_estado_op('ANULADO') ?></span></div>
                </div>
            </div>

        <?php else: ?>
            <div class="card card-pad mt anim" style="border-color:var(--warn)">
                <div class="row" style="gap:14px">
                    <div class="modal-ico" style="background:var(--warn-soft);color:var(--warn)"><?= icono('alerta', 24) ?></div>
                    <div>
                        <h2 style="font-size:19px">Certificado no encontrado</h2>
                        <p class="soft m0" style="margin-top:4px;font-size:14px">
                            No existe ningún certificado registrado con el código <strong class="mono"><?= e($codigo) ?></strong>.
                            Verifica que esté escrito correctamente (ejemplo: <span class="mono">CT-000001</span>).
                        </p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

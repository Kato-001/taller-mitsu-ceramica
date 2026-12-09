<?php
/**
 * CU27 · Portal del alumno: progreso hacia certificados y descarga en PDF
 * @var array $alumno @var array $talleres @var int $minimo
 */
$titulo = 'Mis certificados';
?>
<div class="page-head">
    <div>
        <div class="eyebrow"><?= icono('certificado', 14) ?> Portal del alumno</div>
        <h1>Mis certificados</h1>
        <p>Completa al menos <strong><?= $minimo ?> clase(s) asistida(s)</strong> en un taller para obtener tu certificado oficial verificable con código QR.</p>
    </div>
    <a href="/portal/reservar" class="btn btn-primary"><?= icono('calendario-mas') ?> Reservar clase</a>
</div>

<?php if ($talleres): ?>
<div class="grid-2" data-escalonar>
    <?php foreach ($talleres as $t):
        $tieneCert = !empty($t['certificado_id']);
        $elegible = !empty($t['elegible']);
        $asist = (int) $t['asistencias'];
        $minReq = max(1, (int) $t['minimo_requerido']);
        $pct = min(100, (int) round(($asist / $minReq) * 100));
        $horas = $tieneCert ? $t['horas_certificadas'] : $t['horas_estimadas'];
        $faltan = max(0, $minReq - $asist);
    ?>
        <div class="card card-pad stack lift" style="gap:14px">
            <div class="row-between" style="align-items:flex-start">
                <div>
                    <div class="faint" style="font-size:12px;font-weight:700;letter-spacing:.05em;text-transform:uppercase">
                        Nivel <?= e(NIVELES[$t['taller_nivel']] ?? $t['taller_nivel']) ?>
                    </div>
                    <h2 style="font-size:21px;font-family:var(--serif);margin-top:2px"><?= e($t['taller']) ?></h2>
                </div>
                <?php if ($tieneCert): ?>
                    <?= badge('Emitido', 'badge-ok') ?>
                <?php elseif ($elegible): ?>
                    <?= badge('Disponible', 'badge-primary') ?>
                <?php else: ?>
                    <?= badge('En progreso', 'badge-info') ?>
                <?php endif; ?>
            </div>

            <div>
                <div class="row-between" style="font-size:13.5px;margin-bottom:6px">
                    <span><strong><?= $asist ?></strong> de <strong><?= $minReq ?></strong> clases asistidas</span>
                    <span class="mono soft"><?= $pct ?>% · <?= e(cantidad($horas)) ?> h</span>
                </div>
                <div class="hbar-track" style="height:10px">
                    <div class="hbar grow-x" style="width:<?= $pct ?>%;<?= $elegible ? 'background:var(--ok)' : '' ?>"></div>
                </div>
            </div>

            <?php if ($tieneCert): ?>
                <div class="row-between" style="padding:10px 12px;border-radius:10px;background:var(--bg-sunken);font-size:13px">
                    <span>Código: <strong class="mono"><?= e($t['codigo']) ?></strong></span>
                    <span class="soft">Emitido el <?= e(fecha($t['emitido_en'])) ?></span>
                </div>
                <div class="row">
                    <a class="btn btn-primary btn-sm" href="<?= e(url('/certificado/ver', ['id' => $t['certificado_id']])) ?>" target="_blank" rel="noopener">
                        <?= icono('descargar', 15) ?> Ver / Descargar PDF
                    </a>
                    <a class="btn btn-outline btn-sm" href="<?= e(url('/certificado/verificar', ['codigo' => $t['codigo']])) ?>" target="_blank" rel="noopener">
                        <?= icono('escudo', 15) ?> Verificar
                    </a>
                </div>
            <?php elseif ($elegible): ?>
                <p class="soft m0" style="font-size:13.5px">
                    ¡Felicidades! Cumpliste el mínimo de asistencias y ya puedes generar tu certificado de finalización.
                </p>
                <form method="post" action="/certificados/emitir" class="inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="taller_id" value="<?= (int) $t['taller_id'] ?>">
                    <button class="btn btn-primary btn-sm"><?= icono('certificado', 15) ?> Generar mi certificado</button>
                </form>
            <?php else: ?>
                <div class="row-between">
                    <small class="soft">Te falta<?= $faltan === 1 ? '' : 'n' ?> <strong><?= $faltan ?> clase<?= $faltan === 1 ? '' : 's' ?></strong> asistida<?= $faltan === 1 ? '' : 's' ?> para desbloquearlo.</small>
                    <a class="btn btn-outline btn-sm" href="<?= e(url('/portal/reservar', ['taller' => $t['taller_id']])) ?>"><?= icono('calendario-mas', 15) ?> Reservar</a>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
<?php else: ?>
<div class="card card-pad empty anim">
    <?= icono('certificado', 42) ?>
    <div><strong>Todavía no tienes asistencias registradas</strong></div>
    <p class="soft" style="max-width:440px;margin:6px auto 14px">
        A medida que asistas a tus clases en el taller, aquí verás tu progreso por curso y podrás descargar tus certificados en PDF.
    </p>
    <a href="/portal/reservar" class="btn btn-primary btn-sm"><?= icono('calendario-mas', 15) ?> Ver clases disponibles</a>
</div>
<?php endif; ?>

<?php
// view/medico/agendar_seguimiento.php
// Esta vista se usa tanto para agendar nueva cita (seguimiento) como para reagendar (solicitar).
$esReagendar = ($action === 'reagendar_cita');
$btnText = $esReagendar ? 'Reagendar Cita' : 'Agendar Seguimiento';
?>
<div class="fade-in-up">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-800 text-primario m-0"><?= $esReagendar ? 'Reagendar Cita' : 'Agendar Cita de Seguimiento' ?></h2>
            <p class="text-muted-custom">
                <?= $esReagendar ? 'Seleccione un nuevo horario para la cita.' : 'Programe una nueva cita para el paciente actual.' ?>
            </p>
        </div>
        <a href="MedicoController.php?action=citas_pendientes" class="btn-secondary-custom">
            <i class="bi bi-arrow-left"></i> Volver
        </a>
    </div>

    <!-- Paciente Info / Seleccion -->
    <?php if ($id_paciente > 0): ?>
        <?php $pacienteInfo = $esReagendar ? $cita['paciente_nombre'] . ' ' . $cita['paciente_apellido'] : $paciente['nombre'] . ' ' . $paciente['apellido']; ?>
        <div class="alert alert-info py-3 mb-4 d-flex align-items-center gap-3">
            <i class="bi bi-person-circle fs-3 text-info"></i>
            <div>
                <span class="d-block small text-muted">Paciente:</span>
                <span class="fw-700"><?= htmlspecialchars($pacienteInfo) ?></span>
            </div>
        </div>
    <?php else: ?>
        <div class="form-group-custom mb-4">
            <label for="select_paciente" class="fw-bold">Seleccione el Paciente <span class="text-danger">*</span></label>
            <select class="form-select form-control-custom" id="select_paciente" name="id_paciente" required form="formAgendarSeguimiento">
                <option value="">Seleccione un paciente de la lista...</option>
                <?php if (!empty($pacientesLista)): ?>
                    <?php foreach ($pacientesLista as $p): ?>
                        <option value="<?= $p['id_usuario'] ?>">
                            <?= htmlspecialchars($p['nombre'] . ' ' . $p['apellido']) ?> (CI: <?= htmlspecialchars($p['cedula']) ?>)
                        </option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Formulario (Izquierda) -->
        <div class="col-lg-5 mb-4">
            <div class="card-custom h-100">
                <div class="card-header-custom">
                    <h5><i class="bi bi-calendar-date text-primario"></i> Seleccionar Fecha</h5>
                </div>
                <div class="card-body-custom">
                    <form action="MedicoController.php?action=<?= $action ?><?= $esReagendar ? '&id_cita='.$id_cita : '&id_paciente='.$id_paciente ?>" method="POST" id="formAgendarSeguimiento">
                        
                        <input type="hidden" id="hora_seleccionada" name="<?= $esReagendar ? 'nueva_hora' : 'hora' ?>" value="">
                        <!-- El ID del médico ya se toma de la sesión en el controller (o se pasa explícito), pero la lógica AJAX JS necesita un campo id_medico -->
                        <input type="hidden" id="id_medico" value="<?= $id_medico ?>">
                        
                        <div class="form-group-custom">
                            <label for="fecha">Fecha de la Cita <span class="required">*</span></label>
                            <!-- min=hoy -->
                            <input type="date" class="form-control form-control-custom" id="fecha" name="<?= $esReagendar ? 'nueva_fecha' : 'fecha' ?>" min="<?= date('Y-m-d') ?>" required>
                        </div>
                        
                        <div class="alert alert-warning py-2 small d-none" id="info_seleccione_hora">
                            <i class="bi bi-info-circle"></i> Seleccione una hora en el panel de disponibilidad.
                        </div>
                        
                        <button type="submit" class="btn-primary-custom w-100 mt-4 form-confirm" id="btnGuardarCita" disabled data-confirm-msg="¿Confirmar horario seleccionado?" data-confirm-type="info">
                            <i class="bi bi-check2-circle"></i> <?= $btnText ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Disponibilidad (Derecha) -->
        <div class="col-lg-7 mb-4">
            <div class="card-custom h-100">
                <div class="card-header-custom">
                    <h5><i class="bi bi-clock-history text-primario"></i> Su Disponibilidad Horaria</h5>
                </div>
                <div class="card-body-custom">
                    
                    <div id="estado_disponibilidad" class="text-center py-5">
                        <i class="bi bi-calendar2-week text-muted opacity-25" style="font-size: 3rem;"></i>
                        <p class="mt-3 text-muted-custom">Seleccione una fecha para ver sus horarios.</p>
                    </div>
                    
                    <div id="loading_disponibilidad" class="d-none text-center py-5">
                        <div class="spinner-custom"></div>
                        <p class="text-muted-custom mt-2">Consultando su agenda...</p>
                    </div>
                    
                    <div id="contenedor_disponibilidad" class="d-none">
                        <!-- Leyenda -->
                        <div class="d-flex justify-content-center gap-4 mb-4">
                            <div class="d-flex align-items-center gap-2">
                                <div style="width: 15px; height: 15px; border-radius: 3px; background: var(--color-exito-light); border: 1px solid var(--color-exito);"></div>
                                <span class="small">Libre</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <div style="width: 15px; height: 15px; border-radius: 3px; background: var(--color-error-light); border: 1px solid var(--color-error);"></div>
                                <span class="small">Ocupado</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <div style="width: 15px; height: 15px; border-radius: 3px; background: var(--color-primario); border: 1px solid var(--color-primario);"></div>
                                <span class="small">Seleccionado</span>
                            </div>
                        </div>
                        
                        <div class="row row-cols-2 row-cols-md-3 g-3" id="grid_horarios">
                            <!-- Llenado vía AJAX en agendamiento.js -->
                        </div>
                    </div>
                    
                </div>
            </div>
        </div>
    </div>
</div>

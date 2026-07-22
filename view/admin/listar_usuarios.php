<?php
// view/admin/listar_usuarios.php
?>
<div class="fade-in-up">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <h2 class="fw-800 text-primario m-0">Directorio de Usuarios</h2>
            <p class="text-muted-custom">Gestione los médicos y pacientes registrados en el sistema.</p>
        </div>
        
        <div class="d-flex gap-2 align-items-center">
            <!-- BOTÓN NUEVO -->
            <button type="button" class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#crearUsuarioModal">
                <i class="bi bi-person-plus"></i> Agregar Nuevo Usuario
            </button>

            <form action="AdminController.php" method="GET" class="d-flex gap-2 align-items-center">
                <input type="hidden" name="action" value="listar_usuarios">
                <label for="filtro_rol" class="fw-600 mb-0">Filtrar por:</label>
                <select name="filtro_rol" id="filtro_rol" class="form-select form-control-custom py-1 w-auto" onchange="this.form.submit()">
                    <option value="">Todos los Roles</option>
                    <option value="Medico" <?= ($filtroRol == 'Medico') ? 'selected' : '' ?>>Médicos</option>
                    <option value="Paciente" <?= ($filtroRol == 'Paciente') ? 'selected' : '' ?>>Pacientes</option>
                    <option value="Administrador" <?= ($filtroRol == 'Administrador') ? 'selected' : '' ?>>Administradores</option>
                </select>
            </form>
        </div>
    </div>

    <div class="card-custom">
        <div class="card-body-custom p-0">
            <?php if (empty($usuarios)): ?>
                <div class="empty-state">
                    <i class="bi bi-people"></i>
                    <h5>No se encontraron usuarios</h5>
                    <p>No hay registros que coincidan con los criterios de búsqueda.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-custom mb-0">
                        <thead>
                            <tr>
                                <th>Cédula</th>
                                <th>Usuario</th>
                                <th>Rol / Especialidad</th>
                                <th>Contacto</th>
                                <th>Estado</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($usuarios as $u): ?>
                                <tr>
                                    <td class="fw-600"><?= $u['cedula'] ?></td>
                                    <td>
                                        <div class="fw-700"><?= $u['nombre'] . ' ' . $u['apellido'] ?></div>
                                        <div class="small text-muted-custom">Reg: <?= date('d/m/Y', strtotime($u['fecha_registro'])) ?></div>
                                    </td>
                                    <td>
                                        <div class="fw-600 <?= $u['rol'] == 'Medico' ? 'text-primario' : ($u['rol'] == 'Administrador' ? 'text-danger' : 'text-info') ?>">
                                            <?= $u['rol'] ?>
                                        </div>
                                        <?php if (!empty($u['especialidad'])): ?>
                                            <div class="small text-muted-custom"><?= $u['especialidad'] ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="small"><i class="bi bi-envelope me-1"></i> <?= $u['email'] ?: 'N/A' ?></div>
                                        <div class="small"><i class="bi bi-telephone me-1"></i> <?= $u['telefono'] ?: 'N/A' ?></div>
                                    </td>
                                    <td>
                                        <?php if ($u['estado'] == 1): ?>
                                            <span class="badge-estado badge-activo">Activo</span>
                                        <?php else: ?>
                                            <span class="badge-estado badge-inactivo">Inactivo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($u['id_usuario'] != $_SESSION['id_usuario']): // No puede desactivarse a sí mismo ?>
                                            <form action="AdminController.php?action=listar_usuarios<?= $filtroRol ? '&filtro_rol='.$filtroRol : '' ?>" method="POST" class="d-inline form-confirm" data-confirm-msg="¿Está seguro de cambiar el estado de este usuario?" data-confirm-type="<?= $u['estado'] == 1 ? 'danger' : 'success' ?>">
                                                <input type="hidden" name="id_usuario" value="<?= $u['id_usuario'] ?>">
                                                <input type="hidden" name="nuevo_estado" value="<?= $u['estado'] == 1 ? 0 : 1 ?>">
                                                <input type="hidden" name="cambiar_estado" value="1">
                                                
                                                <?php if ($u['estado'] == 1): ?>
                                                    <button type="submit" class="btn btn-sm btn-outline-danger tooltip-custom" data-tooltip="Desactivar Usuario">
                                                        <i class="bi bi-person-x"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <button type="submit" class="btn btn-sm btn-outline-success tooltip-custom" data-tooltip="Activar Usuario">
                                                        <i class="bi bi-person-check"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-muted small">Tú</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Crear Usuario -->
<div class="modal fade" id="crearUsuarioModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primario text-white">
                <h5 class="modal-title">Agregar Nuevo Usuario</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formCrearUsuario">
                <div class="modal-body">
                    <input type="hidden" name="accion" value="insertar_usuario">
                    
                    <div class="mb-3 form-group-custom">
                        <label for="rol">Rol <span class="required">*</span></label>
                        <select name="rol" id="rol" class="form-select form-control-custom" required onchange="document.getElementById('div-especialidad').style.display = this.value === 'Medico' ? 'block' : 'none'">
                            <option value="">Seleccione...</option>
                            <option value="Paciente">Paciente</option>
                            <option value="Medico">Médico</option>
                        </select>
                        <small class="text-muted">Nota: El rol Administrador no ingresa diagnósticos (exclusivo de Médicos).</small>
                    </div>

                    <div class="mb-3 form-group-custom" id="div-especialidad" style="display:none;">
                        <label>Especialidad</label>
                        <select name="especialidad" class="form-select form-control-custom" id="especialidad">
                            <option value="" selected disabled>Seleccione una especialidad</option>
                            <option value="Medicina General">Medicina General</option>
                            <option value="Cardiología">Cardiología</option>
                            <option value="Pediatría">Pediatría</option>
                            <option value="Ginecología">Ginecología</option>
                            <option value="Traumatología">Traumatología</option>
                            <option value="Neurología">Neurología</option>
                        </select>
                    </div>

                    <div class="mb-3 form-group-custom">
                        <label>Cédula <span class="required">*</span></label>
                        <input type="text" name="cedula" class="form-control form-control-custom" required pattern="[0-9]{10}" maxlength="10" placeholder="Ej: 1712345678">
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label>Nombre <span class="required">*</span></label>
                            <input type="text" name="nombre" class="form-control form-control-custom" required pattern="[A-Za-zÁÉÍÓÚáéíóúÑñ\s]+" minlength="3" maxlength="50" placeholder="Ej: Juan Carlos">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Apellido <span class="required">*</span></label>
                            <input type="text" name="apellido" class="form-control form-control-custom" required pattern="[A-Za-zÁÉÍÓÚáéíóúÑñ\s]+" minlength="3" maxlength="50" placeholder="Ej: Pérez Gómez">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3 form-group-custom">
                            <label>Teléfono</label>
                            <input type="tel" name="telefono" class="form-control form-control-custom" pattern="[0-9]+" maxlength="15" minlength="7" placeholder="Ej: 0991234567">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Correo Electrónico</label>
                            <input type="email" name="correo" class="form-control form-control-custom">
                        </div>
                    </div>
                    
                    <div class="mb-3 form-group-custom">
                        <label>Contraseña <span class="required">*</span></label>
                        <input type="password" name="contrasena" class="form-control form-control-custom" minlength="8" maxlength="20" required>
                        <small class="text-muted d-block mt-1">Debe tener al menos 8 caracteres.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn-primary-custom">Guardar Usuario</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    // FIX: Extraer la modal al body para evitar conflicto de backdrop (Pantalla gris)
    document.addEventListener('DOMContentLoaded', function() {
        const modal = document.getElementById('crearUsuarioModal');
        if (modal) {
            document.body.appendChild(modal);
        }
    });
</script>

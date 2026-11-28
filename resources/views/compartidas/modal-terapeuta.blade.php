<!-- ============================================
     MODAL TERAPEUTA - REUTILIZABLE
     ============================================ -->

<dialog id="modal-terapeuta" class="modal-zen">
    <header class="modal-header">
        <h2 id="modal-titulo">Registrar Nuevo Especialista</h2>
        <button type="button" class="btn-cerrar-modal" onclick="cerrarModal()">&times;</button>
    </header>

    <form id="form-terapeuta" autocomplete="off" method="POST" action="{{ route('admin.create-trabajador') }}" class="modal-form" enctype="multipart/form-data">
        @csrf
        
        <!-- ✅ CAMPO OCULTO PARA EL MÉTODO (POST o PUT) -->
        <input type="hidden" name="_method" id="terapeuta_method" value="POST">
        
        <!-- ✅ CAMPO OCULTO PARA SABER DESDE QUÉ VISTA SE GUARDA -->
        <input type="hidden" name="origen" id="form-origen" value="dashboard">

        <!-- FOTO -->
        <fieldset class="campo-formulario">
            <label for="terapeuta_foto">Foto de Perfil (Opcional)</label>
            <div class="campo-foto-previsualizacion">
                <div id="previsualizacion-avatar-terapeuta" class="avatar-preview">TF</div>
                <input type="file" id="terapeuta_foto" name="foto" accept="image/*" onchange="previsualizarImagen(this, 'previsualizacion-avatar-terapeuta')">
            </div>
        </fieldset>

        <!-- NOMBRE -->
        <fieldset class="campo-formulario">
            <label for="nombre">Nombre Completo</label>
            <input type="text" id="nombre" name="nombre" required minlength="3" maxlength="255" value="{{ old('nombre') }}" placeholder="Ej. Alana Ramos">
            <small style="color: #64748b; font-size: 0.8rem;">Mínimo 3 caracteres, solo letras.</small>
        </fieldset>

        <!-- TELÉFONO -->
        <fieldset class="campo-formulario">
            <label for="telefono">Número de Teléfono</label>
            <input type="tel" id="telefono" name="telefono" required pattern="[0-9]{7,20}" title="Debe contener entre 7 y 20 números, sin espacios ni guiones" value="{{ old('telefono') }}" placeholder="Ej. 04124567890">
            <small style="color: #64748b; font-size: 0.8rem;">Solo números seguidos, sin guiones ni espacios (Ej. 04124567890).</small>
        </fieldset>

        <!-- EMAIL -->
        <fieldset class="campo-formulario">
            <label for="email">Correo Electrónico</label>
            <input type="email" id="email" name="email" required value="{{ old('email') }}" placeholder="ejemplo@thebeautyroom.com">
            <small style="color: #64748b; font-size: 0.8rem;">Debe ser un correo válido y no estar registrado previamente.</small>
            <!-- 🛑 Contenedor dinámico para error de correo -->
            <div id="error-email" class="mensaje-error-campo" style="display: none;"></div>
        </fieldset>

        <!-- ESPECIALIDADES -->
        <fieldset class="campo-formulario">
            <label>Especialidades</label>
            <div id="wrapper-especialidades-lista" class="contenedor-especialidades-dinamicas">
                <div class="fila-especialidad">
                    <input type="text" class="input-especialidad-item" placeholder="Ej. Rejuvenecimiento Facial" required>
                    <button type="button" class="btn-añadir-especialidad" onclick="agregarCampoEspecialidad('')">+</button>
                </div>
            </div>
            <input type="hidden" id="especialidades_hidden" name="especialidades" value="{{ old('especialidades') }}">
            <small style="color: #64748b; font-size: 0.8rem;">Presiona el botón "+" para agregar múltiples especialidades.</small>
        </fieldset>

        <!-- DESCRIPCIÓN -->
        <fieldset class="campo-formulario">
            <label for="descripcion">Biografía / Descripción Breve</label>
            <textarea id="descripcion" name="descripcion" rows="3" placeholder="Resumen de la experiencia y tratamientos que maneja...">{{ old('descripcion') }}</textarea>
            <small style="color: #64748b; font-size: 0.8rem;">Breve resumen profesional (Opcional).</small>
        </fieldset>

        <!-- CONTRASEÑA -->
<section id="campo-password" class="grupo-seguridad-modal">
            <fieldset class="campo-formulario campo-password-contenedor">
                <label for="password">Contraseña de Acceso</label>
                <div class="input-icono-wrapper">
                    <input type="password" id="password" name="password" required minlength="8" maxlength="20" placeholder="Mínimo 8 caracteres">
                    <button type="button" class="btn-alternar-password" onclick="alternarVisibilidad('password', this)" aria-label="Mostrar contraseña">
                        <svg class="svg-ojo" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                    </button>
                </div>
            </fieldset>

            <fieldset class="campo-formulario campo-password-contenedor">
                <label for="password_confirmation">Confirmar Contraseña</label>
                <div class="input-icono-wrapper">
                    <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8" maxlength="20" placeholder="Repita la contraseña">
                    <button type="button" class="btn-alternar-password" onclick="alternarVisibilidad('password_confirmation', this)" aria-label="Mostrar contraseña">
                        <svg class="svg-ojo" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                    </button>
                </div>
                <!-- 🛑 Contenedor dinámico unificado debajo de confirmación de contraseña -->
                <div id="error-password" class="mensaje-error-campo" style="display: none;"></div>
            </fieldset>
        </section>
        <div id="password-feedback-especialista" class="feedback-total" style="display: none;">
            <span id="especialista-length-req"></span><br>
            <span id="especialista-alpha-req"></span><br>
            <span id="especialista-special-req"></span>
        </div>
        <div id="especialista-strength-text"></div>

        <!-- ACCIONES -->
        <footer class="modal-acciones">
            <button type="button" class="btn-zen btn-secundario" onclick="cerrarModal()">Cancelar</button>
            <button type="submit" class="btn-zen btn-primario">Guardar Especialista</button>
        </footer>
    </form>
</dialog>

<!-- ============================================
     MODAL VER TERAPEUTA - DETALLE
     ============================================ -->

<dialog id="modal-ver-terapeuta" class="modal-zen">
    <header class="modal-header">
        <h2>Información Detallada del Terapeuta</h2>
        <button type="button" class="btn-cerrar-modal" onclick="document.getElementById('modal-ver-terapeuta').close()">&times;</button>
    </header>
    <div class="modal-form">
        <div style="display: flex; align-items: center; gap: 1rem; border-bottom: 1px solid #e2e8f0; padding-bottom: 1rem;">
            <div id="view-terapeuta-foto" class="avatar-preview" style="width:70px; height:70px; font-size:1.5rem;">TF</div>
            <div>
                <h3 id="view-terapeuta-nombre" style="margin:0; font-size:1.3rem; color:var(--color-texto-oscuro);">Nombre</h3>
                <p style="margin:0.2rem 0 0 0; font-size:0.9rem;">Rol: <span id="view-terapeuta-rol" class="tag-rol especialista">Especialista</span></p>
            </div>
        </div>

        <div style="display:flex; flex-direction:column; gap:0.8rem; margin-top:0.5rem;">
            <div><strong>Contacto Telefónico:</strong> <span id="view-terapeuta-telefono">No disponible</span></div>
            <div><strong>Correo Electrónico:</strong> <span id="view-terapeuta-email">No disponible</span></div>
            <div>
                <strong>Especialidades Especiales:</strong>
                <div id="view-terapeuta-especialidades" class="contenedor-tags-especialidades">
                    <span style="color: var(--gris-texto); font-size: 0.85rem;">Sin especialidades registradas</span>
                </div>
            </div>
            <div><strong>Descripción / Biografía:</strong>
                <p id="view-terapeuta-descripcion" style="margin:0.25rem 0; background:#f8fafc; padding:0.5rem; border-radius:0.375rem; font-size:0.9rem; color:#475569;">Sin descripción</p>
            </div>
        </div>

        <footer class="modal-acciones" style="margin-top:1rem; border-top:1px solid #e2e8f0; padding-top:1rem;">
            <button type="button" class="btn-zen btn-secundario" onclick="document.getElementById('modal-ver-terapeuta').close()">Regresar</button>
            
            @if(auth()->check() && auth()->user()?->rol === 'admin')
            <div id="view-acciones-admin" style="display:flex; gap:0.5rem;">
                @if(isset($userRole) && $userRole === 'admin')
                @endif
            </div>
            @endif
            
        </footer>
    </div>
</dialog>

<!-- ============================================
     MODAL CONFIRMACIÓN PERSONALIZADA
     ============================================ -->

<dialog id="modal-confirmacion-custom" class="modal-contenedor-alerta-critica">
    <article class="cuerpo-alerta-centrado">
        <div class="icono-alerta-dinamico" aria-hidden="true">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 9v4" />
                <path d="M12 17h.01" />
                <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" />
            </svg>
        </div>
        <h3 id="confirm-alerta-titulo" class="titulo-alerta-critica">¿Confirmar acción?</h3>
        <p id="confirm-alerta-mensaje" class="mensaje-alerta-descripcion"></p>

        <footer class="pie-alerta-botones">
            <button type="button" id="btn-confirm-cancelar" class="btn-cancelar-alerta">Cancelar</button>
            <button type="button" id="btn-confirm-aceptar" class="btn-aceptar-eliminar">Eliminar permanentemente</button>
        </footer>
    </article>
</dialog>
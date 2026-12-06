<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear Cuenta — CitaLook</title>
    <link rel="stylesheet" href="css/citalook.css">
    <style>
        .seccion-form {
            border-top: 1px solid var(--borde);
            padding-top: 16px;
            margin-top: 16px;
        }
        .seccion-form__titulo {
            display: block;
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.9px;
            color: var(--acento);
            margin-bottom: 12px;
        }
        .fila-doble {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }
        .pass-wrapper {
            position: relative;
        }
        .btn-ver-pass {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--texto-suave);
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            z-index: 5;
        }
        .btn-ver-pass:hover {
            color: var(--primario);
        }
        .requisitos-pass {
            list-style: none;
            margin-top: 8px;
            font-size: 0.8rem;
            color: var(--texto-suave);
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4px 10px;
        }
        .requisitos-pass li::before {
            content: '○ ';
            font-weight: 700;
        }
        .requisitos-pass li.cumplido {
            color: #1e7e34;
            font-weight: 600;
        }
        .requisitos-pass li.cumplido::before {
            content: '✓ ';
        }
        .msg-coincidencia {
            display: block;
            font-size: 0.8rem;
            margin-top: 6px;
            font-weight: 600;
        }
        @media (max-width: 520px) {
            .fila-doble, .requisitos-pass { grid-template-columns: 1fr; gap: 0; }
        }
    </style>
</head>
<body class="auth-bg">
    <div class="auth-card" style="max-width: 540px;">
        <div style="text-align:center; margin-bottom:14px;">
            <img src="img/logo-citalook.png" alt="CitaLook" style="height:82px; mix-blend-mode:multiply;">
            <h2 style="font-size:1.55rem; margin-top:4px;">Crear cuenta en CitaLook</h2>
            <p style="font-size:0.88rem; color:var(--texto-suave);">Completa tus datos según tu tipo de perfil</p>
        </div>

        @if(session('error') || $errors->any())
            <div style="background:#fde8e8; color:#c81e1e; padding:10px; border-radius:8px; margin-bottom:14px; font-size:0.88rem;">
                {{ session('error') ?? $errors->first() }}
            </div>
        @endif

        <form action="{{ route('register.post') }}" method="POST" id="formRegistro" onsubmit="return verificarEnvio()">
            @csrf

            <!-- Selector de Rol -->
            <div class="campo" style="margin-bottom: 0;">
                <label>¿Cómo deseas usar CitaLook?</label>
                <select name="role_has_user" id="selectRol" required onchange="actualizarFormulario()">
                    <option value="cliente" {{ old('role_has_user') == 'cliente' ? 'selected' : '' }}>Cliente — Quiero reservar servicios a domicilio</option>
                    <option value="profesional" {{ old('role_has_user') == 'profesional' ? 'selected' : '' }}>Profesional — Quiero ofrecer mis servicios</option>
                </select>
            </div>

            <!-- 1. INFORMACIÓN PERSONAL -->
            <div class="seccion-form">
                <span class="seccion-form__titulo">1. Datos Personales</span>
                
                <div class="fila-doble">
                    <div class="campo">
                        <label>Nombres</label>
                        <input type="text" name="name" value="{{ old('name') }}" required minlength="2" maxlength="45"
                               pattern="[A-Za-zÁÉÍÓÚáéíóúÑñ\s]+"
                               title="Ingresa solo letras y espacios"
                               placeholder="Ej: Lina María">
                    </div>

                    <div class="campo">
                        <label>Apellidos</label>
                        <input type="text" name="lastname" value="{{ old('lastname') }}" required minlength="2" maxlength="45"
                               pattern="[A-Za-zÁÉÍÓÚáéíóúÑñ\s]+"
                               title="Ingresa solo letras y espacios"
                               placeholder="Ej: Reina Cruz">
                    </div>
                </div>

                <div class="fila-doble">
                    <div class="campo">
                        <label>Documento de Identidad (DNI)</label>
                        <input type="text" name="dni" value="{{ old('dni') }}" required
                               inputmode="numeric"
                               pattern="[0-9]{6,10}"
                               maxlength="10"
                               oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                               title="Ingresa solo números (6 a 10 dígitos)"
                               placeholder="Ej: 1020304050">
                    </div>

                    <div class="campo">
                        <label>Teléfono / WhatsApp</label>
                        <input type="tel" name="phone" value="{{ old('phone') }}" required
                               inputmode="numeric"
                               pattern="[0-9]{7,10}"
                               maxlength="10"
                               oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                               title="Ingresa solo números (7 a 10 dígitos)"
                               placeholder="Ej: 3001234567">
                    </div>
                </div>
            </div>

            <!-- 2. PERFIL PROFESIONAL -->
            <div id="bloqueProfesional" class="seccion-form" style="display:none; background:var(--alterno); padding:16px; border-radius:12px; border-top:none;">
                <span class="seccion-form__titulo">2. Perfil Profesional</span>

                <div class="fila-doble">
                    <div class="campo">
                        <label>Experiencia Profesional</label>
                        <input type="text" name="experience_professional" id="inputExp" value="{{ old('experience_professional') }}" maxlength="45"
                               placeholder="Ej: 5 años en colorimetría">
                    </div>

                    <div class="campo">
                        <label>Número de Tarjeta Profesional</label>
                        <input type="text" name="professional_card_number" id="inputTarjeta" value="{{ old('professional_card_number') }}" maxlength="45"
                               pattern="[A-Za-z0-9\-]+"
                               title="Ingresa letras, números o guiones sin espacios"
                               placeholder="Ej: TP-1029384">
                    </div>
                </div>

                <div class="campo" style="margin-bottom:0;">
                    <label>Descripción de tu Perfil y Especialidades</label>
                    <textarea name="description_professional" id="inputDesc" rows="3"
                              style="width:100%; padding:11px 14px; border:1.5px solid var(--borde); border-radius:10px; font-family:inherit; font-size:0.94rem; resize:vertical;"
                              placeholder="Describe tu trayectoria, técnicas que dominas y servicios que ofreces...">{{ old('description_professional') }}</textarea>
                </div>
            </div>

            <!-- 3. CREDENCIALES DE ACCESO -->
            <div class="seccion-form">
                <span class="seccion-form__titulo" id="tituloAcceso">2. Datos de Acceso</span>

                <div class="campo">
                    <label>Correo Electrónico</label>
                    <input type="email" name="email_user" value="{{ old('email_user') }}" required
                           autocomplete="off"
                           pattern="^[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}$"
                           title="El correo debe incluir @ y un dominio válido con punto (ej: usuario@correo.com)"
                           placeholder="correo@ejemplo.com">
                </div>

                <div class="campo">
                    <label>Contraseña</label>
                    <div class="pass-wrapper">
                        <input type="password" name="password_user" id="inputPassword" required 
                               minlength="8"
                               autocomplete="new-password"
                               pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}"
                               oninput="validarPassword()"
                               title="Debe tener mínimo 8 caracteres, una mayúscula, una minúscula y un número"
                               placeholder="Ej: CitaLook2026"
                               style="padding-right: 75px;">
                        <button type="button" class="btn-ver-pass" 
                                onclick="const p=document.getElementById('inputPassword'); p.type=p.type==='password'?'text':'password'; this.textContent=p.type==='password'?'Mostrar':'Ocultar';">
                            Mostrar
                        </button>
                    </div>
                    <ul class="requisitos-pass">
                        <li id="req-len">Mínimo 8 caracteres</li>
                        <li id="req-may">Una letra mayúscula</li>
                        <li id="req-min">Una letra minúscula</li>
                        <li id="req-num">Al menos un número</li>
                    </ul>
                </div>
                <div class="campo" style="margin-bottom:6px;">
                    <label>Confirmar Contraseña</label>
                    <div class="pass-wrapper">
                        <input type="password" name="password_user_confirmation" id="inputConfirmPassword" required 
                               minlength="8"
                               autocomplete="new-password"
                               oninput="validarCoincidencia()"
                               placeholder="Repite tu contraseña"
                               style="padding-right: 75px;">
                        <button type="button" class="btn-ver-pass" 
                                onclick="const c=document.getElementById('inputConfirmPassword'); c.type=c.type==='password'?'text':'password'; this.textContent=c.type==='password'?'Mostrar':'Ocultar';">
                            Mostrar
                        </button>
                    </div>
                    <span id="msgCoincidencia" class="msg-coincidencia"></span>
                </div>
            </div>

            <button type="submit" class="boton boton--acento" style="width:100%; margin-top:16px;">Registrarme ahora</button>
        </form>

        <p style="text-align:center; margin-top:16px; font-size:0.9rem;">
            ¿Ya tienes cuenta? <a href="{{ route('login') }}" style="color:var(--acento); font-weight:700; text-decoration:none;">Inicia sesión</a>
        </p>
        <p style="text-align:center; margin-top:6px; font-size:0.86rem;">
            <a href="{{ route('home') }}" style="color:var(--texto-suave); text-decoration:none;">← Volver al inicio</a>
        </p>
    </div>

    <script>
        function actualizarFormulario() {
            const rol = document.getElementById('selectRol').value;
            const bloquePro = document.getElementById('bloqueProfesional');
            const tituloAcceso = document.getElementById('tituloAcceso');
            const inputExp = document.getElementById('inputExp');
            const inputTarjeta = document.getElementById('inputTarjeta');
            const inputDesc = document.getElementById('inputDesc');

            if (rol === 'profesional') {
                bloquePro.style.display = 'block';
                tituloAcceso.textContent = '3. Datos de Acceso';
                inputExp.required = true;
                inputTarjeta.required = true;
                inputDesc.required = true;
            } else {
                bloquePro.style.display = 'none';
                tituloAcceso.textContent = '2. Datos de Acceso';
                inputExp.required = false;
                inputTarjeta.required = false;
                inputDesc.required = false;
            }
        }
        window.addEventListener('DOMContentLoaded', actualizarFormulario);

        function validarPassword() {
            const val = document.getElementById('inputPassword').value;
            document.getElementById('req-len').classList.toggle('cumplido', val.length >= 8);
            document.getElementById('req-may').classList.toggle('cumplido', /[A-Z]/.test(val));
            document.getElementById('req-min').classList.toggle('cumplido', /[a-z]/.test(val));
            document.getElementById('req-num').classList.toggle('cumplido', /[0-9]/.test(val));
            validarCoincidencia();
        }

        function validarCoincidencia() {
            const pass = document.getElementById('inputPassword').value;
            const confirmInput = document.getElementById('inputConfirmPassword');
            const confirm = confirmInput.value;
            const msg = document.getElementById('msgCoincidencia');

            if (confirm.length === 0) {
                msg.textContent = '';
                confirmInput.setCustomValidity('');
                return;
            }
            if (pass === confirm) {
                msg.textContent = '✓ Las contraseñas coinciden';
                msg.style.color = '#1e7e34';
                confirmInput.setCustomValidity('');
            } else {
                msg.textContent = '✕ Las contraseñas no coinciden';
                msg.style.color = '#c81e1e';
                confirmInput.setCustomValidity('Las contraseñas no coinciden');
            }
        }

        function verificarEnvio() {
            validarCoincidencia();
            return document.getElementById('formRegistro').checkValidity();
        }
    </script>
</body>
</html>

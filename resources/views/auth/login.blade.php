<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ingresar — CitaLook</title>
    <link rel="stylesheet" href="css/citalook.css">
    <style>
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
            font-size: 0.82rem;
            font-weight: 600;
            cursor: pointer;
            z-index: 5;
        }
        .btn-ver-pass:hover {
            color: var(--primario);
        }
    </style>
</head>
<body class="auth-bg">
    <div class="auth-card">
        <div style="text-align:center; margin-bottom:20px;">
            <img src="img/logo-citalook.png" alt="CitaLook" style="height:105px; mix-blend-mode:multiply;">
            <h2 style="font-size:1.5rem; margin-top:6px;">Iniciar Sesión</h2>
        </div>

        @if(session('ok'))
            <div style="background:#e6f4ea; color:#1e7e34; padding:10px; border-radius:8px; margin-bottom:14px; font-size:0.88rem; font-weight:600;">
                ✓ {{ session('ok') }}
            </div>
        @endif

        @if(session('error') || $errors->any())
            <div style="background:#fde8e8; color:#c81e1e; padding:10px; border-radius:8px; margin-bottom:14px; font-size:0.88rem;">
                {{ session('error') ?? $errors->first() }}
            </div>
        @endif

        <form action="{{ route('login.post') }}" method="POST" autocomplete="off">
            @csrf
            <div class="campo">
                <label>Correo electrónico</label>
                <input type="email" name="email_user" value="{{ old('email_user') }}" required 
                       autocomplete="off"
                       pattern="^[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}$"
                       title="Ingresa un correo válido con @ y punto"
                       placeholder="usuario@citalook.com">
            </div>

            <div class="campo">
                <label>Contraseña</label>
                <div class="pass-wrapper">
                    <input type="password" name="password_user" id="loginPassword" required minlength="6"
                           autocomplete="new-password"
                           placeholder="••••••••"
                           style="padding-right: 75px;">
                    <button type="button" class="btn-ver-pass" 
                            onclick="const p=document.getElementById('loginPassword'); p.type=p.type==='password'?'text':'password'; this.textContent=p.type==='password'?'Mostrar':'Ocultar';">
                        Mostrar
                    </button>
                </div>
            </div>

            <button type="submit" class="boton" style="width:100%; margin-top:6px;">Ingresar a mi cuenta</button>
        </form>

        <p style="text-align:center; margin-top:20px; font-size:0.9rem;">
            ¿Aún no tienes cuenta? <a href="{{ route('register') }}" style="color:var(--acento); font-weight:700; text-decoration:none;">Regístrate aquí</a>
        </p>
        <p style="text-align:center; margin-top:8px; font-size:0.88rem;">
            <a href="{{ route('home') }}" style="color:var(--texto-suave); text-decoration:none;">← Volver al inicio</a>
        </p>
    </div>
</body>
</html>

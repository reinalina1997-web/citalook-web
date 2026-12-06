<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CitaLook — Potencia tu versión real</title>
    <link rel="stylesheet" href="css/citalook.css">
</head>
<body>

<header class="navbar">
    <div class="contenedor navbar__fila">
        <a href="{{ route('home') }}" class="logo" style="display:flex; align-items:center; gap:10px;">
            <img src="img/logo-citalook.png" alt="CitaLook" style="height:42px; width:auto; mix-blend-mode:multiply;">
            <span>Cita<span>Look</span></span>
        </a>
        <nav class="menu">
            <a href="#como-funciona">Cómo funciona</a>
            <a href="#categorias">Categorías</a>
            <a href="#servicios">Servicios</a>
            <a href="#profesionales">Equipo</a>
            <a href="{{ route('login') }}" class="boton boton--chico">Ingresar</a>
        </nav>
    </div>
</header>

<main>
    <section class="contenedor hero">
        <div>
            <span class="etiqueta">Belleza & Bienestar a Domicilio</span>
            <h1>Potencia tu <em>versión real</em> sin salir de casa</h1>
            <p>Conectamos a los mejores especialistas en cabello, uñas, pestañas, maquillaje y barbería con tu agenda. Tú eliges el servicio, el día y la hora.</p>
            <div style="display:flex; gap:14px; flex-wrap:wrap;">
                <a href="{{ route('login') }}" class="boton boton--acento">Reservar mi cita →</a>
                <a href="#servicios" class="boton boton--borde">Explorar catálogo</a>
            </div>
        </div>

        <div style="text-align:center;">
            <img src="img/logo-citalook.png" 
                 alt="CitaLook - Potencia tu versión real" 
                 style="max-width:400px; width:100%; mix-blend-mode:multiply;">
        </div>
    </section>

    <section class="seccion seccion--alterna" id="como-funciona">
        <div class="contenedor">
            <span class="etiqueta">Experiencia CitaLook</span>
            <h2 class="seccion__titulo">Tu cita en tres pasos</h2>
            <p class="seccion__sub">Pensado para tu comodidad, seguridad y estilo.</p>
            <div class="grid">
                <div class="card">
                    <span class="badge-cat">Paso 01</span>
                    <h3>Elige tu servicio</h3>
                    <p>Explora tratamientos capilares, manicure, lifting de pestañas y barbería con tarifas transparentes.</p>
                </div>
                <div class="card">
                    <span class="badge-cat">Paso 02</span>
                    <h3>Escoge profesional</h3>
                    <p>Consulta perfiles verificados, años de experiencia y reseñas reales de otros clientes.</p>
                </div>
                <div class="card">
                    <span class="badge-cat">Paso 03</span>
                    <h3>Relájate en casa</h3>
                    <p>Tu especialista llega puntual a la dirección indicada con herramientas esterilizadas y productos premium.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="seccion" id="categorias">
        <div class="contenedor">
            <span class="etiqueta">Especialidades</span>
            <h2 class="seccion__titulo">Categorías de Servicio</h2>
            <div class="grid" style="margin-top:28px;">
                <div class="card"><h3>Cabello & Color</h3><p>Cortes de diseño, cepillado, keratina y balayage.</p><small style="color:var(--acento); font-weight:600;">8 servicios disponibles</small></div>
                <div class="card"><h3>Uñas & Spa</h3><p>Manicure semipermanente, acrílicas y spa de manos y pies.</p><small style="color:var(--acento); font-weight:600;">6 servicios disponibles</small></div>
                <div class="card"><h3>Pestañas & Cejas</h3><p>Lifting, laminado de cejas y extensiones pelo a pelo.</p><small style="color:var(--acento); font-weight:600;">5 servicios disponibles</small></div>
                <div class="card"><h3>Barbería & Maquillaje</h3><p>Corte masculino, ritual de barba y maquillaje social.</p><small style="color:var(--acento); font-weight:600;">4 servicios disponibles</small></div>
            </div>
        </div>
    </section>

    <section class="seccion seccion--alterna" id="servicios">
        <div class="contenedor">
            <span class="etiqueta">Catálogo</span>
            <h2 class="seccion__titulo">Los favoritos de nuestros clientes</h2>
            <div class="grid" style="margin-top:28px;">
                <div class="card">
                    <span class="badge-cat">Uñas & Spa • 60 min</span>
                    <h3>Manicure Semipermanente</h3>
                    <p>Limpieza profunda, exfoliación hidratante y esmaltado de alto brillo.</p>
                    <span class="precio"><small>Desde </small>$45.000</span>
                    <a href="{{ route('login') }}" class="boton boton--chico">Reservar ahora</a>
                </div>
                <div class="card">
                    <span class="badge-cat">Cabello & Color • 75 min</span>
                    <h3>Corte + Cepillado</h3>
                    <p>Asesoría según tu tipo de rostro, lavado nutritivo y styling profesional.</p>
                    <span class="precio"><small>Desde </small>$60.000</span>
                    <a href="{{ route('login') }}" class="boton boton--chico">Reservar ahora</a>
                </div>
                <div class="card">
                    <span class="badge-cat">Pestañas & Cejas • 60 min</span>
                    <h3>Lifting de Pestañas</h3>
                    <p>Curvatura natural desde la raíz con tinte nutritivo de larga duración.</p>
                    <span class="precio"><small>Desde </small>$75.000</span>
                    <a href="{{ route('login') }}" class="boton boton--chico">Reservar ahora</a>
                </div>
            </div>
        </div>
    </section>

    <section class="seccion" id="profesionales">
        <div class="contenedor">
            <span class="etiqueta">Nuestro Equipo</span>
            <h2 class="seccion__titulo">Manos expertas, trato cercano</h2>
            <div class="grid" style="margin-top:28px;">
                <div class="card">
                    <span class="badge-cat">★★★★★ 4.9 (42 reseñas)</span>
                    <h3>Camila Gómez</h3>
                    <p>5 años de experiencia en colorimetría, cortes modernos y recuperación capilar.</p>
                </div>
                <div class="card">
                    <span class="badge-cat">★★★★★ 5.0 (38 reseñas)</span>
                    <h3>Valentina Ruiz</h3>
                    <p>4 años de experiencia en nail art, estructura acrílica y rituales spa.</p>
                </div>
                <div class="card">
                    <span class="badge-cat">★★★★☆ 4.8 (29 reseñas)</span>
                    <h3>Andrés Morales</h3>
                    <p>6 años de experiencia en maquillaje social, novias y estilismo editorial.</p>
                </div>
            </div>
        </div>
    </section>
</main>

<footer>
    <div class="contenedor">
        <p>&copy; 2026 <strong>CitaLook</strong> — Belleza profesional a domicilio.</p>
    </div>
</footer>

</body>
</html>

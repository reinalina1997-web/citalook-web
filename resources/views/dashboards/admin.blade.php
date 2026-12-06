<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Administrador — CitaLook</title>
    <link rel="stylesheet" href="{{ asset('css/citalook.css') }}">
</head>
<body class="layout-dash">
    <aside class="sidebar">
        <div>
            <div style="background:#fff; padding:10px; border-radius:12px; text-align:center; margin-bottom:14px;">
                <img src="{{ asset('img/logo-citalook.png') }}" alt="CitaLook" style="height:68px;">
            </div>
            <span class="sidebar__rol">Panel Administrador</span>
            <nav class="sidebar__nav">
                <a href="#resumen" class="activo">Resumen General</a>
                <a href="#categorias">Nueva Categoría</a>
                <a href="#catalogo">Catálogo de Servicios</a>
                <a href="{{ route('admin.usuarios.excel') }}">Exportar Usuarios (Excel)</a>
            </nav>
        </div>
        <div class="sidebar__nav">
            <a href="{{ route('logout') }}">Cerrar Sesión</a>
        </div>
    </aside>

    <main class="dash-main" id="resumen">
        <div class="dash-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
            <div>
                <span class="badge-cat">Administración General</span>
                <h1>Hola, {{ session('usuario.nombre') }}</h1>
            </div>
            <a href="{{ route('admin.usuarios.excel') }}" class="boton boton--acento" style="text-decoration:none;">
                📊 Generar Usuarios (Excel)
            </a>
        </div>

        @if(session('ok'))
            <div style="background:#e6f4ea; color:#1e7e34; padding:12px 18px; border-radius:10px; margin-bottom:20px; font-weight:600;">
                ✓ {{ session('ok') }}
            </div>
        @endif

        <div class="kpi-grid">
            <div class="kpi-card"><small>Clientes Registrados</small><h3>{{ $totalClientes }}</h3></div>
            <div class="kpi-card"><small>Especialistas Activos</small><h3>{{ $totalPros }}</h3></div>
            <div class="kpi-card"><small>Servicios en Catálogo</small><h3>{{ $totalServicios }}</h3></div>
            <div class="kpi-card"><small>Reservas Totales</small><h3>{{ $totalReservas }}</h3></div>
        </div>

        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(300px, 1fr)); gap:22px; margin-bottom:32px;" id="categorias">
            <!-- Crear Categoría -->
            <div class="card">
                <span class="badge-cat">Gestión de Catálogo</span>
                <h3>Nueva Categoría</h3>
                <form action="{{ route('admin.categoria.store') }}" method="POST" style="margin-top:14px;">
                    @csrf
                    <div class="campo">
                        <label>Nombre de la categoría</label>
                        <input type="text" name="name_category" required placeholder="Ej: Estética Facial">
                    </div>
                    <div class="campo">
                        <label>Descripción</label>
                        <input type="text" name="description_category" required placeholder="Ej: Tratamientos faciales a domicilio">
                    </div>
                    <button type="submit" class="boton boton--acento">Guardar Categoría</button>
                </form>
            </div>

            <!-- Crear Servicio -->
            <div class="card">
                <span class="badge-cat">Nuevo Servicio</span>
                <h3>Agregar al Catálogo</h3>
                <form action="{{ route('admin.servicio.store') }}" method="POST" style="margin-top:14px;">
                    @csrf
                    <div class="campo">
                        <label>Categoría</label>
                        <select name="CATEGORY_id_category" required>
                            <option value="">Selecciona categoría...</option>
                            @foreach($categorias as $cat)
                                <option value="{{ $cat->id_category }}">{{ $cat->name_category }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="campo">
                        <label>Nombre del servicio</label>
                        <input type="text" name="name_service" required placeholder="Ej: Limpieza facial profunda">
                    </div>
                    <div class="campo">
                        <label>Descripción corta</label>
                        <input type="text" name="description_service" required placeholder="Incluye exfoliación e hidratación">
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                        <div class="campo">
                            <label>Duración (min)</label>
                            <input type="number" name="duration_minutes_service" value="60" min="15" required>
                        </div>
                        <div class="campo">
                            <label>Precio ($ COP)</label>
                            <input type="number" name="price_service" value="50000" min="5000" step="1000" required>
                        </div>
                    </div>
                    <button type="submit" class="boton boton--acento">Agregar Servicio</button>
                </form>
            </div>
        </div>
        <h2 style="margin-bottom:16px;" id="catalogo">Catálogo de Servicios</h2>
        <div class="tabla-box">
            <table>
                <thead>
                    <tr>
                        <th>Servicio</th>
                        <th>Categoría</th>
                        <th>Duración</th>
                        <th>Precio</th>
                        <th>Estado</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($servicios as $s)
                        <tr>
                            <td><strong>{{ $s->name_service }}</strong><br><small style="color:var(--texto-suave);">{{ $s->description_service }}</small></td>
                            <td>{{ $s->name_category }}</td>
                            <td>{{ $s->duration_minutes_service }} min</td>
                            <td>${{ number_format($s->price_service, 0, ',', '.') }}</td>
                            <td>
                                <span class="estado {{ $s->status_service == 1 ? 'estado--ok' : 'estado--gris' }}">
                                    {{ $s->status_service == 1 ? 'Activo' : 'Inactivo' }}
                                </span>
                            </td>
                            <td>
                                <form action="{{ route('admin.servicio.toggle', $s->id_service) }}" method="POST" style="margin:0;">
                                    @csrf
                                    <button type="submit" class="boton boton--chico">
                                        {{ $s->status_service == 1 ? 'Desactivar' : 'Activar' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" style="text-align:center; color:var(--texto-suave);">No hay servicios registrados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>

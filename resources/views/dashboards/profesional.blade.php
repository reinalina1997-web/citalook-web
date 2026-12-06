<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Profesional — CitaLook</title>
    <link rel="stylesheet" href="{{ asset('css/citalook.css') }}">
</head>
<body class="layout-dash">
    <aside class="sidebar">
        <div>
            <div style="background:#fff; padding:10px; border-radius:12px; text-align:center; margin-bottom:14px;">
                <img src="{{ asset('img/logo-citalook.png') }}" alt="CitaLook" style="height:68px;">
            </div>
            <span class="sidebar__rol">Panel Profesional</span>
            <nav class="sidebar__nav">
                <a href="#" class="activo">Mi Agenda & Citas</a>
                <a href="#perfil-pro">Especialidades & Docs</a>
                <a href="#portafolio">Mi Portafolio</a>
                <a href="#mis-resenas">Mis Reseñas</a>
            </nav>
        </div>
        <div class="sidebar__nav">
            <a href="{{ route('logout') }}">Cerrar Sesión</a>
        </div>
    </aside>

    <main class="dash-main">
        <div class="dash-header">
            <div>
                <span class="badge-cat">Especialista CitaLook</span>
                <h1>Hola, {{ session('usuario.nombre') }}</h1>
            </div>
        </div>

        @if(session('ok'))
            <div style="background:#e6f4ea; color:#1e7e34; padding:12px 18px; border-radius:10px; margin-bottom:20px; font-weight:600;">
                ✓ {{ session('ok') }}
            </div>
        @endif

        <div class="kpi-grid">
            <div class="kpi-card"><small>Citas Reservadas</small><h3>{{ $citas->count() }}</h3></div>
            <div class="kpi-card"><small>Horarios Abiertos</small><h3>{{ $agendas->where('status_agenda', 1)->count() }}</h3></div>
            <div class="kpi-card"><small>Especialidades</small><h3>{{ $misEspecialidades->count() }}</h3></div>
            <div class="kpi-card">
                <small>Mi Calificación</small>
                <h3>★ {{ $resenas->count() > 0 ? number_format($resenas->avg('score_rating'), 1) : '5.0' }} <small style="font-size:0.85rem; color:var(--texto-suave);">({{ $resenas->count() }})</small></h3>
            </div>
        </div>

        <!-- 1. Habilitar horarios en AGENDA -->
        <div class="card" style="margin-bottom:28px;">
            <span class="badge-cat">Disponibilidad</span>
            <h3>Abrir Nuevo Horario en Mi Agenda</h3>
            <form action="{{ route('pro.agenda.store') }}" method="POST" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:14px; align-items:end; margin-top:14px;">
                @csrf
                <div class="campo" style="margin:0;">
                    <label>Fecha disponible</label>
                    <input type="date" name="date_agenda" required min="{{ date('Y-m-d') }}">
                </div>
                <div class="campo" style="margin:0;">
                    <label>Hora inicio</label>
                    <input type="time" name="start_hour_agenda" required>
                </div>
                <div class="campo" style="margin:0;">
                    <label>Hora fin</label>
                    <input type="time" name="end_hour_agenda" required>
                </div>
                <button type="submit" class="boton boton--acento">+ Habilitar Horario</button>
            </form>
        </div>

        <!-- 2. Especialidades y Documentos -->
        <div class="grid" style="margin-bottom:32px;" id="perfil-pro">
            <div class="card">
                <span class="badge-cat">Habilidades</span>
                <h3>Mis Especialidades</h3>
                <form action="{{ route('pro.especialidad.store') }}" method="POST" style="margin-top:12px;">
                    @csrf
                    <div class="campo">
                        <label>Agregar especialidad</label>
                        <select name="id_specialty" required>
                            <option value="">Selecciona una especialidad...</option>
                            @foreach($especialidades as $esp)
                                <option value="{{ $esp->id_specialty }}">{{ $esp->name_specialty }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="boton boton--chico">+ Añadir Especialidad</button>
                </form>

                <div style="margin-top:16px; display:flex; flex-wrap:wrap; gap:8px;">
                    @forelse($misEspecialidades as $me)
                        <span class="estado estado--ok">{{ $me->name_specialty }}</span>
                    @empty
                        <small style="color:var(--texto-suave);">Aún no has agregado especialidades.</small>
                    @endforelse
                </div>
            </div>
            <div class="card">
                <span class="badge-cat">Verificación</span>
                <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap;">
                    <h3 style="margin:0;">Documentos y Certificados</h3>
                    @if($misDocumentos->count() > 0)
                        <button type="button" onclick="toggleFormDocumento()" id="btnMostrarFormDoc" class="boton boton--chico">
                            + Subir otro certificado
                        </button>
                    @endif
                </div>

                @if($misDocumentos->count() > 0)
                    <div style="margin-top:14px;">
                        @foreach($misDocumentos as $doc)
                            <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; background:#f8fafc; border:1px solid #e2e8f0; padding:10px 12px; border-radius:10px; margin-bottom:8px;">
                                <div>
                                    <strong style="display:block; font-size:0.92rem;">{{ $doc->name_document }}</strong>
                                    <small style="color:var(--texto-suave);">{{ $doc->name_document_type }} • {{ $doc->upload_date_document }}</small>
                                </div>
                                <div style="display:flex; align-items:center; gap:8px;">
                                    <span class="estado estado--ok" style="font-size:0.75rem;">Cargado</span>
                                    @if($doc->file_document)
                                        <a href="{{ asset($doc->file_document) }}" target="_blank" class="boton boton--chico" style="text-decoration:none;">Ver</a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <form id="formSubirDocumento" action="{{ route('pro.documento.store') }}" method="POST" enctype="multipart/form-data"
                      style="margin-top:14px; {{ $misDocumentos->count() > 0 ? 'display:none; border-top:1px solid #eee; padding-top:14px;' : '' }}">
                    @csrf
                    <div class="campo">
                        <label>Tipo de documento</label>
                        <select name="id_document_type" required>
                            <option value="">Selecciona tipo de documento...</option>
                            @foreach($tiposDocumento as $td)
                                <option value="{{ $td->id_document_type }}">{{ $td->name_document_type }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="campo">
                        <label>Título o descripción del archivo</label>
                        <input type="text" name="name_document" required placeholder="Ej: Certificado Bioseguridad 2026">
                    </div>
                    <div class="campo">
                        <label>Archivo (PDF o Imagen)</label>
                        <input type="file" name="file_document" accept=".pdf,.jpg,.jpeg,.png" required>
                    </div>
                    <div style="display:flex; gap:8px; align-items:center;">
                        <button type="submit" class="boton boton--chico">Subir Documento</button>
                        @if($misDocumentos->count() > 0)
                            <button type="button" onclick="toggleFormDocumento()" class="boton boton--chico" style="background:#e5e7eb; color:#374151;">Cancelar</button>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        <!-- 3. Portafolio de trabajos realizados -->
        <div class="card" style="margin-bottom:32px;" id="portafolio">
            <span class="badge-cat">Galería</span>
            <h3>Mi Portafolio de Servicios Realizados</h3>
            <form action="{{ route('pro.foto.store') }}" method="POST" enctype="multipart/form-data" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(190px, 1fr)); gap:14px; align-items:end; margin-top:14px;">
                @csrf
                <div class="campo" style="margin:0;">
                    <label>Título del trabajo</label>
                    <input type="text" name="title_photo" required maxlength="45" placeholder="Ej: Balayage y ondas suaves">
                </div>
                <div class="campo" style="margin:0;">
                    <label>Breve descripción</label>
                    <input type="text" name="description_photo" maxlength="100" placeholder="Ej: Técnica sin decoloración agresiva">
                </div>
                <div class="campo" style="margin:0;">
                    <label>Foto del resultado (JPG/PNG)</label>
                    <input type="file" name="image_photo" accept=".jpg,.jpeg,.png,.webp" required>
                </div>
                <button type="submit" class="boton boton--acento">+ Subir Foto</button>
            </form>

            <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(190px, 1fr)); gap:14px; margin-top:20px;">
                @forelse($misFotos as $foto)
                    <div style="border:1px solid #eee; border-radius:12px; overflow:hidden; background:#fff;">
                        <img src="{{ asset($foto->imagen_url_professional_portafoliio) }}" alt="{{ $foto->title_professional_portfolio }}" style="width:100%; height:150px; object-fit:cover; display:block;">
                        <div style="padding:10px; display:flex; justify-content:space-between; align-items:flex-start; gap:6px;">
                            <div>
                                <strong style="display:block; font-size:0.88rem; color:#222;">{{ $foto->title_professional_portfolio }}</strong>
                                <small style="color:var(--texto-suave); font-size:0.78rem;">{{ $foto->description_professional_portafolio }}</small>
                            </div>
                            <form action="{{ route('pro.foto.delete', $foto->id_professional_portafolio) }}" method="POST" style="margin:0;">
                                @csrf
                                <button type="submit" style="background:none; border:none; color:#b91c1c; cursor:pointer; font-size:0.9rem; font-weight:700;" title="Eliminar">✕</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <small style="color:var(--texto-suave); grid-column:1 / -1;">Aún no has subido fotos de tus trabajos.</small>
                @endforelse
            </div>
        </div>
        <h2 style="margin-bottom:16px;">Servicios Programados a Domicilio</h2>
        <div class="tabla-box" style="margin-bottom:32px;">
            <table>
                <thead>
                    <tr>
                        <th>Fecha y Hora</th>
                        <th>Cliente</th>
                        <th>Teléfono</th>
                        <th>Servicio</th>
                        <th>Dirección Domicilio</th>
                        <th>Estado</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($citas as $c)
                        <tr>
                            <td>{{ $c->date_agenda }} • {{ $c->start_hour_agenda }}</td>
                            <td><strong>{{ $c->name_customer }} {{ $c->lastname_customer }}</strong></td>
                            <td>{{ $c->phone_customer }}</td>
                            <td>{{ $c->name_service }}</td>
                            <td>{{ $c->address_request }}</td>
                            <td>
                                <span class="estado {{ $c->status_reservation === 'Cancelada' ? 'estado--gris' : 'estado--ok' }}">
                                    {{ $c->status_reservation }}
                                </span>
                            </td>
                            <td>
                                @if($c->status_reservation !== 'Cancelada')
                                    <form action="{{ route('pro.cita.cancelar', $c->id_reservation) }}" method="POST" onsubmit="return confirm('¿Seguro que deseas cancelar esta cita con el cliente?');" style="margin:0;">
                                        @csrf
                                        <button type="submit" class="boton boton--chico" style="background:#fee2e2; color:#b91c1c; border:1px solid #fecaca;">
                                            Cancelar
                                        </button>
                                    </form>
                                @else
                                    <small style="color:var(--texto-suave);">—</small>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" style="text-align:center; color:var(--texto-suave);">Aún no tienes citas reservadas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <h2 style="margin-bottom:16px;">Mis Bloques de Agenda</h2>
        <div class="tabla-box">
            <table>
                <thead>
                    <tr><th>Fecha</th><th>Inicio</th><th>Fin</th><th>Estado</th></tr>
                </thead>
                <tbody>
                    @forelse($agendas as $a)
                        <tr>
                            <td>{{ $a->date_agenda }}</td>
                            <td>{{ $a->start_hour_agenda }}</td>
                            <td>{{ $a->end_hour_agenda }}</td>
                            <td><span class="estado {{ $a->status_agenda ? 'estado--ok' : 'estado--pendiente' }}">{{ $a->status_agenda ? 'Disponible' : 'Reservado' }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" style="text-align:center; color:var(--texto-suave);">No has abierto horarios todavía.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <h2 style="margin:32px 0 16px;" id="mis-resenas">Reseñas y Comentarios de Mis Clientes</h2>
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(280px, 1fr)); gap:16px;">
            @forelse($resenas as $rev)
                <div class="card" style="margin:0;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                        <div>
                            <strong>{{ $rev->name_customer }} {{ $rev->lastname_customer }}</strong>
                            <small style="display:block; color:var(--texto-suave);">{{ $rev->name_service }} • {{ \Carbon\Carbon::parse($rev->date_rating)->format('Y-m-d') }}</small>
                        </div>
                        <span style="color:#e68a00; font-weight:700; font-size:1rem;">
                            {{ str_repeat('★', $rev->score_rating) }}
                        </span>
                    </div>
                    <p style="margin:0; color:#444; font-size:0.95rem;">"{{ $rev->comment_rating }}"</p>
                </div>
            @empty
                <div class="card" style="grid-column:1 / -1; text-align:center; color:var(--texto-suave);">
                    Aún no has recibido comentarios de tus clientes.
                </div>
            @endforelse
        </div>
    </main>

    <script>
        function toggleFormDocumento() {
            const form = document.getElementById('formSubirDocumento');
            const btn  = document.getElementById('btnMostrarFormDoc');
            const estaOculto = form.style.display === 'none';

            form.style.display = estaOculto ? 'block' : 'none';
            if (btn) btn.style.display = estaOculto ? 'none' : 'inline-block';
        }
    </script>
</body>
</html>

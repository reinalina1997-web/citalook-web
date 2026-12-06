<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Cliente — CitaLook</title>
    <link rel="stylesheet" href="{{ asset('css/citalook.css') }}">
</head>
<body class="layout-dash">
    <aside class="sidebar">
        <div>
            <div style="background:#fff; padding:10px; border-radius:12px; text-align:center; margin-bottom:14px;">
                <img src="{{ asset('img/logo-citalook.png') }}" alt="CitaLook" style="height:68px;">
            </div>
            <span class="sidebar__rol">Panel del Cliente</span>
            <nav class="sidebar__nav">
                <a href="#agendar" class="activo">Reservar Cita</a>
                <a href="#cercanos">Profesionales & Reseñas</a>
                <a href="#mis-citas">Mis Citas Agendadas</a>
            </nav>
        </div>
        <div class="sidebar__nav">
            <a href="{{ route('logout') }}">Cerrar Sesión</a>
        </div>
    </aside>

    <main class="dash-main">
        <div class="dash-header">
            <div>
                <span class="badge-cat">Bienvenido(a) de nuevo</span>
                <h1>Hola, {{ session('usuario.nombre') }}</h1>
            </div>
        </div>

        @if(session('ok'))
            <div style="background:#e6f4ea; color:#1e7e34; padding:12px 18px; border-radius:10px; margin-bottom:20px; font-weight:600;">
                ✓ {{ session('ok') }}
            </div>
        @endif

        @if(session('error'))
            <div style="background:#fdecea; color:#b71c1c; padding:12px 18px; border-radius:10px; margin-bottom:20px; font-weight:600;">
                ⚠ {{ session('error') }}
            </div>
        @endif

        <div class="kpi-grid">
            <div class="kpi-card"><small>Mis Citas Agendadas</small><h3>{{ $citas->count() }}</h3></div>
            <div class="kpi-card"><small>Horarios Disponibles</small><h3>{{ $agendas->count() }}</h3></div>
            <div class="kpi-card"><small>Especialistas Activos</small><h3>{{ $profesionalesCercanos->count() }}</h3></div>
        </div>
        <!-- 1. Formulario de Reserva por Zona y Multi-Servicio -->
        <div class="card" style="margin-bottom:32px;" id="agendar">
            <span class="badge-cat">Nueva Solicitud</span>
            <h3>Agendar Servicio(s) a Domicilio</h3>
            <form action="{{ route('cliente.reservar.store') }}" method="POST" style="margin-top:16px;" onsubmit="return validarServiciosSeleccionados()">
                @csrf

                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:14px; margin-bottom:16px;">
                    <div class="campo" style="margin:0;">
                        <label>1. Localidad (Bogotá)</label>
                        <select id="selectLocalidad" onchange="filtrarBarrios()" required>
                            <option value="">Selecciona localidad...</option>
                            @foreach($localidades as $loc)
                                <option value="{{ $loc->id_district }}">{{ $loc->name_district }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="campo" style="margin:0;">
                        <label>2. Barrio</label>
                        <select name="id_neighborhood" id="selectBarrio" required>
                            <option value="">Primero elige localidad...</option>
                            @foreach($barrios as $b)
                                <option value="{{ $b->id_neighborhood }}" data-district="{{ $b->DISTRICT_id_district }}">
                                    {{ $b->name_neighborhood }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="campo" style="margin:0;">
                        <label>3. Dirección exacta</label>
                        <input type="text" name="address_request" required placeholder="Ej: Calle 68 # 24-15, Apto 301">
                    </div>
                </div>

                <div class="campo" style="margin-bottom:16px;">
                    <label>4. Selecciona uno o varios servicios deseados</label>
                    <details id="dropdownServicios" style="border:1px solid #ccc; border-radius:10px; background:#fff; position:relative;">
                        <summary id="textoDropdownServicios" style="padding:11px 14px; cursor:pointer; font-weight:500; color:#333; list-style:none; display:flex; justify-content:space-between; align-items:center;">
                            <span>Selecciona uno o varios servicios...</span>
                            <span style="font-size:0.8rem; color:#666;">▼</span>
                        </summary>
                        <div style="max-height:210px; overflow-y:auto; border-top:1px solid #eee; padding:10px; background:#fafafa; display:grid; grid-template-columns:repeat(auto-fit, minmax(230px, 1fr)); gap:8px;">
                            @foreach($servicios as $s)
                                <label style="display:flex; align-items:center; gap:8px; background:#fff; padding:8px 10px; border-radius:8px; border:1px solid #eee; cursor:pointer; font-weight:500; margin:0;">
                                    <input type="checkbox"
                                           name="id_services[]"
                                           value="{{ $s->id_service }}"
                                           class="chk-servicio"
                                           data-cat="{{ mb_strtolower($s->name_category) }}"
                                           data-price="{{ $s->price_service }}"
                                           data-duration="{{ $s->duration_minutes_service }}"
                                           onchange="actualizarServiciosYProfesionales()"
                                           style="width:auto; margin:0;">
                                    <span style="font-size:0.88rem;">
                                        {{ $s->name_service }} — <strong>${{ number_format($s->price_service, 0, ',', '.') }}</strong>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </details>

                    <div style="display:flex; align-items:center; gap:12px; margin-top:10px; flex-wrap:wrap;">
                        <label style="margin:0; font-weight:600; font-size:0.9rem;">¿Para cuántas personas es el servicio?</label>
                        <input type="number"
                               name="cantidad_personas"
                               id="selectCantidadPersonas"
                               value="1"
                               min="1"
                               max="30"
                               oninput="actualizarServiciosYProfesionales()"
                               style="width:90px; padding:6px 12px; border-radius:8px; border:1px solid #ccc; font-weight:600;">
                        <small style="color:var(--texto-suave);">persona(s)</small>
                    </div>

                    <div id="resumenMultiServicio" style="display:none; margin-top:8px; background:#fff7ed; border:1px solid #fed7aa; padding:8px 14px; border-radius:8px; font-size:0.9rem; color:#9a3412;">
                        Servicios: <strong id="cantServiciosTxt">0</strong> • Personas: <strong id="cantPersonasTxt">1</strong> • Duración estimada: <strong id="duracionTotalTxt">0 min</strong> • Total a pagar: <strong id="totalPagarTxt">$0</strong>
                    </div>
                </div>
                <!-- Alerta inteligente cuando se necesitan 2 profesionales -->
                <div id="alertaDosProfesionales" style="display:none; background:#fef3c7; border:1px solid #f59e0b; color:#92400e; padding:12px 16px; border-radius:10px; margin-bottom:16px; font-size:0.92rem;">
                    <strong>⚠ Se requieren 2 especialistas en esta zona:</strong>
                    <span id="detalleDosProfesionales"></span>
                </div>

                <!-- PASO 3: Profesional(es) de la zona, Horario y Pago -->
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:14px;">
                    <div class="campo">
                        <label id="lblProfesional1">5. Profesional disponible en tu zona</label>
                        <select id="selectProfesional" onchange="filtrarHorariosPorProfesional(1)" required>
                            <option value="">Elige localidad y servicio(s)...</option>
                            @foreach($profesionalesEspecialistas as $pe)
                                <option value="{{ $pe->id_professional }}"
                                        data-esp="{{ mb_strtolower($pe->especialidades ?? '') }}"
                                        data-districts="{{ $pe->districts_ids ?? '' }}">
                                    {{ $pe->name_professional }} {{ $pe->lastname_professional }} {{ $pe->especialidades ? '('.$pe->especialidades.')' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="campo">
                        <label id="lblAgenda1">6. Horario disponible</label>
                        <select name="id_agenda" id="selectAgenda" required>
                            <option value="">Primero elige un profesional...</option>
                            @foreach($agendas as $a)
                                <option value="{{ $a->id_agenda }}"
                                        data-pro="{{ $a->PROFESSIONAL_id_professional }}"
                                        data-date="{{ $a->date_agenda }}"
                                        data-start="{{ substr($a->start_hour_agenda, 0, 5) }}">
                                    {{ $a->date_agenda }} • {{ substr($a->start_hour_agenda, 0, 5) }} a {{ substr($a->end_hour_agenda, 0, 5) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="campo" id="boxProfesional2" style="display:none;">
                        <label id="lblProfesional2">5B. Segundo especialista (en tu zona)</label>
                        <select id="selectProfesional2" onchange="filtrarHorariosPorProfesional(2)">
                            <option value="">Selecciona segundo especialista...</option>
                            @foreach($profesionalesEspecialistas as $pe)
                                <option value="{{ $pe->id_professional }}"
                                        data-esp="{{ mb_strtolower($pe->especialidades ?? '') }}"
                                        data-districts="{{ $pe->districts_ids ?? '' }}">
                                    {{ $pe->name_professional }} {{ $pe->lastname_professional }} {{ $pe->especialidades ? '('.$pe->especialidades.')' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="campo" id="boxAgenda2" style="display:none;">
                        <label id="lblAgenda2">6B. Horario segundo especialista</label>
                        <select name="id_agenda_2" id="selectAgenda2">
                            <option value="">Primero elige segundo especialista...</option>
                            @foreach($agendas as $a)
                                <option value="{{ $a->id_agenda }}"
                                        data-pro="{{ $a->PROFESSIONAL_id_professional }}"
                                        data-date="{{ $a->date_agenda }}"
                                        data-start="{{ substr($a->start_hour_agenda, 0, 5) }}">
                                    {{ $a->date_agenda }} • {{ substr($a->start_hour_agenda, 0, 5) }} a {{ substr($a->end_hour_agenda, 0, 5) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="campo">
                        <label>7. Método de pago</label>
                        <select name="id_payment_method" required>
                            <option value="">¿Cómo deseas pagar?</option>
                            @foreach($metodosPago as $mp)
                                <option value="{{ $mp->id_payment_method }}">{{ $mp->name_payment_method }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <button type="submit" class="boton boton--acento" style="margin-top:8px;">Confirmar Reserva</button>
            </form>
        </div>
        <!-- 2. Profesionales más cercanos, cobertura, portafolio y reseñas -->
        <div id="cercanos" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:16px;">
            <div>
                <span class="badge-cat">Cerca de ti</span>
                <h2 style="margin:4px 0 0;">Profesionales Cercanos & Reseñas</h2>
            </div>
            <select id="filtroLocalidadPro" onchange="filtrarProfesionalesCercanos()" style="padding:10px 14px; border-radius:10px; border:1px solid #ddd; min-width:230px;">
                <option value="">Todas las localidades de Bogotá</option>
                @foreach($localidades as $loc)
                    <option value="{{ $loc->id_district }}">{{ $loc->name_district }}</option>
                @endforeach
            </select>
        </div>

        <div id="gridProfesionalesCercanos" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(280px, 1fr)); gap:18px; margin-bottom:36px;">
            @forelse($profesionalesCercanos as $pro)
                <div class="card card-pro-cercano" data-districts="{{ $pro->districts_ids }}" style="display:flex; flex-direction:column; justify-content:space-between;">
                    <div>
                        <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:8px;">
                            <div>
                                <h3 style="margin:0;">{{ $pro->name_professional }} {{ $pro->lastname_professional }}</h3>
                                <small style="color:var(--texto-suave);">{{ $pro->experience_professional }} de experiencia</small>
                            </div>
                            <span class="estado estado--ok" style="white-space:nowrap;">
                                ★ {{ number_format($pro->promedio_rating, 1) }} ({{ $pro->total_resenas }})
                            </span>
                        </div>

                        <p style="margin:10px 0; font-size:0.92rem; color:#444;">
                            {{ $pro->description_professional ?? 'Especialista certificado en belleza y bienestar a domicilio.' }}
                        </p>

                        <div style="margin-bottom:10px; display:flex; flex-wrap:wrap; gap:6px;">
                            @forelse($pro->cobertura as $cob)
                                <span style="background:#fff3e6; color:#b35900; font-size:0.78rem; padding:3px 9px; border-radius:20px; font-weight:600;">
                                    📍 {{ $cob->name_district }}
                                </span>
                            @empty
                                <small style="color:var(--texto-suave);">📍 Cobertura general en Bogotá</small>
                            @endforelse
                        </div>

                        @if($pro->fotos->count() > 0)
                            <div style="margin:12px 0;">
                                <small style="font-weight:700; display:block; margin-bottom:6px;">Trabajos realizados:</small>
                                <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(110px, 140px)); gap:8px;">
                                    @foreach($pro->fotos as $foto)
                                        <a href="{{ asset($foto->imagen_url_professional_portafoliio) }}" target="_blank" title="{{ $foto->title_professional_portfolio }} — {{ $foto->description_professional_portafolio }}" style="display:block; text-decoration:none;">
                                            <img src="{{ asset($foto->imagen_url_professional_portafoliio) }}" alt="{{ $foto->title_professional_portfolio }}" style="width:100%; height:110px; object-fit:cover; border-radius:10px; border:1px solid #eee; display:block;">
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <div style="border-top:1px solid #eee; padding-top:10px; margin-top:8px;">
                            <small style="font-weight:700; display:block; margin-bottom:6px;">Últimas reseñas de clientes:</small>
                            @forelse($pro->resenas as $rev)
                                <div style="background:#fafafa; padding:8px 10px; border-radius:8px; margin-bottom:6px; font-size:0.85rem;">
                                    <div style="display:flex; justify-content:space-between;">
                                        <strong>{{ $rev->name_customer }}</strong>
                                        <span style="color:#e68a00;">{{ str_repeat('★', $rev->score_rating) }}</span>
                                    </div>
                                    <p style="margin:3px 0 0; color:#555;">"{{ $rev->comment_rating }}"</p>
                                </div>
                            @empty
                                <small style="color:var(--texto-suave);">Aún no tiene reseñas escritas. ¡Sé el primero en calificar!</small>
                            @endforelse
                        </div>
                    </div>
                </div>
            @empty
                <p style="color:var(--texto-suave);">No hay profesionales activos registrados todavía.</p>
            @endforelse
        </div>
        <h2 style="margin-bottom:16px;" id="mis-citas">Mis Citas Agendadas</h2>
        <div class="tabla-box">
            <table>
                <thead>
                    <tr>
                        <th>Fecha y Hora</th>
                        <th>Servicio(s)</th>
                        <th>Valor Total</th>
                        <th>Profesional</th>
                        <th>Dirección</th>
                        <th>Estado</th>
                        <th>Reseña / Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($citas as $c)
                        <tr>
                            <td>{{ $c->date_agenda }} • {{ substr($c->start_hour_agenda, 0, 5) }}</td>
                            <td><strong>{{ $c->name_service }}</strong></td>
                            <td>${{ number_format($c->price_service, 0, ',', '.') }}</td>
                            <td>{{ $c->name_professional }} {{ $c->lastname_professional }}</td>
                            <td>{{ $c->address_request }}</td>
                            <td>
                                <span class="estado {{ $c->status_reservation === 'Cancelada' ? 'estado--gris' : 'estado--ok' }}">
                                    {{ $c->status_reservation }}
                                </span>
                            </td>
                            <td>
                                @if($c->status_reservation === 'Cancelada')
                                    <small style="color:var(--texto-suave);">Cita cancelada</small>
                                @else
                                    @if($c->id_rating)
                                        <span style="color:#e68a00; font-weight:700; display:block; margin-bottom:6px;">{{ str_repeat('★', $c->score_rating) }} Calificada</span>
                                    @else
                                        <form action="{{ route('cliente.resena.store') }}" method="POST" style="display:flex; gap:6px; align-items:center; flex-wrap:wrap; margin:0 0 8px 0;">
                                            @csrf
                                            <input type="hidden" name="id_reservation" value="{{ $c->id_reservation }}">
                                            <select name="score_rating" required style="padding:5px 8px; border-radius:8px; border:1px solid #ccc; font-size:0.85rem;">
                                                <option value="5">5 ★</option>
                                                <option value="4">4 ★</option>
                                                <option value="3">3 ★</option>
                                                <option value="2">2 ★</option>
                                                <option value="1">1 ★</option>
                                            </select>
                                            <input type="text" name="comment_rating" required placeholder="Escribe tu reseña..." style="padding:5px 8px; border-radius:8px; border:1px solid #ccc; font-size:0.85rem; width:130px;">
                                            <button type="submit" class="boton boton--chico">Enviar</button>
                                        </form>
                                    @endif

                                    <!-- Botón y mini-formulario para cambiar hora -->
                                    <details style="margin-bottom:8px;">
                                        <summary class="boton boton--chico" style="background:#fef3c7; color:#92400e; border:1px solid #fde68a; cursor:pointer; display:inline-block;">
                                            ✎ Cambiar hora
                                        </summary>
                                        <form action="{{ route('cliente.reserva.reprogramar', $c->id_reservation) }}" method="POST" style="margin-top:6px; display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                                            @csrf
                                            <select name="nueva_id_agenda" required style="padding:5px 8px; border-radius:8px; border:1px solid #ccc; font-size:0.82rem; max-width:190px;">
                                                <option value="">Elige nuevo horario...</option>
                                                @foreach($agendas->where('PROFESSIONAL_id_professional', $c->id_professional) as $agDisp)
                                                    <option value="{{ $agDisp->id_agenda }}">
                                                        {{ $agDisp->date_agenda }} • {{ substr($agDisp->start_hour_agenda, 0, 5) }} a {{ substr($agDisp->end_hour_agenda, 0, 5) }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="boton boton--chico">Guardar</button>
                                        </form>
                                    </details>

                                    <form action="{{ route('cliente.reserva.cancelar', $c->id_reservation) }}" method="POST" onsubmit="return confirm('¿Seguro que deseas cancelar esta cita?');" style="margin:0;">
                                        @csrf
                                        <button type="submit" class="boton boton--chico" style="background:#fee2e2; color:#b91c1c; border:1px solid #fecaca;">
                                            Cancelar cita
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" style="text-align:center; color:var(--texto-suave);">Aún no has agendado ninguna cita.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </main>
    <script>
        function quitarAcentos(texto) {
            return texto.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        }

        function validarServiciosSeleccionados() {
            const marcados = document.querySelectorAll('.chk-servicio:checked');
            if (marcados.length === 0) {
                alert('Por favor marca al menos un servicio deseado.');
                return false;
            }
            return true;
        }

        function sumarMinutosAHora(horaStr, minutosASumar) {
            const [hh, mm] = horaStr.split(':').map(Number);
            const totalMin = hh * 60 + mm + minutosASumar;
            const finH = String(Math.floor(totalMin / 60)).padStart(2, '0');
            const finM = String(totalMin % 60).padStart(2, '0');
            return { texto: `${finH}:${finM}`, minutosTotales: totalMin };
        }

        function actualizarServiciosYProfesionales() {
            const idLocalidad   = document.getElementById('selectLocalidad').value;
            const rawPersonas   = parseInt(document.getElementById('selectCantidadPersonas')?.value || 1);
            const cantPersonas  = isNaN(rawPersonas) || rawPersonas < 1 ? 1 : rawPersonas;
            const marcados      = Array.from(document.querySelectorAll('.chk-servicio:checked'));
            const cajaResumen   = document.getElementById('resumenMultiServicio');
            const alerta2       = document.getElementById('alertaDosProfesionales');
            const boxPro2       = document.getElementById('boxProfesional2');
            const boxAg2        = document.getElementById('boxAgenda2');
            const selPro1       = document.getElementById('selectProfesional');
            const selPro2       = document.getElementById('selectProfesional2');
            const textoDropdown = document.querySelector('#textoDropdownServicios span:first-child');

            let precioUnitarioTotal = 0;
            let minutosUnitarioTotal = 0;
            const serviciosInfo = [];

            marcados.forEach(chk => {
                precioUnitarioTotal  += parseFloat(chk.getAttribute('data-price') || 0);
                minutosUnitarioTotal += parseInt(chk.getAttribute('data-duration') || 60);
                const catLimpia = quitarAcentos(chk.getAttribute('data-cat') || '');
                const palabra   = catLimpia.split(' ') || '';
                const nombreSrv = chk.parentElement.textContent.split('—').trim();
                serviciosInfo.push({ palabra, nombre: nombreSrv });
            });

            const totalPrecio  = precioUnitarioTotal * cantPersonas;
            const totalMinutos = minutosUnitarioTotal * cantPersonas;
            const horas        = Math.floor(totalMinutos / 60);
            const minsResto    = totalMinutos % 60;
            const textoTiempo  = horas > 0
                ? `${totalMinutos} min (${horas}h ${minsResto}m)`
                : `${totalMinutos} min`;

            if (marcados.length > 0) {
                textoDropdown.textContent = `${marcados.length} servicio(s) seleccionado(s): ${serviciosInfo.map(s => s.nombre).join(', ')}`;
                cajaResumen.style.display = 'block';
                document.getElementById('cantServiciosTxt').textContent = marcados.length;
                document.getElementById('cantPersonasTxt').textContent  = cantPersonas;
                document.getElementById('duracionTotalTxt').textContent = textoTiempo;
                document.getElementById('totalPagarTxt').textContent    = '$' + totalPrecio.toLocaleString('es-CO');
            } else {
                textoDropdown.textContent = 'Selecciona uno o varios servicios...';
                cajaResumen.style.display = 'none';
            }

            const pro1Previo = selPro1.value;
            const pro2Previo = selPro2.value;

            const opciones1 = selPro1.querySelectorAll('option[data-esp]');
            const opciones2 = selPro2.querySelectorAll('option[data-esp]');

            const cubreZona = (op) => {
                if (!idLocalidad) return false;
                const listaLocalidades = (op.getAttribute('data-districts') || '').split(',').filter(Boolean);
                return listaLocalidades.includes(idLocalidad);
            };

            let hacenTodoEnZona = 0;
            opciones1.forEach(op => {
                const espLimpia = quitarAcentos(op.getAttribute('data-esp') || '');
                const cumpleServicios = serviciosInfo.every(s => !s.palabra || espLimpia.includes(s.palabra));
                const visible = cubreZona(op) && (serviciosInfo.length === 0 || cumpleServicios);
                op.style.display = visible ? 'block' : 'none';
                if (visible && serviciosInfo.length > 0) hacenTodoEnZona++;
            });

            if (idLocalidad && serviciosInfo.length >= 2 && hacenTodoEnZona === 0) {
                const srv1 = serviciosInfo;
                const srv2 = serviciosInfo[serviciosInfo.length - 1];

                alerta2.style.display = 'block';
                document.getElementById('detalleDosProfesionales').textContent =
                    `Ningún especialista en tu zona realiza "${srv1.nombre}" y "${srv2.nombre}" juntos. Elige 2 especialistas disponibles en tu zona:`;

                document.getElementById('lblProfesional1').textContent = `5A. Especialista para ${srv1.nombre}`;
                document.getElementById('lblAgenda1').textContent = `6A. Horario (${srv1.nombre})`;
                document.getElementById('lblProfesional2').textContent = `5B. Especialista para ${srv2.nombre}`;
                document.getElementById('lblAgenda2').textContent = `6B. Horario (${srv2.nombre})`;

                boxPro2.style.display = 'block';
                boxAg2.style.display  = 'block';
                selPro2.required = true;
                document.getElementById('selectAgenda2').required = true;

                opciones1.forEach(op => {
                    const espLimpia = quitarAcentos(op.getAttribute('data-esp') || '');
                    op.style.display = (cubreZona(op) && (!srv1.palabra || espLimpia.includes(srv1.palabra))) ? 'block' : 'none';
                });

                opciones2.forEach(op => {
                    const espLimpia = quitarAcentos(op.getAttribute('data-esp') || '');
                    op.style.display = (cubreZona(op) && (!srv2.palabra || espLimpia.includes(srv2.palabra))) ? 'block' : 'none';
                });
            } else {
                alerta2.style.display = 'none';
                boxPro2.style.display = 'none';
                boxAg2.style.display  = 'none';
                selPro2.required = false;
                document.getElementById('selectAgenda2').required = false;

                document.getElementById('lblProfesional1').textContent = '5. Profesional disponible en tu zona';
                document.getElementById('lblAgenda1').textContent = '6. Horario disponible';
            }

            const opt1Actual = Array.from(opciones1).find(o => o.value === pro1Previo && o.style.display !== 'none');
            selPro1.value = opt1Actual ? pro1Previo : '';
            filtrarHorariosPorProfesional(1);

            const opt2Actual = Array.from(opciones2).find(o => o.value === pro2Previo && o.style.display !== 'none');
            selPro2.value = opt2Actual ? pro2Previo : '';
            filtrarHorariosPorProfesional(2);
        }

        function filtrarHorariosPorProfesional(num) {
            const idPro     = document.getElementById(num === 2 ? 'selectProfesional2' : 'selectProfesional').value;
            const selAgenda = document.getElementById(num === 2 ? 'selectAgenda2' : 'selectAgenda');
            const opciones  = selAgenda.querySelectorAll('option[data-pro]');

            const rawPersonas  = parseInt(document.getElementById('selectCantidadPersonas')?.value || 1);
            const cantPersonas = isNaN(rawPersonas) || rawPersonas < 1 ? 1 : rawPersonas;
            const marcados     = Array.from(document.querySelectorAll('.chk-servicio:checked'));
            let minutosBase    = 0;
            marcados.forEach(chk => {
                minutosBase += parseInt(chk.getAttribute('data-duration') || 60);
            });
            const duracionTotal = (minutosBase > 0 ? minutosBase : 60) * cantPersonas;

            selAgenda.value = '';
            let disponibles = 0;

            opciones.forEach(op => {
                if (!idPro || op.getAttribute('data-pro') !== idPro) {
                    op.style.display = 'none';
                    return;
                }

                const fecha        = op.getAttribute('data-date');
                const horaIni      = op.getAttribute('data-start');
                const [hIni, mIni] = horaIni.split(':').map(Number);
                const minInicio    = hIni * 60 + mIni;
                const horaFin      = sumarMinutosAHora(horaIni, duracionTotal);

                // Límite de jornada: Mañana hasta 11:00 (660 min) | Tarde hasta 20:00 (1200 min)
                const limiteJornada = minInicio < 660 ? 660 : 1200;

                if (horaFin.minutosTotales <= limiteJornada) {
                    op.style.display = 'block';
                    op.textContent   = `${fecha} • ${horaIni} a ${horaFin.texto}`;
                    disponibles++;
                } else {
                    op.style.display = 'none';
                }
            });

            if (idPro && disponibles === 0) {
                selAgenda.options.textContent = 'No alcanza en una sola jornada (reduce personas o divide cita)';
            } else if (idPro) {
                selAgenda.options.textContent = `Selecciona horario (${disponibles} disponibles)...`;
            } else {
                selAgenda.options.textContent = 'Primero elige un profesional...';
            }
        }

        function filtrarBarrios() {
            const idDistrict = document.getElementById('selectLocalidad').value;
            const selectBarrio = document.getElementById('selectBarrio');
            const opciones = selectBarrio.querySelectorAll('option[data-district]');

            selectBarrio.value = '';
            opciones.forEach(op => {
                op.style.display = (op.getAttribute('data-district') === idDistrict) ? 'block' : 'none';
            });

            actualizarServiciosYProfesionales();

            const filtroPro = document.getElementById('filtroLocalidadPro');
            if (filtroPro) {
                filtroPro.value = idDistrict;
                filtrarProfesionalesCercanos();
            }
        }

        function filtrarProfesionalesCercanos() {
            const districtId = document.getElementById('filtroLocalidadPro').value;
            const tarjetas = document.querySelectorAll('.card-pro-cercano');

            tarjetas.forEach(card => {
                const zonas = card.getAttribute('data-districts').split(',').filter(Boolean);
                if (!districtId || zonas.length === 0 || zonas.includes(districtId)) {
                    card.style.display = 'flex';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        // Cerrar desplegable de servicios al hacer clic fuera
        document.addEventListener('click', function(e) {
            const dropdown = document.getElementById('dropdownServicios');
            if (dropdown && !dropdown.contains(e.target)) {
                dropdown.removeAttribute('open');
            }
        });
    </script>
</body>
</html>

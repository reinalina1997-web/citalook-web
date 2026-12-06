<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Http\Controllers\AuthController;

// 1. Página Principal
Route::get('/', function () {
    $categorias = DB::table('CATEGORY')->where('status_category', 1)->limit(8)->get();
    $servicios  = DB::table('SERVICE as s')
        ->join('CATEGORY as c', 'c.id_category', '=', 's.CATEGORY_id_category')
        ->select('s.*', 'c.name_category')
        ->where('s.status_service', 1)
        ->limit(6)
        ->get();
    $profesionales = DB::table('PROFESSIONAL')->where('status_professional', 1)->limit(3)->get();

    return view('home', compact('categorias', 'servicios', 'profesionales'));
})->name('home');

// 2. Autenticación
Route::get('/ingresar', [AuthController::class, 'showLogin'])->name('login');
Route::post('/ingresar', [AuthController::class, 'login'])->name('login.post');
Route::get('/registro', [AuthController::class, 'showRegistro'])->name('register');
Route::post('/registro', [AuthController::class, 'registro'])->name('register.post');
Route::get('/salir', [AuthController::class, 'logout'])->name('logout');

// Ruta rápida para crear el Administrador inicial
Route::get('/crear-admin', function () {
    $user = DB::table('USER')->where('email_user', 'admin@citalook.com')->first();

    if (!$user) {
        $idUser = DB::table('USER')->insertGetId([
            'email_user'      => 'admin@citalook.com',
            'password_user'   => Hash::make('Admin2026'),
            'role_has_user'   => 'admin',
            'status_user'     => 1,
            'created_at_user' => now(),
        ]);
    } else {
        $idUser = $user->id_user;
    }

    $perfilAdmin = DB::table('ADMINISTRATIVE')->where('USER_id_user', $idUser)->first();
    if (!$perfilAdmin) {
        DB::table('ADMINISTRATIVE')->insert([
            'name_administrative'     => 'Admin',
            'lastname_administrative' => 'CitaLook',
            'dni_administrative'      => 1000000000,
            'phone_administrative'    => '3000000000',
            'USER_id_user'            => $idUser,
        ]);
    }

    return redirect()->route('login')->with('ok', 'Admin listo: admin@citalook.com / Admin2026');
});
// 3. DASHBOARD ADMINISTRADOR
Route::get('/dashboard/admin', function () {
    if (session('usuario.rol') !== 'admin') return redirect()->route('login');

    $totalClientes  = DB::table('CUSTOMER')->count();
    $totalPros      = DB::table('PROFESSIONAL')->count();
    $totalServicios = DB::table('SERVICE')->where('status_service', 1)->count();
    $totalReservas  = DB::table('RESERVATION')->count();
    $categorias     = DB::table('CATEGORY')->where('status_category', 1)->orderBy('name_category')->get();
    $servicios      = DB::table('SERVICE as s')
        ->join('CATEGORY as c', 'c.id_category', '=', 's.CATEGORY_id_category')
        ->select('s.*', 'c.name_category')
        ->orderByDesc('s.id_service')
        ->get();

    return view('dashboards.admin', compact('totalClientes', 'totalPros', 'totalServicios', 'totalReservas', 'categorias', 'servicios'));
})->name('dashboard.admin');

Route::post('/dashboard/admin/categoria', function (Request $request) {
    if (session('usuario.rol') !== 'admin') return redirect()->route('login');
    DB::table('CATEGORY')->insert([
        'name_category'        => $request->name_category,
        'description_category' => $request->description_category,
        'status_category'      => 1,
    ]);
    return back()->with('ok', 'Categoría creada correctamente.');
})->name('admin.categoria.store');

Route::post('/dashboard/admin/servicio', function (Request $request) {
    if (session('usuario.rol') !== 'admin') return redirect()->route('login');
    DB::table('SERVICE')->insert([
        'name_service'             => $request->name_service,
        'description_service'      => $request->description_service,
        'duration_minutes_service' => $request->duration_minutes_service,
        'price_service'            => $request->price_service,
        'status_service'           => 1,
        'CATEGORY_id_category'     => $request->CATEGORY_id_category,
    ]);
    return back()->with('ok', 'Servicio agregado al catálogo.');
})->name('admin.servicio.store');

Route::post('/dashboard/admin/servicio/{id}/toggle', function ($id) {
    if (session('usuario.rol') !== 'admin') return redirect()->route('login');
    DB::table('SERVICE')->where('id_service', $id)->update(['status_service' => DB::raw('NOT status_service')]);
    return back()->with('ok', 'Estado del servicio actualizado.');
})->name('admin.servicio.toggle');

Route::get('/dashboard/admin/usuarios/excel', function () {
    if (session('usuario.rol') !== 'admin') return redirect()->route('login');

    $usuarios = DB::table('USER as u')
        ->leftJoin('CUSTOMER as c', 'c.USER_id_user', '=', 'u.id_user')
        ->leftJoin('PROFESSIONAL as p', 'p.USER_id_user', '=', 'u.id_user')
        ->leftJoin('ADMINISTRATIVE as a', 'a.USER_id_user', '=', 'u.id_user')
        ->select(
            'u.id_user',
            'u.role_has_user',
            'u.email_user',
            'u.status_user',
            'u.created_at_user',
            DB::raw('COALESCE(CONCAT(c.name_customer, " ", c.lastname_customer), CONCAT(p.name_professional, " ", p.lastname_professional), CONCAT(a.name_administrative, " ", a.lastname_administrative), "Sin perfil") as nombre_completo'),
            DB::raw('COALESCE(c.dni_customer, p.dni_professional, a.dni_administrative, "") as documento'),
            DB::raw('COALESCE(c.phone_customer, p.phone_professional, a.phone_administrative, "") as telefono')
        )
        ->orderBy('u.role_has_user')
        ->orderBy('u.id_user')
        ->get();

    $html = '<html><head><meta charset="UTF-8"></head><body>
        <table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse; font-family:Arial, sans-serif;">
            <thead>
                <tr style="background-color:#8b5e3c; color:#ffffff; font-weight:bold;">
                    <th>ID</th>
                    <th>Rol</th>
                    <th>Nombre Completo</th>
                    <th>Documento</th>
                    <th>Teléfono</th>
                    <th>Correo Electrónico</th>
                    <th>Estado</th>
                    <th>Fecha de Registro</th>
                </tr>
            </thead>
            <tbody>';

    foreach ($usuarios as $u) {
        $estado = $u->status_user == 1 ? 'Activo' : 'Inactivo';
        $html .= '<tr>
            <td>' . $u->id_user . '</td>
            <td>' . strtoupper($u->role_has_user) . '</td>
            <td>' . htmlspecialchars($u->nombre_completo) . '</td>
            <td>' . htmlspecialchars($u->documento) . '</td>
            <td>' . htmlspecialchars($u->telefono) . '</td>
            <td>' . htmlspecialchars($u->email_user) . '</td>
            <td>' . $estado . '</td>
            <td>' . $u->created_at_user . '</td>
        </tr>';
    }

    $html .= '</tbody></table></body></html>';

    return response($html, 200, [
        'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
        'Content-Disposition' => 'attachment; filename="Informe_Usuarios_CitaLook_' . date('Y-m-d') . '.xls"',
    ]);
})->name('admin.usuarios.excel');
// 4. DASHBOARD PROFESIONAL
Route::get('/dashboard/profesional', function () {
    if (session('usuario.rol') !== 'profesional') return redirect()->route('login');
    $idPro = session('usuario.id_perfil');

    $agendas = DB::table('AGENDA')
        ->where('PROFESSIONAL_id_professional', $idPro)
        ->orderBy('date_agenda')
        ->get();

    $especialidades    = DB::table('SPECIALTY')->orderBy('name_specialty')->get();
    $misEspecialidades = DB::table('SPECIALTY_has_PROFESSIONAL as ps')
        ->join('SPECIALTY as sp', 'sp.id_specialty', '=', 'ps.SPECIALTY_id_specialty')
        ->where('ps.PROFESSIONAL_id_professional', $idPro)
        ->select('sp.*')
        ->get();

    $tiposDocumento = DB::table('DOCUMENT_TYPE')->get();
    $misDocumentos  = DB::table('DOCUMENT as d')
        ->join('DOCUMENT_TYPE as dt', 'dt.id_document_type', '=', 'd.DOCUMENT_TYPE_id_document_type')
        ->where('d.PROFESSIONAL_id_professional', $idPro)
        ->select('d.*', 'dt.name_document_type')
        ->get();

    $misFotos = DB::table('PROFESSIONAL_PORTAFOLIO')
        ->where('PROFESSIONAL_id_professional', $idPro)
        ->orderByDesc('id_professional_portafolio')
        ->get();

    $citas = DB::table('RESERVATION as rs')
        ->join('AGENDA as a', 'a.id_agenda', '=', 'rs.AGENDA_id_agenda')
        ->join('REQUEST as rq', 'rq.id_request', '=', 'rs.REQUEST_id_request')
        ->join('CUSTOMER as cu', 'cu.id_customer', '=', 'rq.CUSTOMER_id_customer')
        ->leftJoin('ADDRESS as ad', 'ad.id_address', '=', 'rs.ADDRESS_id_address')
        ->join('REQUEST_DETAIL as rd', 'rd.REQUEST_id_request', '=', 'rq.id_request')
        ->join('SERVICE as s', 's.id_service', '=', 'rd.SERVICE_id_service')
        ->where('a.PROFESSIONAL_id_professional', $idPro)
        ->select(
            'rs.id_reservation',
            'rs.status_reservation',
            'a.date_agenda',
            'a.start_hour_agenda',
            'cu.name_customer',
            'cu.lastname_customer',
            'cu.phone_customer',
            DB::raw('GROUP_CONCAT(s.name_service SEPARATOR " + ") as name_service'),
            'ad.reference_address as address_request'
        )
        ->groupBy(
            'rs.id_reservation', 'rs.status_reservation',
            'a.date_agenda', 'a.start_hour_agenda',
            'cu.name_customer', 'cu.lastname_customer', 'cu.phone_customer',
            'ad.reference_address'
        )
        ->orderBy('a.date_agenda')
        ->get();

    $resenas = DB::table('RATING as rt')
        ->join('RESERVATION as rs', 'rs.id_reservation', '=', 'rt.RESERVATION_id_reservation')
        ->join('AGENDA as a', 'a.id_agenda', '=', 'rs.AGENDA_id_agenda')
        ->join('REQUEST as rq', 'rq.id_request', '=', 'rs.REQUEST_id_request')
        ->join('CUSTOMER as cu', 'cu.id_customer', '=', 'rq.CUSTOMER_id_customer')
        ->join('REQUEST_DETAIL as rd', 'rd.REQUEST_id_request', '=', 'rq.id_request')
        ->join('SERVICE as s', 's.id_service', '=', 'rd.SERVICE_id_service')
        ->where('a.PROFESSIONAL_id_professional', $idPro)
        ->select(
            'rt.id_rating', 'rt.score_rating', 'rt.comment_rating', 'rt.date_rating',
            'cu.name_customer', 'cu.lastname_customer',
            DB::raw('GROUP_CONCAT(s.name_service SEPARATOR " + ") as name_service')
        )
        ->groupBy('rt.id_rating', 'rt.score_rating', 'rt.comment_rating', 'rt.date_rating', 'cu.name_customer', 'cu.lastname_customer')
        ->orderByDesc('rt.date_rating')
        ->get();

    return view('dashboards.profesional', compact(
        'agendas', 'citas', 'especialidades', 'misEspecialidades', 'tiposDocumento', 'misDocumentos', 'misFotos', 'resenas'
    ));
})->name('dashboard.profesional');
Route::post('/dashboard/profesional/agenda', function (Request $request) {
    if (session('usuario.rol') !== 'profesional') return redirect()->route('login');
    DB::table('AGENDA')->insert([
        'date_agenda'                  => $request->date_agenda,
        'start_hour_agenda'            => $request->start_hour_agenda,
        'end_hour_agenda'              => $request->end_hour_agenda,
        'status_agenda'                => 1,
        'PROFESSIONAL_id_professional' => session('usuario.id_perfil'),
    ]);
    return back()->with('ok', 'Nuevo horario habilitado en tu agenda.');
})->name('pro.agenda.store');

Route::post('/dashboard/profesional/especialidad', function (Request $request) {
    if (session('usuario.rol') !== 'profesional') return redirect()->route('login');
    $idPro = session('usuario.id_perfil');

    $existe = DB::table('SPECIALTY_has_PROFESSIONAL')
        ->where('PROFESSIONAL_id_professional', $idPro)
        ->where('SPECIALTY_id_specialty', $request->id_specialty)
        ->exists();

    if (!$existe) {
        DB::table('SPECIALTY_has_PROFESSIONAL')->insert([
            'PROFESSIONAL_id_professional' => $idPro,
            'SPECIALTY_id_specialty'       => $request->id_specialty,
        ]);
    }

    return back()->with('ok', 'Especialidad agregada correctamente.');
})->name('pro.especialidad.store');

Route::post('/dashboard/profesional/documento', function (Request $request) {
    if (session('usuario.rol') !== 'profesional') return redirect()->route('login');
    $idPro = session('usuario.id_perfil');

    $rutaArchivo = null;
    if ($request->hasFile('file_document')) {
        $archivo = $request->file('file_document');
        $nombre  = 'doc_' . $idPro . '_' . time() . '.' . $archivo->extension();
        $archivo->move(public_path('documentos'), $nombre);
        $rutaArchivo = 'documentos/' . $nombre;
    }

    $idAdmin = DB::table('ADMINISTRATIVE')->value('id_administrative') ?? 1;

    DB::table('DOCUMENT')->insert([
        'name_document'                    => $request->name_document ?? 'Documento de soporte',
        'file_document'                    => $rutaArchivo,
        'issue_date_document'              => now()->toDateString(),
        'status_document'                  => 1,
        'upload_date_document'             => now()->toDateString(),
        'reviewed_at_document'             => now(),
        'PROFESSIONAL_id_professional'     => $idPro,
        'DOCUMENT_TYPE_id_document_type'   => $request->id_document_type,
        'ADMINISTRATIVE_id_administrative' => $idAdmin,
    ]);

    return back()->with('ok', 'Documento subido correctamente.');
})->name('pro.documento.store');

Route::post('/dashboard/profesional/foto', function (Request $request) {
    if (session('usuario.rol') !== 'profesional') return redirect()->route('login');
    $idPro = session('usuario.id_perfil');

    if ($request->hasFile('image_photo')) {
        $archivo = $request->file('image_photo');
        $nombre  = 'work_' . $idPro . '_' . time() . '.' . $archivo->extension();
        $archivo->move(public_path('portafolio'), $nombre);

        DB::table('PROFESSIONAL_PORTAFOLIO')->insert([
            'title_professional_portfolio'        => $request->title_photo ?? 'Trabajo realizado',
            'description_professional_portafolio' => $request->description_photo ?? 'Servicio realizado por especialista CitaLook',
            'imagen_url_professional_portafoliio' => 'portafolio/' . $nombre,
            'date_professional_portfolio'         => now()->toDateString(),
            'PROFESSIONAL_id_professional'        => $idPro,
        ]);
    }

    return back()->with('ok', 'Foto agregada a tu portafolio.');
})->name('pro.foto.store');

Route::post('/dashboard/profesional/foto/{id}/eliminar', function ($id) {
    if (session('usuario.rol') !== 'profesional') return redirect()->route('login');
    $idPro = session('usuario.id_perfil');

    $foto = DB::table('PROFESSIONAL_PORTAFOLIO')
        ->where('id_professional_portafolio', $id)
        ->where('PROFESSIONAL_id_professional', $idPro)
        ->first();

    if ($foto) {
        $rutaFisica = public_path($foto->imagen_url_professional_portafoliio);
        if (file_exists($rutaFisica)) @unlink($rutaFisica);
        DB::table('PROFESSIONAL_PORTAFOLIO')->where('id_professional_portafolio', $id)->delete();
    }

    return back()->with('ok', 'Foto eliminada del portafolio.');
})->name('pro.foto.delete');

Route::post('/dashboard/profesional/cita/{id}/cancelar', function (Request $request, $id) {
    if (session('usuario.rol') !== 'profesional') return redirect()->route('login');

    $reserva = DB::table('RESERVATION')->where('id_reservation', $id)->first();
    if ($reserva && $reserva->status_reservation !== 'Cancelada') {
        DB::table('RESERVATION')->where('id_reservation', $id)->update([
            'status_reservation' => 'Cancelada',
        ]);

        DB::table('CANCELLATION')->insert([
            'reason_cancellation'        => $request->reason_cancellation ?? 'Cancelada por el profesional',
            'datetime_cancellation'      => now(),
            'cancelled_by_cancellation'  => 'Profesional',
            'RESERVATION_id_reservation' => $id,
        ]);

        DB::table('AGENDA')->where('id_agenda', $reserva->AGENDA_id_agenda)->update(['status_agenda' => 1]);
    }

    return back()->with('ok', 'Cita cancelada. El bloque de agenda volvió a estar disponible.');
})->name('pro.cita.cancelar');
// 5. DASHBOARD CLIENTE
Route::get('/dashboard/cliente', function () {
    if (session('usuario.rol') !== 'cliente') return redirect()->route('login');
    $idCliente = session('usuario.id_perfil');

    $servicios = DB::table('SERVICE as s')
        ->join('CATEGORY as c', 'c.id_category', '=', 's.CATEGORY_id_category')
        ->where('s.status_service', 1)
        ->select('s.*', 'c.name_category')
        ->orderBy('s.name_service')
        ->get();

    $localidades = DB::table('DISTRICT')->orderBy('name_district')->get();
    $barrios     = DB::table('NEIGHBORHOOD')->orderBy('name_neighborhood')->get();
    $metodosPago = DB::table('PAYMENT_METHOD')->where('status_payment_method', 1)->get();

    $profesionalesEspecialistas = DB::table('PROFESSIONAL as p')
        ->leftJoin('SPECIALTY_has_PROFESSIONAL as shp', 'shp.PROFESSIONAL_id_professional', '=', 'p.id_professional')
        ->leftJoin('SPECIALTY as sp', 'sp.id_specialty', '=', 'shp.SPECIALTY_id_specialty')
        ->leftJoin('professional_neighborhood as pn', 'pn.PROFESSIONAL_id_professional', '=', 'p.id_professional')
        ->leftJoin('NEIGHBORHOOD as n', 'n.id_neighborhood', '=', 'pn.NEIGHBORDHOOD_id_neighborhood')
        ->where('p.status_professional', 1)
        ->select(
            'p.id_professional',
            'p.name_professional',
            'p.lastname_professional',
            DB::raw('GROUP_CONCAT(DISTINCT sp.name_specialty SEPARATOR ", ") as especialidades'),
            DB::raw('GROUP_CONCAT(DISTINCT n.DISTRICT_id_district SEPARATOR ",") as districts_ids')
        )
        ->groupBy('p.id_professional', 'p.name_professional', 'p.lastname_professional')
        ->orderBy('p.name_professional')
        ->get();

    $agendas = DB::table('AGENDA as a')
        ->join('PROFESSIONAL as p', 'p.id_professional', '=', 'a.PROFESSIONAL_id_professional')
        ->where('a.status_agenda', 1)
        ->where('a.date_agenda', '>=', now()->toDateString())
        ->select('a.*')
        ->orderBy('a.date_agenda')
        ->orderBy('a.start_hour_agenda')
        ->get();

    $profesionalesCercanos = DB::table('PROFESSIONAL as p')
        ->where('p.status_professional', 1)
        ->get()
        ->map(function ($pro) {
            $resenas = DB::table('RATING as rt')
                ->join('RESERVATION as rs', 'rs.id_reservation', '=', 'rt.RESERVATION_id_reservation')
                ->join('AGENDA as a', 'a.id_agenda', '=', 'rs.AGENDA_id_agenda')
                ->join('REQUEST as rq', 'rq.id_request', '=', 'rs.REQUEST_id_request')
                ->join('CUSTOMER as cu', 'cu.id_customer', '=', 'rq.CUSTOMER_id_customer')
                ->where('a.PROFESSIONAL_id_professional', $pro->id_professional)
                ->select('rt.*', 'cu.name_customer', 'cu.lastname_customer')
                ->orderByDesc('rt.date_rating')
                ->get();

            $pro->fotos = DB::table('PROFESSIONAL_PORTAFOLIO')
                ->where('PROFESSIONAL_id_professional', $pro->id_professional)
                ->orderByDesc('id_professional_portafolio')
                ->limit(3)
                ->get();

            $cobertura = DB::table('professional_neighborhood as pn')
                ->join('NEIGHBORHOOD as n', 'n.id_neighborhood', '=', 'pn.NEIGHBORDHOOD_id_neighborhood')
                ->join('DISTRICT as d', 'd.id_district', '=', 'n.DISTRICT_id_district')
                ->where('pn.PROFESSIONAL_id_professional', $pro->id_professional)
                ->select('d.id_district', 'd.name_district')
                ->distinct()
                ->get();

            $pro->promedio_rating = $resenas->count() > 0 ? round($resenas->avg('score_rating'), 1) : 5.0;
            $pro->total_resenas   = $resenas->count();
            $pro->resenas         = $resenas->take(3);
            $pro->cobertura       = $cobertura;
            $pro->districts_ids   = $cobertura->pluck('id_district')->unique()->implode(',');

            return $pro;
        });

    $citas = DB::table('RESERVATION as rs')
        ->join('REQUEST as rq', 'rq.id_request', '=', 'rs.REQUEST_id_request')
        ->leftJoin('ADDRESS as ad', 'ad.id_address', '=', 'rs.ADDRESS_id_address')
        ->join('AGENDA as a', 'a.id_agenda', '=', 'rs.AGENDA_id_agenda')
        ->join('PROFESSIONAL as p', 'p.id_professional', '=', 'a.PROFESSIONAL_id_professional')
        ->join('REQUEST_DETAIL as rd', 'rd.REQUEST_id_request', '=', 'rq.id_request')
        ->join('SERVICE as s', 's.id_service', '=', 'rd.SERVICE_id_service')
        ->leftJoin('RATING as rt', 'rt.RESERVATION_id_reservation', '=', 'rs.id_reservation')
        ->where('rq.CUSTOMER_id_customer', $idCliente)
        ->select(
            'rs.id_reservation',
            'rs.status_reservation',
            'rs.AGENDA_id_agenda',
            'a.date_agenda',
            'a.start_hour_agenda',
            'p.id_professional',
            'p.name_professional',
            'p.lastname_professional',
            DB::raw('GROUP_CONCAT(s.name_service SEPARATOR " + ") as name_service'),
            DB::raw('SUM(rd.unit_price_request_detail * rd.quantity_request_detail) as price_service'),
            'ad.reference_address as address_request',
            'rt.id_rating',
            'rt.score_rating'
        )
        ->groupBy(
            'rs.id_reservation', 'rs.status_reservation', 'rs.AGENDA_id_agenda',
            'a.date_agenda', 'a.start_hour_agenda',
            'p.id_professional', 'p.name_professional', 'p.lastname_professional',
            'ad.reference_address', 'rt.id_rating', 'rt.score_rating'
        )
        ->orderByDesc('a.date_agenda')
        ->get();

    return view('dashboards.cliente', compact(
        'servicios', 'localidades', 'barrios', 'metodosPago', 'profesionalesEspecialistas', 'agendas', 'citas', 'profesionalesCercanos'
    ));
})->name('dashboard.cliente');
Route::post('/dashboard/cliente/reservar', function (Request $request) {
    if (session('usuario.rol') !== 'cliente') return redirect()->route('login');
    $idCliente = session('usuario.id_perfil');

    $idsServicios = (array) $request->input('id_services', []);
    $serviciosSel = DB::table('SERVICE')->whereIn('id_service', $idsServicios)->get();
    $agenda1      = DB::table('AGENDA')->where('id_agenda', $request->id_agenda)->first();
    $agenda2      = $request->filled('id_agenda_2')
        ? DB::table('AGENDA')->where('id_agenda', $request->id_agenda_2)->first()
        : null;

    if ($serviciosSel->isEmpty() || !$agenda1) {
        return back()->with('error', 'Selecciona al menos un servicio y un horario válido.');
    }

    $cantPersonas     = max(1, (int) $request->input('cantidad_personas', 1));
    $totalPagar       = $serviciosSel->sum('price_service') * $cantPersonas;
    $duracionTotalMin = $serviciosSel->sum('duration_minutes_service') * $cantPersonas;

    DB::transaction(function () use ($request, $idCliente, $serviciosSel, $agenda1, $agenda2, $cantPersonas, $totalPagar, $duracionTotalMin) {
        $idAddress = DB::table('ADDRESS')->insertGetId([
            'reference_address'             => $request->address_request,
            'NEIGHBORDHOOD_id_neighborhood' => $request->id_neighborhood,
            'CUSTOMER_id_customer'          => $idCliente,
        ]);

        $idRequest = DB::table('REQUEST')->insertGetId([
            'date_request'         => now(),
            'observation_request'  => 'Reserva para ' . $cantPersonas . ' persona(s) desde web',
            'status_request'       => 1,
            'CUSTOMER_id_customer' => $idCliente,
        ]);

        foreach ($serviciosSel as $srv) {
            DB::table('REQUEST_DETAIL')->insert([
                'quantity_request_detail'   => $cantPersonas,
                'unit_price_request_detail' => $srv->price_service,
                'REQUEST_id_request'        => $idRequest,
                'SERVICE_id_service'        => $srv->id_service,
            ]);
        }

        $idReservation1 = DB::table('RESERVATION')->insertGetId([
            'datetime_reservation'   => $agenda1->date_agenda . ' ' . $agenda1->start_hour_agenda,
            'status_reservation'     => 'Confirmada',
            'created_at_reservation' => now(),
            'REQUEST_id_request'     => $idRequest,
            'PROMOTION_id_promotion' => null,
            'AGENDA_id_agenda'       => $agenda1->id_agenda,
            'ADDRESS_id_address'     => $idAddress,
        ]);

        DB::table('AGENDA')->where('id_agenda', $agenda1->id_agenda)->update(['status_agenda' => 0]);

        if ($agenda2) {
            DB::table('RESERVATION')->insert([
                'datetime_reservation'   => $agenda2->date_agenda . ' ' . $agenda2->start_hour_agenda,
                'status_reservation'     => 'Confirmada',
                'created_at_reservation' => now(),
                'REQUEST_id_request'     => $idRequest,
                'PROMOTION_id_promotion' => null,
                'AGENDA_id_agenda'       => $agenda2->id_agenda,
                'ADDRESS_id_address'     => $idAddress,
            ]);

            DB::table('AGENDA')->where('id_agenda', $agenda2->id_agenda)->update(['status_agenda' => 0]);
        } elseif ($duracionTotalMin > 90) {
            $bloquesExtra = (int) ceil($duracionTotalMin / 90) - 1;
            $siguientesBloques = DB::table('AGENDA')
                ->where('PROFESSIONAL_id_professional', $agenda1->PROFESSIONAL_id_professional)
                ->where('date_agenda', $agenda1->date_agenda)
                ->where('start_hour_agenda', '>', $agenda1->start_hour_agenda)
                ->where('status_agenda', 1)
                ->orderBy('start_hour_agenda')
                ->limit($bloquesExtra)
                ->pluck('id_agenda');

            if ($siguientesBloques->isNotEmpty()) {
                DB::table('AGENDA')->whereIn('id_agenda', $siguientesBloques)->update(['status_agenda' => 0]);
            }
        }

        if ($request->filled('id_payment_method')) {
            DB::table('PAYMENT')->insert([
                'amount_payment'                   => $totalPagar,
                'datetime_payment'                 => now(),
                'status_payment'                   => 1,
                'PAYMENT_METHOD_id_payment_method' => $request->id_payment_method,
                'RESERVATION_id_reservation'       => $idReservation1,
            ]);
        }
    });

    return back()->with('ok', '¡Cita reservada exitosamente para ' . $cantPersonas . ' persona(s)!');
})->name('cliente.reservar.store');

Route::post('/dashboard/cliente/resena', function (Request $request) {
    if (session('usuario.rol') !== 'cliente') return redirect()->route('login');

    $yaCalificada = DB::table('RATING')->where('RESERVATION_id_reservation', $request->id_reservation)->exists();
    if (!$yaCalificada) {
        DB::table('RATING')->insert([
            'score_rating'               => $request->score_rating,
            'comment_rating'             => $request->comment_rating,
            'date_rating'                => now(),
            'RESERVATION_id_reservation' => $request->id_reservation,
        ]);
    }

    return back()->with('ok', '¡Gracias por calificar el servicio!');
})->name('cliente.resena.store');

Route::post('/dashboard/cliente/reserva/{id}/reprogramar', function (Request $request, $id) {
    if (session('usuario.rol') !== 'cliente') return redirect()->route('login');

    $reserva     = DB::table('RESERVATION')->where('id_reservation', $id)->first();
    $nuevaAgenda = DB::table('AGENDA')->where('id_agenda', $request->nueva_id_agenda)->where('status_agenda', 1)->first();

    if (!$reserva || !$nuevaAgenda) {
        return back()->with('error', 'El nuevo horario seleccionado ya no está disponible.');
    }

    DB::transaction(function () use ($reserva, $nuevaAgenda) {
        DB::table('AGENDA')->where('id_agenda', $reserva->AGENDA_id_agenda)->update(['status_agenda' => 1]);

        DB::table('RESERVATION')->where('id_reservation', $reserva->id_reservation)->update([
            'AGENDA_id_agenda'     => $nuevaAgenda->id_agenda,
            'datetime_reservation' => $nuevaAgenda->date_agenda . ' ' . $nuevaAgenda->start_hour_agenda,
            'status_reservation'   => 'Reprogramada',
        ]);

        DB::table('AGENDA')->where('id_agenda', $nuevaAgenda->id_agenda)->update(['status_agenda' => 0]);
    });

    return back()->with('ok', '¡Horario de tu cita actualizado correctamente!');
})->name('cliente.reserva.reprogramar');

Route::post('/dashboard/cliente/reserva/{id}/cancelar', function (Request $request, $id) {
    if (session('usuario.rol') !== 'cliente') return redirect()->route('login');

    $reserva = DB::table('RESERVATION')->where('id_reservation', $id)->first();
    if ($reserva && $reserva->status_reservation !== 'Cancelada') {
        DB::table('RESERVATION')->where('id_reservation', $id)->update([
            'status_reservation' => 'Cancelada',
        ]);

        DB::table('CANCELLATION')->insert([
            'reason_cancellation'        => $request->reason_cancellation ?? 'Cancelada por el cliente',
            'datetime_cancellation'      => now(),
            'cancelled_by_cancellation'  => 'Cliente',
            'RESERVATION_id_reservation' => $id,
        ]);

        DB::table('AGENDA')->where('id_agenda', $reserva->AGENDA_id_agenda)->update(['status_agenda' => 1]);
    }

    return back()->with('ok', 'La cita ha sido cancelada y el horario quedó disponible.');
})->name('cliente.reserva.cancelar');

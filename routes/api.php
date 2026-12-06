<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

// 1. LOGIN MÓVIL (Cliente, Profesional o Admin)
Route::post('/login', function (Request $request) {
    $user = DB::table('USER')->where('email_user', $request->email)->first();

    if (!$user || !Hash::check($request->password, $user->password_user)) {
        return response()->json(['ok' => false, 'mensaje' => 'Credenciales incorrectas'], 401);
    }

    if ($user->status_user != 1) {
        return response()->json(['ok' => false, 'mensaje' => 'Usuario inactivo'], 403);
    }

    $perfil = null;
    if ($user->role_has_user === 'cliente') {
        $perfil = DB::table('CUSTOMER')->where('USER_id_user', $user->id_user)->first();
    } elseif ($user->role_has_user === 'profesional') {
        $perfil = DB::table('PROFESSIONAL')->where('USER_id_user', $user->id_user)->first();
    } elseif ($user->role_has_user === 'admin') {
        $perfil = DB::table('ADMINISTRATIVE')->where('USER_id_user', $user->id_user)->first();
    }

    return response()->json([
        'ok'      => true,
        'usuario' => [
            'id_user'   => $user->id_user,
            'email'     => $user->email_user,
            'rol'       => $user->role_has_user,
            'id_perfil' => $perfil->id_customer ?? $perfil->id_professional ?? $perfil->id_administrative ?? null,
            'nombre'    => $perfil->name_customer ?? $perfil->name_professional ?? $perfil->name_administrative ?? 'Usuario',
            'apellido'  => $perfil->lastname_customer ?? $perfil->lastname_professional ?? $perfil->lastname_administrative ?? '',
        ],
    ]);
});

// 2. REGISTRO DE CLIENTE DESDE FLUTTER
Route::post('/registro', function (Request $request) {
    if (DB::table('USER')->where('email_user', $request->email)->exists()) {
        return response()->json(['ok' => false, 'mensaje' => 'El correo ya está registrado'], 422);
    }

    $idUser = DB::table('USER')->insertGetId([
        'email_user'      => $request->email,
        'password_user'   => Hash::make($request->password),
        'role_has_user'   => 'cliente',
        'status_user'     => 1,
        'created_at_user' => now(),
    ]);

    $idCustomer = DB::table('CUSTOMER')->insertGetId([
        'name_customer'     => $request->nombre,
        'lastname_customer' => $request->apellido,
        'dni_customer'      => $request->dni,
        'phone_customer'    => $request->telefono,
        'USER_id_user'      => $idUser,
    ]);

    return response()->json([
        'ok'        => true,
        'mensaje'   => 'Registro exitoso',
        'id_perfil' => $idCustomer,
    ], 201);
});

// 3. CATÁLOGOS GENERALES (Servicios, Categorías, Localidades, Barrios, Métodos de Pago)
Route::get('/catalogos', function () {
    $servicios = DB::table('SERVICE as s')
        ->join('CATEGORY as c', 'c.id_category', '=', 's.CATEGORY_id_category')
        ->where('s.status_service', 1)
        ->select('s.*', 'c.name_category')
        ->orderBy('s.name_service')
        ->get();

    $localidades = DB::table('DISTRICT')->orderBy('name_district')->get();
    $barrios     = DB::table('NEIGHBORHOOD')->orderBy('name_neighborhood')->get();
    $metodosPago = DB::table('PAYMENT_METHOD')->where('status_payment_method', 1)->get();

    return response()->json([
        'ok'          => true,
        'servicios'   => $servicios,
        'localidades' => $localidades,
        'barrios'     => $barrios,
        'metodosPago' => $metodosPago,
    ]);
});
// 4. PROFESIONALES POR LOCALIDAD/ZONA Y HORARIOS DISPONIBLES
Route::get('/profesionales', function (Request $request) {
    $query = DB::table('PROFESSIONAL as p')
        ->leftJoin('SPECIALTY_has_PROFESSIONAL as shp', 'shp.PROFESSIONAL_id_professional', '=', 'p.id_professional')
        ->leftJoin('SPECIALTY as sp', 'sp.id_specialty', '=', 'shp.SPECIALTY_id_specialty')
        ->leftJoin('professional_neighborhood as pn', 'pn.PROFESSIONAL_id_professional', '=', 'p.id_professional')
        ->leftJoin('NEIGHBORHOOD as n', 'n.id_neighborhood', '=', 'pn.NEIGHBORDHOOD_id_neighborhood')
        ->where('p.status_professional', 1)
        ->select(
            'p.id_professional',
            'p.name_professional',
            'p.lastname_professional',
            'p.experience_professional',
            'p.description_professional',
            DB::raw('GROUP_CONCAT(DISTINCT sp.name_specialty SEPARATOR ", ") as especialidades'),
            DB::raw('GROUP_CONCAT(DISTINCT n.DISTRICT_id_district SEPARATOR ",") as districts_ids')
        )
        ->groupBy(
            'p.id_professional', 'p.name_professional', 'p.lastname_professional',
            'p.experience_professional', 'p.description_professional'
        );

    if ($request->filled('id_district')) {
        $query->havingRaw('FIND_IN_SET(?, districts_ids)', [$request->id_district]);
    }

    $profesionales = $query->get()->map(function ($pro) {
        $pro->agendas = DB::table('AGENDA')
            ->where('PROFESSIONAL_id_professional', $pro->id_professional)
            ->where('status_agenda', 1)
            ->where('date_agenda', '>=', now()->toDateString())
            ->orderBy('date_agenda')
            ->orderBy('start_hour_agenda')
            ->get();

        $pro->fotos = DB::table('PROFESSIONAL_PORTAFOLIO')
            ->where('PROFESSIONAL_id_professional', $pro->id_professional)
            ->get();

        return $pro;
    });

    return response()->json(['ok' => true, 'profesionales' => $profesionales]);
});

// 5. CREAR RESERVA DESDE FLUTTER (Soporta multi-servicio y cantidad de personas)
Route::post('/reservar', function (Request $request) {
    $idsServicios = (array) $request->input('id_services', []);
    $serviciosSel = DB::table('SERVICE')->whereIn('id_service', $idsServicios)->get();
    $agenda1      = DB::table('AGENDA')->where('id_agenda', $request->id_agenda)->first();
    $agenda2      = $request->filled('id_agenda_2')
        ? DB::table('AGENDA')->where('id_agenda', $request->id_agenda_2)->first()
        : null;

    if ($serviciosSel->isEmpty() || !$agenda1) {
        return response()->json(['ok' => false, 'mensaje' => 'Datos de servicio o agenda inválidos'], 422);
    }

    $cantPersonas     = max(1, (int) $request->input('cantidad_personas', 1));
    $totalPagar       = $serviciosSel->sum('price_service') * $cantPersonas;
    $duracionTotalMin = $serviciosSel->sum('duration_minutes_service') * $cantPersonas;

    $idReservation = DB::transaction(function () use ($request, $serviciosSel, $agenda1, $agenda2, $cantPersonas, $totalPagar, $duracionTotalMin) {
        $idAddress = DB::table('ADDRESS')->insertGetId([
            'reference_address'             => $request->address_request,
            'NEIGHBORDHOOD_id_neighborhood' => $request->id_neighborhood,
            'CUSTOMER_id_customer'          => $request->id_customer,
        ]);

        $idRequest = DB::table('REQUEST')->insertGetId([
            'date_request'         => now(),
            'observation_request'  => 'Reserva desde App Flutter (' . $cantPersonas . ' persona/s)',
            'status_request'       => 1,
            'CUSTOMER_id_customer' => $request->id_customer,
        ]);

        foreach ($serviciosSel as $srv) {
            DB::table('REQUEST_DETAIL')->insert([
                'quantity_request_detail'   => $cantPersonas,
                'unit_price_request_detail' => $srv->price_service,
                'REQUEST_id_request'        => $idRequest,
                'SERVICE_id_service'        => $srv->id_service,
            ]);
        }

        $idRes1 = DB::table('RESERVATION')->insertGetId([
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
                'RESERVATION_id_reservation'       => $idRes1,
            ]);
        }

        return $idRes1;
    });

    return response()->json([
        'ok'             => true,
        'mensaje'        => 'Cita reservada exitosamente',
        'id_reservation' => $idReservation,
        'total_pagar'    => $totalPagar,
    ], 201);
});
// 6. MIS CITAS (Cliente o Profesional)
Route::get('/mis-citas/{rol}/{idPerfil}', function ($rol, $idPerfil) {
    $query = DB::table('RESERVATION as rs')
        ->join('REQUEST as rq', 'rq.id_request', '=', 'rs.REQUEST_id_request')
        ->leftJoin('ADDRESS as ad', 'ad.id_address', '=', 'rs.ADDRESS_id_address')
        ->join('AGENDA as a', 'a.id_agenda', '=', 'rs.AGENDA_id_agenda')
        ->join('PROFESSIONAL as p', 'p.id_professional', '=', 'a.PROFESSIONAL_id_professional')
        ->join('CUSTOMER as cu', 'cu.id_customer', '=', 'rq.CUSTOMER_id_customer')
        ->join('REQUEST_DETAIL as rd', 'rd.REQUEST_id_request', '=', 'rq.id_request')
        ->join('SERVICE as s', 's.id_service', '=', 'rd.SERVICE_id_service')
        ->select(
            'rs.id_reservation',
            'rs.status_reservation',
            'a.date_agenda',
            'a.start_hour_agenda',
            'p.name_professional',
            'p.lastname_professional',
            'cu.name_customer',
            'cu.lastname_customer',
            'cu.phone_customer',
            DB::raw('GROUP_CONCAT(s.name_service SEPARATOR " + ") as name_service'),
            DB::raw('SUM(rd.unit_price_request_detail * rd.quantity_request_detail) as price_service'),
            'ad.reference_address as address_request'
        )
        ->groupBy(
            'rs.id_reservation', 'rs.status_reservation',
            'a.date_agenda', 'a.start_hour_agenda',
            'p.name_professional', 'p.lastname_professional',
            'cu.name_customer', 'cu.lastname_customer', 'cu.phone_customer',
            'ad.reference_address'
        )
        ->orderByDesc('a.date_agenda');

    if ($rol === 'cliente') {
        $query->where('rq.CUSTOMER_id_customer', $idPerfil);
    } elseif ($rol === 'profesional') {
        $query->where('a.PROFESSIONAL_id_professional', $idPerfil);
    }

    return response()->json(['ok' => true, 'citas' => $query->get()]);
});

// 7. CANCELAR CITA DESDE FLUTTER
Route::post('/reserva/{id}/cancelar', function (Request $request, $id) {
    $reserva = DB::table('RESERVATION')->where('id_reservation', $id)->first();
    if (!$reserva || $reserva->status_reservation === 'Cancelada') {
        return response()->json(['ok' => false, 'mensaje' => 'Reserva no encontrada o ya cancelada'], 404);
    }

    DB::table('RESERVATION')->where('id_reservation', $id)->update(['status_reservation' => 'Cancelada']);

    DB::table('CANCELLATION')->insert([
        'reason_cancellation'        => $request->reason_cancellation ?? 'Cancelada desde App Móvil',
        'datetime_cancellation'      => now(),
        'cancelled_by_cancellation'  => $request->cancelled_by ?? 'Cliente',
        'RESERVATION_id_reservation' => $id,
    ]);

    DB::table('AGENDA')->where('id_agenda', $reserva->AGENDA_id_agenda)->update(['status_agenda' => 1]);

    return response()->json(['ok' => true, 'mensaje' => 'Cita cancelada y horario liberado']);
});
// 8. CALIFICAR CITA (CLIENTE)
Route::post('/resena', function (Request $request) {
    $yaCalificada = DB::table('RATING')->where('RESERVATION_id_reservation', $request->id_reservation)->exists();
    if ($yaCalificada) {
        return response()->json(['ok' => false, 'mensaje' => 'Esta cita ya fue calificada'], 422);
    }

    DB::table('RATING')->insert([
        'score_rating'               => $request->score_rating,
        'comment_rating'             => $request->comment_rating,
        'date_rating'                => now(),
        'RESERVATION_id_reservation' => $request->id_reservation,
    ]);

    return response()->json(['ok' => true, 'mensaje' => '¡Gracias por tu calificación!']);
});

// 9. PANEL PROFESIONAL (Agendas, Especialidades y Reseñas)
Route::get('/profesional/{idPro}/datos', function ($idPro) {
    $agendas = DB::table('AGENDA')
        ->where('PROFESSIONAL_id_professional', $idPro)
        ->orderBy('date_agenda')
        ->orderBy('start_hour_agenda')
        ->get();

    $especialidades = DB::table('SPECIALTY')->orderBy('name_specialty')->get();
    $misEspecialidades = DB::table('SPECIALTY_has_PROFESSIONAL as ps')
        ->join('SPECIALTY as sp', 'sp.id_specialty', '=', 'ps.SPECIALTY_id_specialty')
        ->where('ps.PROFESSIONAL_id_professional', $idPro)
        ->select('sp.*')
        ->get();

    $resenas = DB::table('RATING as rt')
        ->join('RESERVATION as rs', 'rs.id_reservation', '=', 'rt.RESERVATION_id_reservation')
        ->join('AGENDA as a', 'a.id_agenda', '=', 'rs.AGENDA_id_agenda')
        ->join('REQUEST as rq', 'rq.id_request', '=', 'rs.REQUEST_id_request')
        ->join('CUSTOMER as cu', 'cu.id_customer', '=', 'rq.CUSTOMER_id_customer')
        ->where('a.PROFESSIONAL_id_professional', $idPro)
        ->select('rt.*', 'cu.name_customer', 'cu.lastname_customer')
        ->orderByDesc('rt.date_rating')
        ->get();

    return response()->json([
        'ok'                => true,
        'agendas'           => $agendas,
        'especialidades'    => $especialidades,
        'misEspecialidades' => $misEspecialidades,
        'resenas'           => $resenas,
    ]);
});

Route::post('/profesional/agenda', function (Request $request) {
    DB::table('AGENDA')->insert([
        'date_agenda'                  => $request->date_agenda,
        'start_hour_agenda'            => $request->start_hour_agenda,
        'end_hour_agenda'              => $request->end_hour_agenda,
        'status_agenda'                => 1,
        'PROFESSIONAL_id_professional' => $request->id_professional,
    ]);
    return response()->json(['ok' => true, 'mensaje' => 'Horario publicado en tu agenda']);
});

Route::post('/profesional/especialidad', function (Request $request) {
    $existe = DB::table('SPECIALTY_has_PROFESSIONAL')
        ->where('PROFESSIONAL_id_professional', $request->id_professional)
        ->where('SPECIALTY_id_specialty', $request->id_specialty)
        ->exists();

    if (!$existe) {
        DB::table('SPECIALTY_has_PROFESSIONAL')->insert([
            'PROFESSIONAL_id_professional' => $request->id_professional,
            'SPECIALTY_id_specialty'       => $request->id_specialty,
        ]);
    }
    return response()->json(['ok' => true, 'mensaje' => 'Especialidad agregada']);
});

// 10. PANEL ADMINISTRADOR (KPIs, Categorías y Servicios)
Route::get('/admin/datos', function () {
    return response()->json([
        'ok'             => true,
        'totalClientes'  => DB::table('CUSTOMER')->count(),
        'totalPros'      => DB::table('PROFESSIONAL')->count(),
        'totalServicios' => DB::table('SERVICE')->where('status_service', 1)->count(),
        'totalReservas'  => DB::table('RESERVATION')->count(),
        'categorias'     => DB::table('CATEGORY')->where('status_category', 1)->orderBy('name_category')->get(),
        'servicios'      => DB::table('SERVICE as s')
            ->join('CATEGORY as c', 'c.id_category', '=', 's.CATEGORY_id_category')
            ->select('s.*', 'c.name_category')
            ->orderByDesc('s.id_service')
            ->get(),
    ]);
});

Route::post('/admin/categoria', function (Request $request) {
    DB::table('CATEGORY')->insert([
        'name_category'        => $request->name_category,
        'description_category' => $request->description_category,
        'status_category'      => 1,
    ]);
    return response()->json(['ok' => true, 'mensaje' => 'Categoría creada']);
});

Route::post('/admin/servicio', function (Request $request) {
    DB::table('SERVICE')->insert([
        'name_service'             => $request->name_service,
        'description_service'      => $request->description_service,
        'duration_minutes_service' => $request->duration_minutes_service,
        'price_service'            => $request->price_service,
        'status_service'           => 1,
        'CATEGORY_id_category'     => $request->id_category,
    ]);
    return response()->json(['ok' => true, 'mensaje' => 'Servicio agregado']);
});

Route::post('/admin/servicio/{id}/toggle', function ($id) {
    DB::table('SERVICE')->where('id_service', $id)->update(['status_service' => DB::raw('NOT status_service')]);
    return response()->json(['ok' => true, 'mensaje' => 'Estado actualizado']);
});

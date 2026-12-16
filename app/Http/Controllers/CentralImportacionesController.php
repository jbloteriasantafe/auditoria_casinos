<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Central de Importaciones (solo superusuario por ahora).
 *
 * Una única pantalla donde se sueltan todos los archivos a importar. La central NO importa
 * por sí misma: el JS (public/js/central_importaciones/) detecta a qué módulo pertenece cada
 * archivo y lo reenvía al MISMO endpoint y con el MISMO FormData que usa su pestaña original
 * (importaciones/importar*, importacionDiaria/importar*, bingo/guardarImportacion,
 * autoexclusion/importarMasivo, registrosDNI/importar, maquinas/cargaMasiva).
 *
 * Acá solo vive:
 *  - registrar(): bitácora de lo subido por la central (tabla central_importacion_archivo).
 *  - seguimiento(): qué hay importado por casino/día, leyendo las tablas REALES de cada módulo
 *    (así también aparece lo subido desde las pestañas viejas).
 *  - bitacora(): listado paginado de la bitácora.
 */
class CentralImportacionesController extends Controller
{
    // Claves de tipo que maneja la central (ver catalogo.js)
    const TIPOS = [
        'mtm_contador', 'mtm_producido', 'mtm_beneficio',
        'mesas_producido', 'mesas_cierres',
        'bingo', 'ae_masiva', 'registros_dni', 'maquinas_masiva',
    ];

    private function usuario()
    {
        $id = session('id_usuario');
        return $id ? UsuarioController::getInstancia()->buscarUsuario($id)['usuario'] : null;
    }

    public static function puedeVer($u)
    {
        return $u && $u->es_superusuario;
    }

    public function index()
    {
        $u = $this->usuario();
        if (!self::puedeVer($u)) {
            return redirect('inicio');
        }

        $casinos = \App\Casino::orderBy('id_casino')->get()->map(function ($c) {
            return ['id_casino' => $c->id_casino, 'nombre' => $c->nombre, 'codigo' => $c->codigo];
        });
        // Mismo armado que el select de carga masiva de AE (Autoexclusion/index.blade.php):
        // online de la API + deportivas (ids >= 1001). Se envían como id_casino = -id_plataforma.
        $plataformas = collect();
        foreach (\App\Plataforma::all() as $p) {
            $plataformas->push(['id_plataforma' => $p->id_plataforma, 'nombre' => $p->nombre, 'codigo' => $p->codigo]);
        }
        foreach (NotasUnificadasController::obtenerPlataformasDeportivas() as $p) {
            $plataformas->push(['id_plataforma' => $p->id_plataforma, 'nombre' => $p->nombre, 'codigo' => $p->codigo]);
        }

        return view('CentralImportaciones.index', [
            'casinos' => $casinos->values(),
            'plataformas' => $plataformas->values(),
            'monedas' => DB::table('tipo_moneda')->select('id_tipo_moneda as id', 'descripcion')->get(),
        ]);
    }

    public function registrar(Request $request)
    {
        $u = $this->usuario();
        if (!self::puedeVer($u)) {
            return response()->json(['mensaje' => 'Sin permiso'], 403);
        }
        $reglas = [
            'tipo' => 'required|in:' . implode(',', self::TIPOS),
            'nombre_archivo' => 'required|string|max:255',
            'contenedor' => 'nullable|string|max:255',
            'tamanio' => 'nullable|integer',
            'md5_calculado' => 'nullable|string|size:32',
            'md5_recibido' => 'nullable|string|max:64', // MD5 (32) o SHA-256 (64) recibido
            'sha256' => 'nullable|string|size:64',
            'id_casino' => 'nullable|integer',
            'id_plataforma' => 'nullable|integer',
            'id_moneda' => 'nullable|integer',
            'fecha_produccion' => 'nullable|date',
            'estado' => 'required|in:ok,error',
            'http_status' => 'nullable|integer',
            'mensaje' => 'nullable|string|max:4000',
        ];
        // En Laravel 5.4 validate() no devuelve los datos: se toman solo los campos validados
        Validator::make($request->all(), $reglas)->validate();
        $data = array_filter($request->only(array_keys($reglas)), function ($v) {
            return $v !== null && $v !== '';
        });

        $data['created_at'] = \Carbon\Carbon::now()->format('Y-m-d H:i:s');
        $data['id_usuario'] = $u->id_usuario;
        $id = DB::table('central_importacion_archivo')->insertGetId($data);
        return ['id' => $id];
    }

    public function bitacora(Request $request)
    {
        $u = $this->usuario();
        if (!self::puedeVer($u)) {
            return response()->json(['mensaje' => 'Sin permiso'], 403);
        }
        $q = DB::table('central_importacion_archivo as cia')
            ->leftJoin('usuario as us', 'us.id_usuario', '=', 'cia.id_usuario')
            ->select('cia.*', 'us.user_name');

        if ($request->desde) $q->where('cia.created_at', '>=', $request->desde . ' 00:00:00');
        if ($request->hasta) $q->where('cia.created_at', '<=', $request->hasta . ' 23:59:59');
        if ($request->tipo) $q->where('cia.tipo', $request->tipo);
        if ($request->estado) $q->where('cia.estado', $request->estado);
        if ($request->id_casino) $q->where('cia.id_casino', $request->id_casino);
        if ($request->id_plataforma) $q->where('cia.id_plataforma', $request->id_plataforma);
        if ($request->fecha_produccion) $q->where('cia.fecha_produccion', $request->fecha_produccion);
        if ($request->nombre) $q->where('cia.nombre_archivo', 'like', '%' . $request->nombre . '%');

        $porPagina = min(max((int) ($request->por_pagina ?: 25), 1), 200);
        return $q->orderBy('cia.id', 'desc')->paginate($porPagina);
    }

    /**
     * Estado real de importaciones del mes, por fuente. Una query agrupada por tabla (sin N+1).
     * Las fechas devueltas son SIEMPRE fecha de producción.
     */
    public function seguimiento(Request $request)
    {
        $u = $this->usuario();
        if (!self::puedeVer($u)) {
            return response()->json(['mensaje' => 'Sin permiso'], 403);
        }
        $mes = preg_match('/^\d{4}-\d{2}$/', $request->mes ?? '') ? $request->mes : date('Y-m');
        $desde = $mes . '-01';
        $hasta = date('Y-m-t', strtotime($desde));
        $id_casino = $request->id_casino ? (int) $request->id_casino : null;
        $filtroCasino = function ($q, $col) use ($id_casino) {
            if ($id_casino) $q->where($col, $id_casino);
            return $q;
        };

        $out = [];

        // MTM. En CME/CSF el contador se guarda con fecha del archivo + 1 (LectorCSVController::importarContadorSantaFeMelincue),
        // igual que ImportacionController@buscar: se muestra en fecha - 1.
        $out['mtm_contador'] = $filtroCasino(DB::table('contador_horario')
            ->selectRaw("IF(id_casino IN (1,2), DATE_SUB(fecha, INTERVAL 1 DAY), fecha) as fecha, id_casino, id_tipo_moneda as id_moneda, MAX(cerrado) as cerrado")
            ->whereRaw("IF(id_casino IN (1,2), DATE_SUB(fecha, INTERVAL 1 DAY), fecha) BETWEEN ? AND ?", [$desde, $hasta])
            ->groupBy(DB::raw('1, id_casino, id_tipo_moneda')), 'id_casino')->get();

        $out['mtm_producido'] = $filtroCasino(DB::table('producido')
            ->selectRaw('fecha, id_casino, id_tipo_moneda as id_moneda, MAX(validado) as validado')
            ->whereBetween('fecha', [$desde, $hasta])
            ->groupBy('fecha', 'id_casino', 'id_tipo_moneda'), 'id_casino')->get();

        $out['mtm_beneficio'] = $filtroCasino(DB::table('beneficio')
            ->selectRaw('fecha, id_casino, id_tipo_moneda as id_moneda, MAX(validado) as validado')
            ->whereBetween('fecha', [$desde, $hasta])
            ->groupBy('fecha', 'id_casino', 'id_tipo_moneda'), 'id_casino')->get();

        // Mesas
        $out['mesas_producido'] = $filtroCasino(DB::table('importacion_diaria_mesas')
            ->selectRaw('fecha, id_casino, id_moneda, MAX(validado) as validado, MAX(nombre_csv) as nombre')
            ->whereBetween('fecha', [$desde, $hasta])->whereNull('deleted_at')
            ->groupBy('fecha', 'id_casino', 'id_moneda'), 'id_casino')->get();

        $out['mesas_cierres'] = $filtroCasino(DB::table('importacion_diaria_cierres')
            ->selectRaw('fecha, id_casino, id_moneda, MAX(nombre_csv) as nombre')
            ->whereBetween('fecha', [$desde, $hasta])
            ->groupBy('fecha', 'id_casino', 'id_moneda'), 'id_casino')->get();

        // Bingo: bingo_reporte_estado es la fuente de "importado por casino por día"
        $out['bingo'] = $filtroCasino(DB::table('bingo_reporte_estado')
            ->selectRaw('fecha_sesion as fecha, id_casino')
            ->whereBetween('fecha_sesion', [$desde, $hasta])->where('importacion', 1)
            ->groupBy('fecha_sesion', 'id_casino'), 'id_casino')->get();

        // AE: log de carga masiva (por día de carga, no hay fecha de producción)
        $ae = DB::table('ae_bd_cargas')
            ->selectRaw("DATE(created_at) as fecha,
                JSON_UNQUOTE(JSON_EXTRACT(data,'$.id_casino')) as id_casino,
                JSON_UNQUOTE(JSON_EXTRACT(data,'$.id_plataforma')) as id_plataforma,
                JSON_UNQUOTE(JSON_EXTRACT(data,'$.archivo')) as nombre,
                JSON_UNQUOTE(JSON_EXTRACT(data,'$.user_name')) as user_name,
                JSON_EXTRACT(data,'$.nuevas') as nuevas,
                JSON_EXTRACT(data,'$.errores') as errores")
            ->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(data,'$.origen')) = 'importacion_masiva'")
            ->whereBetween(DB::raw('DATE(created_at)'), [$desde, $hasta])
            ->orderBy('created_at')->get();
        $out['ae_masiva'] = $ae->map(function ($r) {
            $r->id_casino = ($r->id_casino === null || $r->id_casino === 'null') ? null : (int) $r->id_casino;
            $r->id_plataforma = ($r->id_plataforma === null || $r->id_plataforma === 'null') ? null : (int) $r->id_plataforma;
            return $r;
        })->filter(function ($r) use ($id_casino) {
            return !$id_casino || $r->id_casino === $id_casino || $r->id_plataforma !== null;
        })->values();

        // Registros DNI: por fecha informada
        $out['registros_dni'] = $filtroCasino(DB::table('registros_dni_importacion')
            ->selectRaw('fecha_informado as fecha, id_casino, MAX(nombre_archivo) as nombre')
            ->whereBetween('fecha_informado', [$desde, $hasta])
            ->groupBy('fecha_informado', 'id_casino'), 'id_casino')->get();

        // Lo subido por la central en el mes (para marcar las celdas y el detalle).
        // AE se muestra por día de carga (igual que ae_bd_cargas), el resto por fecha de producción.
        $central = DB::table('central_importacion_archivo as cia')
            ->leftJoin('usuario as us', 'us.id_usuario', '=', 'cia.id_usuario')
            ->selectRaw("cia.id, cia.tipo,
                IF(cia.tipo = 'ae_masiva', DATE(cia.created_at), cia.fecha_produccion) as fecha,
                cia.fecha_produccion, cia.id_casino, cia.id_plataforma, cia.id_moneda, cia.nombre_archivo, cia.estado,
                cia.created_at, cia.md5_calculado, cia.md5_recibido, cia.mensaje, us.user_name")
            ->where(function ($q) use ($desde, $hasta) {
                $q->where(function ($q) use ($desde, $hasta) {
                    $q->where('cia.tipo', '<>', 'ae_masiva')->whereBetween('cia.fecha_produccion', [$desde, $hasta]);
                })->orWhere(function ($q) use ($desde, $hasta) {
                    $q->where('cia.tipo', 'ae_masiva')->whereBetween('cia.created_at', [$desde . ' 00:00:00', $hasta . ' 23:59:59']);
                });
            });
        if ($id_casino) {
            $central->where(function ($q) use ($id_casino) {
                $q->where('cia.id_casino', $id_casino)->orWhereNotNull('cia.id_plataforma');
            });
        }
        $out['central'] = $central->orderBy('cia.id')->get();

        return ['mes' => $mes, 'desde' => $desde, 'hasta' => $hasta, 'fuentes' => $out];
    }
}

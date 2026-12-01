<?php

namespace App\Http\Controllers\Autoexclusion;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\NotasUnificadasController;

/**
 * Lectura ordenada de quién cargó qué en Autoexclusión. Solo lee, no modifica nada.
 *
 * Fuentes:
 *  - log / detalle_log: lo escriben los observers de los modelos AE en cada alta/modificación/baja,
 *    con el usuario y una foto de los valores. Existe para todos los AEs.
 *  - ae_bd_cargas: log propio de cargas (desde 2026-09). Dice el origen (masivo / alta individual / adjunto / api)
 *    y, en el masivo, el archivo. Desde la versión 2 del log cada operación guarda los ids de AE que tocó.
 *    No se deduce nada: si una carga vieja no guardó ese vínculo, se muestra "Sin registro".
 */
class LogsCargaAEController extends Controller
{
  //Tablas AE que tienen observer y cómo encontrar sus ids a partir del id_autoexcluido
  private static $tablas_ae = [
    'ae_datos'          => ['nombre' => 'Datos personales', 'pk' => 'id_autoexcluido'],
    'ae_estado'         => ['nombre' => 'Estado / fechas',  'pk' => 'id_estado'],
    'ae_importacion'    => ['nombre' => 'Archivos adjuntos','pk' => 'id_importacion'],
    'ae_datos_contacto' => ['nombre' => 'Contacto',         'pk' => 'id_datos_contacto'],
    'ae_encuesta'       => ['nombre' => 'Encuesta',         'pk' => 'id_encuesta'],
  ];

  const TOLERANCIA_SEG = 60;

  //Campos que no aportan al leer el historial
  private static $campos_ocultos = ['created_at','updated_at','deleted_at','ultima_actualizacion_estado'];

  private static $origenes = [
    'importacion_masiva' => 'Carga masiva',
    'alta_individual'    => 'Carga manual',
    'adjunto'            => 'Adjunto',
    'api'                => 'API',
  ];

  private function autorizado(){
    $usuario = UsuarioController::getInstancia()->quienSoy()['usuario'];
    return !is_null($usuario) && $usuario->es_superusuario;
  }

  private function noAutorizado(){
    return response()->json(['success' => false, 'msg' => 'No autorizado'], 403);
  }

  /* ------------------------------------------------------------------ */
  /*  Helpers                                                            */
  /* ------------------------------------------------------------------ */

  private function nombresLugares(){
    static $mem = null;
    if(!is_null($mem)) return $mem;
    $mem = ['casino' => [], 'plataforma' => []];
    foreach(DB::table('casino')->select('id_casino','nombre')->get() as $c) $mem['casino'][$c->id_casino] = $c->nombre;
    foreach(DB::table('plataforma')->select('id_plataforma','nombre')->get() as $p) $mem['plataforma'][$p->id_plataforma] = $p->nombre;
    foreach(AutoexclusionController::getInstancia(false)->plataformas_especiales() as $p) $mem['plataforma'][$p->id_plataforma] = $p->nombre;
    try{
      foreach(NotasUnificadasController::obtenerPlataformasDeportivas() as $p) $mem['plataforma'][$p->id_plataforma] = $p->nombre;
    }catch(\Exception $e){}
    return $mem;
  }

  private function nombreLugar($id_casino,$id_plataforma){
    $n = $this->nombresLugares();
    if(!empty($id_casino))     return $n['casino'][$id_casino] ?? ('Casino '.$id_casino);
    if(!empty($id_plataforma)) return $n['plataforma'][$id_plataforma] ?? ('Plataforma '.$id_plataforma);
    return '';
  }

  private function usuarios(){
    static $mem = null;
    if(!is_null($mem)) return $mem;
    $mem = [];
    foreach(DB::table('usuario')->select('id_usuario','nombre','user_name')->get() as $u) $mem[$u->id_usuario] = $u;
    return $mem;
  }

  private function nombreUsuario($id_usuario,$fallback = null){
    $us = $this->usuarios();
    if(isset($us[$id_usuario])) return $us[$id_usuario]->nombre ?: $us[$id_usuario]->user_name;
    return $fallback ?: ($id_usuario? ('Usuario '.$id_usuario) : 'Sistema');
  }

  //'2026-11-19T12:36:17.390339-03:00' => '2026-11-19 12:36:17' (hora local, igual que log.fecha)
  private function tsLocal($ts){
    if(empty($ts)) return null;
    try{
      return \Carbon\Carbon::parse($ts)->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
    }catch(\Exception $e){
      return null;
    }
  }

  private function fmt($fecha){
    return $fecha? date('d/m/Y H:i:s',strtotime($fecha)) : '';
  }

  /**
   * Todas las entradas de ae_bd_cargas decodificadas, de la más vieja a la más nueva.
   * Cada una con: id, origen, id_usuario, usuario, fecha (local), data (json)
   */
  private function cargas(){
    static $mem = null;
    if(!is_null($mem)) return $mem;
    $mem = [];
    try{
      $filas = DB::table('ae_bd_cargas')->orderBy('id_ae_bd_carga','asc')->get();
    }catch(\Exception $e){//La tabla se crea sola en la primer carga; si no existe no hay nada
      return $mem;
    }
    foreach($filas as $f){
      $d = json_decode($f->data,true);
      if(!is_array($d)) continue;
      $mem[] = (object)[
        'id'         => $f->id_ae_bd_carga,
        'origen'     => $d['origen'] ?? null,
        'id_usuario' => $d['id_usuario'] ?? null,
        'usuario'    => $this->nombreUsuario($d['id_usuario'] ?? null,$d['user_name'] ?? null),
        'fecha'      => $this->tsLocal($d['timestamp'] ?? null) ?? $f->created_at,
        'data'       => $d,
      ];
    }
    return $mem;
  }

  /**
   * Para cada carga masiva, los ids de AE que entraron, solo si quedaron registrados (log v2+).
   * Las cargas anteriores no guardaron ese dato: 'ids' => null (no se deduce nada).
   */
  private function idsPorMasivo(){
    static $mem = null;
    if(!is_null($mem)) return $mem;
    $mem = [];
    foreach($this->cargas() as $c){
      if($c->origen != 'importacion_masiva') continue;
      $mem[$c->id] = array_key_exists('ids',$c->data)
        ? AutoexclusionController::descomprimirIds($c->data['ids'])
        : null;
    }
    return $mem;
  }

  /**
   * id_autoexcluido => carga (objeto de cargas()) que lo dio de alta. Solo vínculos registrados por id.
   */
  private function cargaPorAE(){
    static $mem = null;
    if(!is_null($mem)) return $mem;
    $mem = [];
    $cargas = [];
    foreach($this->cargas() as $c) $cargas[$c->id] = $c;
    foreach($this->idsPorMasivo() as $id_carga => $ids){
      foreach(($ids ?? []) as $id_ae) $mem[$id_ae] = $cargas[$id_carga];
    }
    foreach($cargas as $c){
      if(!in_array($c->origen,['alta_individual','api'])) continue;
      if(!($c->data['alta_nueva'] ?? false)) continue;
      if(!empty($c->data['id_autoexcluido'])) $mem[$c->data['id_autoexcluido']] = $c;
    }
    return $mem;
  }

  /* ------------------------------------------------------------------ */
  /*  Endpoints                                                          */
  /* ------------------------------------------------------------------ */

  /**
   * Una fila por AE cargado: quién, cuándo, por qué vía y con qué archivo.
   * Filtros: q (DNI / nombre / archivo / usuario), id_usuario, origen, lugar ("c:ID" o "p:ID"), desde, hasta.
   */
  public function altas(Request $request){
    if(!$this->autorizado()) return $this->noAutorizado();

    $desde = (string) $request->input('desde','');
    $hasta = (string) $request->input('hasta','');
    $id_usuario = (string) $request->input('id_usuario','');
    $lugar = (string) $request->input('lugar','');
    $q = trim((string) $request->input('q',''));
    $origen = (string) $request->input('origen','');
    list($perPage,$page) = $this->paginacion($request);

    //Los ids de ae_datos se reutilizaron alguna vez (borrados físicos + reinicio del autoincremental).
    //Un log solo corresponde al registro actual si no es anterior a su creación.
    $base = DB::table('log as l')
    ->leftJoin('ae_datos as ad',function($j){
      $j->on('ad.id_autoexcluido','=','l.id_entidad')
        ->whereRaw('(ad.created_at IS NULL OR l.fecha >= ad.created_at - INTERVAL '.self::TOLERANCIA_SEG.' SECOND)');
    })
    ->leftJoin('ae_estado as e',function($j){
      $j->on('e.id_autoexcluido','=','ad.id_autoexcluido');
    })
    ->leftJoin('ae_nombre_estado as ne','ne.id_nombre_estado','=','e.id_nombre_estado')
    ->where('l.tabla','ae_datos')->where('l.accion','Alta');

    if($desde !== '') $base->where('l.fecha','>=',$desde.' 00:00:00');
    if($hasta !== '') $base->where('l.fecha','<=',$hasta.' 23:59:59');
    if($id_usuario !== '') $base->where('l.id_usuario',$id_usuario);
    if(substr($lugar,0,2) == 'c:') $base->where('e.id_casino',substr($lugar,2));
    if(substr($lugar,0,2) == 'p:') $base->where('e.id_plataforma',substr($lugar,2));

    //Búsqueda de texto en SQL: por los valores con los que se cargó (detalle_log), el usuario o el archivo masivo
    $qlow = mb_strtolower($q);
    if($q !== ''){
      $ids_usuarios = [];
      foreach($this->usuarios() as $u){
        if(mb_strpos(mb_strtolower($u->nombre.' '.$u->user_name),$qlow) !== false) $ids_usuarios[] = $u->id_usuario;
      }
      $ids_por_archivo = [];
      foreach($this->idsPorMasivo() as $id_carga => $ids){
        foreach($this->cargas() as $c){
          if($c->id == $id_carga && mb_strpos(mb_strtolower($c->data['archivo'] ?? ''),$qlow) !== false){
            $ids_por_archivo = array_merge($ids_por_archivo,$ids ?? []);
          }
        }
      }
      $base->where(function($w) use ($q,$ids_usuarios,$ids_por_archivo){
        $w->whereExists(function($s) use ($q){
          $s->select(DB::raw(1))->from('detalle_log as dl')->whereRaw('dl.id_log = l.id_log')
            ->whereIn('dl.campo',['nro_dni','apellido','nombres'])->where('dl.valor','like','%'.$q.'%');
        });
        if(count($ids_usuarios)) $w->orWhereIn('l.id_usuario',$ids_usuarios);
        if(count($ids_por_archivo)) $w->orWhere(function($x) use ($ids_por_archivo){
          $x->whereIn('l.id_entidad',$ids_por_archivo)->whereNotNull('ad.id_autoexcluido');//no los logs de ids reutilizados
        });
      });
    }

    $filas = $base->orderBy('l.fecha','desc')->orderBy('l.id_log','desc')
    ->selectRaw('l.id_log, l.fecha, l.id_usuario, l.id_entidad as id_autoexcluido,
      ad.id_autoexcluido as id_actual, ad.nro_dni, ad.deleted_at as ae_borrado,
      e.id_casino, e.id_plataforma, e.fecha_ae, ne.descripcion as estado')
    ->get();

    $porAE = $this->cargaPorAE();
    $data = [];
    foreach($filas as $f){
      $existe = !is_null($f->id_actual);
      $c = $existe? ($porAE[$f->id_autoexcluido] ?? null) : null;
      //Solo lo que quedó registrado. Si no hay registro de la operación, se dice eso y nada más.
      $cod_origen = $c? $c->origen : 'sin_registro';
      $origen_txt = $c? (self::$origenes[$c->origen] ?? $c->origen) : 'Sin registro';
      if($origen !== '' && $origen !== $cod_origen) continue;

      $data[] = [
        'id_log'     => $f->id_log,
        'id_autoexcluido' => $existe? $f->id_autoexcluido : null,
        'fecha'      => $this->fmt($f->fecha),
        'usuario'    => $this->nombreUsuario($f->id_usuario),
        'nro_dni'    => null,
        'nombre'     => null,
        'lugar'      => $this->nombreLugar($f->id_casino,$f->id_plataforma),
        'fecha_ae'   => $f->fecha_ae? date('d/m/Y',strtotime($f->fecha_ae)) : '',
        'estado'     => !$existe? 'Ya no existe' : ($f->ae_borrado? 'Eliminado' : ($f->estado ?? '')),
        'existe'     => $existe,
        'origen'     => $cod_origen,
        'origen_txt' => $origen_txt,
        'archivo'    => ($c && $c->origen == 'importacion_masiva')? ($c->data['archivo'] ?? '') : '',
        'id_carga'   => $c? $c->id : null,
        'ip'         => $c? ($c->data['ip'] ?? '') : '',
      ];
    }

    //DNI y nombre tal como se cargaron (foto del alta), solo para la página que se devuelve
    $total = count($data);
    $data = array_slice($data,($page-1)*$perPage,$perPage);
    $fotos = [];
    if(count($data)){
      $q_fotos = DB::table('detalle_log')->whereIn('id_log',array_column($data,'id_log'))
      ->whereIn('campo',['nro_dni','apellido','nombres'])->get();
      foreach($q_fotos as $d) $fotos[$d->id_log][$d->campo] = $d->valor;
    }
    foreach($data as &$d){
      $foto = $fotos[$d['id_log']] ?? [];
      $d['nro_dni'] = $foto['nro_dni'] ?? '';
      $d['nombre']  = trim(($foto['apellido'] ?? '').', '.($foto['nombres'] ?? ''),', ');
    }
    unset($d);

    return response()->json([
      'success' => true,
      'page' => $page,
      'per_page' => $perPage,
      'total' => $total,
      'total_paginas' => (int) ceil($total / max(1,$perPage)),
      'data' => $data,
      'usuarios' => $this->usuariosQueCargaron(),
      'lugares'  => $this->lugaresConAE(),
    ]);
  }

  /**
   * Una fila por operación registrada en ae_bd_cargas (archivo masivo, alta manual, adjunto, API).
   */
  public function cargas_listado(Request $request){
    if(!$this->autorizado()) return $this->noAutorizado();

    $desde = (string) $request->input('desde','');
    $hasta = (string) $request->input('hasta','');
    $id_usuario = (string) $request->input('id_usuario','');
    $origen = (string) $request->input('origen','');
    $q = mb_strtolower(trim((string) $request->input('q','')));
    list($perPage,$page) = $this->paginacion($request);

    $idsMasivo = $this->idsPorMasivo();
    $data = [];
    foreach(array_reverse($this->cargas()) as $c){
      $d = $c->data;
      $fecha_dia = substr($c->fecha ?? '',0,10);
      if($desde !== '' && $fecha_dia < $desde) continue;
      if($hasta !== '' && $fecha_dia > $hasta) continue;
      if($id_usuario !== '' && $c->id_usuario != $id_usuario) continue;
      if($origen !== '' && $c->origen != $origen) continue;

      $detalle = '';
      $resultado = '';
      switch($c->origen){
        case 'importacion_masiva':
          $detalle = $d['archivo'] ?? '';
          $resultado = ($d['nuevas'] ?? 0).' nuevas · '.($d['previas'] ?? 0).' previas · '.($d['salteadas'] ?? 0).' salteadas · '.($d['errores'] ?? 0).' errores';
          break;
        case 'adjunto':
          $detalle = ($d['tipo_archivo'] ?? '').': '.($d['archivo'] ?? '');
          $resultado = 'DNI '.($d['nro_dni'] ?? '');
          break;
        default:
          $detalle = 'DNI '.($d['nro_dni'] ?? '');
          $resultado = ($d['alta_nueva'] ?? false)? 'Alta nueva' : 'Edición de AE existente';
      }

      if($q !== ''){
        $haystack = mb_strtolower($c->usuario.' '.$detalle.' '.$resultado.' '.($d['nro_dni'] ?? ''));
        if(mb_strpos($haystack,$q) === false) continue;
      }

      $data[] = [
        'id_carga'   => $c->id,
        'fecha'      => $this->fmt($c->fecha),
        'usuario'    => $c->usuario,
        'origen'     => $c->origen,
        'origen_txt' => self::$origenes[$c->origen] ?? $c->origen,
        'lugar'      => $this->nombreLugar($d['id_casino'] ?? null,$d['id_plataforma'] ?? null),
        'detalle'    => $detalle,
        'resultado'  => $resultado,
        'ip'         => $d['ip'] ?? '',
        'id_autoexcluido' => $d['id_autoexcluido'] ?? null,
        //null = la carga es anterior al registro de ids, no se sabe cuáles entraron
        'cant_aes'   => (isset($idsMasivo[$c->id]) && is_array($idsMasivo[$c->id]))? count($idsMasivo[$c->id]) : null,
        'tiene_errores_detalle' => !empty($d['errores_detalle']),
      ];
    }
    return $this->paginar($data,$page,$perPage,['usuarios' => $this->usuariosQueCargaron()]);
  }

  /**
   * Los AEs que entraron con una carga masiva, con los valores con los que se dieron de alta.
   */
  public function detalle_masivo($id_carga){
    if(!$this->autorizado()) return $this->noAutorizado();
    $carga = null;
    foreach($this->cargas() as $c) if($c->id == $id_carga) $carga = $c;
    if(is_null($carga) || $carga->origen != 'importacion_masiva'){
      return response()->json(['success' => false, 'msg' => 'Carga inexistente'], 404);
    }
    $ids = $this->idsPorMasivo()[$carga->id] ?? null;

    $aes = [];
    foreach(array_chunk($ids ?? [],1000) as $chunk){
      $filas = DB::table('ae_datos as ad')
      ->leftJoin('ae_estado as e','e.id_autoexcluido','=','ad.id_autoexcluido')
      ->leftJoin('ae_nombre_estado as ne','ne.id_nombre_estado','=','e.id_nombre_estado')
      ->whereIn('ad.id_autoexcluido',$chunk)
      ->select('ad.id_autoexcluido','ad.nro_dni','ad.apellido','ad.nombres','ad.fecha_nacimiento','ad.deleted_at',
               'e.fecha_ae','ne.descripcion as estado')
      ->get();
      foreach($filas as $f){
        $aes[] = [
          'id_autoexcluido' => $f->id_autoexcluido,
          'nro_dni'  => $f->nro_dni,
          'nombre'   => trim($f->apellido.', '.$f->nombres,', '),
          'fecha_nacimiento' => $f->fecha_nacimiento? date('d/m/Y',strtotime($f->fecha_nacimiento)) : '',
          'fecha_ae' => $f->fecha_ae? date('d/m/Y',strtotime($f->fecha_ae)) : '',
          'estado'   => $f->deleted_at? 'Eliminado' : $f->estado,
        ];
      }
    }
    usort($aes,function($a,$b){ return $a['id_autoexcluido'] - $b['id_autoexcluido']; });

    return response()->json([
      'success'  => true,
      'archivo'  => $carga->data['archivo'] ?? '',
      'usuario'  => $carga->usuario,
      'fecha'    => $this->fmt($carga->fecha),
      'lugar'    => $this->nombreLugar($carga->data['id_casino'] ?? null,$carga->data['id_plataforma'] ?? null),
      'resumen'  => [
        'nuevas'    => $carga->data['nuevas'] ?? 0,
        'previas'   => $carga->data['previas'] ?? 0,
        'salteadas' => $carga->data['salteadas'] ?? 0,
        'errores'   => $carga->data['errores'] ?? 0,
      ],
      'registrado' => is_array($ids),//false: carga anterior al registro de ids
      'aes'      => $aes,
      'errores_detalle' => $carga->data['errores_detalle'] ?? [],
      'ids_recortados'  => !empty($carga->data['ids_recortado']),
    ]);
  }

  /**
   * Línea de tiempo de un AE: cada alta/modificación/baja de sus tablas, quién y qué valores.
   * En las modificaciones se muestran solo los campos que cambiaron respecto de la foto anterior.
   */
  public function historial($id_autoexcluido){
    if(!$this->autorizado()) return $this->noAutorizado();

    $ae = DB::table('ae_datos')->where('id_autoexcluido',$id_autoexcluido)->first();
    if(is_null($ae)) return response()->json(['success' => false, 'msg' => 'AE inexistente'], 404);

    $ids_por_tabla = [];
    $creado = [];//[tabla.id] => created_at, para descartar logs de ids reutilizados
    foreach(self::$tablas_ae as $tabla => $def){
      $filas = DB::table($tabla)->where('id_autoexcluido',$id_autoexcluido)->select($def['pk'].' as id','created_at')->get();
      $ids_por_tabla[$tabla] = [];
      foreach($filas as $f){
        $ids_por_tabla[$tabla][] = $f->id;
        $creado[$tabla.'.'.$f->id] = $f->created_at;
      }
    }

    $logs = DB::table('log')->where(function($w) use ($ids_por_tabla){
      foreach($ids_por_tabla as $tabla => $ids){
        if(empty($ids)) continue;
        $w->orWhere(function($w2) use ($tabla,$ids){
          $w2->where('tabla',$tabla)->whereIn('id_entidad',$ids);
        });
      }
    })->orderBy('fecha','asc')->orderBy('id_log','asc')->get()->filter(function($l) use ($creado){
      $c = $creado[$l->tabla.'.'.$l->id_entidad] ?? null;
      return is_null($c) || strtotime($l->fecha) >= strtotime($c) - self::TOLERANCIA_SEG;
    })->values();

    $detalles = [];
    if(count($logs)){
      foreach(DB::table('detalle_log')->whereIn('id_log',$logs->pluck('id_log'))->orderBy('id_detalle_log')->get() as $d){
        $detalles[$d->id_log][$d->campo] = $d->valor;
      }
    }

    $estados = DB::table('ae_nombre_estado')->pluck('descripcion','id_nombre_estado')->toArray();
    $sexos = [];
    try{ $sexos = DB::table('ae_sexo')->pluck('descripcion','id_sexo')->toArray(); }catch(\Exception $e){}

    $catalogos = [];
    foreach(['id_estado_civil' => ['ae_estado_civil','descripcion'],'id_ocupacion' => ['ae_ocupacion','nombre'],'id_capacitacion' => ['ae_capacitacion','descripcion']] as $campo => $def){
      try{ $catalogos[$campo] = DB::table($def[0])->pluck($def[1],$campo)->toArray(); }catch(\Exception $e){}
    }

    $traducir = function($campo,$valor) use ($estados,$sexos,$catalogos){
      if(isset($catalogos[$campo]) && !is_null($valor) && isset($catalogos[$campo][$valor])) return $catalogos[$campo][$valor];
      if(is_null($valor) || $valor === '') return $valor;
      switch($campo){
        case 'id_nombre_estado': return $estados[$valor] ?? $valor;
        case 'id_sexo': return $sexos[$valor] ?? $valor;
        case 'id_casino': return $this->nombreLugar($valor,null);
        case 'id_plataforma': return $this->nombreLugar(null,$valor);
        case 'id_usuario':
        case 'papel_destruido_id_usuario': return $this->nombreUsuario($valor);
      }
      return $valor;
    };

    $foto_anterior = [];//[tabla.id] => [campo => valor]
    $eventos = [];
    foreach($logs as $l){
      $key = $l->tabla.'.'.$l->id_entidad;
      $foto = $detalles[$l->id_log] ?? [];
      $campos = [];
      foreach($foto as $campo => $valor){
        if(in_array($campo,self::$campos_ocultos)) continue;
        $antes = $foto_anterior[$key][$campo] ?? null;
        $cambio = ($l->accion == 'Modificación' && isset($foto_anterior[$key])) ? ((string)$antes !== (string)$valor) : true;
        if($l->accion == 'Modificación' && !$cambio) continue;
        if($l->accion == 'Alta' && ($valor === null || $valor === '')) continue;
        if($campo == 'id_autoexcluido' || $campo == (self::$tablas_ae[$l->tabla]['pk'] ?? null)) continue;
        $campos[] = [
          'campo' => $campo,
          'antes' => ($l->accion == 'Modificación' && isset($foto_anterior[$key]))? $traducir($campo,$antes) : null,
          'valor' => $traducir($campo,$valor),
        ];
      }
      if(!empty($foto)) $foto_anterior[$key] = $foto;
      //Modificación sin cambios visibles (ej: solo updated_at) no aporta
      if($l->accion == 'Modificación' && count($campos) == 0) continue;
      if($l->accion == 'Alta' && count($campos) == 0 && $l->tabla != 'ae_datos') continue;

      $eventos[] = [
        'fecha'   => $this->fmt($l->fecha),
        'fecha_raw' => $l->fecha,
        'usuario' => $this->nombreUsuario($l->id_usuario),
        'accion'  => $l->accion,
        'tabla'   => self::$tablas_ae[$l->tabla]['nombre'] ?? $l->tabla,
        'campos'  => $campos,
      ];
    }

    //Operaciones registradas en ae_bd_cargas que tocan a este AE
    $porAE = $this->cargaPorAE();
    $cargas = [];
    foreach($this->cargas() as $c){
      $es_de_este = false;
      if(($c->data['id_autoexcluido'] ?? null) == $id_autoexcluido) $es_de_este = true;
      else if(isset($porAE[$id_autoexcluido]) && $porAE[$id_autoexcluido]->id == $c->id) $es_de_este = true;
      if(!$es_de_este) continue;
      $cargas[] = [
        'id_carga'   => $c->id,
        'fecha'      => $this->fmt($c->fecha),
        'usuario'    => $c->usuario,
        'origen'     => $c->origen,
        'origen_txt' => self::$origenes[$c->origen] ?? $c->origen,
        'archivo'    => $c->data['archivo'] ?? '',
        'tipo_archivo' => $c->data['tipo_archivo'] ?? '',
        'ip'         => $c->data['ip'] ?? '',
      ];
    }

    //Otros AEs con el mismo DNI (renovaciones / re-cargas) para poder comparar
    $otros = DB::table('ae_datos as ad')
    ->leftJoin('ae_estado as e','e.id_autoexcluido','=','ad.id_autoexcluido')
    ->where('ad.nro_dni',$ae->nro_dni)->where('ad.id_autoexcluido','<>',$id_autoexcluido)
    ->select('ad.id_autoexcluido','e.fecha_ae','ad.deleted_at','e.id_casino','e.id_plataforma')
    ->orderBy('e.fecha_ae','desc')->get()->map(function($o){
      return [
        'id_autoexcluido' => $o->id_autoexcluido,
        'fecha_ae' => $o->fecha_ae? date('d/m/Y',strtotime($o->fecha_ae)) : '',
        'lugar'    => $this->nombreLugar($o->id_casino,$o->id_plataforma),
        'eliminado'=> !is_null($o->deleted_at),
      ];
    });

    return response()->json([
      'success' => true,
      'ae' => [
        'id_autoexcluido' => $ae->id_autoexcluido,
        'nro_dni' => $ae->nro_dni,
        'nombre'  => trim($ae->apellido.', '.$ae->nombres,', '),
        'eliminado' => !is_null($ae->deleted_at),
      ],
      'eventos' => array_reverse($eventos),
      'cargas'  => array_reverse($cargas),
      'otros_mismo_dni' => $otros,
    ]);
  }

  /* ------------------------------------------------------------------ */

  private function paginacion(Request $request){
    $perPage = (int) $request->input('per_page',50);
    $perPage = max(10,min(200,$perPage));
    $page = max(1,(int) $request->input('page',1));
    return [$perPage,$page];
  }

  private function paginar(array $data,$page,$perPage,array $extra = []){
    $total = count($data);
    return response()->json(array_merge([
      'success' => true,
      'page' => $page,
      'per_page' => $perPage,
      'total' => $total,
      'total_paginas' => (int) ceil($total / max(1,$perPage)),
      'data' => array_slice($data,($page-1)*$perPage,$perPage),
    ],$extra));
  }

  private function usuariosQueCargaron(){
    $ids = DB::table('log')->where('tabla','ae_datos')->where('accion','Alta')->distinct()->pluck('id_usuario')->toArray();
    foreach($this->cargas() as $c) if($c->id_usuario) $ids[] = $c->id_usuario;
    $ids = array_unique($ids);
    $ret = [];
    foreach($ids as $id) $ret[] = ['id_usuario' => $id, 'nombre' => $this->nombreUsuario($id)];
    usort($ret,function($a,$b){ return strcmp($a['nombre'],$b['nombre']); });
    return $ret;
  }

  private function lugaresConAE(){
    $ret = [];
    foreach(DB::table('ae_estado')->select('id_casino','id_plataforma')->distinct()->get() as $l){
      if(!empty($l->id_casino)) $ret['c:'.$l->id_casino] = $this->nombreLugar($l->id_casino,null);
      else if(!empty($l->id_plataforma)) $ret['p:'.$l->id_plataforma] = $this->nombreLugar(null,$l->id_plataforma);
    }
    asort($ret);
    $out = [];
    foreach($ret as $k => $v) $out[] = ['id' => $k, 'nombre' => $v];
    return $out;
  }
}

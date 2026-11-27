<?php

namespace App\Http\Controllers\Autoexclusion;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Http\Controllers\UsuarioController;
use Dompdf\Dompdf;
use View;
use Validator;
use PDF;

use App\Autoexclusion\Autoexcluido;
use App\Autoexclusion\ContactoAE;
use App\Autoexclusion\EstadoAE;
use App\Autoexclusion\Encuesta;
use App\Autoexclusion\ImportacionAE;
use App\Http\Controllers\NotasUnificadasController;

use Illuminate\Support\Facades\DB;

class GaleriaImagenesAutoexcluidosController extends Controller
{
    private static $atributos = [];
    private static $instance;
    public static function getInstancia($actualizar = true){
      if (!isset(self::$instance)){
          self::$instance = new GaleriaImagenesAutoexcluidosController($actualizar);
      }
      return self::$instance;
    }

    public function __construct($actualizar = true){//Actualizar estados antes de cada request
      if($actualizar) AutoexclusionController::getInstancia(false)->actualizarVencidosRenovados();
    }

    private function plataformas_especiales(){
      return AutoexclusionController::getInstancia(false)->plataformas_especiales();
    }
    private function plataformas_especiales_sql(){
      return AutoexclusionController::getInstancia(false)->plataformas_especiales_sql();
    }

    public function todo($dni = null){
      UsuarioController::getInstancia()->agregarSeccionReciente('Galería Autoexcluidos' , 'galeriaImagenesAutoexcluidos');
      $juegos =  DB::table('ae_juego_preferido')->get();
      $ocupaciones =  DB::table('ae_ocupacion')->get();
      $frecuencias = DB::table('ae_frecuencia_asistencia')->get();
      $casinos = DB::table('casino')->get();
      $plataformas = DB::table('plataforma')->get();
      $estados_autoexclusion = DB::table('ae_nombre_estado')->get();

      $plataformas_deportivas = NotasUnificadasController::obtenerPlataformasDeportivas();
      $plataformas_especiales = $this->plataformas_especiales();
      
      return view('Autoexclusion.galeriaImagenesAutoexcluidos', ['juegos' => $juegos,
                                                                'ocupaciones' => $ocupaciones,
                                                                'casinos' => $casinos,
                                                                'plataformas' => $plataformas,
                                                                'plataformas_deportivas' => $plataformas_deportivas,
                                                                'plataformas_especiales' => $plataformas_especiales,
                                                                'frecuencias' => $frecuencias,
                                                                'estados_autoexclusion' => $estados_autoexclusion,
                                                                'dni' => $dni
                                                                ]);
    }

    public function getPathsFotosAutoexcluidos (Request $request) {
      $reglas = [];

      if(!empty($request->nombres)){
        $reglas[]=['ae_datos.nombres','LIKE', '%' . $request->nombres . '%'];
      }
      //filtro de búsqueda por apellido
      if(!empty($request->apellido)){
        $reglas[] = ['ae_datos.apellido','LIKE', '%' . $request->apellido . '%'];
      }

      //filtro de búsqueda por dni
      if(!empty($request->dni)){
        $reglas[] = ['ae_datos.nro_dni','=',$request->dni];
      }

      //filtro de búsqueda por casino
      if(!empty($request->casino)){
        $reglas[] = ['ae_estado.id_casino','=',$request->casino];
      }
      if(!empty($request->plataforma)){
        $reglas[] = ['ae_estado.id_plataforma','=',$request->plataforma];
      }

      $resultados_foto1 = DB::table('ae_datos')
        ->selectRaw("ae_datos.id_autoexcluido,ae_datos.nro_dni,ae_importacion.id_importacion,'foto1' as tipo_archivo,ae_importacion.foto1 as nombre")
        ->join('ae_importacion', 'ae_importacion.id_autoexcluido', '=', 'ae_datos.id_autoexcluido')
        ->join('ae_estado' , 'ae_estado.id_autoexcluido' , '=' , 'ae_datos.id_autoexcluido')
        ->where($reglas)->whereNotNull('ae_importacion.foto1')->whereRaw('LENGTH(ae_importacion.foto1) > 0')
        ->whereNull('ae_datos.deleted_at')->whereNull('ae_importacion.deleted_at')->whereNull('ae_estado.deleted_at');

      $resultados_foto2 = DB::table('ae_datos')
        ->selectRaw("ae_datos.id_autoexcluido,ae_datos.nro_dni,ae_importacion.id_importacion,'foto2' as tipo_archivo,ae_importacion.foto2 as nombre")
        ->join('ae_importacion', 'ae_importacion.id_autoexcluido', '=', 'ae_datos.id_autoexcluido')
        ->join('ae_estado' , 'ae_estado.id_autoexcluido' , '=' , 'ae_datos.id_autoexcluido')
        ->where($reglas)->whereNotNull('ae_importacion.foto2')->whereRaw('LENGTH(ae_importacion.foto2) > 0')
        ->whereNull('ae_datos.deleted_at')->whereNull('ae_importacion.deleted_at')->whereNull('ae_estado.deleted_at');
      
      //El importador masivo no crea la fila en ae_importacion, así que esos autoexcluidos
      //no tienen ninguna. Con leftJoin igual aparecen, como SIN FOTO. El deleted_at va en
      //el ON para que una importación borrada tampoco los saque del listado.
      $resultados_sin_foto = DB::table('ae_datos')
        ->selectRaw("ae_datos.id_autoexcluido,ae_datos.nro_dni,0 as id_importacion,'sin_foto' as tipo_archivo,'SIN FOTO' as nombre")
        ->leftJoin('ae_importacion', function($join){
          $join->on('ae_importacion.id_autoexcluido', '=', 'ae_datos.id_autoexcluido')
               ->whereNull('ae_importacion.deleted_at');
        })
        ->join('ae_estado' , 'ae_estado.id_autoexcluido' , '=' , 'ae_datos.id_autoexcluido')
        ->where($reglas)->whereNull('ae_importacion.foto1')->whereNull('ae_importacion.foto2')
        ->whereNull('ae_datos.deleted_at')->whereNull('ae_estado.deleted_at');

      $count =  (clone $resultados_foto1)->count() + (clone $resultados_foto2)->count() + (clone $resultados_sin_foto)->count();
      $union = $resultados_foto1->union($resultados_foto2);
      $union = $union->union($resultados_sin_foto);
    
      $pages = ceil($count/floatval($request->size));
      $page = $request->page;
      $page = ($page < 1)? 1 : $page;
      $page = ($page > $pages)? $pages : $page;
      $data = (clone $union)->skip(($page-1)*$request->size)->take($request->size)->get();
      return ['page' => $page,'pages' => $pages,'data' => $data];
    }

    //Retorna el estado de su ultima autoexclusió
    public function getDatosUnAutoexcluido ($nro_dni) {
      $resultado = DB::table('ae_datos')
        ->select('ae_datos.*', 'ae_estado.*', 'ae_nombre_estado.descripcion as estado')
        ->selectRaw('COALESCE(casino.nombre,plataforma.nombre,plat_deportiva.nombre,plat_especial.nombre,ae_estado.id_casino,ae_estado.id_plataforma) as casino_plataforma')
        ->join('ae_estado' , 'ae_datos.id_autoexcluido' , '=' , 'ae_estado.id_autoexcluido')
        ->join('ae_nombre_estado', 'ae_nombre_estado.id_nombre_estado', '=', 'ae_estado.id_nombre_estado')
        ->leftjoin('casino','ae_estado.id_casino','=','casino.id_casino')
        ->leftjoin('plataforma','ae_estado.id_plataforma','=','plataforma.id_plataforma')
        ->leftjoin('plataformas_apuestas_deportivas as plat_deportiva','ae_estado.id_plataforma','=','plat_deportiva.id_plataforma')
        ->leftJoin(DB::raw($this->plataformas_especiales_sql().' as plat_especial'),'ae_estado.id_plataforma','=','plat_especial.id_plataforma')
        ->where('ae_datos.nro_dni', '=', $nro_dni)
        ->whereNull('ae_datos.deleted_at')->whereNull('ae_estado.deleted_at')
        ->orderBy('ae_datos.id_autoexcluido','desc')
        ->take(1)->get();

      //Si la persona ya tuvo autoexclusiones anteriores, el vencimiento del 1° período
      //y la revocación no aplican a este registro, así que el detalle no los muestra.
      foreach($resultado as $r){
        $ae = Autoexcluido::find($r->id_autoexcluido);
        $r->es_primer_ae = $ae !== null? $ae->es_primer_ae : true;
      }

      return $resultado;
    }
}

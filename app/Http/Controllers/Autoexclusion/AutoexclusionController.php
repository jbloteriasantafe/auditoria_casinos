<?php

namespace App\Http\Controllers\Autoexclusion;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\AuthenticationController;
use App\Http\Controllers\NotasUnificadasController;
use Dompdf\Dompdf;
use View;
use Validator;
use PDF;

use App\Casino;
use App\Usuario;
use App\Plataforma;
use App\Autoexclusion as AE;
use Illuminate\Support\Facades\Log;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Services\CmsApiClient;
use App\Services\CmsApiResponse;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AutoexclusionController extends Controller
{
    //Estados en los que la persona sigue autoexcluida y no corresponde darle un alta nueva:
    //1 Vigente, 2 Renovado, 3 Pendiente de val., 6 RES.983 Pendiente, 7 RES.983 Verificado.
    const ESTADOS_AE_ACTIVOS = [1, 2, 3, 6, 7];

    //Piso razonable para la fecha de autoexclusión de un padrón importado.
    const ANIO_MINIMO_FECHA_AE = 2010;

    //Se incrementa cuando cambia lo que se guarda en ae_bd_cargas.data (igual que en las descargas).
    const VERSION_LOG_CARGA = 2;//v2: masivo guarda inicio/ids/errores, alta_individual guarda id_autoexcluido, nuevo origen 'api'

    private static $atributos = [];

    private static $instance;
    public static function getInstancia(){
      if (!isset(self::$instance)){
          self::$instance = new AutoexclusionController();
      }
      return self::$instance;
    }

    private $CMS = null;

    public function __construct(){
      $this->CMS = app(CmsApiClient::class);
    }

    private function usuario(){
      static $id_usuario = null;
      static $usuario   = null;

      if($usuario === null){
        $id_usuario = $id_usuario ?? AuthenticationController::getInstancia()->obtenerIdUsuario();

        if($id_usuario !== null){
          $usuario = UsuarioController::getInstancia()->buscarUsuario($id_usuario)['usuario'];
        }
        else{
          $api_token = AuthenticationController::getInstancia()->obtenerAPIToken();
          if($api_token === null){
            throw new \RuntimeException('No se pudo obtener Usuario logeado ni API Token');
          }
          //Armo un faux-user para que se logee en la API de manera unfirme
          $sha1 = sha1($api_token->token);
          $usuario = (object)[
            'es_api_token' => 1,
            'id_usuario' => $api_token->id_api_token,
            'user_name' => json_encode(['sha1_token' => $sha1,'ip' => $api_token->ip,'id_api_token' => $api_token->id_api_token])
          ];
        }
      }

      return $usuario;
    }

    public function index($dni = ''){
      $catalog = $this->CMS->post('appCatalog', [
        'json' => ['user' => $this->usuario()->user_name]
      ]);

      if(!$catalog->successful()){
        Log::warning('API error', ['status' => $catalog->status, 'body' => $catalog->body]);
        return ['API ERROR' => $catalog->status];
      }
      else{
        $catalog = json_decode($catalog->body,true);
      }

      UsuarioController::getInstancia()->agregarSeccionReciente('Autoexclusión' , 'autoexclusion');
      $usuario = UsuarioController::getInstancia()->quienSoy()['usuario'];
      $estados_autoexclusion = AE\NombreEstadoAutoexclusion::all();
      
      $estados_elegibles = [];
      if($usuario->es_superusuario){
        $estados_elegibles = AE\NombreEstadoAutoexclusion::where('deprecado',0)->get();
      }
      else{
        $estados_elegibles = AE\NombreEstadoAutoexclusion::whereIn('id_nombre_estado',[3])->get();
      }
      
      $casinos = Casino::all();
      $casinos_usuario = null;
      if($usuario->es_superusuario){
        $casinos_usuario = $casinos;
      }
      else{
        $casinos_usuario = $usuario->casinos;
      }
      

      $plataformas = Plataforma::all();

      //Plataformas de apuestas deportivas (ids >= 1001, tabla propia).
      //Sólo se usan para la carga masiva y para poder buscar/mostrar lo importado.
      $plataformas_deportivas = NotasUnificadasController::obtenerPlataformasDeportivas();;

      $plataformas_usuario = collect([]);
      $plataformas_deportivas_usuario = collect([]);
      if($usuario->es_superusuario){
        $plataformas_usuario = $plataformas;
        $plataformas_deportivas_usuario = $plataformas_deportivas;
      }
      else if($usuario->tienePermiso('aym_ae_plataformas')){
        $plataformas_usuario = Plataforma::whereIn( //@TODO: Agregar relación por entidad a Usuario
          'id_plataforma',
          DB::table('plataforma_tiene_casino')
          ->whereIn('id_casino',$casinos_usuario->pluck('id_casino'))
          ->get()->pluck('id_plataforma')
        )->get();
      }

      
      foreach([
        'casinos','plataformas','plataformas_deportivas',
        'casinos_usuario','plataformas_usuario','plataformas_deportivas_usuario',
      ] as $var){
        $$var = ($$var)->mapWithKeys(function($v){
          $ret = [];
          $ret[$v->nombre] = $v->api_common_name;
          return $ret;
        })->toArray();
      }

      //Son arreglos, hay una doble dereferencia que no agarra el linter
      $frontend_origen_map = array_flip(array_merge($plataformas_deportivas,$plataformas,$casinos));

      $sort_order = function ($v, $k) use ($plataformas_deportivas, $plataformas, $casinos) {
        if($v === ''){
          return 0;
        }
        if($v === 'Sistemon'){
          return 1;
        }
        if(in_array($v,$casinos)){
          return 2;
        }
        if(in_array($v,['Timbó'])){
          return 3;
        }
        if(in_array($v,$plataformas)){
          return 4;
        }
        if(in_array($v,$plataformas_deportivas)){
          return 5;
        }
        return 6;
      };

      $origen = collect($catalog['origen'] ?? [])->sortBy($sort_order)->toArray();

      $tipo_origen = $catalog['tipo_origen'] ?? [];

      $administracion = array_keys($casinos);
      $administracion = array_combine($administracion,$administracion);
      $administracion = array_merge($catalog['administracion'] ?? [],$administracion);

      return view('Autoexclusion.index', [
        'casinos' => $casinos,
        'plataformas' => $plataformas,
        'plataformas_deportivas' => $plataformas_deportivas,
        'origen' => $origen,
        'tipo_origen' => $tipo_origen,
        'administracion' => $administracion,
        'casinos_usuario' => $casinos_usuario,
        'plataformas_deportivas_usuario' => $plataformas_deportivas_usuario,
        'plataformas_usuario' => $plataformas_usuario,
        'usuario' => $usuario,
        'estados_autoexclusion' => $estados_autoexclusion,
        'estados_elegibles' => $estados_elegibles,
        'dni' => $dni,
        'catalog' => $catalog,
        'frontend_origen_map' => $frontend_origen_map,
        'identity' => $this->CMS->identity()
      ]);
    }

    public function indexNoticias($dni = ''){
      UsuarioController::getInstancia()->agregarSeccionReciente('Autoexclusión' , 'autoexclusion');
      $usuario = UsuarioController::getInstancia()->quienSoy()['usuario'];

      if(!$usuario->tienePermiso('modificar_ae') && !$usuario->tienePermiso('aym_ae_plataformas'))
        $estados_elegibles = AE\NombreEstadoAutoexclusion::where('id_nombre_estado',3)->get();
      
      return view('Autoexclusion.indexNoticias', [
                                          'usuario' => $usuario,
                                          'dni' => $dni
                                        ]);
    }

  //ae_estado.id_plataforma ya no tiene FK contra `plataforma`: las de apuestas deportivas
  //viven en su propia tabla con ids >= 1001 (rangos disjuntos). La lista blanca se valida acá.
  private function existePlataforma($id_plataforma){
    return !is_null(Plataforma::find($id_plataforma))
        || NotasUnificadasController::esPlataformaDeportiva($id_plataforma)
        || $this->plataformas_especiales()->has($id_plataforma);
  }

  //DGCyB lo maneja cualquiera que cargue/modifique AEs; el resto de las plataformas exige aym_ae_plataformas
  private function puedeAccederPlataforma($user,$id_plataforma){
    if($this->plataformas_especiales()->has($id_plataforma)){
      return $user->tienePermiso('agregar_ae') || $user->tienePermiso('modificar_ae') || $user->tienePermiso('aym_ae_plataformas');
    }
    return $user->tienePermiso('aym_ae_plataformas');
  }

  public function _buscarAutoexcluidos($filtros,$page,$per_page,$user,$sort_by,$columns){
    $json = array_merge($filtros,[
      'page' => $page,
      'per_page' => $per_page,
      'user' => $user
    ]);

    if($sort_by !== null && is_array($sort_by)){
      if(isset($sort_by['columna'])){
        $json['sort'] = $sort_by['columna'];
        if(isset($sort_by['orden'])){
          $json['dir'] = $sort_by['orden'];
        }
      }
    }

    if($columns !== null && is_array($columns) && count($columns) > 0){
      $json['columns'] = $columns;
    }

    $json = array_filter($json,function($v){return !is_null($v);});
    $headers = ['Accept-Encoding' => 'gzip'];
    $r = $this->CMS->post('appBuscar',compact('json','headers'));

    if ($r->successful()) {
        return ['code' => $r->status,'ok' => true, 'result' => $r->json(),'error' => null];
    } else {
        Log::warning('API error', ['status' => $r->status, 'body' => $r->body]);
        return ['code' => $r->status,'ok' => false,'result' => null,'error' => $r->body];
    }
  }

  public function buscarAutoexcluidos(Request $request){
    $all = $request->all();
    unset($all['sort_by']);
    $result = $this->_buscarAutoexcluidos(
      $all,
      $request->page ?? 1,
      $request->page_size	?? 10,
      $this->usuario()->user_name,
      isset($request->sort_by)? $request->sort_by : null,
      null
    );

    if ($result['ok']) {
        return $result['result'];
    } else {
        return [
          'data' => [
            [
              'id_autoexclusion' => -1,
              'id_autoexcluido' => -1,
              'origen' => 'ERROR',
              'nro_dni' => 'ERROR',
              'nombres' => 'ERROR',
              'apellidos' => 'ERROR',
              'estado_resolucion' => 'ERROR',
              'estado' => 'ERROR',
              'estado_fecha' => '1970-01-01',
              'estado_fecha_finalizable' => '1970-01-01',
              'estado_fecha_finalizable_vencimiento' => '1970-01-01',
              'estado_fecha_finalizacion' => '1970-01-01',
              'estado_fecha_vencimiento' => '1970-01-01',
              'deleted' => 0
            ]
          ],
          'current_page' => 1,
          'per_page' => 10,
          'total' => 1,
          'last_page' => 1,
          'error' => $result['error']
        ];
    }
  }

  /**
   * Listado del padrón de autoexcluidos en JSON, para que lo consuman otros sistemas.
   * Se expone como GET /api/AE/listado (routes/api.php, detrás del middleware check_API_token).
   *
   * Todos los parámetros son opcionales; sin ninguno devuelve el padrón completo paginado.
   *   fecha_ae_desde / fecha_ae_hasta          filtran ae_estado.fecha_ae
   *   fecha_cierre_desde / fecha_cierre_hasta  filtran ae_estado.fecha_cierre_ae
   *   estado     nombres separados por coma, ej: Vigente,Vencido
   *   page       default 1
   *   page_size  entero 1..5000 (default 1000) o el literal 'all'
   */
  public function listado(Request $request){
    $validator = Validator::make($request->all(), [
      'fecha_ae_desde'     => 'nullable|date_format:Y-m-d',
      'fecha_ae_hasta'     => 'nullable|date_format:Y-m-d',
      'fecha_cierre_desde' => 'nullable|date_format:Y-m-d',
      'fecha_cierre_hasta' => 'nullable|date_format:Y-m-d',
      'estado'             => 'nullable|string|max:200',
      'page'               => 'nullable|integer|min:1',
    ], [
      //El proyecto no tiene resources/lang, así que sin esto salen como 'validation.date_format'
      'date_format' => 'La fecha tiene que estar en formato YYYY-MM-DD',
      'integer'     => 'El valor tiene que ser un entero',
      'min'         => 'El valor es menor al mínimo permitido',
      'string'      => 'El valor tiene que ser texto',
      'max'         => 'El valor supera el largo máximo',
    ], self::$atributos)->after(function($validator){
      //page_size admite un entero acotado o el literal 'all'; ninguna regla nativa cubre los dos.
      $data = $validator->getData();
      if(!isset($data['page_size']) || $data['page_size'] === '' || $data['page_size'] === 'all') return;
      $ps = $data['page_size'];
      // is_string guard: ?page_size[]=1 would otherwise throw "Array to string conversion" (500)
      $es_entero = is_int($ps) || (is_string($ps) && ctype_digit($ps));
      if(!$es_entero || (int) $ps < 1){
        $validator->errors()->add('page_size','Tiene que ser un entero como mínimo 1 (o "all")');
      }
    });

    if($validator->fails()) return response()->json($validator->errors(),422);

    $rename = [
      'fecha_ae_desde' => 'estado_fecha_desde',
      'fecha_ae_hasta' => 'estado_fecha_hasta',
      'fecha_cierre_desde' => 'estado_fecha_vencimiento_desde',
      'fecha_cierre_hasta' => 'estado_fecha_vencimiento_hasta',
      'estado' => 'estados'
    ];
    
    $json = [
      'deleted' => 0,
    ];
    
    $backend_to_frontend = [
      'nro_dni' => 'nro_dni',
      'estado_fecha' => 'fecha_ae',
      'estado_fecha_vencimiento' => 'fecha_cierre_ae',
      'nombre_localidad' => 'nombre_localidad',
      'nombre_provincia' => 'nombre_provincia',
      'codigo_postal' => 'codigo_postal',
      'estado' => 'estado'
    ];

    foreach($rename as $krequest => $kbackend){
      if(empty($request[$krequest])) continue;
      $json[$kbackend] = $request[$krequest];
    }

    $user = $this->usuario()->user_name;

    if(array_key_exists('estados',$json)){
      $json['estados'] = explode(',',$json['estados']);

      $catalog = $this->CMS->post('appCatalog',[
        'json' => ['user' => $user]
      ]);
      if (!$catalog->successful()) {
          return $this->apiError($catalog);
      }
      $catalog = $catalog->json();

      $etiquetas = [];
      foreach(($catalog['estado'] ?? []) as $v){
        if(empty($v)) continue;
        $clave = mb_strtolower(trim($v));
        $etiquetas[$clave] = $v;
      }

      $estados = [];
      foreach($json['estados'] as $pedido){
        $clave = mb_strtolower(trim($pedido));
        if($clave === ''){
          continue;
        }
        if(!isset($etiquetas[$clave])){
          return response()->json([
            'estado'          => ['Estado desconocido: '.trim($pedido)],
            'estados_validos' => array_values($etiquetas),
          ],422);
        }
        $estados[] = $etiquetas[$clave];
      }

      if(empty($estados)){
        unset($json['estados']);
      }
      else{
        $json['estados'] = $estados;
      }
    }

    $result = $this->_buscarAutoexcluidos($json, 0, 1, $user, null,array_keys($backend_to_frontend));
    if(!$result['ok']) return response()->json($result['error'],$result['code']);
    $total = (int) $result['result']['total'];

    if($request->page_size === 'all'){
      $page  = 1;
      $page_size = $total;
      $total_pages = $total > 0 ? 1 : 0;
    }
    else{
      $page      = max(1, (int) ($request->page ?? 1));
      $page_size = (int) ($request->page_size ?: 1000);
      $total_pages = (int) ceil($total / $page_size);
    }

    $desde = ($page-1) * $page_size;
    if ($desde >= $total) {
        return response()->json([
          'total' => $total, 
          'page' => $page, 
          'page_size' => $page_size,
          'total_pages' => $total_pages,
          'data_size' => 0,
          'data' => []
        ], 200);
    }

    $data_size = 0;
    $data = [];
    $MAX_PROCESS_RATE = 5000;
    $map_for_front = function($ae) use ($backend_to_frontend){
      $out = [];
      foreach ($backend_to_frontend as $backend => $frontend) $out[$frontend] = $ae[$backend] ?? null;
      return $out;
    };

    if($page_size > $MAX_PROCESS_RATE){
      $hasta = min($desde + $page_size, $total) - 1;

      $chunk = (int) floor($desde / $MAX_PROCESS_RATE);
      do{
        //buscarAutoexcluidos es 1-indexed
        $result = $this->_buscarAutoexcluidos($json, $chunk + 1, $MAX_PROCESS_RATE, $user, null,array_keys($backend_to_frontend));
        if(!$result['ok']) return response()->json($result['error'],$result['code']);

        $result = $result['result']['data'];

        $chunk_desde = $chunk * $MAX_PROCESS_RATE;
        $chunk_hasta = count($result)-1+$chunk_desde;

        $it_desde = max($desde,$chunk_desde);//primera iteración  $desde es > $chunk_desde
        $it_hasta = min($hasta,$chunk_hasta);//ultuma iteracion   $hasta < $chunk_hasta

        $it_desde_rel = $it_desde - $chunk_desde;//_rel es relativo, para 0-indexar el result
        $it_hasta_rel = $it_hasta - $chunk_desde;

        for($idx = $it_desde_rel;$idx <= $it_hasta_rel;$idx++){
          $data[] = $map_for_front($result[$idx]);
        }

        $chunk++;

        $data_size += $it_hasta_rel-$it_desde_rel+1;

        if(count($result) < $MAX_PROCESS_RATE) break;

        unset($result);
        gc_collect_cycles();
        gc_mem_caches();
      }
      while(($chunk * $MAX_PROCESS_RATE) <= $hasta);
    }
    else{
      $result = $this->_buscarAutoexcluidos($json, $page, $page_size, $user, null,array_keys($backend_to_frontend));
      if(!$result['ok']) return response()->json($result['error'],$result['code']);
      $result = $result['result'];
      foreach($result['data'] as $ae){
        $data[] = $map_for_front($ae);
      }
      $data_size = count($result['data']);
    }

    return response()->json([
      'total'       => $total,
      'page'        => $page,
      'page_size'   => $page_size,
      'total_pages' => $total_pages,
      'data_size'   => $data_size,
      'data'        => $data
    ],200);
  }

  public function obtenerConHistorial(Request $request){
    $id_autoexclusion = $request->id_autoexclusion ?? null;
    $json = compact('id_autoexclusion');
    $json['user'] = $this->usuario()->user_name;
    $r = $this->CMS->post('appObtenerConHistorial',compact('json'));
    if ($r->successful()) {
        return $r->json();
    } else {
        Log::warning('API error', ['status' => $r->status, 'body' => $r->body]);
        return $this->apiError($r);
    }
  }

  public function calcularFechas(Request $request){
    $json = $request->all();
    $json['user'] = $this->usuario()->user_name;
    $r = $this->CMS->post('appCalcularFechas',compact('json'));
    if ($r->successful()) {
      $json_response = $r->json();
      if(isset($json_response['es_primer_ae'])){
        $json_response['es_primer_ae'] = $json_response['es_primer_ae']? 1 : 0;
      }
      return $json_response;
    } else {
        Log::warning('API error', ['status' => $r->status, 'body' => $r->body]);
        return $this->apiError($r);
    }
  }

  public function forzarActualizacion(Request $request){
    $json = $request->all();
    $json['user'] = $this->usuario()->user_name;
    $r = $this->CMS->post('appForzarActualizacion',compact('json'));
    if ($r->successful()) {
      $json_response = $r->json();
      return $json_response ?? $r->body;
    } else {
        Log::warning('API error', ['status' => $r->status, 'body' => $r->body]);
        return $this->apiError($r);
    }
  }

  public function subirArchivo(Request $request){
    $id_autoexclusion = $request->id_autoexclusion ?? null;
    $tipo_archivo = $request->tipo_archivo ?? '';
    $nro_dni = $request->nro_dni ?? '';
    $json = compact('id_autoexclusion','tipo_archivo','nro_dni');
    $json['user'] = $this->usuario()->user_name;
    $attachments = [
      'archivo' => [
        'path'     => $request->file('archivo')->getRealPath(),
        'filename' => $request->file('archivo')->getClientOriginalName(),
      ]
    ];
    $r = $this->CMS->post('appSubirArchivo', compact('json', 'attachments'));

    if (!$r->successful()) {
      Log::warning('API error', ['status' => $r->status, 'body' => $r->body]);
      return $this->apiError($r);
    }

    return response()->json(['message' => 'Archivo subido correctamente'], 200);
  }

  private function _importacion($id_autoexcluido,$tipo_archivo){
    if(substr($tipo_archivo,0,strlen('importacion_')) == 'importacion_'){
      $tipo_archivo = substr($tipo_archivo,strlen('importacion_'));
    }

    $json = compact('id_autoexcluido','tipo_archivo');
    $json['user'] = $this->usuario()->user_name;
    $r = $this->CMS->post('appImportacionTodas',compact('json'));
    
    $filename = $r->filename();
    $json_response = $r->json();

    if($r->filename() === null && $json_response){
      Log::warning('Importacion() non file', ['status' => $r->status, 'body' => $r->body]);
      return response()->json($json_response,422);  
    }

    if (!$r->successful()) {
      Log::warning('API error', ['status' => $r->status, 'body' => $r->body]);
      return $this->apiError($r);
    }

    $tmpfile = tmpfile();
    fwrite($tmpfile,$r->body);
    rewind($tmpfile);

    $tmppath = stream_get_meta_data($tmpfile)['uri'];
    $mimeType = $r->bodyType() ?? mime_content_type($tmppath) ?? 'application/octet-stream';

    $extension = explode('.',$filename);
    if(count($extension)){
      $extension = $extension[count($extension)-1];
    }
    else{
      $extension = '.bin';
    }

    $nombreEscapado = str_replace('"', '\\"', $filename);
    $nombreCodificado = rawurlencode($filename);
    $filenameFallback = "filename=\"{$nombreEscapado}\"; filename*=UTF-8''{$nombreCodificado}";

    return response()->stream(function() use ($tmpfile){
      fpassthru($tmpfile);// Pone lo que esta en el archivo en stdout
      fclose($tmpfile); // Cierra el archivo
    }, 200, [
      'Content-Type' => $mimeType,
      'Content-Length' => filesize($tmppath),
      'Content-Disposition' => "inline; {$filenameFallback}"
    ]);
  }

  public function importacion(Request $request){
    $id_autoexcluido = $request->id_autoexcluido ?? null;
    $tipo_archivo = $request->tipo_archivo ?? '';
    return $this->_importacion($id_autoexcluido,$tipo_archivo);
  }

  public function guardar(Request $request){
     try {
        $catalog = $this->CMS->post('appCatalog',[
          'json' => ['user' => $this->usuario()->user_name]
        ]);
        if (! $catalog->successful()) {
            return $this->apiError($catalog);
        }
        $catalog = $catalog->json();
 
        // input() leaves the files out; all() also brings the UploadedFile objects,
        // which json_encode turns into {}
        $json        = $request->input();
        $json['user'] = $this->usuario()->user_name;
        $attachments = [];
 
        $importaciones = isset($catalog['importaciones']) ? $catalog['importaciones'] : [];
        foreach ($importaciones as $k) {
            $file = $request->file($k);
            if ($file === null) {
                continue;   // '-' (keep) or null (delete) travels as is in $json
            }
 
            // Too big for this server's upload_max_filesize, partial upload, ...
            if (! $file->isValid()) {
                return response()->json(['message' => "$k: ".$file->getErrorMessage()], 422);
            }
 
            $attachments[$k] = [
                'path'     => $file->getRealPath(),
                'filename' => $file->getClientOriginalName(),
            ];
            unset($json[$k]);   // the API rejects a field and a file with the same name
        }
        
        $r = $this->CMS->post('appGuardar', compact('json', 'attachments'));
 
        if (! $r->successful()) {
            return $this->apiError($r, function (array $body) {
                if (array_key_exists('fecha_autoexclusion', $body)) {
                    $body['estado_fecha'] = $body['fecha_autoexclusion'];
                    unset($body['fecha_autoexclusion']);
                }
                if (array_key_exists('años_adicionales', $body)) {
                    $body['estado_años_adicionales'] = $body['años_adicionales'];
                    unset($body['años_adicionales']);
                }
                return $body;
            });
        }
 
        $json_response = $r->json();
        if (isset($json_response['es_primer_ae'])) {
            $json_response['es_primer_ae'] += 0;
        }
 
        return $json_response;
    }
    catch (\RuntimeException $e) {
        // Network or proxy failure, or a response that failed decryption / signature checks
        report($e);
 
        return response()->json(['message' => 'API no disponible'], 502);
    }
  }

  private function _descargar($tipo = null,$desde = null,$solicitado = null,$user = null){
    $cursor_array = compact('tipo','desde','solicitado','user');
    $cursor_array = array_filter($cursor_array,function($v){return !is_null($v);});

    // Up to 100 signed round trips: more than PHP's default 30 s
    set_time_limit(0);

    $maxPages = 100;   // safety cut
    $dir      = null;
    $merged   = null;
    $zipFile  = null;

    try {
      $dir = tempnam(sys_get_temp_dir(), 'descarga');
      if ($dir === false || ! unlink($dir) || ! mkdir($dir, 0700)) {
        throw new \RuntimeException('No se pudo crear el directorio temporal.');
      }
      $csvFile = "$dir/merged.csv";
      $merged  = fopen($csvFile, 'w+b');
      if ($merged === false) {
        throw new \RuntimeException('No se pudo crear el CSV unido.');
      }

      $header = null;
      $baseName   = null;

      for ($page = 1; ; $page++) {
          if ($page > $maxPages) {
            throw new \UnexpectedValueException("Se superó el máximo de $maxPages páginas");
          }

          $r = $this->CMS->post('descargar', ['json' => $cursor_array]);
          if (! $r->successful()) {
            return $this->apiError($r);
          }

          $type = strtolower((string) $r->header('Content-Type'));
          if (strpos($type, 'application/zip') !== 0) {
            throw new \UnexpectedValueException(
              "Página $page: se esperaba un ZIP y llegó '$type': ".substr($r->body, 0, 500)
            );
          }

          $zipPath = "$dir/page.zip";
          if (file_put_contents($zipPath, $r->body) === false) {
            throw new \RuntimeException('No se pudo guardar la página.');
          }
          unset($r);   // the page can be big: don't keep it twice

          $zip = new \ZipArchive();
          if ($zip->open($zipPath) !== true) {
            throw new \UnexpectedValueException("Página $page: el ZIP no se puede abrir");
          }

          $names = [];
          for ($i = 0; $i < $zip->numFiles; $i++) {
            $names[] = $zip->getNameIndex($i);
          }

          $csvs = array_values(array_filter($names, function ($name) {
            return substr($name, -4) === '.csv';
          }));
          if (! $csvs) {
            throw new \UnexpectedValueException("Página $page: el ZIP no contiene ningún .csv");
          }

          foreach ($csvs as $csv) {
            $this->descargar_extractVerifiedCsv($zip, $names, $csv, "$dir/page.csv");

            if ($baseName === null) {
              // ae_bd_20260924034531_p1.csv -> ae_bd_20260924034531
              $baseName = preg_replace('/_p\d+$/', '', basename($csv, '.csv'));
            }

            $this->descargar_appendCsvPage($merged, "$dir/page.csv", $csv, $header);
          }

          $next = in_array('cursor.json', $names, true) ? $zip->getFromName('cursor.json') : null;
          $zip->close();

          if ($next === null) {
            break;   // no cursor: last page
          }
          if ($next === false) {
            throw new \UnexpectedValueException("Página $page: no se pudo leer cursor.json");
          }
          
          $next_array = json_decode($next,true);
          $next_array['user'] = $this->usuario()->user_name;

          if($this->arraysDeepEquals($next_array,$cursor_array)){
            throw new \UnexpectedValueException(
              "Página $page: la API devolvió el mismo cursor, se corta para no entrar en loop"
            );
          }

          $cursor_array = $next_array;
      }

      fclose($merged);
      $merged = null;

      $md5     = hash_file('md5', $csvFile);
      $entries = max($this->countCsvRecords($csvFile) - 1, 0);   // minus the header
      $baseName    = preg_replace('/[^A-Za-z0-9._-]/', '_', $baseName) ?: 'descarga';

      $zipFile = tempnam(sys_get_temp_dir(), 'descarga');
      $zip     = new \ZipArchive();
      if ($zipFile === false || $zip->open($zipFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
        throw new \RuntimeException('No se pudo crear el ZIP.');
      }
      $zip->addFile($csvFile, "$baseName.csv");
      $zip->addFromString("$baseName.md5", "$md5\n");
      if (! $zip->close()) {
        throw new \RuntimeException('No se pudo escribir el ZIP.');
      }

      Log::info('Descarga completa', ['paginas' => $page, 'entradas' => $entries, 'md5' => $md5]);

      return [
        'ok' => true,
        'dir' => $dir,
        'baseName' => $baseName,
        'csvFile' => $csvFile,
        'entries' => $entries,
        'md5' => $md5,
        'zipFile' => $zipFile,
        'error' => null
      ];
    }
    catch (\Throwable $e) {
      report($e);
      if (is_resource($merged)) {
        fclose($merged);
      }
      $this->clean_file($zipFile ?? null);
      $this->clean_dir($dir ?? null);
      return [
        'ok' => false,
        'dir' => null,
        'csvFile' => null,
        'entries' => null,
        'md5' => null,
        'zipFile' => null,
        'error' => $e->getMessage()
      ];
    }
  }

  private function clean_file($file){
    if($file !== null){
      @unlink($file);
    }
  }

  private function clean_dir($dir){
    if ($dir !== null) {
      foreach (glob("$dir/*") ?: [] as $file) {
        $this->clean_file($file);
      }
      @rmdir($dir);
    }
  }

  public function descargar(Request $request) {
    $validator = Validator::make($request->all(), [
        'tipo'        => 'nullable|in:TODOS,NUEVOS,CAMBIARON,ELIMINADOS',
        'desde'       => 'nullable|string',
        'solicitado'  => 'nullable|integer',
    ]);
    if ($validator->fails()) {
        return response()->json(['message' => $validator->errors()->first(), 'errors' => $validator->errors()], 422);
    }
  
    $result = [];
    try{
      $result = $this->_descargar($request->tipo ?? null,$request->desde ?? null,$request->solicitado ?? null,$this->usuario()->user_name);

      if($result['ok']){
        return response()->download($result['zipFile'],$result['baseName'].'.zip', [
            'Content-Type' => 'application/zip',
            'X-Entradas'   => $result['entries'],
            'X-MD5'        => $result['md5'],
        ])->deleteFileAfterSend(true);
      }
      else{
        return response()->json(['message' => $result['error'],'errors' => []],500);
      }
    }
    catch(\Throwable $e){
      $this->clean_file($result['zipFile'] ?? null);
      return response()->json(['message' => $e->getMessage(),'errors' => []],500);
    }
    finally{
      $this->clean_dir($result['dir'] ?? null);
    }
  }

  private function arraysDeepEquals(array $a, array $b): bool {
      if (count($a) !== count($b)) {
          return false;
      }

      ksort($a);
      ksort($b);

      foreach ($a as $key => $value) {
          if (!array_key_exists($key, $b)) {
              return false;
          }

          if (is_array($value) && is_array($b[$key])) {
              if (!arraysDeepEquals($value, $b[$key])) {
                  return false;
              }
          } elseif ($value !== $b[$key]) {
              return false;
          }
      }

      return true;
  }
  
  /** Extracts $csv to $dest and checks it against its .md5 (same base name) */
  private function descargar_extractVerifiedCsv(\ZipArchive $zip, array $names, $csv, $dest)
  {
      $md5Name = substr($csv, 0, -4).'.md5';
      if (! in_array($md5Name, $names, true)) {
          throw new \UnexpectedValueException("Falta $md5Name para $csv");
      }
  
      $expected = strtolower(preg_replace('/\s+/', '', (string) $zip->getFromName($md5Name)));
      if (! preg_match('/^[0-9a-f]{32}$/', $expected)) {
          throw new \UnexpectedValueException("$md5Name no contiene un md5 válido");
      }
  
      $in  = $zip->getStream($csv);
      $out = fopen($dest, 'wb');
      if ($in === false || $out === false) {
          throw new \RuntimeException("No se pudo extraer $csv");
      }
      $copied = stream_copy_to_stream($in, $out);
      fclose($in);
      fclose($out);
      if ($copied === false) {
          throw new \RuntimeException("No se pudo extraer $csv");
      }
  
      $real = hash_file('md5', $dest);
      if (! hash_equals($expected, $real)) {
          throw new \UnexpectedValueException("md5 no coincide en $csv (esperado $expected, real $real)");
      }
  }
  
  private function descargar_appendCsvPage($out, $path, $name, &$header)
  {
      $in = fopen($path, 'rb');
      if ($in === false) {
          throw new \RuntimeException("No se pudo leer $name");
      }
  
      try {
          $first = fgets($in);
          if ($first === false) {
              return;   // a page without rows comes empty, without a header
          }
  
          $line = rtrim($first, "\r\n");
          if ($header !== null && $line !== $header) {
              throw new \UnexpectedValueException("El header de $name no coincide con el de la primera página");
          }
  
          // A page without a final newline would glue its last row to this page's first one
          if (ftell($out) > 0) {
              fseek($out, -1, SEEK_END);
              $last = fread($out, 1);
              fseek($out, 0, SEEK_END);
              if ($last !== "\n") {
                  fwrite($out, "\n");
              }
          }
  
          if ($header === null) {
              $header = $line;
              fwrite($out, $first);
          }
  
          if (stream_copy_to_stream($in, $out) === false) {
              throw new \RuntimeException("No se pudo copiar $name");
          }
      }
      finally {
          fclose($in);
      }
  }
  
  /** Records, not lines: a quoted field can span several lines (same as the script's awk) */
  private function countCsvRecords($path)
  {
      $in = fopen($path, 'rb');
      if ($in === false) {
          throw new \RuntimeException('No se pudo leer el CSV unido.');
      }
  
      $records = 0;
      $quotes  = 0;
      while (($line = fgets($in)) !== false) {
          $quotes += substr_count($line, '"');
          if ($quotes % 2 === 0) {
              $records++;
              $quotes = 0;
          }
      }
      fclose($in);
  
      return $records;
  }
  
  //@TODO: cuando se cree una nueva resolución vamos a tener que generar un MVC para archivos relacionados a la resolución
  //por ahora al ser 2 nomas, lo hardcodeamos
  public function mostrarFormulario ($tipo_formulario) {
    $pathForms = realpath('../') . '/public/importacionesAutoexcluidos/formularios/';
    $filename = '';
    if ($tipo_formulario == 'R983C1') {
      $filename =  'Carátula AU 1°.pdf';
    }
    else if ($tipo_formulario == 'R983C2') {
      $filename =  'Carátula AU 2°.pdf';
    }
    else if ($tipo_formulario == 'R983F1') {
      $filename =  'Formulario AU 1°.pdf';
    }
    else if ($tipo_formulario == 'R983F2') {
      $filename = 'Formulario AU 2°.pdf';
    }
    else if ($tipo_formulario == 'R983Finalizacion') {
      $filename = 'Formulario Finalización AU.pdf';
    }
    else if ($tipo_formulario == 'R983') {
      $filename = 'RVE N° 983.pdf';
    }
    else if($tipo_formulario == 'R494'){
      $filename = 'RVE 494.pdf';
    }
    else if($tipo_formulario == 'R494F'){
      $filename = 'SOLICITUD DE AUTOEXCLUSIÓN V2.3.pdf';
    }
    else return "Formulario invalido";
    
    $path = $pathForms . $filename;
    if(!file_exists($path)) return "Formulario no cargado en el sistema, informar al administrador";

    $nombreEscapado = str_replace('"', '\\"', $filename);
    $nombreCodificado = rawurlencode($filename);
    $filenameFallback = "filename=\"{$nombreEscapado}\"; filename*=UTF-8''{$nombreCodificado}";
    
    return response()->file($path, [
      'Content-Disposition' => "inline; {$filenameFallback}"
    ]);
  }

  public function generarSolicitudAutoexclusion(Request $request){
    $id_autoexclusion = $request->id_autoexclusion ?? null;
    if($id_autoexclusion === null){
      return response()->json(['autoexclusion' => ['Autoexclusión no especificada']],422);
    }

    $json = compact('id_autoexclusion');
    $json['user'] = $this->usuario()->user_name;

    $r = $this->CMS->post('appObtenerConHistorial',compact('json'));
    if (!$r->successful()) {
        Log::warning('API error', ['status' => $r->status, 'body' => $r->body]);
        $json_response = $r->json();
        if($json_response){
          return response()->json($json_response,422);  
        }
        return response()->json(['error' => "API ERROR ".$r->status,'body' => $r->body],422);
    }

    $json = $r->json();

    if($json === null){
      Log::warning('API error', ['status' => $r->status, 'body' => $r->body]);
      return response()->json(['autoexclusion' => ['API ERROR no se obtuvo una autoexclusión en formato correcto']],422);
    }

    $ae = $json['autoexcluido'] ?? [];
    $resolucion = @$ae['estado_resolucion'] ?? null;

    if($resolucion === env('NOMBRE_NUEVA_RESOLUCION','494')){
      $view = View::make('Autoexclusion.planillaFormularioAE494', compact('ae'));
      $dompdf = new Dompdf();
      $dompdf->set_paper('A4', 'portrait');
      $dompdf->loadHtml($view->render());
      $dompdf->render();
      $font = $dompdf->getFontMetrics()->get_font("helvetica", "regular");
      //$dompdf->getCanvas()->page_text(20, 820, "Dirección General de Casinos y Bingos / Caja de Asistencia Social - Lotería de Santa Fe", $font, 8, array(0,0,0));
      $dompdf->getCanvas()->page_text(525, 820, "Página {PAGE_NUM} de {PAGE_COUNT}", $font, 8, array(0,0,0));
      return $dompdf->stream("solicitud_autoexclusion_" . date('Y-m-d') . ".pdf", Array('Attachment'=>0));
    }
    else if($resolucion === '983'){
      $view = View::make('Autoexclusion.planillaFormularioAE1', compact('ae'));
      $dompdf = new Dompdf();
      $dompdf->set_paper('A4', 'portrait');
      $dompdf->loadHtml($view->render());
      $dompdf->render();
      $font = $dompdf->getFontMetrics()->get_font("helvetica", "regular");
      $dompdf->getCanvas()->page_text(20, 820, "Dirección General de Casinos y Bingos / Caja de Asistencia Social - Lotería de Santa Fe", $font, 8, array(0,0,0));
      $dompdf->getCanvas()->page_text(525, 820, "Página {PAGE_NUM} de {PAGE_COUNT}", $font, 8, array(0,0,0));

      return $dompdf->stream("solicitud_autoexclusion_" . date('Y-m-d') . ".pdf", Array('Attachment'=>0));
    }
    else if($resolucion === 'EXCLUSIÓN'){
      return $this->_importacion($ae['id_autoexcluido'],'importacion_solicitud_ae');
    }
    else if($resolucion === null){
      Log::warning('API error', ['status' => $r->status, 'body' => $r->body]);
      return response()->json(['autoexclusion' => ['API ERROR autoexclusión sin resolución']],422);
    }
    else{
      Log::warning('API error', ['status' => $r->status, 'body' => $r->body]);
      return response()->json(['autoexclusion' => ['Resolución '.$resolucion.' sin implementar']],422);
    }
  }

  public function generarConstanciaReingreso(Request $request){
    $id_autoexclusion = $request->id_autoexclusion ?? null;
    if($id_autoexclusion === null){
      return response()->json(['autoexclusion' => ['Autoexclusión no especificada']],422);
    }

    $json = compact('id_autoexclusion');
    $json['user'] = $this->usuario()->user_name;

    $r = $this->CMS->post('appObtenerConHistorial',compact('json'));
    if (!$r->successful()) {
        Log::warning('API error', ['status' => $r->status, 'body' => $r->body]);
        $json_response = $r->json();
        if($json_response){
          return response()->json($json_response,422);  
        }
        return response()->json(['error' => "API ERROR ".$r->status,'body' => $r->body],422);
    }

    $json = $r->json();

    if($json === null){
      Log::warning('API error', ['status' => $r->status, 'body' => $r->body]);
      return response()->json(['autoexclusion' => ['API ERROR no se obtuvo una autoexclusión en formato correcto']],422);
    }

    $ae = $json['autoexcluido'] ?? [];

    if($ae['estado_resolucion'] === 'EXCLUSIÓN'){
      return $this->_importacion($ae['id_autoexcluido'],'importacion_solicitud_revocacion');
    }

    $view = View::make('Autoexclusion.planillaConstanciaReingreso', compact('ae'));
    $dompdf = new Dompdf();
    $dompdf->set_paper('A4', 'portrait');
    $dompdf->loadHtml($view->render());
    $dompdf->render();
    $font = $dompdf->getFontMetrics()->get_font("helvetica", "regular");
    $dompdf->getCanvas()->page_text(20, 820, "Dirección General de Casinos y Bingos / Caja de Asistencia Social - Lotería de Santa Fe", $font, 8, array(0,0,0));
    $dompdf->getCanvas()->page_text(525, 820, "Página {PAGE_NUM} de {PAGE_COUNT}", $font, 8, array(0,0,0));

    return $dompdf->stream("constancia_reingreso_" . date('Y-m-d') . ".pdf", Array('Attachment'=>0));
  }

  public function generarSolicitudFinalizacionAutoexclusion(Request $request){
    $id_autoexclusion = $request->id_autoexclusion ?? null;
    if($id_autoexclusion === null){
      return response()->json(['autoexclusion' => ['Autoexclusión no especificada']],422);
    }

    $json = compact('id_autoexclusion');
    $json['user'] = $this->usuario()->user_name;

    $r = $this->CMS->post('appObtenerConHistorial',compact('json'));
    if (!$r->successful()) {
        Log::warning('API error', ['status' => $r->status, 'body' => $r->body]);
        $json_response = $r->json();
        if($json_response){
          return response()->json($json_response,422);  
        }
        return response()->json(['error' => "API ERROR ".$r->status,'body' => $r->body],422);
    }

    $json = $r->json();

    if($json === null){
      Log::warning('API error', ['status' => $r->status, 'body' => $r->body]);
      return response()->json(['autoexclusion' => ['API ERROR no se obtuvo una autoexclusión en formato correcto']],422);
    }
    $ae = $json['autoexcluido'] ?? [];

    $view = View::make('Autoexclusion.planillaFormularioFinalizacionAE', compact('ae'));
    $dompdf = new Dompdf();
    $dompdf->set_paper('A4', 'portrait');
    $dompdf->loadHtml($view->render());
    $dompdf->render();
    $font = $dompdf->getFontMetrics()->get_font("helvetica", "regular");
    $dompdf->getCanvas()->page_text(20, 820, "Dirección General de Casinos y Bingos / Caja de Asistencia Social - Lotería de Santa Fe", $font, 8, array(0,0,0));
    $dompdf->getCanvas()->page_text(525, 820, "Página {PAGE_NUM} de {PAGE_COUNT}", $font, 8, array(0,0,0));

    return $dompdf->stream("solicitud_finalizacion_autoexclusion_" . date('Y-m-d') . ".pdf", Array('Attachment'=>0));
  }

  public function cambiarEstado(Request $request){
    $id_autoexclusion = $request->id_autoexclusion ?? null;
    if($id_autoexclusion === null){
      return response()->json(['message' => 'Autoexclusión no especificada'],422);
    }
    $de = $request->de ?? null;
    if($id_autoexclusion === null){
      return response()->json(['message' => 'Estado original no especificado'],422);
    }
    $a = $request->a ?? null;
    if($id_autoexclusion === null){
      return response()->json(['message' => 'Estado futuro no especificado'],422);
    }

    $json = compact('id_autoexclusion','de','a');
    $json['user'] = $this->usuario()->user_name;

    $r = $this->CMS->post('appCambiarEstado',compact('json'));
    if (!$r->successful()) {
        Log::warning('API error', ['status' => $r->status, 'body' => $r->body]);
        $json_response = $r->json();
        if($json_response){
          return response()->json($json_response,422);  
        }
        return response()->json(['message' => "API ERROR ".$r->status,'body' => $r->body],422);
    }

    $json = $r->json();
    return $json !== null? 
      response()->json($json) 
    : response($r->body)->header('Content-Type','text/plain');
  }

  private function errorsFailResponse($errors_all, $errors) {
    return response()->json([
      'message' => implode('<br>', array_map(function($errlist, $k) {
        // Ensure $errlist is an array before merging
        $errlist = array_merge(
          //[$k],
          (array) $errlist
        );
        return implode('<br>', $errlist);
      }, $errors_all, array_keys($errors_all))), // Pass the keys as the second array to array_map
      'errors'  => $errors
    ], 422);
  }

  private function validatorFailResponse($validator){
    return $this->errorsFailResponse($validator->errors()->all(),$$validator->errors());
  }

  public function eliminar(Request $request){
    $validator = Validator::make($request->all(),[
      'id_autoexclusion' => 'required'
    ],[
      'id_autoexclusion.required' => 'Error falta el ID de autoexclusión'
    ]);

    if ($validator->fails()) {
        return $this->validatorFailResponse($validator);
    }

    $id_autoexclusion = $request->id_autoexclusion;
    $user = $this->usuario()->user_name;
    $json = compact('id_autoexclusion','user');
    $r = $this->CMS->post('appEliminar',compact('json'));

    if (!$r->successful()) {
        Log::warning('API error', ['status' => $r->status, 'body' => $r->body]);
        $json_response = $r->json();
        if($json_response && $r->status == 422){
          return $this->errorsFailResponse($json_response,$json_response);
        }
        return response()->json(['message' => "API ERROR ".$r->status,'body' => $r->body],422);
    }

    $json_response = $r->json();

    if($json_response !== null){
      return response()->json($json_response);
    }
    else{
      return response()->json(['message' => 'ELIMINADO']);
    }
  }

  public function deseliminar(Request $request){
    $validator = Validator::make($request->all(),[
      'id_autoexclusion' => 'required'
    ],[
      'id_autoexclusion.required' => 'Error falta el ID de autoexclusión'
    ]);

    if ($validator->fails()) {
        return $this->validatorFailResponse($validator);
    }

    $id_autoexclusion = $request->id_autoexclusion;
    $user = $this->usuario()->user_name;
    $json = compact('id_autoexclusion','user');
    $r = $this->CMS->post('appDeseliminar',compact('json'));

    if (!$r->successful()) {
        Log::warning('API error', ['status' => $r->status, 'body' => $r->body]);
        $json_response = $r->json();
        if($json_response && $r->status == 422){
          return $this->errorsFailResponse($json_response,$json_response);
        }
        return response()->json(['message' => "API ERROR ".$r->status,'body' => $r->body],422);
    }

    $json_response = $r->json();

    if($json_response !== null){
      return response()->json($json_response);
    }
    else{
      return response()->json(['message' => 'DESELIMINADO']);
    }
  }
    
  public function importarMasivo(Request $request){
    throw new \RuntimeException('Sin implementar');
    //@TODO: reimplementar si es necesario..
    /*
        $user = UsuarioController::getInstancia()->buscarUsuario(session('id_usuario'))['usuario'];
        
        Validator::make($request->all(), [
            'id_casino' => 'required',
            'archivo'   => 'required|file',
        ])->validate();

        $id_casino_input = $request->id_casino;
        $id_plataforma = null;
        $id_casino = null;
        
        if($id_casino_input < 0){
            $id_plataforma = abs($id_casino_input);
        } else {
            $id_casino = $id_casino_input;
        }

         if(!$user->es_superusuario){
            if(!is_null($id_casino) && !$user->usuarioTieneCasino($id_casino)){
                 return response()->json(['id_casino' => 'No tiene acceso a ese casino'], 422);
            }
            if(!is_null($id_plataforma) && !$this->puedeAccederPlataforma($user,$id_plataforma)){
                 return response()->json(['id_casino' => 'No tiene acceso a esa plataforma'], 422);
            }
        }

        if(!is_null($id_plataforma)){
            if(!$this->existePlataforma($id_plataforma)){
                return response()->json(['id_casino' => 'La plataforma seleccionada no existe'], 422);
            }
        }
        else if(is_null(Casino::find($id_casino))){
            return response()->json(['id_casino' => 'El casino seleccionado no existe'], 422);
        }

        $archivo = $request->file('archivo');
        $cant_procesados = 0;
        $cant_saltados = 0;
        $cant_errores = 0;
        
        // Counters for Report
        $lista_nuevas = [];      // New people (DNI not in DB)
        $lista_previas = []; // Existing DNI, but previous status was NOT active (expired/finished)
        $lista_vigentes_saltadas = [];     // Existing DNI, and previous status WAS active (1 or 2)
        $lista_repetidas = []; // Existing DNI, same exclusion date
        $lista_cubiertas = []; // La fecha del archivo cae dentro de la cobertura de una AE previa
        
        $errores_detalle = [];
        $ids_cargados = [];//Para el log: qué AEs entraron con este archivo
        $inicio_log = \Carbon\Carbon::now()->format('Y-m-d\TH:i:s.uP');

        $F_CARBON_FECHA = function($fecha){
          $ret = null;
          static $formats = [
              'd/m/Y H:i:s', 'd/m/Y H:i', 'd/m/Y', 
              'Y-m-d H:i:s', 'Y-m-d',
              'd-m-Y', 'd/m/y',
              'd/m/Y h:i:s a', 'd/m/Y h:i a' // Support am/pm
          ];
          foreach ($formats as $fmt) {
              try {
                  $ret = \Carbon\Carbon::createFromFormat($fmt, $fecha);
                  if ($ret) break;
              } catch (\Exception $e) {}
          }
          return $ret;
        };

        $F_EXCEL_FECHA = function($fecha){
          // Fallback: Excel serial date (celda "General" sin formato de fecha aplicado).
          // Rango 10000-80000 cubre ~1927-2119, evita confundir DNIs o IDs pequeños.
          $ret = null;
          if (is_numeric($fecha) &&$fecha >= 10000 && $fecha <= 80000) {
              try {
                  $phpDate = \PHPExcel_Shared_Date::ExcelToPHPObject((float)$fecha);
                  $ret = \Carbon\Carbon::instance($phpDate);
              } catch (\Exception $e) {}
          }
          return $ret;
        };

        $F_PARSE_FECHA = function($fecha_raw) use ($F_CARBON_FECHA, $F_EXCEL_FECHA) {
            $ret = null;
            if ($fecha_raw) {
                // Sanitize: convert 'a.m.' -> 'am' to match Carbon 'a' format
                $fecha_clean = str_ireplace(['a.m.', 'p.m.', 'a. m.', 'p. m.'], ['am', 'pm', 'am', 'pm'], $fecha_raw);
                $fecha_clean = trim($fecha_clean);
                $ret = $F_CARBON_FECHA($fecha_clean) ?? $F_EXCEL_FECHA($fecha_clean) ?? null;
            }
            return $ret;
        };

        try {
            DB::beginTransaction();

            $path = $archivo->getRealPath();
            
            // --- Excel Support ---
            $extension = $archivo->getClientOriginalExtension();
            if (in_array(strtolower($extension), ['xlsx', 'xls'])) {
                try {
                    // Algunos generadores (exportadores de reguladores, Telerik, etc.) producen XLSX
                    // con Target absoluto en los .rels ("/xl/workbook.xml"). PHPExcel 1.x no los
                    // normaliza y el workbook queda vacío. Reescribimos los .rels sacando la barra inicial.
                    if (strtolower($extension) === 'xlsx') {
                        $zipFix = new \ZipArchive();
                        if ($zipFix->open($path) === true) {
                            $relsToFix = [];
                            for ($i = 0; $i < $zipFix->numFiles; $i++) {
                                $name = $zipFix->getNameIndex($i);
                                if (substr($name, -5) === '.rels') {
                                    $contenido = $zipFix->getFromName($name);
                                    $fixed = preg_replace('#Target="/(?!/)#', 'Target="', $contenido);
                                    if ($fixed !== $contenido) {
                                        $relsToFix[$name] = $fixed;
                                    }
                                }
                            }
                            foreach ($relsToFix as $name => $contenidoFixed) {
                                $zipFix->deleteName($name);
                                $zipFix->addFromString($name, $contenidoFixed);
                            }
                            $zipFix->close();
                        }
                    }

                    // Convert Excel to CSV (no headings, so raw data).
                    // setDateColumns(-1): desactiva la auto-deteccion de fechas de Maatwebsite.
                    // Sin esto, celdas con formato de fecha aplicado (incluso headers de texto
                    // "fecha_exclusion") se convierten a HOY y destruyen el mapeo de columnas.
                    // Con date detection desactivada, las fechas llegan como serial Excel crudo
                    // (ej. 45593) y el fallback numerico en el parser las convierte correctamente.
                    $results = \Excel::load($path, function($reader) {
                        $reader->noHeading();
                        $reader->setDateColumns(-1);
                    })->get();
                    
                    if ($results->count() > 0) {
                        $tempCsv = tempnam(sys_get_temp_dir(), 'ae_import_');
                        $handleWrite = fopen($tempCsv, 'w');
                        foreach ($results as $row) {
                            // $row is a CellCollection, convert to array
                            fputcsv($handleWrite, $row->toArray());
                        }
                        fclose($handleWrite);
                        $path = $tempCsv; // USE THE NEW CSV
                    }
                } catch (\Exception $e) {
                    throw new \Exception("Error al procesar archivo Excel: " . $e->getMessage());
                }
            }
            
            // --- Encoding ---
            // Los CSV exportados desde Excel suelen venir en Latin-1/Windows-1252: la "ñ" del header
            // (años_adicionales) no matchea y valores como "España" hacen fallar el insert en MySQL.
            // Se convierte campo por campo y solo si ese campo no es UTF-8 válido: hay archivos con
            // encoding mezclado (header en UTF-8 y datos en Latin-1) y convertir todo el archivo
            // doble-codifica lo que ya estaba bien ("años" -> "aã±os") y el header deja de matchear.
            $F_UTF8 = function($s) {
                if (!is_string($s) || mb_check_encoding($s, 'UTF-8')) return $s;
                return mb_convert_encoding($s, 'UTF-8', 'Windows-1252');
            };

            $handle = fopen($path, 'r');

            if ($handle === false) {
                throw new \Exception("No se pudo abrir el archivo. Asegurese que sea un CSV valido.");
            }

            // 1. Detect Delimiter
            $firstLine = fgets($handle);
            rewind($handle);
            $delimiter = (strpos($firstLine, ';') !== false) ? ';' : ',';

            // 2. Read Header
            $header = fgetcsv($handle, 0, $delimiter);
            if (!$header) {
                 fclose($handle);
                 throw new \Exception("El archivo esta vacio o no tiene cabecera.");
            }
            
            // Normalize Header to lowercase and Strip BOM
            $header = array_map(function($h) use ($F_UTF8) {
                // Remove BOM if present (EF BB BF)
                $h = preg_replace('/^\xEF\xBB\xBF/', '', $h);
                $h = $F_UTF8($h);
                // Con BOM delante, fgetcsv no reconoce la comilla de apertura del primer campo
                // y lo devuelve con las comillas literales ('"fecha_ae"'): se las sacamos acá.
                $h = trim(trim($h), '"');
                return mb_strtolower(trim($h), 'UTF-8');
            }, $header);
            
            Log::info("Headers found: " . implode(', ', $header));

            $col_map = array_flip($header);

            // 3. Define Column Mappings (Aliases)
            // Function to retrieve value by list of possible keys
            $getVal = function($aliases) use ($col_map) {
                foreach($aliases as $alias) {
                    if(isset($col_map[$alias])) return $col_map[$alias];
                }
                return null;
            };

            // Map Column Indices
            $idx_dni          = $getVal(['dni', 'documento', 'nro_dni']);
            $idx_fecha_ae     = $getVal(['date se set', 'date_se_set','fecha_autoexclusion','fecha','fecha_exclusion', 'fecha_solicitud', 'fecha_ae']);
            $idx_geo_city     = $getVal(['city', 'localidad', 'player_city', 'nombre_localidad']);
            $idx_geo_prov     = $getVal(['province', 'provincia', 'nombre_provincia']);
            $idx_domicilio    = $getVal(['address', 'addres', 'domicilio', 'calle']);
            $idx_nombre       = $getVal(['first name', 'first_name', 'nombres', 'nombre']);
            $idx_apellido     = $getVal(['last name', 'last_name', 'apellido']);
            $idx_sexo         = $getVal(['gender', 'sexo']);
            $idx_nacimiento   = $getVal(['dateofbirth', 'fecha_nacimiento']);
            $idx_telefono     = $getVal(['phonenumbermobile', 'phone', 'telefono', 'movil']);
            $idx_email        = $getVal(['email', 'correo']);
            $idx_nro_domicilio = $getVal(['nro_domicilio', 'numero', 'altura']);
            $idx_codigo_postal = $getVal(['codigo_postal', 'cp', 'zip']);
            // Resolución nueva: opcionales. Si no vienen, se usa el mínimo (0 años adicionales, sin alcance).
            $idx_años_adic    = $getVal(['años_adicionales', 'anios_adicionales', 'anos_adicionales', 'años adicionales']);
            $idx_alcance      = $getVal(['alcance_interjurisdiccional', 'alcance interjurisdiccional', 'interjurisdiccional']);
            $idx_status_plat1 = $getVal(['total_exclusions']);
            $idx_status_plat2 = $getVal(['player_status']);

            // Validate critical columns
            if ($idx_dni === null) {
                 fclose($handle);
                 // Fallback: try to see if it's single column? No, header detection logs will show.
                 throw new \Exception("No se encontro la columna DNI en el archivo. (Columnas encontradas: " . implode(',', $header) . ")");
            }
            if ($idx_fecha_ae === null) {
                 fclose($handle);
                 // Fallback: try to see if it's single column? No, header detection logs will show.
                 throw new \Exception("No se encontro la columna FECHA AE en el archivo. (Columnas encontradas: " . implode(',', $header) . ")");
            }

            Log::info("ImportarMasivo: Target " . ($id_plataforma ? "Plat $id_plataforma" : "Cas $id_casino") . ", Delim '$delimiter'");

             // 4. Loop Rows
            $rowidx = 0;
            while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
                 if (count($row) < 2) {
                    $rowidx++;
                    continue; // Skip empty rows
                 }
                 $row = array_map($F_UTF8, $row);

                 $dni_raw = $row[$idx_dni] ?? null;
                 // Clean DNI: remove dots/spaces/letters
                 $dni = preg_replace('/[^0-9]/', '', $dni_raw); 

                 if (!$dni) {
                    $rowidx++;
                    continue;
                 }

                 // --- Date Logic ---

                 $fecha_ae = null;
                 $fecha_ae_raw = null;
                 if ($idx_fecha_ae !== null && array_key_exists($idx_fecha_ae,$row)) {
                    $fecha_ae_raw = $row[$idx_fecha_ae];
                    $fecha_ae = $F_PARSE_FECHA($fecha_ae_raw);
                 }
                 //El fallback a HOY se sacó: ahora la fila se rechaza (ver validaciones abajo).

                 $apellido_nombres = (($idx_apellido !== null) ? ($row[$idx_apellido] ?? '-') : '-') . ', ' . (($idx_nombre !== null) ? ($row[$idx_nombre] ?? '-') : '-');

                 // --- VALIDACIONES DE FECHA ---
                 // Antes, una fecha ilegible caía a HOY en silencio: eso inventaba una autoexclusión
                 // con fecha falsa y además salteaba el control de solapamiento (que compara por fecha).
                 // Ahora la fila se rechaza y queda visible en el bloque de errores.
                 if (!$fecha_ae) {
                     $cant_errores++;
                     $errores_detalle[] = "LINEA: $rowidx | DNI $dni: fecha de autoexclusión ilegible ("
                         . json_encode($fecha_ae_raw) . "). La fila no se cargó.";
                     $rowidx++;
                     continue;
                 }
                 if ($fecha_ae->gt(\Carbon\Carbon::now()->endOfDay())) {
                     $cant_errores++;
                     $errores_detalle[] = "LINEA: $rowidx | DNI $dni: la fecha de autoexclusión ("
                         . $fecha_ae->format('d/m/Y') . ") es futura. La fila no se cargó.";
                     $rowidx++;
                     continue;
                 }
                 if ($fecha_ae->year < self::ANIO_MINIMO_FECHA_AE) {
                     $cant_errores++;
                     $errores_detalle[] = "LINEA: $rowidx | DNI $dni: la fecha de autoexclusión ("
                         . $fecha_ae->format('d/m/Y') . ") es anterior a " . self::ANIO_MINIMO_FECHA_AE
                         . ". La fila no se cargó.";
                     $rowidx++;
                     continue;
                 }

                 // --- Años adicionales / alcance interjurisdiccional (resolución nueva) ---
                 // Vacío o columna ausente => mínimo. Un valor no interpretable rechaza la fila
                 // en vez de cargarla en silencio con el mínimo.
                 $años_adicionales = 0;
                 $años_raw = ($idx_años_adic !== null) ? trim($row[$idx_años_adic] ?? '') : '';
                 if ($años_raw !== '') {
                     if (!ctype_digit($años_raw)) {
                         $cant_errores++;
                         $errores_detalle[] = "LINEA: $rowidx | DNI $dni: años adicionales inválidos ("
                             . json_encode($años_raw) . "). La fila no se cargó.";
                         $rowidx++;
                         continue;
                     }
                     $años_adicionales = intval($años_raw);
                 }

                 $alcance_interjurisdiccional = 0;
                 $alcance_raw = ($idx_alcance !== null) ? mb_strtolower(trim($row[$idx_alcance] ?? ''), 'UTF-8') : '';
                 if ($alcance_raw !== '') {
                     if (in_array($alcance_raw, ['1', 'si', 'sí', 's', 'true', 'x'])) {
                         $alcance_interjurisdiccional = 1;
                     } elseif (in_array($alcance_raw, ['0', 'no', 'n', 'false'])) {
                         $alcance_interjurisdiccional = 0;
                     } else {
                         $cant_errores++;
                         $errores_detalle[] = "LINEA: $rowidx | DNI $dni: alcance interjurisdiccional inválido ("
                             . json_encode($alcance_raw) . "). La fila no se cargó.";
                         $rowidx++;
                         continue;
                     }
                 }

                 $persona_desc = "Fila $rowidx: DNI $dni - $apellido_nombres - Fecha AE: " . $fecha_ae->format('d/m/Y');

                 // --- CONTROL DE DUPLICADOS ---
                 // Se saltea la fila si la persona YA ESTABA CUBIERTA cuando, según el archivo,
                 // se autoexcluyó. Se evalúa contra la fecha que trae el archivo (no contra HOY):
                 // el proveedor puede mandar un padrón semanas después del alta real, y lo que
                 // importa es si en ESA fecha la persona seguía excluida.
                 $skip_record = false;
                 $skip_reason = '';
                 $skip_detalle = '';
                 $fecha_ae_str = $fecha_ae->format('Y-m-d');

                 // Buscar TODOS los registros del usuario por DNI
                 $existentes_ae = AE\Autoexcluido::select('id_autoexcluido')->where('nro_dni', $dni)->get();
                 $primer_ae = true;
                 if ($existentes_ae->count() > 0) {
                     foreach($existentes_ae as $ae_hist) {
                         //Solo debería haber un ae_estado por autoexcluido, ademas al hacerlo por Model limpiamos los que estan deleteados
                         $latest_state = AE\EstadoAE::where('id_autoexcluido', $ae_hist->id_autoexcluido)
                         ->where('es_autoexclusion',1)//Saco las exclusiones forzosas, no se tienen que contar como AE
                         ->whereNull('deleted_at')
                         ->orderBy('id_estado','desc')
                         ->first();

                         if ($latest_state) {
                            //Si encontramos un AE anterior al que estamos importando, ya no lo marcamos como primer AE
                            if($primer_ae && ($latest_state->fecha_ae < $fecha_ae_str)){
                                $primer_ae = false;
                            }

                             // 1) Estado activo: vigente, renovado, o pendiente de aprobación.
                             //    1 Vigente, 2 Renovado, 7 RES.983 Verificado, 3 Pendiente de val., 6 RES.983 Pendiente.
                             if (in_array($latest_state->id_nombre_estado, self::ESTADOS_AE_ACTIVOS)) {
                                 $skip_record = true;
                                 $skip_reason = 'vigente';
                                 break; // Con uno que coincida alcanza para saltearlo
                             }

                             // 2) Ventana de cobertura: hasta cuándo la AE previa sigue tapando.
                             //    Si el titular la finalizó (Fin. por AE), la cobertura termina en el
                             //    vencimiento y a partir de ahí puede volver a autoexcluirse: un alta
                             //    posterior a esa fecha es legítima.
                             //    fecha_revocacion_ae es el marcador durable de esa finalización, pero
                             //    NO alcanza por sí solo: las AE de la resolución nueva no tienen
                             //    vencimiento (es NULL), y sin el segundo chequeo el corte quedaba en
                             //    NULL y anulaba el control entero, dejando pasar cualquier fecha.
                             $finalizada_por_titular = !is_null($latest_state->fecha_revocacion_ae)
                                                    && !is_null($latest_state->fecha_vencimiento);

                             $corte = $finalizada_por_titular
                                    ? $latest_state->fecha_vencimiento
                                    : $latest_state->fecha_cierre_ae;

                             if (!is_null($corte) && $fecha_ae_str <= $corte) {
                                 $skip_record = true;
                                 $skip_reason = 'cubierta';
                                 $skip_detalle = \Carbon\Carbon::parse($corte)->format('d/m/Y');
                                 break;
                             }

                             // 3) La misma fecha exacta ya cargada: el archivo repite un histórico.
                             if ($latest_state->fecha_ae == $fecha_ae_str) {
                                 $skip_record = true;
                                 $skip_reason = 'repetido';
                                 break;
                             }
                         }
                     }
                 }

                 if ($skip_record) {
                     $cant_saltados++;
                     if($skip_reason == 'vigente'){
                         $lista_vigentes_saltadas[] = $persona_desc . " (Salteada por AE vigente)";
                     } elseif ($skip_reason == 'cubierta'){
                         $lista_cubiertas[] = $persona_desc . " (Ya cubierta por una AE previa hasta el $skip_detalle)";
                     } elseif ($skip_reason == 'repetido'){
                         $lista_repetidas[] = $persona_desc . " (Salteada por fecha repetida)";
                     }
                     $rowidx++;
                     continue;
                 }
                 
                 // --- REPORT CLASSIFICATION LOGIC ---
                 // Se clasifica ACÁ, antes del insert: después el DNI ya existe y todo daría "previa".
                 // El alta a la lista se hace recién si el insert sale bien (más abajo), así una fila
                 // que falla aparece solo en la lista de errores y no infla los contadores.
                 $es_nueva = $existentes_ae->count() == 0;

                 // --- Gender Logic ---
                 $sexo_raw = ($idx_sexo !== null) ? strtolower($row[$idx_sexo] ?? '') : '';
                 $id_sexo = 2; // Default to 'Otro'
                 // Mapping: M/Male/Hombre -> 0, F/Female/Mujer -> 1
                 if (in_array($sexo_raw, ['male', 'masculino', 'm', 'hombre', '0'])) $id_sexo = 0;
                 if (in_array($sexo_raw, ['female', 'femenino', 'f', 'mujer', '1'])) $id_sexo = 1;

                 // --- Address Logic ---
                 $localidad = ($idx_geo_city !== null) ? ($row[$idx_geo_city] ?? '-') : '-';
                 $provincia = ($idx_geo_prov !== null) ? ($row[$idx_geo_prov] ?? '-') : '-';
                 $domicilio = ($idx_domicilio !== null) ? ($row[$idx_domicilio] ?? '-') : $localidad;
                 
                 // --- DOB Logic ---
                 $fecha_nac = null;
                 if ($idx_nacimiento !== null && !empty($row[$idx_nacimiento])) {
                     $nac_raw = $row[$idx_nacimiento];
                     $fecha_nac = $F_PARSE_FECHA($nac_raw);
                 }
                 //@Sus debería tirar error o skipear
                 if(!$fecha_nac) $fecha_nac = '1900-01-01'; // Default backup

                 // --- Phone Logic ---
                 $telefono = '-';
                 if ($idx_telefono !== null) {
                     $raw_tel = $row[$idx_telefono] ?? '';
                     // Keep only digits
                     $telefono = preg_replace('/[^0-9]/', '', $raw_tel);
                     if (empty($telefono)) $telefono = '-';
                 }

                 // --- Status Logic ---
                 // User request: "Ignora el estado que viene de los csv"
                 $id_nombre_estado = 1; // Default to Vigente

                 // Prepare Arrays
                 $datos_ae = [
                    'nro_dni' => $dni,
                    'apellido' => ($idx_apellido !== null) ? ($row[$idx_apellido] ?? '-') : '-',
                    'nombres'  => ($idx_nombre !== null) ? ($row[$idx_nombre] ?? '-') : '-',
                    'fecha_nacimiento' => $fecha_nac,
                    'id_sexo' => $id_sexo,
                    'domicilio' => $domicilio,
                    'nro_domicilio' => ($idx_nro_domicilio !== null && trim($row[$idx_nro_domicilio] ?? '') !== '') ? trim($row[$idx_nro_domicilio]) : '0',
                    'piso' => null, 'dpto' => null,
                    'codigo_postal' => ($idx_codigo_postal !== null && trim($row[$idx_codigo_postal] ?? '') !== '') ? trim($row[$idx_codigo_postal]) : null,
                    'nombre_localidad' => $localidad,
                    'nombre_provincia' => $provincia,
                    'telefono' => $telefono,
                    'correo' => ($idx_email !== null) ? ($row[$idx_email] ?? null) : null,
                    'id_ocupacion' => 12, 
                    'id_capacitacion' => 6, 
                    'id_estado_civil' => 6, 
                    'id_autoexcluido' => null
                 ];

                 // Insert
                 try {
                    {
                      $estado_ae = [
                          'id_nombre_estado' => $id_nombre_estado,
                          'id_casino' => $id_casino,
                          'id_plataforma' => $id_plataforma,
                          'id_usuario' => $user->id_usuario,
                          'fecha_ae' => $fecha_ae->format('Y-m-d'),
                          'años_adicionales' => $años_adicionales,//Si es 983, generarFechas lo anula
                          'alcance_interjurisdiccional' => $alcance_interjurisdiccional,
                      ];//Las demas fechas se calculan al setearEstado
                      
                      $ae_bd = new AE\Autoexcluido;
                      foreach($datos_ae as $key => $val){
                          $ae_bd->{$key} = $val;
                      }
                      $ae_bd->save();

                      $contacto = new AE\ContactoAE;
                      $contacto->id_autoexcluido = $ae_bd->id_autoexcluido;
                      $contacto->save();
                      $this->setearEstado($ae_bd, $estado_ae);
                      $ids_cargados[] = $ae_bd->id_autoexcluido;
                    }

                    $cant_procesados++;
                    //Recién acá se sabe que entró de verdad.
                    if($es_nueva) $lista_nuevas[]  = $persona_desc;
                    else          $lista_previas[] = $persona_desc;
                 } catch (\Exception $e) {
                     $cant_errores++;
                     $errores_detalle[] = "LINEA: $rowidx | DNI $dni: " . $e->getMessage();
                 }
                 $rowidx++;
            } // end while

            fclose($handle);
            DB::commit();
            
            // Save file record (Generic for now as per original flow) but verify if needed
            // $this->subirImportacionArchivos(null, []); // REMOVED: Causes Non-Object error and is unnecessary for bulk import
            Log::info("Masivo process complete.");

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error CRITICO masivo Unified: " . $e->getMessage());
            return response()->json(['error' => 'Error: ' . $e->getMessage()], 200);
        }

        $this->_logearCarga('importacion_masiva', [
            'archivo'        => $archivo->getClientOriginalName(),
            'inicio'         => $inicio_log,
            'ids'            => self::comprimirIds($ids_cargados),
            'errores_detalle'=> array_slice($errores_detalle,0,200),
            'id_casino'      => $id_casino,
            'id_plataforma'  => $id_plataforma,
            'nuevas'         => count($lista_nuevas),
            'previas'        => count($lista_previas),
            'salteadas'      => $cant_saltados,
            'errores'        => $cant_errores,
        ]);

        return response()->json([
            'procesados' => $cant_procesados,
            'saltados' => $cant_saltados,
            'errores' => $cant_errores,
            'detalle_errores' => $errores_detalle,
            'resumen' => [
                'nuevas' => count($lista_nuevas),
                'detalles_nuevas' => $lista_nuevas,
                'previas' => count($lista_previas),
                'detalles_previas' => $lista_previas,
                'vigentes' => count($lista_vigentes_saltadas),
                'detalles_vigentes' => $lista_vigentes_saltadas,
                'detalles_repetidas' => $lista_repetidas,
                'detalles_cubiertas' => $lista_cubiertas
            ]
        ], 200);
        */
    }

  public function destruirPapel(Request $request){
    $user = $this->usuario()->user_name;
    $id_autoexclusion = $request->id_autoexclusion ?? null;

    if($id_autoexclusion === null){
      return response()->json(['id_autoexclusion' => 'Falta el id de la autoexclusión'], 422);
    }

    $json = compact('id_autoexclusion','user');
    $r = $this->CMS->post('appObtenerConHistorial',compact('json'));

    if (!$r->successful()) {
        Log::warning('API error', ['status' => $r->status, 'body' => $r->body]);
        $json_response = $r->json();
        if($json_response){
          return response()->json($json_response,422);  
        }
        return response()->json(['message' => "API ERROR ".$r->status,'body' => $r->body],422);
    }

    $ae = ($r->json() ?? [])['autoexcluido'] ?? [];

    $u = UsuarioController::getInstancia()->quienSoy()['usuario'];
    Validator::make($ae, [
    ], [], self::$atributos)->after(function($validator) use ($u){
      if($validator->errors()->any()) return;
      $ae = $validator->getData();
      if(!in_array($ae['origen'],['Santa Fe','Rosario','Melincué'])){
        return $validator->errors()->add('message','El origen de la autoexclusión no posee papeles para destruir');
      }
      $casino = Casino::where('nombre',$ae['origen'])->first();
      if($ae['papel_destruido_by'] !== null || $ae['papel_destruido_at'] !== null){
        return $validator->errors()->add('message','El papel ya fue destruido por '.$ae['papel_destruido_by'].' el '.$ae['papel_destruido_at']);
      }

      if(!$u->es_superusuario || (!$u->es_administrador && !$u->usuarioTieneCasino($casino->id_casino))){
        return $validator->errors()->add('message', 'No tiene acceso');
      }
    })->validate();

    $json = [
      'id_autoexclusion' => $id_autoexclusion,
      'papel_destruido_by' => $user,
      'user' => $user
    ];

    $r = $this->CMS->post('appDestruirPapel',compact('json'));

    if (!$r->successful()) {
        Log::warning('API error', ['status' => $r->status, 'body' => $r->body]);
        return $this->apiError($r);
    }
    
    $json_response = $r->json();
    if($json_response !== null){
      return response()->json($json_response);
    }
    return response($r->body());
  }

  private function apiError(CmsApiResponse $r, callable $map = null) : JsonResponse
  {
      Log::warning('API error', ['status' => $r->status, 'verified' => $r->verified, 'body' => $r->body]);
      try {
          $body = $r->json();
      }
      catch (\RuntimeException $e) {
          $body = null;   // not JSON: an HTML error page from Apache, a proxy, ...
      }
  
      if (is_array($body)) {
          $body = $this->validation_errors_legibles($body);
          return response()->json($map ? $map($body) : $body, 422);
      }
  
      return response()->json(['error' => 'API ERROR '.$r->status, 'body' => $r->body], 422);
  }

  private function validation_errors_legibles(array $errors){
    static $map = [
      'validation.required' => 'El valor es requerido',
      'validation.integer' => 'El valor tiene que ser un número entero',
      'validation.numeric' => 'El valor tiene que ser numerico',
      'validation.string' => 'El valor tiene que ser texto',
      'validation.date' => 'El valor tiene que ser una fecha en formato AAAA-MM-DD',
      'validation.before_or_equal' => 'Es una fecha futura',
      'validation.digits_between' => 'Supera la longitud maxima',
      'validation.max' => 'Supera la longitud maxima',
      'validation.exists' => 'No es un valor valido',
      'validation.in' => 'No es un valor valido',
      'validation.email' => 'Tiene que ser un correo valido',
      'validation.imageBase64' => 'El formato esperado es JPEG, PNG, WebP o PDF'
    ];
    $new_errors = [];
    foreach($errors as $k => $kerrs){
      if(is_array($kerrs)){
        foreach($kerrs as $e){
          $new_errors[$k] = $new_errors[$k] ?? [];
          if(is_array($e)){
            $new_errors[$k][] = $e;
          }
          else{
            $new_errors[$k][] = $map[$e] ?? $e;
          }
        }
      }
      else{
        $new_errors[$k] = [
          $map[$kerrs] ?? $kerrs
        ];
      }
    }
    return $new_errors;
  }
}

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
    const VERSION_LOG_CARGA = 1;

    private static $atributos = [];

    private static $instance;
    public static function getInstancia($actualizar = true){
      if (!isset(self::$instance)){
          self::$instance = new AutoexclusionController($actualizar);
      }
      return self::$instance;
    }

    private $CMS = null;

    public function __construct($actualizar = true){//Actualizar estados antes de cada request
      $this->CMS = app(CmsApiClient::class);
      if($actualizar) $this->actualizarVencidosRenovados();
    }

    private function usuario(){
      return UsuarioController::getInstancia()->quienSoy()['usuario'];;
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
        || NotasUnificadasController::esPlataformaDeportiva($id_plataforma);
  }

  //Función para buscar los autoexcluidos existentes en el sistema
  public function buscarAutoexcluidos(Request $request){
    $filtros = $request->all();
    $json = array_merge($filtros,[
      'page' => ($request->page ?? 1),
      'per_page' => ($request->page_size	?? 10),
      'user' => $this->usuario()->user_name
    ]);
    if(isset($request->sort_by)){
      if(isset($request->sort_by['columna'])){
        $json['sort'] = $request->sort_by['columna'];
        if(isset($request->sort_by['orden'])){
          $json['dir'] = $request->sort_by['orden'];
        }
      }
    }
    $r = $this->CMS->post('appBuscar',compact('json'));

    if ($r->successful()) {
        return $r->json();
    } else {
        Log::warning('API error', ['status' => $r->status, 'body' => $r->body]);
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
          'error' => $r->body
        ];
    }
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
        $json_response = $r->json();
        if($json_response){
          return response()->json($this->apiError($json_response),422);  
        }
        return response()->json(['error' => "API ERROR ".$r->status,'body' => $r->body],422);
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
        $json_response = $r->json();
        if($json_response){
          return response()->json($this->apiError($json_response),422);  
        }
        return response()->json(['error' => "API ERROR ".$r->status,'body' => $r->body],422);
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
        $json_response = $r->json();
        if($json_response){
          return response()->json($this->apiError($json_response),422);  
        }
        return response()->json(['error' => "API ERROR ".$r->status,'body' => $r->body],422);
    }
  }

  public function importacion(Request $request){
    $id_autoexcluido = $request->id_autoexcluido ?? null;
    $tipo_archivo = $request->tipo_archivo ?? '';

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
      return response()->json(['error' => "API ERROR ".$r->status,'body' => $r->body],422);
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

  private static $CMS_errores = [
    'validation.required' => 'El valor es requerido',
    'validation.regex'    => 'Formato incorrecto',
    'validation.date'     => 'Tiene que ser una fecha en formato YYYY-MM-DD',
    'validation.min'      => 'Es inferior al limite',
    'validation.max'      => 'Supera el limite',
    'validation.integer'  => 'Tiene que ser un número entero',
    'validation.exists'   => 'El valor es incorrecto',
    'validation.string'   => 'El valor tiene que ser texto',
    'validation.email'    => 'No es un correo',
    'validation.before_or_equal' => 'Es una fecha futura',
    'validation.digits_between'  => 'El número es muy grande',
    'validation.imageBase64' => 'El formato esperado es JPEG, PNG, WebP o PDF'
  ];

  private function errores_API_a_front($err_json){
    $new_err_json = [];
    foreach($err_json as $k => $err_list){
      $new_err_json[$k] = [];
      if(!is_array($err_list)){
        $new_err_json[$k][] = $err_list;
        continue;
      }
      foreach($err_list as $err){
        $new_err_json[$k][] = self::$CMS_errores[$err] ?? $err;
      }
    }
    return $new_err_json;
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
                return $this->errores_API_a_front($body);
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

  public function descargar(Request $request)
  {
      $validator = Validator::make($request->all(), [
          'tipo'        => 'nullable|in:TODOS,NUEVOS,CAMBIARON,ELIMINADOS',
          'desde'       => 'nullable|string',
          'solicitado'  => 'nullable|integer',
      ]);
      if ($validator->fails()) {
          return response()->json(['message' => $validator->errors()->first(), 'errors' => $validator->errors()], 422);
      }
  
      // First request: the parameters that came (solicitados as a number).
      // Following ones: the cursor.json of the previous page, as is.
      $cursor_array = [];
      foreach (['tipo', 'desde', 'solicitado'] as $k) {
          $v = $request->input($k);
          if ($v !== null && $v !== '') {
              $cursor_array[$k] = $k === 'solicitado' ? (int) $v : (string) $v;
          }
      }
      $cursor_array['user'] = $this->usuario()->user_name;
      $cursor = json_encode($cursor_array, JSON_FORCE_OBJECT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  
      // Up to 100 signed round trips: more than PHP's default 30 s
      set_time_limit(0);
  
      $maxPages = 100;   // safety cut, like the script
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
        $base   = null;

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

              if ($base === null) {
                // ae_bd_20260924034531_p1.csv -> ae_bd_20260924034531
                $base = preg_replace('/_p\d+$/', '', basename($csv, '.csv'));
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
        $entries = max($this->descargar_countCsvRecords($csvFile) - 1, 0);   // minus the header
        $base    = preg_replace('/[^A-Za-z0-9._-]/', '_', $base) ?: 'descarga';

        $zipFile = tempnam(sys_get_temp_dir(), 'descarga');
        $zip     = new \ZipArchive();
        if ($zipFile === false || $zip->open($zipFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
          throw new \RuntimeException('No se pudo crear el ZIP.');
        }
        $zip->addFile($csvFile, "$base.csv");
        $zip->addFromString("$base.md5", "$md5\n");
        if (! $zip->close()) {
          throw new \RuntimeException('No se pudo escribir el ZIP.');
        }

        Log::info('Descarga completa', ['paginas' => $page, 'entradas' => $entries, 'md5' => $md5]);

        $response = response()->download($zipFile, "$base.zip", [
            'Content-Type' => 'application/zip',
            'X-Entradas'   => $entries,
            'X-MD5'        => $md5,
        ])->deleteFileAfterSend(true);

        $zipFile = null;   // from here on, the response deletes it

        return $response;
      }
      catch (\UnexpectedValueException $e) {
        report($e);
        return response()->json(['message' => $e->getMessage()], 502);
      }
      catch (\RuntimeException $e) {
        report($e);
        return response()->json(['message' => 'API no disponible'], 502);
      }
      finally {
        if (is_resource($merged)) {
          fclose($merged);
        }
        if ($zipFile !== null) {
          @unlink($zipFile);
        }
        if ($dir !== null) {
          $this->descargar_removeTempDir($dir);
        }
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
  private function descargar_countCsvRecords($path)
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
  
  private function descargar_removeTempDir($dir)
  {
      foreach (glob("$dir/*") ?: [] as $file) {
          @unlink($file);
      }
      @rmdir($dir);
  }

  //Función para agregar un nuevo autoexcluido complet, o editar uno existente
  //@TODO: Agregar poder enviar la fecha de revocacion si se elige Fin. Por AE en el estado
  //@TODO: Verificar conflico de fechas segun la fecha_ae, como esta ahora asume que fecha_ae es siempre la ultima AE
  public function agregarAE(Request $request){
    $user = UsuarioController::getInstancia()->buscarUsuario(session('id_usuario'))['usuario'];
    Validator::make($request->all(), [
      'ae_datos.id_autoexcluido'  => 'nullable|integer|exists:ae_datos,id_autoexcluido',
      'ae_datos.nro_dni'          => 'required|integer',
      'ae_datos.apellido'         => 'required|string|max:100',
      'ae_datos.nombres'          => 'required|string|max:150',
      'ae_datos.fecha_nacimiento' => 'required|date',
      'ae_datos.id_sexo'          => 'required|integer|exists:ae_sexo,id_sexo',
      'ae_datos.domicilio'        => 'nullable|string|max:100',
      'ae_datos.nro_domicilio'    => 'nullable|string|max:11',
      'ae_datos.piso'             => 'nullable|string|max:5',
      'ae_datos.dpto'             => 'nullable|string|max:5',
      'ae_datos.codigo_postal'    => 'nullable|string|max:10',
      'ae_datos.nombre_localidad' => 'required|string|max:200',
      'ae_datos.nombre_provincia' => 'required|string|max:200',
      'ae_datos.telefono'         => 'required|string|max:200',
      'ae_datos.correo'           => 'nullable|string|max:100',
      'ae_datos.id_ocupacion'     => 'required|integer|exists:ae_ocupacion,id_ocupacion',
      'ae_datos.id_capacitacion'  => 'required|integer|exists:ae_capacitacion,id_capacitacion',
      'ae_datos.id_estado_civil'  => 'required|integer|exists:ae_estado_civil,id_estado_civil',
      'ae_datos_contacto.nombre_apellido'  => 'nullable|string|max:200',
      'ae_datos_contacto.domicilio'        => 'nullable|string|max:200',
      'ae_datos_contacto.nombre_localidad' => 'nullable|string|max:200',
      'ae_datos_contacto.nombre_provincia' => 'nullable|string|max:200',
      'ae_datos_contacto.telefono'         => 'nullable|string|max:200',
      'ae_datos_contacto.vinculo'          => 'nullable|string|max:200',
      'ae_estado.id_nombre_estado'  => 'required|integer|exists:ae_nombre_estado,id_nombre_estado',
      'ae_estado.id_casino'         => 'nullable|integer|exists:casino,id_casino',
      //Sin `exists:plataforma`: puede ser una de apuestas deportivas, que está en otra tabla.
      //La existencia se chequea abajo con existePlataforma().
      'ae_estado.id_plataforma'     => 'nullable|integer',
      'ae_estado.fecha_ae'          => 'required|date',
      'ae_estado.años_adicionales'  => 'nullable|integer|min:0',
      'ae_estado.alcance_interjurisdiccional'  => 'nullable|integer|in:1,0',
      'hace_encuesta'                         => 'required|boolean',
      'ae_encuesta.id_juego_preferido'        => 'nullable|integer|exists:ae_juego_preferido,id_juego_preferido',
      'ae_encuesta.id_frecuencia_asistencia'  => 'nullable|integer|exists:ae_frecuencia_asistencia,id_frecuencia',
      'ae_encuesta.veces'                     => 'nullable|integer',
      'ae_encuesta.tiempo_jugado'             => 'nullable|integer',
      'ae_encuesta.club_jugadores'            => 'nullable|string|max:2',
      'ae_encuesta.conoce_plataformas'        => 'nullable|string|max:2',
      'ae_encuesta.utiliza_plataformas'       => 'nullable|string|max:2',
      'ae_encuesta.juego_responsable'         => 'nullable|string|max:2',
      'ae_encuesta.autocontrol_juego'         => 'nullable|string|max:2',
      'ae_encuesta.recibir_informacion'       => 'nullable|string|max:2',
      'ae_encuesta.medio_recibir_informacion' => 'nullable|string|max:100',
      'ae_encuesta.como_asiste'               => 'nullable|integer|in:0,1',
      'ae_encuesta.observacion'               => 'nullable|string|max:1000',
      'ae_importacion.foto1'                => 'nullable|file|mimes:jpg,jpeg,png,pdf',
      'ae_importacion.foto2'                => 'nullable|file|mimes:jpg,jpeg,png,pdf',
      'ae_importacion.solicitud_ae'         => 'nullable|file|mimes:jpg,jpeg,png,pdf',
      'ae_importacion.solicitud_revocacion' => 'nullable|file|mimes:jpg,jpeg,png,pdf',
      'ae_importacion.scandni'              => 'nullable|file|mimes:jpg,jpeg,png,pdf',
      'ae_importacion.caratula'              => 'nullable|file|mimes:jpg,jpeg,png,pdf',
    ], array(), self::$atributos)->after(function($validator) use ($user){
      $data = $validator->getData();
      $estado = $data['ae_estado']['id_nombre_estado'];
      $id_ae = $data['ae_datos']['id_autoexcluido'] ?? null;
      $id_casino = $data['ae_estado']['id_casino'] ?? null;
      $id_plataforma = $data['ae_estado']['id_plataforma'] ?? null;

      if(is_null($id_plataforma) && is_null($id_casino)){
        $validator->errors()->add('ae_estado.id_casino','Seleccione un casino');
        $validator->errors()->add('ae_estado.id_plataforma','Seleccione una plataforma');
        return;
      }

      $estado_bd = $id_ae !== null? 
        DB::table('ae_estado')->where('id_autoexcluido',$id_ae)->first() 
      : null;
      $estado_bd = $estado_bd !== null? $estado_bd->id_nombre_estado : null;
      
      if($id_ae !== null && $estado_bd === null){
        return $validator->errors()->add('ae_datos.id_autoexcluido','Inconsistencia de BD, el autoexcluido no tiene estado');
      }
      
      //Solo se modifican los pendientes de validación a menos que sea el superusuario
      $puede_agregar_modificar = false;
      if($user->es_superusuario){
        $puede_agregar_modificar = true;
      }
      elseif(in_array($estado,[3])){
        $puede_agregar_modificar = true;
      }
      
      if(!($puede_agregar_modificar)){
        return $validator->errors()->add('permisos','No puede realizar esta acción');
      }
      if(!is_null($id_plataforma) && !$this->existePlataforma($id_plataforma)){
        $validator->errors()->add('ae_estado.id_plataforma','La plataforma seleccionada no existe');
      }
      if(!$user->es_superusuario){
        if(!is_null($id_casino) && !$user->usuarioTieneCasino($id_casino)){
          $validator->errors()->add('ae_estado.id_casino', 'No tiene acceso a ese casino');
        }
        else if(!is_null($id_plataforma) && !$user->tienePermiso('aym_ae_plataformas')){
          $validator->errors()->add('ae_estado.id_casino', 'No tiene acceso a esa plataforma');
        }
        else if(is_null($id_casino) == is_null($id_plataforma)){
          $validator->errors()->add('ae_estado.id_casino','Error al procesar el casino.');
        }
      }
      if(!is_numeric($data['ae_datos']['nro_domicilio']) && !empty($data['ae_datos']['nro_domicilio'])){
        $validator->errors()->add('ae_datos.nro_domicilio','El valor no es numérico');
      }
      if(!$user->es_superusuario && $user->es_fiscalizador && !$data['hace_encuesta']){
        $validator->errors()->add('hace_encuesta', 'La encuesta no es opcional para los fiscalizadores');
      }

      $todos_vencidos = true;
      {
        $aes = AE\Autoexcluido::where('nro_dni','=', $data['ae_datos']['nro_dni'])->get();
        foreach($aes as $ae){
          $e = $ae->estado;
          $vencido = $e->id_nombre_estado == 4 || $e->id_nombre_estado == 5 || $ae->estado_transicionable == 5;
          $todos_vencidos = $vencido && $todos_vencidos;
          if(!$todos_vencidos) break;
        }
      }
      //Si es para crear uno nuevo y ya hay uno vigente, error
      if(is_null($id_ae) && !$todos_vencidos){
        $validator->errors()->add('ae_datos.nro_dni', 'Ya existe un autoexcluido vigente con ese DNI.');
      }

      if($this->resolucion_por_fecha($data['ae_estado']['fecha_ae']) == env('NOMBRE_NUEVA_RESOLUCION','494')){
        if(!isset($data['ae_estado']['años_adicionales'])){
          $validator->errors()->add('ae_estado.años_adicionales', 'El valor es requerido');
        }
        if(!isset($data['ae_estado']['alcance_interjurisdiccional'])){
          $validator->errors()->add('ae_estado.alcance_interjurisdiccional', 'El valor es requerido');
        }
      }
    })->validate();
    
    $esNuevo = false;
    DB::transaction(function() use($request, &$esNuevo, $user){
      $ae_datos = $request['ae_datos'];
      $ae = null;
      if(is_null($ae_datos['id_autoexcluido'])){
        $ae = new AE\Autoexcluido;
        $esNuevo = true;
      }
      else{
        $ae = AE\Autoexcluido::find($ae_datos['id_autoexcluido']);
        $esNuevo = false;
      }

      foreach($ae_datos as $key => $val){
        $ae->{$key} = $val;
      }
      
      $ae->save();
      
      $contacto = $ae->contacto;
      if(is_null($contacto)){
        $contacto = new AE\ContactoAE;
        $contacto->id_autoexcluido = $ae->id_autoexcluido;
      }
      
      $ae_datos_contacto = $request['ae_datos_contacto'];
      foreach($ae_datos_contacto as $key => $val){
        $contacto->{$key} = $val;
      }
      $contacto->save();
      
      $estado = $request['ae_estado'];
      $estado['id_usuario'] = $user->id_usuario;
      $this->setearEstado($ae,$estado);

      $encuesta = $ae->encuesta;
      if($request['hace_encuesta']){
        if(is_null($encuesta)){
          $encuesta = new AE\Encuesta;
          $encuesta->id_autoexcluido = $ae->id_autoexcluido;
        }
        $ae_encuesta = $request['ae_encuesta'];
        foreach($ae_encuesta as $key => $val){
          $encuesta->{$key} = $val;
        }
        $encuesta->save();
      }
      else{
        if(!is_null($encuesta)){
          $encuesta->delete();
        }
      }
      $this->subirImportacionArchivos($ae,$request['ae_importacion']);
    });

    $this->_logearCarga('alta_individual', [
      'nro_dni'       => $request['ae_datos']['nro_dni'] ?? null,
      'id_casino'     => $request['ae_estado']['id_casino'] ?? null,
      'id_plataforma' => $request['ae_estado']['id_plataforma'] ?? null,
      'alta_nueva'    => $esNuevo,//false = se editó un AE existente
    ]);

    return ['nuevo' => $esNuevo];
  }

  public function generarFechas($fecha_ae,$resolucion,$primer_ae,int $años_adicionales){//Usado en APIAEController
    $date_ae = date_create_from_format('Y-m-d',$fecha_ae);
    $ret = new \stdClass();
    // @BUG? (definir bien los limites): Si quiero ser compatible
    // con el el frontend tengo que ponerle 1 dia menos
    if($resolucion == '983'){
      $ret->fecha_renovacion    = (clone $date_ae)->modify('+149 day')->format('Y-m-d');
      $ret->fecha_vencimiento   = (clone $date_ae)->modify('+179 day')->format('Y-m-d');
      $ret->fecha_cierre_ae     = (clone $date_ae)->modify('+364 day')->format('Y-m-d');
      $ret->años_adicionales    = null;
      $ret->fecha_cierre_minima = null;
    }
    else if ($resolucion == env('NOMBRE_NUEVA_RESOLUCION','494')){
      $ret->fecha_renovacion    = null;
      $ret->fecha_vencimiento   = null;

      $fecha_cierre_minima = (clone $date_ae)->modify('+364 day');
      $ret->fecha_cierre_minima = $fecha_cierre_minima->format('Y-m-d');

      $años_adicionales = $años_adicionales < 0? 0 : $años_adicionales;
      $ret->años_adicionales = $años_adicionales;

      $fecha_cierre_ae = (clone $fecha_cierre_minima);
      while($años_adicionales > 0){
        //el primer vencimiento ocurre despues que $HOY > fecha_cierre_minima, se le agrega un día
        //si años = 0, pasaría a "vencido", pero como esta extendido
        //-- es como que se autoexcluye devuelta el día siguiente -- (+1 day) 
        //y despues +364 day como arriba
        $fecha_cierre_ae = $fecha_cierre_ae->modify('+1 day');
        $fecha_cierre_ae = $fecha_cierre_ae->modify('+364 day');
        $años_adicionales--;
      }

      $ret->fecha_cierre_ae = $fecha_cierre_ae->format('Y-m-d');
    }
    else{
      throw new \Exception("Resolucion $resolucion sin implementar");
    }
    return $ret;
  }

  public function generarEstado(Request $request,$fecha_ae,$dni){//Usado en front
    $años_adicionales = 0;
    if(isset($request->años_adicionales) && ctype_digit($request->años_adicionales)){
      $años_adicionales = intval($request->años_adicionales);
    }

    $alcance_interjurisdiccional = null;
    if(isset($request->alcance_interjurisdiccional) && ctype_digit($request->alcance_interjurisdiccional)){
      $alcance_interjurisdiccional = intval($request->alcance_interjurisdiccional);
    }
    
    $ae = AE\Autoexcluido::where('nro_dni',$dni)
    ->join('ae_estado','ae_estado.id_autoexcluido','=','ae_datos.id_autoexcluido')
    ->where('ae_estado.fecha_ae','<=',$fecha_ae)
    ->orderBy('ae_estado.fecha_ae','desc')
    ->first();
    $resolucion = $this->resolucion_por_fecha($fecha_ae);
    if($resolucion == '983'){
      $años_adicionales = 0;
    }
    if($alcance_interjurisdiccional !== null){
      $alcance_interjurisdiccional = !!$alcance_interjurisdiccional;
    }
    $primer_ae = $ae === null || $ae->es_primer_ae;
    $fechas = (array) $this->generarFechas($fecha_ae,$resolucion,$primer_ae,$años_adicionales);
    $alcance_interjurisdiccional = $alcance_interjurisdiccional === null? 
      ''
    : (
      (!!$alcance_interjurisdiccional)? 1 : 0
    );

    return [
      'resolucion' => $resolucion,
      'fechas' => $fechas,
      'primer_ae' => $primer_ae,
      'alcance_interjurisdiccional' => $alcance_interjurisdiccional
    ];
  }

  public function setearEstado($ae,$ae_estado){//Usado en APIAEController
    $estado = $ae->estado;
    if(is_null($estado)){
      $estado = new AE\EstadoAE;
      $estado->id_autoexcluido = $ae->id_autoexcluido;
    }

    $estado->id_nombre_estado = $ae_estado['id_nombre_estado'];
    $estado->fecha_ae = $ae_estado['fecha_ae'];
    $estado->resolucion = $this->resolucion_por_fecha($estado->fecha_ae);
    $estado->id_casino = $ae_estado['id_casino'] ?? null;
    $estado->id_plataforma = $ae_estado['id_plataforma'] ?? null;
    $estado->años_adicionales = $ae_estado['años_adicionales'] ?? 0;
    $estado->alcance_interjurisdiccional = $ae_estado['alcance_interjurisdiccional'] ?? null;
    $fs = $this->generarFechas($estado->fecha_ae,$estado->resolucion,$ae->es_primer_ae,$estado->años_adicionales);
    $estado->fecha_vencimiento = $fs->fecha_vencimiento;
    $estado->fecha_renovacion  = $fs->fecha_renovacion;
    $estado->fecha_cierre_ae   = $fs->fecha_cierre_ae;
    $estado->fecha_revocacion_ae = null;
    $estado->fecha_cierre_minima = $fs->fecha_cierre_minima;
    $estado->años_adicionales = $fs->años_adicionales;
    $estado->ultima_actualizacion_estado = '1970-01-01';

    if($estado->resolucion == '983'){
      //@IMPORTANTE: que cuando se finalize este seteado en algo la fecha de revocacion, para en un futuro saber si finalizo
      if($estado->id_nombre_estado == 4){//Fin por AE
        if(!empty($ae_estado['fecha_revocacion_ae'])){
          $estado->fecha_revocacion_ae = $ae_estado['fecha_revocacion_ae'];
        }
        else if(!empty($estado->fecha_revocacion_ae)){//Si ya tenia una fecha_revocacion_ae, le dejo esa
          //Lo mantengo
        }
        else if(empty($ae_estado['fecha_revocacion_ae'])){//Le pongo la de hoy si no me mando una  
          $estado->fecha_revocacion_ae = date('Y-m-d');
        }
        else{
          $estado->fecha_revocacion_ae = null;
        }
      }
      //Si lo modificaron a vencido o estaba vencido y lo corrigieron (ej el apellido, la dirección, etc), mantenerle la fecha de revocacion
      else if($estado->id_nombre_estado == 5){//Vencido
        //Lo mantengo lo que tenia
      }
      //En cualquier otro caso, se le limpia la fecha de revocación
      else{
        $estado->fecha_revocacion_ae = null;
      }
    }

    $estado->save();
  }

  public function subirImportacionArchivos($ae,$ae_importacion) {//Usado en APIAEController
    $importacion = $ae->importacion;
    if (is_null($importacion)){
      $importacion = new AE\ImportacionAE;
      $importacion->id_autoexcluido = $ae->id_autoexcluido;
    }

    //consigo el path del directorio raiz del proyecto
    $pathCons = realpath('../') . '/public/importacionesAutoexcluidos/';

    //fecha actual, sin formatear
    $ahora = date("dmY");

    $carpeta = ['foto1' => 'fotos/', 
                'foto2' => 'fotos/',
                'scandni' => 'documentos/',
                'solicitud_ae' => 'solicitudes/',
                'solicitud_revocacion' => 'solicitudes/',
                'caratula' => 'solicitudes/'
              ];
    $numero_identificador = ['foto1' => '1',
                              'foto2' => '2',
                              'scandni' => '3', 
                              'solicitud_ae' => '4',
                              'solicitud_revocacion' => '5',
                              'caratula' => 'CAR'];
    
    foreach($carpeta as $tipo => $ignorar){
      if(is_null($ae_importacion) || !array_key_exists($tipo,$ae_importacion)){//Si no viene en el request, lo borro
        $importacion->{$tipo} = NULL;
      }
    }
    if(!is_null($ae_importacion)) foreach($ae_importacion as $tipo => $file){
      //No esta en el arreglo de arriba, ignoro
      if(!array_key_exists($tipo,$carpeta) || !array_key_exists($tipo,$numero_identificador)) continue;
      if(is_null($file)){//Si viene en el request y es nulo, lo considero que es el mismo archivo
        continue;
      }
      $barra = strpos($file->getMimeType(),'/');
      $extension = substr($file->getMimeType(),$barra+1);
      $nombre_archivo = $ahora . '-' . $ae->nro_dni . '-' . $numero_identificador[$tipo] . '.' . $extension;
      $path = $pathCons . $carpeta[$tipo] . $nombre_archivo;
      copy($file->getRealPath(),$path);
      $importacion->{$tipo} = $nombre_archivo;
    }
    $importacion->save();
  }

  public function subirArchivo(Request $request) {
    try {
        $json        = $request->input();
        $attachments = [];

        $archivo = $request->file('archivo') ?? null;
        $filename = null;
        if($archivo !== null){
          if (! $archivo->isValid()) {
              return response()->json(['message' => ("archivo: ".$archivo->getErrorMessage())], 422);
          }
          $filename = $archivo->getClientOriginalName();
          $attachments['archivo'] = [
              'path'     => $archivo->getRealPath(),
              'filename' => $filename,
          ];
          unset($json['archivo']);
        }

        $json['user'] = $this->usuario()->user_name;
        $r = $this->CMS->post('appSubirArchivo', compact('json', 'attachments'));
 
        if (! $r->successful()) {
            return $this->apiError($r, function (array $body) {
                if (array_key_exists('id_autoexclusion', $body)) {
                    $body['nro_dni'] = $body['id_autoexclusion'];
                    unset($body['id_autoexclusion']);
                }
                if (array_key_exists('archivo', $body)) {
                    $body['nro_dni'] = $body['archivo'];
                    unset($body['archivo']);
                }
                return $body;
            });
        }
 
        $this->_logearCarga('adjunto', [
          'id_autoexclusion' => $request->id_autoexclusion,
          'nro_dni'         => $request->nro_dni,
          'tipo_archivo'    => $request->tipo_archivo,
          'archivo'         => $filename,
        ]);
 
        return $r->json();
    }
    catch (\RuntimeException $e) {
        // Network or proxy failure, or a response that failed decryption / signature checks
        report($e);
 
        return response()->json(['message' => 'API no disponible'], 502);
    }
  }

  public function resolucion_por_fecha($fecha){
    return $fecha > env('FECHA_FIN_R983','2026-09-09')? env('NOMBRE_NUEVA_RESOLUCION','494') : '983'; 
  }

  public function existeAutoexcluido($dni,$date = null){//Usado en APIAEController
    $date = $date ?? date('Y-m-d');
    $aes = AE\Autoexcluido::where('nro_dni',$dni)
    ->join('ae_estado','ae_estado.id_autoexcluido','=','ae_datos.id_autoexcluido')
    ->where('ae_estado.fecha_ae','<=',$date)
    ->get();

    $todos_vencidos = true;
    foreach($aes as $ae){
      $e = $ae->estado;
      $vencido = $e->id_nombre_estado == 5 || $ae->estado_transicionable == 5;
      $todos_vencidos = $vencido && $todos_vencidos;
      if(!$todos_vencidos) break;
    }

    $resolucion = $this->resolucion_por_fecha($date);
    //Si estan todos los anteriores finalizados (o no hay), dejo crear uno nuevo.
    if($todos_vencidos){
      //Si ya estuvo AE retorno -1 sino 0
      if(count($aes) > 0) return ['resolucion' => $resolucion,'id' => -1];
      else return ['resolucion' => $resolucion,'id' => 0];
    }

    //Si llegue aca es porque hay uno en vigencia, lo devuelvo para mostrarlo
    $ae = AE\Autoexcluido::where('nro_dni',$dni)
    ->join('ae_estado','ae_estado.id_autoexcluido','=','ae_datos.id_autoexcluido')
    ->orderBy('ae_estado.fecha_ae','desc')->first();
    return ['resolucion' => $ae->resolucion,'id' => $ae->id_autoexcluido];
  }

  public function buscarAutoexcluido ($id) {
    try {
        $ae = AE\Autoexcluido::find($id);
        if (!$ae) return ['error' => 'No encontrado'];
        return ['autoexcluido' => $ae,
                'es_primer_ae' => $ae->es_primer_ae,
                'datos_contacto' => $ae->contacto,
                'estado' => $ae->estado,
                'encuesta' => $ae->encuesta,
                'importacion' => $ae->importacion];
    } catch (\Exception $e) {
        return response()->json(['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()], 500);
    }
  }

  public function mostrarArchivo ($id_importacion,$tipo_archivo) {
    $imp = AE\ImportacionAE::where('id_importacion', '=', $id_importacion)->first();
    $pathCons = realpath('../') . '/public/importacionesAutoexcluidos/';
    if($id_importacion == 0 && $tipo_archivo == 'sin_foto') return response()->file(realpath('../') . '/public/img/img_user.jpg');
    $paths = [
      'foto1' => 'fotos', 'foto2' => 'fotos', 'scandni' => 'documentos', 'solicitud_ae' => 'solicitudes', 'solicitud_revocacion' => 'solicitudes',
      'caratula' => 'solicitudes'
    ];

    $user = UsuarioController::getInstancia()->buscarUsuario(session('id_usuario'))['usuario'];
    // Agrege en paths 'scandni' ya que ahora se guardan los documentos.
    if($user->es_casino_ae){
      $paths = [
        'foto1' => 'fotos', 'foto2' => 'fotos', 'scandni' => 'documentos'
      ];
    }

    $path = $pathCons;
    if(array_key_exists($tipo_archivo,$paths)){
      $path = $path . $paths[$tipo_archivo] . '/' . $imp->{$tipo_archivo};
    }
    if($pathCons != $path && file_exists($path)) return response()->file($path);
    return "Archivo no encontrado o inaccesible";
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

  public function cambiarEstadoAE($id,$id_estado){//Usado en APIAEController
    $usuario = UsuarioController::getInstancia()->quienSoy()['usuario'];
    $ae = AE\Autoexcluido::find($id);

    if(is_null($ae)) return $this->errorOut(['id_autoexcluido' => 'AE inexistente']);
    
    $estado = $ae->estado;
    
    $usuario_valido = $usuario->tienePermiso('modificar_ae') || $usuario->tienePermiso('aym_ae_plataformas');
    if(!$usuario_valido
      || (!is_null($estado->id_casino) && !$usuario->usuarioTieneCasino($estado->id_casino))
      || (!is_null($estado->id_plataforma) && !$usuario->tienePermiso('aym_ae_plataformas'))
    ){
      return $this->errorOut(['rol' => 'No puede realizar esa acción']);
    }

    
    if($ae->estado_transicionable != $id_estado){
      return $this->errorOut(['id_autoexcluido' => 'No puede cambiar a ese estado']);
    }

    if($estado->id_nombre_estado == $id_estado){
      return $this->errorOut(['id_autoexcluido' => 'Ya se encuentra en ese estado']);
    }
    
    if($id_estado == 4){//Fin. por AE
      if($estado->resolucion == '983'){
        $estado->fecha_revocacion_ae = date('Y-m-d');//Si es fin por AE guardo la fecha que lo pidio revocar.
      }
      else if($estado->resolucion == env('NOMBRE_NUEVA_RESOLUCION','494')){
        return $this->errorOut(['id_autoexcluido' => 'No puede cambiar a ese estado bajo esta resolución']);
      }
      else{
        return $this->errorOut(['id_autoexcluido' => 'Resolución desconocida, no puede cambiar a ese estado']);
      }
    }

    $estado->id_nombre_estado = $id_estado;
    $estado->ultima_actualizacion_estado = '1970-01-01';//Para forzar que se actualice en el proximo cron
    $estado->save();
    return 1;
  }

  public function actualizarVencidosRenovados(){
      //solo es necesaria 1 actualizacion por dia, se filtran todos los que no fueron actualizados hoy
  
      //Se loopea mientras haya transiciones
      //Esto ocurre porque (por ejemplo) un AE puede pasar a renovado y luego a vencido (si el sistema estuvo OFFLINE por mucho tiempo)
      $actualizados = 0;
      $hoy = date('Y-m-d');
      return DB::transaction(function() use ($hoy,$actualizados){
        //@SPEED: actualizo los vencidos (que son la mayoria) preventivamente ya que no cambian estado una vez vencidos
        AE\EstadoAE::whereNull('deleted_at')
        ->where(function($q) use ($hoy){
            return $q->whereNull('ultima_actualizacion_estado')->orWhere('ultima_actualizacion_estado','<',$hoy);
        })
        ->where('id_nombre_estado',5)//Vencido
        ->update([
            'ultima_actualizacion_estado' => $hoy
        ]);

        do{
            $actualizados = 0;
            $estados = AE\EstadoAE::whereNull('deleted_at')
            ->where(function($q) use ($hoy){
                return $q->whereNull('ultima_actualizacion_estado')->orWhere('ultima_actualizacion_estado','<',$hoy);
            })
            ->take(1000)
            ->get();

            $actualizados = $estados->count();
            foreach($estados as $e){
                $ae = $e->ae;
                $nuevo_estado = $ae->estado_transicionable;
                //Renovado o Vencido
                if(($nuevo_estado == 2 || $nuevo_estado == 5) && $nuevo_estado != $e->id_nombre_estado){
                  $e->id_nombre_estado = $nuevo_estado;
                  $e->ultima_actualizacion_estado = '1970-01-01';
                }
                else{
                  $e->ultima_actualizacion_estado = $hoy;
                }
                $e->no_logear_update = true;//Esta flag se chequea en el observer para evitar cargarlo en la tabla de logs
                $e->save();
            }
        }
        while($actualizados > 0);
      });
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
          return $this->errorsFailResponse($json_response,$json_response,422);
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
          return $this->errorsFailResponse($json_response,$json_response,422);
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

  private function errorOut($map){
    return response()->json($map,422);
  }

  public function BDCSV(){
    $timestamp = new \DateTimeImmutable();
    $filename = 'ae_bd_'.$timestamp->format('Ymdhis');

    if(!$csvfhandle = tmpfile()){//No necesito manejar el close() de un tmpfile
      return response()->json(['error' => ['NO SE PUEDE CREAR EL ARCHIVO']],500);
    }

    $primer_ae = true;
    $query = DB::table('ae_datos as ad')
    ->selectRaw("ae.fecha_ae,ae.fecha_renovacion, ae.fecha_vencimiento, ae.fecha_revocacion_ae, ae.fecha_cierre_ae,ae.fecha_cierre_minima,ae.años_adicionales,ae.alcance_interjurisdiccional,
    CASE 
        WHEN ane.id_nombre_estado = 6 THEN 'Pendiente de val.'
        WHEN ane.id_nombre_estado = 7 THEN 'Vigente'
        ELSE ane.descripcion
    END as estado,
    ae.resolucion,
    ad.nro_dni,ad.nombres,ad.apellido,ad.fecha_nacimiento,
    s.codigo as sexo,
    ad.telefono, ad.correo, ad.nombre_provincia, ad.nombre_localidad, ad.codigo_postal, ad.domicilio, ad.nro_domicilio")
    ->join('ae_sexo as s','s.id_sexo','=','ad.id_sexo')
    ->join('ae_estado as ae','ae.id_autoexcluido','=','ad.id_autoexcluido')
    ->join('ae_nombre_estado as ane','ane.id_nombre_estado','=','ae.id_nombre_estado')
    ->whereNull('ad.deleted_at')->whereNull('ae.deleted_at')->orderBy('ae.fecha_ae','desc')->chunk(1000,function($aes) use (&$csvfhandle,&$primer_ae){
      $aes2 = json_decode(json_encode($aes), true);
      foreach($aes2 as $ae){
        //$aux = json_decode(json_encode($ae), true);
        if($primer_ae){
          //Agrego los nombres de las columnas
          fputcsv($csvfhandle,array_keys($ae),";",'"',"\\");
          $primer_ae = false;
        }
        fputcsv($csvfhandle,array_values($ae),";",'"',"\\");
      }
    });
    
    $filepathcsv = stream_get_meta_data($csvfhandle)['uri'];
    $md5 = md5_file($filepathcsv);
    if($md5 === false){
      return response()->json(['error' => ['NO SE PUEDE CREAR EL MD5']],500);
    }
    
    $filenamezip = $filename.'.zip';
    $filepathzip = tempnam('','');
    $zip = new \ZipArchive();
    if($zip->open($filepathzip,\ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true){
      return response()->json(['error' => ['NO SE PUEDE CREAR EL ZIP']],500);
    }
    
    $zip->addFromString($filename.'.md5',$md5);
    $zip->addFile(stream_get_meta_data($csvfhandle)['uri'],$filename.'.csv');
    $zip->close();
        
    $headers = [
      "Content-type" => "application/zip",
    ];
    {
      $this->_asegurarTablaLogsDescarga();
      $AC = AuthenticationController::getInstancia();
      
      $id_usuario = $AC->obtenerIdUsuario();
      $usuario    = \App\Usuario::withTrashed()->find($id_usuario);
      $user_name  = $usuario? $usuario->user_name : null;
      
      $API_token    = $AC->obtenerAPIToken();
      $id_api_token = $API_token? $API_token->id_api_token : null;
      $token        = $API_token? $API_token->token : null;
      $ip           = request()->ip() ?? null;
      
      $timestamp    = $timestamp->format('Y-m-d\TH:i:s.uP');
      //@ATENCION!
      //Cada vez que realizen un cambio a lo guardado, incrementar este número
      $version = 3;
      
      DB::table('ae_bd_descargas')->insert([
        'data' => json_encode(compact(
          'id_usuario','user_name',
          'id_api_token','token','ip',
          'filenamezip','md5',
          'timestamp','version'
        ))
      ]);
    }
    //tempnam no elimina automaticamente el archivo, pero se crea en /tmp
    //pero si se reinician las pcs y queda algun archivo dando vueltas se elimina solo
    return response()->download($filepathzip,$filenamezip,$headers)->deleteFileAfterSend(true);
  }
  
  private function _asegurarTablaLogsDescarga(){
    DB::statement('CREATE TABLE IF NOT EXISTS ae_bd_descargas (
      id_ae_bd_descargas INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
      data TEXT NOT NULL
    )');
  }
  
  public function logsDescarga(Request $request){
    $this->_asegurarTablaLogsDescarga();
    return DB::table('ae_bd_descargas')->orderBy('id_ae_bd_descargas','desc')->get()->transform(function(&$l){
      $decoded = json_decode($l->data,true);
      if($decoded === null){
        $l->invalid_json = 1;
      }
      else{
        $l->data = $decoded;
      }
      return $l;
    });
  }

  private function _asegurarTablaLogsCarga(){
    DB::statement('CREATE TABLE IF NOT EXISTS ae_bd_cargas (
      id_ae_bd_carga INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
      data TEXT NOT NULL,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    )');
  }

  /**
   * Registra quién cargó qué y cuándo. Espejo de los logs de descarga.
   * $origen: 'importacion_masiva' | 'alta_individual' | 'adjunto'
   * $extra:  datos propios de cada origen (archivo, dni, contadores, etc.)
   * Nunca debe romper la operación que lo invoca: si el log falla, se avisa por Log::error.
   */
  private function _logearCarga($origen, array $extra = []){
    try {
      $this->_asegurarTablaLogsCarga();
      $AC = AuthenticationController::getInstancia();

      $id_usuario = $AC->obtenerIdUsuario();
      $usuario    = \App\Usuario::withTrashed()->find($id_usuario);
      $user_name  = $usuario? $usuario->user_name : null;

      $API_token    = $AC->obtenerAPIToken();
      $id_api_token = $API_token? $API_token->id_api_token : null;
      $token        = $API_token? $API_token->token : null;
      $ip           = request()->ip() ?? null;

      $timestamp = \Carbon\Carbon::now()->format('Y-m-d\TH:i:s.uP');
      $version   = self::VERSION_LOG_CARGA;

      DB::table('ae_bd_cargas')->insert([
        'data' => json_encode(array_merge(compact(
          'origen','id_usuario','user_name',
          'id_api_token','token','ip',
          'timestamp','version'
        ), $extra))
      ]);
    } catch (\Exception $e) {
      Log::error("No se pudo registrar el log de carga ($origen): " . $e->getMessage());
    }
  }

  public function logsCarga(Request $request){
    $usuario = UsuarioController::getInstancia()->quienSoy()['usuario'];
    if(is_null($usuario) || !$usuario->es_superusuario){
      return response()->json(['error' => 'No tiene acceso'], 403);
    }
    $this->_asegurarTablaLogsCarga();
    return DB::table('ae_bd_cargas')->orderBy('id_ae_bd_carga','desc')->get()->transform(function(&$l){
      $decoded = json_decode($l->data,true);
      if($decoded === null){
        $l->invalid_json = 1;
      }
      else{
        $l->data = $decoded;
      }
      return $l;
    });
  }
    
    public function importarMasivo(Request $request){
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
            if(!is_null($id_plataforma) && !$user->tienePermiso('aym_ae_plataformas')){
                 return response()->json(['id_casino' => 'No tiene acceso a esa plataforma'], 422);
            }
        }
        
        // Allowed platforms for mass import
        /*
        if ($id_plataforma != 1 && $id_plataforma != 2) {
             return response()->json(['id_casino' => 'Solo implementado para Plataforma 1 y 2 por el momento.'], 422);
        }
        */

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
        $json_response = $r->json();
        if($json_response){
          return response()->json($json_response,422);  
        }
        return response()->json(['message' => "API ERROR ".$r->status,'body' => $r->body],422);
    }
    
    $json_response = $r->json();
    if($json_response !== null){
      return response()->json($json_response);
    }
    return response($r->body());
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
      $es_entero = is_int($data['page_size']) || ctype_digit((string) $data['page_size']);
      if(!$es_entero || (int) $data['page_size'] < 1 || (int) $data['page_size'] > 5000){
        $validator->errors()->add('page_size','Tiene que ser un entero entre 1 y 5000, o "all"');
      }
    });

    if($validator->errors()->any()) return $this->errorOut($validator->errors());

    //Los estados 6 y 7 son los de la Res.983 y se muestran con el nombre del estado equivalente.
    $estado_case = "CASE
        WHEN ane.id_nombre_estado = 6 THEN 'Pendiente de val.'
        WHEN ane.id_nombre_estado = 7 THEN 'Vigente'
        ELSE ane.descripcion
      END";

    $query = DB::table('ae_datos as ad')
    ->selectRaw("ad.nro_dni, ae.fecha_ae, ae.fecha_cierre_ae,
    ad.nombre_localidad, ad.nombre_provincia, ad.codigo_postal,
    {$estado_case} as estado")
    ->join('ae_estado as ae','ae.id_autoexcluido','=','ad.id_autoexcluido')
    ->join('ae_nombre_estado as ane','ane.id_nombre_estado','=','ae.id_nombre_estado')
    ->whereNull('ad.deleted_at')->whereNull('ae.deleted_at');

    $rangos = [
      'fecha_ae_desde'     => ['ae.fecha_ae'       ,'>='],
      'fecha_ae_hasta'     => ['ae.fecha_ae'       ,'<='],
      'fecha_cierre_desde' => ['ae.fecha_cierre_ae','>='],
      'fecha_cierre_hasta' => ['ae.fecha_cierre_ae','<='],
    ];
    foreach($rangos as $param => $columna_operador){
      if(empty($request->{$param})) continue;
      $query->where($columna_operador[0],$columna_operador[1],$request->{$param});
    }

    if(!empty($request->estado)){
      //Ojo: el CASE de arriba renombra dos estados, así que el nombre que manda el sistema
      //externo no coincide 1:1 con ae_nombre_estado.descripcion. Pedir 'Vigente' tiene que
      //traer el id 1 y el 7. Resuelvo el mapa desde la tabla para no hardcodear ids acá.
      $etiquetas = [];//minúscula => etiqueta tal cual se devuelve
      $ids_por_etiqueta = [];
      foreach(AE\NombreEstadoAutoexclusion::all() as $ne){
        $etiqueta = $ne->id_nombre_estado == 6? 'Pendiente de val.'
                  : ($ne->id_nombre_estado == 7? 'Vigente' : $ne->descripcion);
        $clave = mb_strtolower(trim($etiqueta));
        $etiquetas[$clave] = $etiqueta;
        $ids_por_etiqueta[$clave][] = $ne->id_nombre_estado;
      }

      $ids = [];
      foreach(explode(',',$request->estado) as $pedido){
        $clave = mb_strtolower(trim($pedido));
        if($clave === '') continue;
        if(!isset($ids_por_etiqueta[$clave])){
          return response()->json([
            'estado'          => ['Estado desconocido: '.trim($pedido)],
            'estados_validos' => array_values($etiquetas),
          ],422);
        }
        $ids = array_merge($ids,$ids_por_etiqueta[$clave]);
      }
      if(!empty($ids)) $query->whereIn('ae.id_nombre_estado',array_unique($ids));
    }

    //id_autoexcluido desempata: sin eso dos páginas consecutivas pueden repetir o saltear filas,
    //porque hay cientos de fechas de AE compartidas por varios autoexcluidos.
    $query->orderBy('ae.fecha_ae','desc')->orderBy('ad.id_autoexcluido','desc');

    $total = (clone $query)->count();

    $page      = max(1,(int) ($request->page ?: 1));
    $page_size = $request->page_size;
    if($page_size === null || $page_size === '') $page_size = 1000;

    if($page_size === 'all'){
      $page        = 1;
      $total_pages = 1;
      $data        = $query->get();
    }
    else{
      $page_size   = max(1,min(5000,(int) $page_size));
      $total_pages = (int) ceil($total / $page_size);
      $data        = $query->forPage($page,$page_size)->get();
    }

    return response()->json([
      'total'       => $total,
      'page'        => $page,
      'page_size'   => $page_size,
      'total_pages' => $total_pages,
      'data'        => $data,
    ]);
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
      'validation.email' => 'Tiene que ser un correo valido'
    ];
    $new_errors = [];
    foreach($errors as $k => $kerrs){
      if(is_array($kerrs)){
        foreach($kerrs as $e){
          $new_errors[$k] = $new_errors[$k] ?? [];
          $new_errors[$k][] = $map[$e] ?? $e;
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

import {AUX} from "/js/Components/AUX.js";
import "/js/Components/modal.js";

$(function(e){ $('[data-js-modal-eliminar]').each(function(){
  const  M = $(this);
  const $M = M.find.bind(M);
  
  let url = undefined;
  let success = null;
  let error = null;
  let url_params = {};
  let ext_params = {};
  let mensaje_exito = null;
  let mensaje_error = null;
  
  M.on('mostrar',function(e,params){
    url = params.url;
    if(typeof url == 'undefined') throw 'No se recibio una URL';
    
    success = params.success ?? function(data){};
    error = params.error ?? function(data){console.log(data);};
    url_params = params.url_params ?? {};
    ext_params = params.ext_params ?? {};
    mensaje_exito = params.mensaje_exito === null?
      null
    : (params.mensaje_exito === undefined?
      'Eliminado con éxito'
      : params.mensaje_exito
    );
    mensaje_error = params.mensaje_error === null?
      null
    : (params.mensaje_error === undefined?
      'Error al eliminar'
      : params.mensaje_error
    );

    
    $M('.mensaje').text(params.mensaje ?? '');
    M.modal('show');
  });

  $M('[data-js-modal-eliminar-click-eliminar]').click(function(){
    AUX.DELETE(url,url_params,function(data){
      if(mensaje_exito !== null){
        AUX.mensajeExito(mensaje_exito);
      }
      M.modal('hide');
      success(data);
    },function(data){
      if(mensaje_error !== null){
        AUX.mensajeError(mensaje_error);
      }
      error(data);
    },ext_params);
  });
  
})});

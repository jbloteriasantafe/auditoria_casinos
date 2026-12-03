import '/js/Components/inputFecha.js';
import '/js/Components/FiltroTabla.js';
import '/js/Components/modalEliminar.js';
import {AUX} from "/js/Components/AUX.js";

$(document).ready(function(){
  $('.tituloSeccionPantalla').text('Autoexcluidos');
  
  $("[data-js-click-mostrar-modal]").click(function (e) {
    e.preventDefault();
    const tgt = $(e.currentTarget);
    const selector = tgt.attr('data-js-click-mostrar-modal');
    //muestra modal
    $(selector).trigger('mostrar.modal')
  });

  $("[data-js-click-forzar-actualizacion]").click(function(e){
    e.preventDefault();
    const tgt = $(e.currentTarget);
    const url = tgt.attr('data-js-click-forzar-actualizacion');
    $('[data-js-modal-procesando]').modal('show');
    AUX.POST(url,{},
      function(data){
        $('[data-js-modal-procesando]').modal('hide');
        AUX.mensajeExito('Actualización forzada, aguarde la busqueda');
        $('[data-js-filtro-tabla]').trigger('buscar');
      },
      function(data){
        $('[data-js-modal-procesando]').modal('hide');
        const json = data.responseJSON ?? {};
        AUX.mensajeError(json?.mensaje ?? json?.message ?? '');
      }
    );
  });

  $('[data-js-modal-carga-masiva]').each(function(_,Mobj){
    const M = $(Mobj);

    M.on('mostrar.modal',function(e,params){
      M.find('[name]').val('');
      M.modal("show");
    });

    M.find('[data-js-click-trigger-click]').click(function(e){
      const tgt = $(e.currentTarget);
      M.find(tgt.attr('data-js-click-trigger-click')).trigger('click');
    });

    M.find('[data-js-change-set-filename]').change(function(e){
      const tgt = $(e.currentTarget);
      M.find(tgt.attr('data-js-change-set-filename')).val(
        e.currentTarget?.files?.[0]?.name ?? ''
      );
    });


  });

    //Botón importar masivo
    $('#btn-importar-masivo').click(function(e){
      e.preventDefault();
      $('#modalImportarMasivo').modal('show');
      $('#mensajeExitoImportacion').hide();
      $('#mensajeErrorImportacion').hide();
      $('#selectCasinoImportacion').val('');
      $('#archivoImportacion').val('');
      $('#archivoImportacionText').val('');
      //Todavía no se importó nada: cerrar el modal es cancelar.
      resetearBotonCerrarImportacion();
    });

  $('[data-js-modal-formularios]').on('mostrar.modal',function(e,params){
    $(e.currentTarget).modal("show");
  });

  $('[data-js-setear-plataforma]').each(function(){
    const $t = $(this);
    $t.on('change',function(){
      const $plat = $($t.attr('data-js-setear-plataforma'));
      $plat.val($t.find('option:selected').attr('data-id_plataforma') ?? '');
    }).trigger('change');
  });

  $('[data-js-filtro-tabla]').on('busqueda',function(e,ret,tbody,molde){
    ret.data.forEach(function(ae){
      tbody.append(generarFilaTabla(molde,ae));
    });
    tbody.find('.pop').popover({
      html:true
    });
  }).trigger('buscar');


  $("[data-js-click-descargar]").click(function (e) {
    e.preventDefault();
    const tgt = $(e.currentTarget);
    window.open(tgt.attr('data-js-click-descargar'), "_blank");
  });

  $('[data-js-tabs]').each(function(_,tab_group_obj){
    const tab_group = $(tab_group_obj);
    tab_group.find('[data-js-tab]').each(function(__,tobj){
      const tab = $(tobj);
      const target = $(tab.attr('data-js-tab'));
      tab.on('mostrar.tab',function(e,mostrar){
        tab.toggleClass('active',mostrar);
        target.toggle(mostrar);  
      }).on('click',function(e){
        tab_group.find('[data-js-tab]').trigger('mostrar.tab',false);
        tab.trigger('mostrar.tab',true);
      });
    }).eq(0).click();
  });

  $('[data-js-modal-formularios]').each(function(_,m_obj){
    const M = $(m_obj);

    M.find('[data-js-click-ver-formulario]').click(function(e){
      const tgt = $(e.currentTarget);
      window.open(tgt.attr('data-js-click-ver-formulario'),'_blank');
    });
  });

  $('[data-js-modal-ver-cargar-ae]').each(function(_,m_obj){
      const M = $(m_obj);

      const provincias = [];
      $.getJSON("/js/Autoexclusion/provincias.json", function (data) {
        for(const pidx in data.provincias){
          const provincia = data.provincias[pidx];
          provincias.push(provincia.nombre);
        }
      });

      const localidades = {};
      $.getJSON("/js/Autoexclusion/localidades.json", function (data) {
        for(const lidx in data.localidades){
          const localidad = data.localidades[lidx];
          const provincia = localidad.provincia.nombre.trim().toLowerCase();
          localidades[provincia] = localidades[provincia] ?? [];
          localidades[provincia].push(localidad.nombre);
        }
      });

      const easyAutocomplete_options = (input,data) => {
        return {
          list: {
            match: {
              enabled: true
            },
            onLoadEvent: function() {
              const container = input.parent().find(".easy-autocomplete-container");
              container.find("ul li").off("mousedown").on("mousedown", function() {
                var textValue = $(this).text().trim();
                input.val(textValue);
                input.trigger("change"); 
              });
            }
          },
          data: data
        };
      };

      M.find('[data-js-change-set-autocomplete]').change(function(e){
        const tgt = $(e.currentTarget);
        $(this).easyAutocomplete(easyAutocomplete_options(tgt,provincias));
        const nombre_provincia = tgt.val();
        const localidades_provincia = localidades[nombre_provincia.trim().toLowerCase()] ?? [];
        const selector = tgt.attr('data-js-change-set-autocomplete');
        M.find(selector).easyAutocomplete(easyAutocomplete_options(M.find(selector), localidades_provincia));
      });

      const setEsAutoexclusion = function(){
        M.find('[name="es_autoexclusion"]').val(M.find('[name="tipo_origen"] option:selected').attr('data-es_autoexclusion'));
      };
      M.find('[data-js-change-set-es_autoexclusion]').change(setEsAutoexclusion);

      const setImportacion = function(name,tipo,external_filename){
        const modo = M.attr('data-modo');
        const file_picker = M.find(`[name="${name}"]`);
        const file_clear = M.find(`[data-js-click-file-clear="${name}"]`);
        const external_link = M.find(`[data-file-external-link="${name}"]`);
        const internal_link = M.find(`[data-file-internal-link="${name}"]`);

        const oldUrl = internal_link.data('blobUrl');
        if (oldUrl) {
          URL.revokeObjectURL(oldUrl);
          internal_link.removeData('blobUrl');
        }

        if(tipo == 'FILEPICK'){
          file_picker.show();
          if(file_picker.length){
            file_picker[0].value = null;
          }
          file_clear.hide();
          external_link.text('').hide();

          internal_link.removeAttr('href').text('').hide();
          return;
        }
        if(tipo == 'INTERNAL'){
          file_picker.hide();//No se limpia el file_picker para que se mande en el post
          file_clear.toggle(modo != 'VER');
          external_link.text('').hide();

          if(file_picker[0]?.files?.length){
            const file = file_picker[0].files[0];
            const url = URL.createObjectURL(file);

            internal_link
            .data('blobUrl',url)
            .attr('href',url)
            .attr('target','_blank')
            .text(file.name)
            .show();
          }
          return;
        }
        if(tipo == 'EXTERNAL'){
          file_picker.hide();
          if(file_picker.length){
            file_picker[0].value = null;
          }
          file_clear.toggle(modo != 'VER');
          external_link.text(external_filename).data('filename',external_filename).show()
          internal_link.removeAttr('href').text('').hide();
          return;
        }

        throw 'setImportacion: tipo no manejado | '+tipo;
      };
      
      const fill = function(div,prefix,obj){//@HACK @TODO: mover a AUX
        const subscript = function(s){
          return prefix === null? s : (prefix+'['+s+']');
        };
        for(const k in obj){
          const val = obj[k];
          if(typeof val == 'object'){
            fill(div,subscript(k),val);
          }
          else{
            const name = subscript(k);
            const named_obj = div.find(`[name="${name}"]`);
            if(named_obj.is('input[type="file"]')){
              if(val !== null){
                setImportacion(name,'EXTERNAL',val);
              }
              else{
                setImportacion(name,'FILEPICK',null);
              }
            }
            else{
              named_obj.val(val);
            }
          }
        }
      };
      
      const fillError = function(div,obj){//@HACK @TODO: mover a AUX
        for(const k in obj){
          const val = obj[k];
          if(typeof val == 'object' && !Array.isArray(val)){
            console.log(k,val,'Valor inesperado');
          }
          else{
            const name_arr = k.split('.');
            let name = name_arr?.[0] ?? '';
            for(let idx=1;idx<name_arr.length;idx++){
              name+='['+name_arr[idx]+']';
            }

            const named_obj = div.find(`[name="${name}"]`);
            let err_obj = null;
            if(named_obj.is('input[type="file"]')){
              err_obj = div.find(`[name="${name}"],[data-file-internal-link="${name}"],[data-file-external-link="${name}"]`)
              .filter(':visible');
            }
            else{
              err_obj = named_obj;
            }
            mostrarErrorValidacion(err_obj,Array.isArray(val)? val.join(', ') : val,true);
          }
        }
      };
      
      const filterFunction = function(attr){
        const check_params = {
          modo: M.attr('data-modo'),
          resolucion: M.find('[name="estado_resolucion"]').val(),
          deleted: M.find('[name="deleted"]').val(),
          encuesta: M.find('[name="encuesta"]').val()
        };
              
        return function(_,r_obj){
          let json_rdata = null;
          try{
            json_rdata = JSON.parse($(r_obj).attr(attr));
          }
          catch(error){
            console.log(r_obj,json_rdata);
            throw error;
          }
          
          if(!Array.isArray(json_rdata)){
            console.log(r_obj,json_rdata);
            throw 'Valor inesperado de "'+$(r_obj).attr(attr)+'" se esperaba un arreglo de objetos';
          }
          for(const obj of json_rdata){
            if(typeof obj !== 'object'){
              console.log(r_obj,obj);
              throw 'Valor inesperado de "'+$(r_obj).attr(attr)+'" se esperaba un arreglo de objetos';
            }
            let all_true = true;
            for(const param in check_params){
              const check_val = check_params[param];
              const obj_val = obj[param] ?? undefined;
              all_true = all_true && (obj_val == '*' || obj_val === check_val || obj_val === undefined);
            }
            if(all_true) return true;
          }
          return false;
        };
      };
          
      const setReadonly = function(){
        const setReadOnlyObj = function(state){
          return function(_,r_obj){
            const r = $(r_obj);
            const f = r.children('[data-js-fecha]');
            if(f.length){
              f[0].readonly(state);  
            }
            else{
              if(state){ r.attr('readonly',true);  }
              else{      r.removeAttr('readonly'); }
            }
          };
        }
        
        M.find('[data-readonly]:not([data-js-fecha])')
        .each(setReadOnlyObj(false))
        .filter(filterFunction('data-readonly'))
        .each(setReadOnlyObj(true));
      }
      
      const setVisible = function(){
        M.find('[data-mostrar]').hide().filter(filterFunction('data-mostrar')).show();
      }

      const limpiarErrores = function(){
        ocultarErrorValidacion(M.find('[name]'));
        M.find('[data-js-tab],.pestaña').removeClass('alerta');
      };

      const handleErr = function(data){
        $('[data-js-modal-procesando]').modal('hide');
        const form = M.find('form')[0];
        const json = data.responseJSON ?? {};
        AUX.mensajeError(json?.mensaje ?? json?.message ?? '');
        fillError($(form),json);
        M.find('.alerta').each(function(_,obj){
          const o = $(obj);
          o.closest('.pestaña').addClass('alerta');
        });
        M.find('[data-js-tab]').each(function(_,obj){
          const o = $(obj);
          const target = $(o.attr('data-js-tab'));
          if(target.find('.alerta').length){
            o.addClass('alerta');
          }
        });
      };

      M.find('[data-js-change-calcular-fechas]').change(function(e){
        const tgt = $(e.currentTarget);

        const params_basicos = {
          id_autoexclusion: M.find('[name="id_autoexclusion"]').val(),
          nro_dni: M.find('[name="nro_dni"]').val(),
          estado_fecha: M.find('[name="estado_fecha"]').val(),
          es_autoexclusion: M.find('[name="es_autoexclusion"]').val(),
        };

        const params_983 = {
          estado_fecha_finalizacion: M.find('[name="estado_fecha_finalizacion"]').val()
        };

        const params_494 = {
          estado_años_adicionales: M.find('[name="estado_años_adicionales"]').val(),
          estado_alcance_interjurisdiccional: M.find('[name="estado_alcance_interjurisdiccional"]').val()
        };

        const params_EXCLUSION = {
          estado_fecha_finalizacion: M.find('[name="estado_fecha_finalizacion"]').val()
        };

        //Primero se mandan los atributos basicos, se setea lo retornado
        //Luego se setean los particulares a cada resolucion y se reenvia para recalcular
        //Esto es para evitar errores de validacion de la API (ej enviar 983 con años_adicionales)

        const url = tgt.attr('data-js-change-calcular-fechas');
        
        limpiarErrores();
        $('[data-js-modal-procesando]').modal('show');

        AUX.GET(url,params_basicos,
          function(fechas1){
            let params = null;
            switch(fechas1.estado_resolucion){
              case "983":{
                params = {...params_basicos,...params_983};
              }break;
              case "494":{
                params = {...params_basicos,...params_494};
              }break;
              case "EXCLUSIÓN":{
                params = {...params_basicos,...params_EXCLUSION};
              }break;
              default:{
                throw "Tipo de resolucion sin manejar: "+fechas1.estado_resolucion;
              }break;
            }

            AUX.GET(url,params,
              function(fechas2){
                for(const k in fechas2){
                  const domobj = M.find(`[name="${k}"]`);
                  domobj.val(fechas2[k]);
                  if(!domobj.attr('data-js-change-calcular-fechas')){
                    domobj.change();
                  }
                }
                render(undefined,undefined,true);
                $('[data-js-modal-procesando]').modal('hide');
              },
              handleErr
            );
          },
          handleErr
        );
      });

      M.find('[data-js-change-aproximar-fecha_nacimiento]').change(function(e){
        const modo = M.attr('data-modo');

        if(modo != 'NUEVO'){
          return;
        }

        const ya_cargo = M.find('[name="nombres"],[name="apellidos"],[name="sexo"]').filter(function(_,domobj){
	        return $(domobj).val().length > 0
        }).length > 0;

        if(ya_cargo){
          return;
        }

        const dni = parseInt(M.find('[name="nro_dni"]').val());
        if(isNaN(dni)){
          return;
        }

        //Obtenido regresionando con Median
        // 28/10/2026 Octavio
        const segundos = dni * 44.4661 - 922908824.8301;//Ver abajo de todo de donde saco estos valores
        const fecha = new Date(segundos * 1000);
        M.find('[name="fecha_nacimiento"]').closest('[data-js-fecha]').data("datetimepicker").setDate(fecha);
      });

      M.find('form input[type="file"]').change(function(e){
        const filepicker = $(e.currentTarget);
        const name = filepicker.attr('name');
        setImportacion(name,'INTERNAL',null);
      });

      M.find('[data-js-click-file-clear]').click(function(e){
        const file_clear = $(e.currentTarget);
        const name = file_clear.attr('data-js-click-file-clear');
        setImportacion(name,'FILEPICK',null);
      });

      M.find('[data-file-external-link]').click(function(e){
        e.preventDefault();
        const tgt = $(e.currentTarget);
        const params = new URLSearchParams({
          id_autoexcluido: M.find('[name="id_autoexcluido"]').val(),
          tipo_archivo: tgt.attr('data-file-external-link')
        });
        window.open(tgt.attr('href')+'?'+params.toString(),'_blank');
      })

      const cambiarModalPorParametros = function(){
        //La pestaña activa, sino la primera que sea visible
        const currTab = M.find('.active[data-js-tab]');
        const otherTabs = M.find('[data-js-tab]').not(currTab);
        const allTabs = $.merge($.merge($(),currTab),otherTabs);

        setReadonly();
        setVisible();

        allTabs.each(function(idx,t){
          if($(t).css('display') != 'none'){
            $(t).click();
            return false;//break
          }
        });
      };
            
      const render = function(ae,historial,mantener_historial = false){
        const form = M.find('form');
        
        if(ae !== undefined){
          M.find('input[type="file"]').show().each(function(_,fp_dom){
            const name = $(fp_dom).attr('name');
            M.find(`[data-js-click-file-clear="${name}"]`).hide();
            M.find(`[data-file-external-link="${name}"]`).text('').hide();
            M.find(`[data-file-internal-link="${name}"]`).text('').hide();
          });
          fill(M,null,ae ?? {});
        }

        cambiarModalPorParametros();
        
        (mantener_historial?
           M.find('[data-js-select-historial]')
         : M.find('[data-js-select-historial]').empty())
         .append(
          (historial ?? []).map(function(h,hidx){
            const o = $('<option>');
            o.val(h.id_autoexcluido);
            o.text((h.created_user.length? h.created_user : h.created_origen) + ' - '+h.created_at);
            o.data('canon',h);
            return o;
          })
        );

        M.find('[data-js-change-set-autocomplete]').trigger('change');
      };

      M.find('[data-js-change-cambia-modal]').change(cambiarModalPorParametros);
      
      M.find('[data-js-select-historial]').change(function(e){
        const tgt = $(e.currentTarget);
        render(tgt.find('option:selected').data('canon'),null,true);
      });
      
      M.on('mostrar.modal',function(e,url,id_autoexclusion,modo){      
        M.attr('data-modo',modo.toUpperCase());
        const form = M.find('form');
        form.find('[name]').val('');
        form.find('select option[default]').each(function(_,o){
          $(o).parent().val($(o).val());
        });
        setEsAutoexclusion();//@HACKish
        
        limpiarErrores();
        if(modo !== 'NUEVO'){
          AUX.GET(url,{id_autoexclusion: id_autoexclusion},function(ae){       
            render(ae?.autoexcluido,ae?.historial,false);
            if(M.is(':hidden')){
              M.modal('show');
            }
          });
        }
        else {
          render({estado: "Pendiente de val.", estado_fecha: FECHA_API,origen: IDENTITY},[],false);
          if(M.is(':hidden')){
            M.modal('show');
          }
        }
      });
      
      M.find('[data-js-click-enviar]').click(async function(e){
        const tgt = $(e.currentTarget);
        const url = tgt.attr('data-js-click-enviar');
        const form = M.find('form');
        const entries = AUX.form_entries(form?.[0]);
                
        //@HACK @TODO: agregar funcionalidad a AUX para convertir objetos a FD
        const newfd = new FormData();//Necesito FormData si voy a mandar sin procesar (porque mando archivos)
        for(const name in entries){
          const file_picker = M.find(`input[type="file"][name="${name}"]`);
          if(file_picker.length){
            const external_link = M.find(`[data-file-external-link="${name}"]`);
            const internal_link = M.find(`[data-file-internal-link="${name}"]`);
            if(external_link.is(':visible') && !internal_link.is(':visible')){
              const filename = external_link.data('filename');
              if(filename === undefined){
                throw 'ERROR: No se pudo recuperar el filename del link externo';
              }
              newfd.append(name,'-');//- es invalido en base64 asi que sirve como flag para mantener
            }
            else if(!external_link.is(':visible') && internal_link.is(':visible')){
              if(file_picker[0]?.files?.length){
                const file = file_picker[0].files[0];
                newfd.append(name,file,file.name);
              }
              else{
                throw 'ERROR: No se puede recuperar el archivo del filepicker';
              }
            }
            else if(!external_link.is(':visible') && !internal_link.is(':visible')){
              newfd.append(name,'');
            }
            else{
              throw "ERROR: No puede haber link externo e interno visibles"
            }
          }
          else{
            newfd.append(name,entries[name]);
          }
        }

        limpiarErrores();
        $('[data-js-modal-procesando]').modal('show');
        AUX.POST(url,newfd,
          function(data){
            $('[data-js-modal-procesando]').modal('hide');
            
            AUX.mensajeExito('Guardado');
            M.modal('hide');
            $('[data-js-filtro-tabla]').trigger('buscar');
          },
          handleErr,
          {
            contentType: false,
            processData: false,
          }
        );
      });
    });
});

function generarFilaTabla(molde,ae) {
  const fila = molde.clone();
  if(ae.es_primer_ae){
    fila.find('td').css('font-style','italic');
  }
  if(ae.deleted){
    fila.find('td').css('color','darkred');
  }
  
  fila.attr('data-id', ae.id_autoexclusion);
  const convertir_fecha = function(fecha){
    if(fecha === null) return '-';
    const yyyymmdd = fecha.split('-');
    return yyyymmdd[2] + '/' + yyyymmdd[1] + '/' + yyyymmdd[0].substring(2);
  }
  for(const k in ae){
    if(k.includes('fecha')){
      fila.find('.'+k).text(convertir_fecha(ae[k])).attr('title',ae[k]);
    }
    else{
      fila.find('.'+k).text(ae[k]).attr('title',ae[k]);
    }
  }

  fila.find('.origen').text(ORIGENES?.[ae.origen] ?? ae.origen);//reverse map para que aparezca igual que en el <select>
  fila.find('.operador').text(ORIGENES?.[ae.operador] ?? ae.operador);//reverse map para que aparezca igual que en el <select>

  fila.find('button').val(ae.id_autoexclusion);

  //@TODO: cambiar para que se envie la unidad administrativa de donde se cargo
  if(!(ae.administracion in CASINOS_USUARIO)){
    fila.find('[data-administracion-exclusivo]').remove();
  }
  
  fila.find('[data-visible]').each(function(_,obj){
    const o = $(obj);
    try{
      const visible_json = JSON.parse(o.attr('data-visible'));
      let visible = true;
      for(const k in visible_json){
        visible = visible && visible_json[k] == ae[k];
      }
      if(!visible){
        o.remove();
      }
    }
    catch (error){
      console.log(obj,error);
      o.remove();
    }
  });

  {
    const molde = $('[data-molde-popover-importar]');
    const replaceStrs = JSON.parse(molde.attr('data-replace-str'));
    let popover_importar = molde.clone().removeAttr('data-molde-popover-importar').removeAttr('data-replace-str');
    if(popover_importar.length){
      popover_importar = $(
        popover_importar[0].outerHTML
        .replaceAll(replaceStrs.nro_dni,ae.nro_dni)
        .replaceAll(replaceStrs.id_autoexclusion,ae.id_autoexclusion)
      );
      for(const text in (IMPORTACIONES ?? {})){
        const val = IMPORTACIONES[text];
        popover_importar.attr('data-css-'+val,ae?.[val]? '1' : '0');
      }
      fila.find('[data-js-click-mostrar-popover-adjuntar]').attr('data-content',popover_importar[0].outerHTML ?? '');
      fila.find('[data-js-click-mostrar-popover-adjuntar]').popover({ sanitize: false });
    }
  }

  {
    let papel_destruido = ae?.papel_destruido ?? -1;
    if(!(ae.origen in CASINOS)){
      papel_destruido = -1;//Si tiene plataforma, no puede tener papel, saco todo
    }
    
    fila.find('[data-js-click-mostrar-popover-papel-destruido]').filter(`[data-js-click-mostrar-popover-papel-destruido!="${papel_destruido}"]`).remove();
    let popover_content = $(`[data-molde-popover-papel="${papel_destruido}"]`).clone()
    .removeAttr('data-molde-popover-papel');

    if(popover_content.length && ae.origen in CASINOS_USUARIO){
      const replaceStr = JSON.parse(popover_content.attr('data-replace-str'));
      popover_content = popover_content.removeAttr('data-replace-str');
      popover_content = $(
        popover_content[0].outerHTML
        .replaceAll(replaceStr.papel_destruido_by,ae.papel_destruido_by ?? '')
        .replaceAll(replaceStr.papel_destruido_at,ae.papel_destruido_at ?? '')
        .replaceAll(replaceStr.id_autoexclusion,ae.id_autoexclusion)
      );

      fila.find('[data-js-click-mostrar-popover-papel-destruido]').attr('data-content',popover_content?.[0]?.outerHTML ?? '');
      fila.find('[data-js-click-mostrar-popover-papel-destruido]').popover({ sanitize: false });
    }
  }
  
  return fila;
}


//Opacidad del modal al minimizar
$("#btn-minimizar-importar").click(function () {
  if ($(this).data("minimizar") == true) {
    $(".modal-backdrop").css("opacity", "0.1");
    $(this).data("minimizar", false);
  } else {
    $(".modal-backdrop").css("opacity", "0.5");
    $(this).data("minimizar", true);
  }
});


function resetearBotonCerrarImportacion(){
    $('#btn-cerrar-importar').removeClass('btn-successAceptar').addClass('btn-default').text('CANCELAR');
}

function marcarBotonCerrarComoFinalizar(){
    //btn-successAceptar es el estilo de acción principal de los modales (borde teal).
    $('#btn-cerrar-importar').removeClass('btn-default').addClass('btn-successAceptar').text('FINALIZAR');
}

// Setup CSRF for all ajax 
$.ajaxSetup({
    headers: {
        'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
    }
});

$('#btn-importar').click(function(e){
    e.preventDefault();
    const id_casino = $('#selectCasinoImportacion').val();
    const archivo = $('#archivoImportacion')[0].files[0];

    $('#mensajeExitoImportacion').hide();
    $('#mensajeErrorImportacion').hide();
    $('#listaErroresImportacion').empty();

    if(!id_casino || id_casino == ""){
        mostrarErrorImportacion("Debe seleccionar un Casino/Plataforma.");
        return;
    }
    if(!archivo){
        mostrarErrorImportacion("Debe subir un archivo.");
        return;
    }

    const formData = new FormData();
    formData.append('id_casino', id_casino);
    formData.append('archivo', archivo);

    $('#loadingImportacion').show();
    $('#btn-importar').prop('disabled', true);

    $.ajax({
        url: 'autoexclusion/importarMasivo',
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        success: function(data){
            $('#loadingImportacion').hide();
            $('#btn-importar').prop('disabled', false);

            //El controlador responde 200 con {error:...} si la importación se cayó entera (rollback).
            if(data.error || !data.resumen){
                mostrarErrorImportacion(data.error || 'Respuesta inesperada del servidor.');
                return;
            }

            // Clean previous lists
            $('#detalleNuevas ul').empty();
            $('#detallePrevias ul').empty();
            $('#detalleVigentes ul').empty();
            $('#detalleCubiertas ul').empty();
            $('#detalleRepetidas ul').empty();
            
            // Function to populate generic lists
            const fillList = (selector, dataArr, countElement) => {
                if(dataArr && dataArr.length > 0){
                    $(selector).show();
                    $(countElement).text(dataArr.length);
                    dataArr.forEach(item => {
                        $(selector + ' ul').append($('<li>').text(item));
                    });
                } else {
                    $(selector).hide();
                }
            };

            fillList('#detalleNuevas', data.resumen.detalles_nuevas, '#detalleNuevas .badge');
            fillList('#detallePrevias', data.resumen.detalles_previas, '#detallePrevias .badge');
            fillList('#detalleVigentes', data.resumen.detalles_vigentes, '#detalleVigentes .badge');
            fillList('#detalleCubiertas', data.resumen.detalles_cubiertas, '#detalleCubiertas .badge');
            fillList('#detalleRepetidas', data.resumen.detalles_repetidas, '#detalleRepetidas .badge');
            
            $('#mensajeExitoImportacion').show();

            if(data.errores > 0 && data.detalle_errores && data.detalle_errores.length > 0){
                 $('#mensajeErrorImportacion').find('p').text("Algunos registros tuvieron errores:");
                 data.detalle_errores.forEach(err => {
                     $('#listaErroresImportacion').append($('<li>').text(err));
                 });
                 $('#mensajeErrorImportacion').show();
            }

            //Ya se importó: cerrar el modal a partir de acá es finalizar, no cancelar.
            marcarBotonCerrarComoFinalizar();
            $('[data-js-buscar]').trigger('click');
        },
        error: function(data){
             $('#loadingImportacion').hide();
             $('#btn-importar').prop('disabled', false);
             console.log(data);
             let msg = "Error del servidor.";
             if(data.responseJSON){
                if(data.responseJSON.id_casino && data.responseJSON.id_casino.length > 0) msg = data.responseJSON.id_casino[0]; // Validation array
                else if(data.responseJSON.archivo && data.responseJSON.archivo.length > 0) msg = data.responseJSON.archivo[0];
                else if(data.responseJSON.error) msg = data.responseJSON.error;
                else if(data.responseJSON.id_casino) msg = data.responseJSON.id_casino; 
             }
             mostrarErrorImportacion(msg);
        }
    });
});

function mostrarErrorImportacion(msg){
    $('#mensajeErrorImportacion').find('p').text(msg);
    $('#mensajeErrorImportacion').show();
}


// Event listener para detectar cambios manuales en el estado
$("#id_estado").change(function () {
    const estado_original_id = $("#estado_original_id").val();
    
    // Si no hay estado original guardado (ej: alta nueva), o no cambió el estado, no hacer nada.
    if (estado_original_id === "" || $(this).val() == estado_original_id) return;
    
    // Si es superusuario y hace un cambio de estado en edición
    if ($("#es_superusuario").val() == "1" && $("#modalAgregarAE").attr("modo") == "editar") {
        $("#modalConfirmacionEstado").modal("show");
    }
});

// Confirmar cambio de estado
$("#btn-confirmar-estado").click(function() {
    $("#modalConfirmacionEstado").modal("hide");
    
    const estado_original_texto = $("#estado_original_texto").val();
    const estado_nuevo_texto = $("#id_estado option:selected").text();
    const nombre_usuario = $("#nombre_usuario").val();
    
    // formatear fecha actual
    const date = new Date();
    const day = String(date.getDate()).padStart(2, '0');
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const year = date.getFullYear();
    const strDate = day + '-' + month + '-' + year;
    
    const mensaje_obs = "El usuario " + nombre_usuario + " ha cambiado el estado de " + estado_original_texto + " a " + estado_nuevo_texto + " el dia " + strDate + ".\n";
    
    // Agregar mensaje a las observaciones
    const obs_actual = $("#observaciones").val();
    if (obs_actual.indexOf(mensaje_obs) === -1) {
        $("#observaciones").val(obs_actual + (obs_actual ? "\n" : "") + mensaje_obs);
    }
    
    // Actualizar el "original" al nuevo para que si vuelve a cambiar en la misma sesión, lo tome bien.
    $("#estado_original_id").val($("#id_estado").val());
    $("#estado_original_texto").val(estado_nuevo_texto);
});

// Cancelar cambio de estado
$("#btn-cancelar-estado, #modalConfirmacionEstado .close").click(function() {
    const estado_original_id = $("#estado_original_id").val();
    $("#id_estado").val(estado_original_id);
});

// Fix para el scroll de modales anidados: al cerrar el modal de confirmación, 
// devolverle la clase 'modal-open' al body porque el modal padre sigue abierto.
$('#modalConfirmacionEstado').on('hidden.bs.modal', function () {
    if ($('#modalAgregarAE').is(':visible')) {
        $('body').addClass('modal-open');
    }
});

$(document).on("click", "[data-js-click-nuevo-ae]", function (e) {
  e.preventDefault();
  const tgt = $(e.currentTarget);
  $('[data-js-modal-ver-cargar-ae]').trigger('mostrar.modal',[tgt.attr('data-js-click-nuevo-ae'),tgt.val(),'NUEVO']);
});

$(document).on("click", "[data-js-click-ver-ae]", function (e) {
  e.preventDefault();
  const tgt = $(e.currentTarget);
  $('[data-js-modal-ver-cargar-ae]').trigger('mostrar.modal',[tgt.attr('data-js-click-ver-ae'),tgt.val(),'VER']);
});

$(document).on("click", "[data-js-click-editar-ae]", function (e) {
  e.preventDefault();
  const tgt = $(e.currentTarget);
  $('[data-js-modal-ver-cargar-ae]').trigger('mostrar.modal',[tgt.attr('data-js-click-editar-ae'),tgt.val(),'EDITAR']);
});

$(document).on("click", "[data-js-click-eliminar-deseliminar-ae]", function (e) {
  e.preventDefault();
  const tgt = $(e.currentTarget);
  const url = tgt.attr('data-js-click-eliminar-deseliminar-ae');
  let mensaje = undefined;
  let mensaje_base_exito = undefined;
  let mensaje_base_error = undefined;
  if(url.includes('deseliminar')){
    mensaje = '¿DESEA DES-ELIMINAR EL AUTOEXCLUIDO?';
    mensaje_base_exito = 'Des-eliminada autoexclusión';
    mensaje_base_error = 'Error al des-eliminar la autoexclusión';
  }
  else{
    mensaje = '¿DESEA ELIMINAR EL AUTOEXCLUIDO?';
    mensaje_base_exito = 'Eliminada autoexclusión';
    mensaje_base_error = 'Error al eliminar la autoexclusión';
  }

  $('[data-js-modal-eliminar]').trigger('mostrar',[{
    mensaje: mensaje,
    url: url,
    url_params: {id_autoexclusion: tgt.val()},
    mensaje_exito: null,
    mensaje_error: null,
    success: function(ae){
      AUX.mensajeExito(`${mensaje_base_exito} DNI ${ae?.nro_dni} / ${ae?.estado_fecha}`);
      $('[data-js-filtro-tabla]').trigger('buscar');
    },
    error: function(data){
      let error = mensaje_base_error;
      const responseJSON = data?.responseJSON ?? {};
      const mensajeResponse = responseJSON?.mensaje ?? responseJSON?.message ?? null;
      if(mensajeResponse !== null){
        error+='<br>'+mensajeResponse;
      }
      AUX.mensajeError(error)
      console.log(data);
      $('[data-js-filtro-tabla]').trigger('buscar');
    }
  }]);
});


$(document).on("click", "#btnEliminar", function (e) {
  e.preventDefault();
  const id = $(this).val();
  $('[data-js-modal-eliminar]').trigger('mostrar',[{
    mensaje: '¿DESEA ELIMINAR EL AUTOEXCLUIDO?',
    url: '/autoexclusion/eliminarAE/'+ id,
    success: function(data){
      $('[data-js-filtro-tabla]').trigger('buscar');
    }
  }]);
});

$(document).on("click", "[data-js-click-generar-pdf]", function (e) {
  e.preventDefault();
  const tgt = $(e.currentTarget);
  const params = {
    id_autoexclusion: $(e.currentTarget).val(),
  };
  window.open(
    tgt.attr('data-js-click-generar-pdf') + "?" + (new URLSearchParams(params))?.toString(),
    "_blank"
  );
});

$(document).on("click","[data-js-click-cambiar-estado]", function(e){
  const tgt = $(e.currentTarget);
  try{
    const json_params = JSON.parse(tgt.attr('data-js-click-cambiar-estado'));
    const params = {
      id_autoexclusion: $(e.currentTarget).val(),
      de: json_params.de,
      a: json_params.a
    };
    AUX.GET(json_params.url,params,
      function(data){
        AUX.mensajeExito('Cambio a '+params.a+' realizado');
        $('[data-js-filtro-tabla]').trigger('buscar');
      },
      function(err){
        const json = err.responseJSON;
        console.log(json);
        AUX.mensajeError(json?.mensaje ?? json?.message ?? '');
      }
    );
  }
  catch(error){
    console.log(e.currentTarget,error);
  }
});

$(document).on('click','[data-js-click-destruir-papel]',function(e){
  AUX.POST(
    '/autoexclusion/destruirPapel',
    JSON.parse($(e.currentTarget).val()),
    function(data){
      AUX.mensajeExito('Papel destruido');
      $('[data-js-filtro-tabla]').trigger('buscar');
    },
    function(data){
      AUX.mensajeError('Error al destruir el papel');
      console.log(data);
    }
  );
});

$(document).ready(function(){
  $('[data-js-modal-subir-archivo]').each(function(_,Mobj){
    const M = $(Mobj);

    const fill = function(div,prefix,obj){//@HACK @TODO: mover a AUX
      const subscript = function(s){
        return prefix === null? s : (prefix+'['+s+']');
      };
      for(const k in obj){
        const val = obj[k];
        if(typeof val == 'object'){
          fill(div,subscript(k),val);
        }
        else{
          const name = subscript(k);
          const named_obj = div.find(`[name="${name}"]`);
          named_obj.val(val);
        }
      }
    };

    const fillError = function(div,obj){//@HACK @TODO: mover a AUX
      for(const k in obj){
        const val = obj[k];
        if(typeof val == 'object' && !Array.isArray(val)){
          console.log(k,val,'Valor inesperado');
        }
        else{
          const name_arr = k.split('.');
          let name = name_arr?.[0] ?? '';
          for(let idx=1;idx<name_arr.length;idx++){
            name+='['+name_arr[idx]+']';
          }
          mostrarErrorValidacion(div.find(`[name="${name}"]`),Array.isArray(val)? val.join(', ') : val,true);
        }
      }
    };

    const dropzone = M.find("[data-js-dropzone]");
    const fileInput = M.find('[name="archivo"]');

    dropzone.off('dragover').on('dragover', function(e) {
        e.preventDefault();
        e.stopPropagation();
        dropzone.css('background-color', '#e2e8f0');
    });

    dropzone.off('dragleave').on('dragleave', function(e) {
        e.preventDefault();
        e.stopPropagation();
        dropzone.css('background-color', '#f8fafc');
    });

    dropzone.off('drop').on('drop', function(e) {
        e.preventDefault();
        e.stopPropagation();
        dropzone.css('background-color', '#f8fafc');
        const files = e.originalEvent.dataTransfer.files;
        if(files.length > 0) {
            fileInput[0].files = files;
            fileInput.trigger('change');
        }
    });

    fileInput.off('change').on('change', function() {
        const display = $("#filenameDisplay");
        if(this.files && this.files.length > 0) {
            display.text(this.files[0].name).css({'color': '#1e40af', 'font-weight': 'bold'});
        } else {
            display.text("Arrastre el archivo aquí o haga click en Seleccionar Archivo").css({'color': '#64748b', 'font-weight': 'normal'});
        }
    });
    
    M.on('modal.mostrar',function(e,params){
      ocultarErrorValidacion(M.find('form input').val(''));
      M.find("#filenameDisplay").text("Arrastre el archivo aquí o haga click en Seleccionar Archivo").css({'color': '#64748b', 'font-weight': 'normal'});
      M.find('.tipo_archivo').text(params?.titulo ?? 'ERROR');
      M.find('form [name]').val('');
      fill(M.find('form'),null,params ?? {});

      M.modal("show");
    });

    M.find("[data-js-click-enviar-archivo]").click(function (e) {
      const url = $(e.currentTarget).attr('data-js-click-enviar-archivo');
      const form = M.find('form')?.[0];
      const entries = AUX.form_entries(form);
      const fd = new FormData();
      for(const name in entries){
        const val = entries[name];
        const obj = M.find(`[name="${name}"]`);
        if(obj.is('[type="file"]')){
          const file = obj[0].files?.[0] ?? null;
          if(file !== null){
            fd.append(name,file,file.name);
          }
        }
        else{
          fd.append(name,val);
        }
      }
      ocultarErrorValidacion(M.find('[name]'));
      AUX.POST(url,fd,
        function(data){
          AUX.mensajeExito('Guardado');
          M.modal('hide');
          $('[data-js-filtro-tabla]').trigger('buscar');
        },
        function(data){
          const json = data.responseJSON ?? {};
          AUX.mensajeError(json?.mensaje ?? json?.message ?? '');
          fillError($(form),json);
        },
        {
          contentType: false,
          processData: false,
        }
      );
    });
  });
})

//Click en boton adentro del popover
$(document).on("click", "[data-js-click-subir-archivo]", function (e) {
  const tgt = $(e.currentTarget);
  const params = tgt.attr('data-js-click-subir-archivo'); 
  $('[data-js-modal-subir-archivo]').trigger('modal.mostrar',JSON.parse(params));
});

$("[data-js-filtro-tabla] input").on("keypress", function (e) {
  if (e.which == 13) {
    e.preventDefault();
    $(e.currentTarget).closest('[data-js-filtro-tabla]').trigger('buscar');
  }
});

/*
-- Matias me habia pedido si podia aproximarse la fecha asi no tenian que mover mucho.
-- Script para calcular la regresion. No lo pongo como un request GET porque no es 
-- necesario cambiarlo siempre (capaz me olvide de algo en el where y con algun AE que 
-- agreguen se rompe todo). Lo pongo aca para que se vea que no lo saque de la galera.
-- Saco los muy viejos, muy nuevos y los DNI muy altos (extranjeros).
-- Creo que se aproximaria mejor con una cuadratica o exponencial pero con esto funciona

DROP PROCEDURE IF EXISTS DniStampLinreg;
DELIMITER $$
CREATE PROCEDURE DniStampLinreg()
BEGIN
    CREATE TEMPORARY TABLE temp_dni_stamp (nro_dni bigint, stamp bigint);
    INSERT INTO temp_dni_stamp
        select distinct ae.nro_dni, DATEDIFF(ae.fecha_nacimiento,'1970-01-01')*24*60*60 as stamp
        from ae_datos as ae
        where ae.deleted_at is null and ae.fecha_nacimiento is not null 
        and YEAR(ae.fecha_nacimiento) > 1940 and YEAR(ae.fecha_nacimiento) < 2002 
        and ae.nro_dni < 50000000
        ORDER BY `ae`.`nro_dni` asc;

    CREATE TEMPORARY TABLE temp_dni_stamp_uniq (nro_dni bigint, stamp bigint);
    INSERT INTO temp_dni_stamp_uniq
        select nro_dni,MIN(stamp) as stamp
        from temp_dni_stamp
        group by temp_dni_stamp.nro_dni;
    
    SET @x  := (SELECT SUM(nro_dni)         FROM temp_dni_stamp_uniq);
    SET @x2 := (SELECT SUM(nro_dni*nro_dni) FROM temp_dni_stamp_uniq);
    SET @y  := (SELECT SUM(stamp)           FROM temp_dni_stamp_uniq);
    SET @y2 := (SELECT SUM(stamp*stamp)     FROM temp_dni_stamp_uniq);
    SET @xy := (SELECT SUM(nro_dni*stamp)   FROM temp_dni_stamp_uniq);
    SET @n  := (SELECT COUNT(nro_dni)       FROM temp_dni_stamp_uniq);
    
    DROP TABLE temp_dni_stamp_uniq;
    DROP TABLE temp_dni_stamp;
    
    SELECT (@y*@x2 - @x*@xy)/(@n*@x2-@x*@x) as intercept, (@n*@xy - @x*@y )/(@n*@x2-@x*@x) as slope;
END$$

-- En otra consulta
Call DniStampLinreg();
*/

/*
-- Usando median para sacar outliers (generado por Claude)
-- Test copy of DniStampRobust: same logic, but returns its values through OUT
-- parameters instead of a final SELECT, so another procedure can collect them.
-- The original DniStampRobust is not changed. If you edit one, edit the other too.
DROP PROCEDURE IF EXISTS DniStampRobustOut;
DELIMITER $$
CREATE PROCEDURE DniStampRobustOut(IN  sample_rate    DOUBLE,
                                   OUT o_intercept    DOUBLE,
                                   OUT o_slope        DOUBLE,
                                   OUT o_rows_used    INT,
                                   OUT o_buckets_used INT)
BEGIN
    -- sample_rate: fraction of DNIs to use, between 0 and 1 (1.0 = use all of them)
    DECLARE bucket_size BIGINT DEFAULT 250000;  -- width of each DNI range
    DECLARE min_count   INT    DEFAULT 30;      -- ignore ranges with fewer people than this
    DECLARE v_rows      INT;
    DECLARE v_n         INT;
    DECLARE v_slope     DOUBLE;
    DECLARE v_intercept DOUBLE;

    DROP TEMPORARY TABLE IF EXISTS
        tmp_sorted, tmp_bstats, tmp_buckets, tmp_buckets2, tmp_slopes, tmp_icpt;

    -- 1. One birth timestamp per DNI, optionally sampled, stored sorted by (range, stamp).
    --    The AUTO_INCREMENT id records each row's position in that order, which is what
    --    lets us find medians without window functions.
    CREATE TEMPORARY TABLE tmp_sorted (
        id      INT    NOT NULL AUTO_INCREMENT PRIMARY KEY,
        bucket  INT    NOT NULL,
        nro_dni BIGINT NOT NULL,
        stamp   BIGINT NOT NULL
    ) ENGINE=MEMORY;

    INSERT INTO tmp_sorted (bucket, nro_dni, stamp)
        SELECT FLOOR(u.nro_dni / bucket_size), u.nro_dni, u.stamp
        FROM (
            SELECT nro_dni,
                   MIN(DATEDIFF(fecha_nacimiento, '1970-01-01')) * 86400 AS stamp
            FROM ae_datos
            WHERE deleted_at IS NULL
              AND fecha_nacimiento >= '1980-01-01'   -- same as YEAR() > 1940, but can use an index
              AND fecha_nacimiento <  '2002-01-01'   -- same as YEAR() < 2002
              AND nro_dni < 70000000
            GROUP BY nro_dni
        ) u
        WHERE RAND() < sample_rate
        ORDER BY FLOOR(u.nro_dni / bucket_size), u.stamp;

    SELECT COUNT(*) INTO v_rows FROM tmp_sorted;

    -- 2. Per range: where it starts in tmp_sorted, how many rows it has, and its mean DNI
    --    (a mean is fine for x: DNIs inside one range can't be far off from each other)
    CREATE TEMPORARY TABLE tmp_bstats (
        bucket   INT    NOT NULL PRIMARY KEY,
        first_id INT    NOT NULL,
        n        INT    NOT NULL,
        x        DOUBLE NOT NULL
    ) ENGINE=MEMORY;

    INSERT INTO tmp_bstats (bucket, first_id, n, x)
        SELECT bucket, MIN(id), COUNT(*), AVG(nro_dni)
        FROM tmp_sorted
        GROUP BY bucket
        HAVING COUNT(*) >= min_count;

    -- 3. Median stamp of each range = the middle row(s) by position
    CREATE TEMPORARY TABLE tmp_buckets (
        bucket INT    NOT NULL PRIMARY KEY,
        x      DOUBLE NOT NULL,
        y      DOUBLE NOT NULL
    ) ENGINE=MEMORY;

    INSERT INTO tmp_buckets (bucket, x, y)
        SELECT b.bucket, b.x, AVG(s.stamp)
        FROM tmp_sorted s
        JOIN tmp_bstats b ON b.bucket = s.bucket
        WHERE s.id - b.first_id IN (FLOOR((b.n - 1) / 2), CEIL((b.n - 1) / 2))
        GROUP BY b.bucket, b.x;

    -- 4. Theil-Sen slope: median of the slopes between every pair of ranges
    --    (MySQL can't use the same TEMPORARY table twice in one query, hence the copy)
    CREATE TEMPORARY TABLE tmp_buckets2 ENGINE=MEMORY SELECT * FROM tmp_buckets;

    CREATE TEMPORARY TABLE tmp_slopes (
        id  INT    NOT NULL AUTO_INCREMENT PRIMARY KEY,
        val DOUBLE NOT NULL
    ) ENGINE=MEMORY;

    INSERT INTO tmp_slopes (val)
        SELECT (b.y - a.y) / (b.x - a.x) AS val
        FROM tmp_buckets a
        JOIN tmp_buckets2 b ON b.bucket > a.bucket
        ORDER BY val;

    SELECT COUNT(*) INTO v_n FROM tmp_slopes;
    SELECT AVG(val) INTO v_slope
    FROM tmp_slopes
    WHERE id IN (FLOOR((v_n + 1) / 2), CEIL((v_n + 1) / 2));

    -- 5. Intercept: median of (y - slope * x) over the ranges
    CREATE TEMPORARY TABLE tmp_icpt (
        id  INT    NOT NULL AUTO_INCREMENT PRIMARY KEY,
        val DOUBLE NOT NULL
    ) ENGINE=MEMORY;

    INSERT INTO tmp_icpt (val)
        SELECT y - v_slope * x AS val
        FROM tmp_buckets
        ORDER BY val;

    SELECT COUNT(*) INTO v_n FROM tmp_icpt;
    SELECT AVG(val) INTO v_intercept
    FROM tmp_icpt
    WHERE id IN (FLOOR((v_n + 1) / 2), CEIL((v_n + 1) / 2));

    DROP TEMPORARY TABLE
        tmp_sorted, tmp_bstats, tmp_buckets, tmp_buckets2, tmp_slopes, tmp_icpt;

    SET o_intercept    = v_intercept;
    SET o_slope        = v_slope;
    SET o_rows_used    = v_rows;
    SET o_buckets_used = v_n;
END$$
DELIMITER ;


-- Runs DniStampRobustOut several times and returns one table:
-- one row per run, plus a "mean" and a "std dev" row at the end.
DROP PROCEDURE IF EXISTS DniStampRuns;
DELIMITER $$
CREATE PROCEDURE DniStampRuns(IN times INT, IN sample_rate DOUBLE)
BEGIN
    DECLARE i INT DEFAULT 0;
    DECLARE r_intercept, r_slope DOUBLE;
    DECLARE r_rows, r_buckets INT;
    DECLARE m_intercept, m_slope, m_rows, m_buckets DOUBLE;
    DECLARE s_intercept, s_slope, s_rows, s_buckets DOUBLE;

    DROP TEMPORARY TABLE IF EXISTS tmp_runs;
    CREATE TEMPORARY TABLE tmp_runs (
        seq          INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        run          VARCHAR(10),
        intercept    DOUBLE,
        slope        DOUBLE,
        rows_used    DOUBLE,
        buckets_used DOUBLE
    ) ENGINE=MEMORY;

    WHILE i < times DO
        SET i = i + 1;
        CALL DniStampRobustOut(sample_rate, r_intercept, r_slope, r_rows, r_buckets);
        INSERT INTO tmp_runs (run, intercept, slope, rows_used, buckets_used)
        VALUES (i, r_intercept, r_slope, r_rows, r_buckets);
    END WHILE;

    -- Summary rows (computed into variables first: MySQL can't read and
    -- write the same TEMPORARY table in one statement)
    SELECT AVG(intercept), AVG(slope), AVG(rows_used), AVG(buckets_used),
           STDDEV_SAMP(intercept), STDDEV_SAMP(slope), STDDEV_SAMP(rows_used), STDDEV_SAMP(buckets_used)
    INTO m_intercept, m_slope, m_rows, m_buckets,
         s_intercept, s_slope, s_rows, s_buckets
    FROM tmp_runs;

    INSERT INTO tmp_runs (run, intercept, slope, rows_used, buckets_used)
    VALUES ('mean',    m_intercept, m_slope, m_rows, m_buckets),
           ('std dev', s_intercept, s_slope, s_rows, s_buckets);

    SELECT run, intercept, slope, rows_used, buckets_used
    FROM tmp_runs
    ORDER BY seq;

    DROP TEMPORARY TABLE tmp_runs;
END$$
DELIMITER ;

-- In another query: 10 runs with a 30% sample
CALL DniStampRuns(10, 0.3);

-- Using the result (FROM_UNIXTIME returns NULL for negative stamps, i.e. pre-1970 births):
-- SELECT DATE_ADD('1970-01-01', INTERVAL ROUND(@intercept + @slope * 30123456) SECOND);
*/
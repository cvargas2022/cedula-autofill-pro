jQuery(function($){

    let timeout = null;

    $('#billing_cedula').on('input', function(){

        clearTimeout(timeout);

        let cedula = $(this).val();

        if (cedula.length < 9) return;

        $('#cedula-loader').show();

        timeout = setTimeout(function(){

            $.post(cedulaAjax.ajax_url, {
                action: 'buscar_cedula_pro',
                cedula: cedula
            }, function(response){

                $('#cedula-loader').hide();

                if(response.success){

                    $('#billing_first_name').val(response.data.nombre);
                    $('#billing_last_name').val(response.data.apellidos);

                    $('#cedula-status')
                        .text('✔ Datos cargados (' + response.data.fuente + ')')
                        .removeClass('error')
                        .addClass('success');

                } else {

                    $('#cedula-status')
                        .text('No se encontraron datos')
                        .removeClass('success')
                        .addClass('error');
                }

            });

        }, 600);

    });

});

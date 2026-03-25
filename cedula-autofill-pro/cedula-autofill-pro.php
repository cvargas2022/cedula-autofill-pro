<?php
/**
 * Plugin Name: Cedula Autofill PRO CR
 Plugin URI:  
Description: Requiere WooCommerce instalado y activo. problemas con checkout aun, debe pasarse a clasico o utlizar [woocommerce_checkout].
Version:     1.0
Author:      Christiam Vargas J.
Author URI:  https://github.com/cvargas2022
License:     GPL2
 */

if (!defined('ABSPATH')) exit;

add_action('woocommerce_after_checkout_billing_form', function($checkout){

    woocommerce_form_field('billing_cedula', [
        'type' => 'text',
        'class' => ['form-row-wide'],
        'label' => 'Cédula',
        'required' => true,
    ], $checkout->get_value('billing_cedula'));

});

add_action('plugins_loaded', function() {

    if (!class_exists('WooCommerce')) {

        add_action('admin_notices', function() {
            echo '<div class="error"><p><strong>Cedula Autofill PRO:</strong> Requiere WooCommerce instalado y activo.</p></div>';
        });

        deactivate_plugins(plugin_basename(__FILE__));
    }

});

register_activation_hook(__FILE__, function() {

    if (!class_exists('WooCommerce')) {

        deactivate_plugins(plugin_basename(__FILE__));

        wp_die(
            'Este plugin requiere WooCommerce instalado y activo.',
            'Error de activación',
            ['back_link' => true]
        );
    }

});

add_action('woocommerce_after_checkout_billing_form', function($checkout){

    echo '<div id="cedula-field">';

    woocommerce_form_field('billing_cedula', [
        'type' => 'text',
        'class' => ['form-row-wide'],
        'label' => 'Cédula',
        'required' => true,
        'priority' => 21,
    ], $checkout->get_value('billing_cedula'));

    echo '</div>';

}, 5);

add_filter('woocommerce_checkout_fields', function($fields) {
    $fields['billing']['billing_cedula'] = [
        'type' => 'text',
        'label' => 'Cédula',
        'required' => true,
        'priority' => 21,
    ];
    return $fields;
});

add_action('wp_enqueue_scripts', function() {
    if (is_checkout()) {
        wp_enqueue_script(
            'cedula-js',
            plugin_dir_url(__FILE__) . 'assets/js/cedula.js',
            ['jquery'],
            null,
            true
        );

        wp_enqueue_style(
            'cedula-css',
            plugin_dir_url(__FILE__) . 'assets/css/style.css'
        );

        wp_localize_script('cedula-js', 'cedulaAjax', [
            'ajax_url' => admin_url('admin-ajax.php')
        ]);
    }
});

add_action('woocommerce_after_checkout_billing_form', function(){
    echo '<div id="cedula-loader">Consultando...</div>';
    echo '<div id="cedula-status"></div>';
});

add_action('wp_ajax_buscar_cedula_pro', 'buscar_cedula_pro');
add_action('wp_ajax_nopriv_buscar_cedula_pro', 'buscar_cedula_pro');

function buscar_cedula_pro() {
    $cedula = sanitize_text_field($_POST['cedula']);

    $usar_hacienda = get_option('cedula_use_hacienda');
    $usar_api = get_option('cedula_use_api');
    $api_key = get_option('cedula_api_key');

    if ($usar_hacienda) {
        $hacienda = wp_remote_get("https://api.hacienda.go.cr/fe/ae?identificacion=$cedula");
        if (!is_wp_error($hacienda)) {
            $body = json_decode(wp_remote_retrieve_body($hacienda), true);
            if (!empty($body['nombre'])) {
                $partes = explode(' ', $body['nombre']);
                wp_send_json_success([
                    'nombre' => $partes[0],
                    'apellidos' => implode(' ', array_slice($partes, 1)),
                    'fuente' => 'hacienda'
                ]);
            }
        }
    }

    if ($usar_api && !empty($api_key)) {
        $response = wp_remote_get("https://api.verifik.co/v2/cr/cedula/$cedula", [
            'headers' => [
                'Authorization' => "Bearer $api_key"
            ]
        ]);

        if (!is_wp_error($response)) {
            $body = json_decode(wp_remote_retrieve_body($response), true);
            if (!empty($body['data'])) {
                wp_send_json_success([
                    'nombre' => $body['data']['firstName'],
                    'apellidos' => $body['data']['lastName'],
                    'fuente' => 'api'
                ]);
            }
        }
    }

    wp_send_json_error('No se encontraron datos');
}

add_action('admin_menu', function(){
    add_submenu_page(
        'woocommerce',
        'Cedula Autofill',
        'Cedula Autofill',
        'manage_options',
        'cedula-autofill',
        'cedula_autofill_admin_page'
    );
});

function cedula_autofill_admin_page() {
    ?>
    <div class="wrap">
        <h1>Configuración Cedula Autofill PRO</h1>
        <form method="post" action="options.php">
            <?php
                settings_fields('cedula_autofill_group');
                do_settings_sections('cedula-autofill');
                submit_button();
            ?>
        </form>
    </div>
    <?php
}

add_action('admin_init', function(){

    register_setting('cedula_autofill_group', 'cedula_api_key');
    register_setting('cedula_autofill_group', 'cedula_use_hacienda');
    register_setting('cedula_autofill_group', 'cedula_use_api');

    add_settings_section(
        'cedula_section',
        'Configuración API',
        null,
        'cedula-autofill'
    );

    add_settings_field(
        'cedula_api_key',
        'API Key',
        function(){
            $value = get_option('cedula_api_key');
            echo "<input type='text' name='cedula_api_key' value='$value' style='width:400px'>";
        },
        'cedula-autofill',
        'cedula_section'
    );

    add_settings_field(
        'cedula_use_hacienda',
        'Usar Hacienda',
        function(){
            $checked = get_option('cedula_use_hacienda') ? 'checked' : '';
            echo "<input type='checkbox' name='cedula_use_hacienda' value='1' $checked>";
        },
        'cedula-autofill',
        'cedula_section'
    );

    add_settings_field(
        'cedula_use_api',
        'Usar API externa',
        function(){
            $checked = get_option('cedula_use_api') ? 'checked' : '';
            echo "<input type='checkbox' name='cedula_use_api' value='1' $checked>";
        },
        'cedula-autofill',
        'cedula_section'
    );

});

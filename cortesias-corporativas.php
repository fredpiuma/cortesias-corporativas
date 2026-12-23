<?php
/**
 * Plugin Name:       Cortesias Corporativas
 * Description:       Cupons de gratuidade em lote por empresa parceira, ingressos pagos do WooCommerce, voucher por e-mail com QR Code do CPF e exportação da lista para o totem.
 * Plugin URI:        https://www.fredericodecastro.com.br/plugins/cortesias-corporativas/
 * Version:           1.5.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Frederico de Castro
 * Author URI:        https://www.fredericodecastro.com.br/links
 * License:           GPL-2.0-or-later
 * Text Domain:       cortesias-corporativas
 */

defined( 'ABSPATH' ) || exit;

define( 'CORTESIAS_VERSION', '1.5.0' );
define( 'CORTESIAS_DB_VERSION', '4' );
define( 'CORTESIAS_FILE', __FILE__ );
define( 'CORTESIAS_DIR', plugin_dir_path( __FILE__ ) );
define( 'CORTESIAS_URL', plugin_dir_url( __FILE__ ) );
define( 'CORTESIAS_CAP', 'gerenciar_cortesias' );

require_once CORTESIAS_DIR . 'includes/helpers.php';
require_once CORTESIAS_DIR . 'includes/install.php';
require_once CORTESIAS_DIR . 'includes/dados.php';
require_once CORTESIAS_DIR . 'includes/qrcode.php';
require_once CORTESIAS_DIR . 'includes/agenda.php';
require_once CORTESIAS_DIR . 'includes/email.php';
require_once CORTESIAS_DIR . 'includes/voucher.php';
require_once CORTESIAS_DIR . 'includes/exportar.php';
require_once CORTESIAS_DIR . 'includes/rest.php';
require_once CORTESIAS_DIR . 'includes/shortcode.php';
require_once CORTESIAS_DIR . 'includes/pedidos.php';
require_once CORTESIAS_DIR . 'includes/inscritos.php';

if ( is_admin() ) {
	require_once CORTESIAS_DIR . 'includes/admin/menu.php';
}

register_activation_hook( __FILE__, 'cortesias_activate' );
add_action( 'plugins_loaded', 'cortesias_maybe_upgrade' );

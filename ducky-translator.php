<?php
/**
 * Plugin Name: Ducky Translator
 * Plugin URI: https://github.com/duckyname/ducky-translator
 * Description: Let Ducky handle your translations! A fun and efficient plugin that turns your WordPress site into a multilingual experience.
 * Version: 1.0.0
 * Author: Duckname
 * Author URI: https://github.com/duckyname
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: ducky-translator
 * Domain Path: /languages
 * Requires at least: 5.0
 * Requires PHP: 7.2
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Currently plugin version.
 */
define( 'DUCKY_TRANSLATOR_VERSION', '1.0.0' );
define( 'DUCKY_TRANSLATOR_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'DUCKY_TRANSLATOR_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * The code that runs during plugin activation.
 */
function activate_ducky_translator() {
	require_once DUCKY_TRANSLATOR_PLUGIN_DIR . 'includes/class-ducky-translator-activator.php';
	Ducky_Translator_Activator::activate();
}

/**
 * The code that runs during plugin deactivation.
 */
function deactivate_ducky_translator() {
	require_once DUCKY_TRANSLATOR_PLUGIN_DIR . 'includes/class-ducky-translator-deactivator.php';
	Ducky_Translator_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'activate_ducky_translator' );
register_deactivation_hook( __FILE__, 'deactivate_ducky_translator' );

/**
 * The core plugin class that is used to define internationalization,
 * admin-specific hooks, and public-facing site hooks.
 */
require DUCKY_TRANSLATOR_PLUGIN_DIR . 'includes/class-ducky-translator.php';

/**
 * Begins execution of the plugin.
 */
function run_ducky_translator() {
	$plugin = new Ducky_Translator();
	$plugin->run();
}
run_ducky_translator();


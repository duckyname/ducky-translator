<?php
/**
 * The core plugin class.
 *
 * @package    Ducky_Translator
 * @subpackage Ducky_Translator/includes
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * The core plugin class.
 */
class Ducky_Translator {

	/**
	 * The loader that's responsible for maintaining and registering all hooks that power
	 * the plugin.
	 *
	 * @var      Ducky_Translator_Loader    $loader    Maintains and registers all hooks for the plugin.
	 */
	protected $loader;

	/**
	 * The unique identifier of this plugin.
	 *
	 * @var      string    $plugin_name    The string used to uniquely identify this plugin.
	 */
	protected $plugin_name;

	/**
	 * The current version of the plugin.
	 *
	 * @var      string    $version    The current version of the plugin.
	 */
	protected $version;

	/**
	 * Define the core functionality of the plugin.
	 */
	public function __construct() {
		if ( defined( 'DUCKY_TRANSLATOR_VERSION' ) ) {
			$this->version = DUCKY_TRANSLATOR_VERSION;
		} else {
			$this->version = '1.0.0';
		}
		$this->plugin_name = 'ducky-translator';

		$this->load_dependencies();
		$this->set_locale();
		$this->define_admin_hooks();
		$this->define_public_hooks();
	}

	/**
	 * Load the required dependencies for this plugin.
	 */
	private function load_dependencies() {
		require_once DUCKY_TRANSLATOR_PLUGIN_DIR . 'includes/class-ducky-translator-loader.php';
		require_once DUCKY_TRANSLATOR_PLUGIN_DIR . 'includes/class-ducky-translator-i18n.php';
		require_once DUCKY_TRANSLATOR_PLUGIN_DIR . 'includes/class-ducky-translator-deepl.php';
		require_once DUCKY_TRANSLATOR_PLUGIN_DIR . 'admin/class-ducky-translator-admin.php';
		require_once DUCKY_TRANSLATOR_PLUGIN_DIR . 'public/class-ducky-translator-public.php';

		$this->loader = new Ducky_Translator_Loader();
	}

	/**
	 * Define the locale for this plugin for internationalization.
	 */
	private function set_locale() {
		$plugin_i18n = new Ducky_Translator_i18n();
		$this->loader->add_action( 'plugins_loaded', $plugin_i18n, 'load_plugin_textdomain' );
	}

	/**
	 * Register all of the hooks related to the admin area functionality
	 * of the plugin.
	 */
	private function define_admin_hooks() {
		$plugin_admin = new Ducky_Translator_Admin( $this->get_plugin_name(), $this->get_version() );
		$this->loader->add_action( 'admin_menu', $plugin_admin, 'add_admin_menu' );
		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_styles' );
		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts' );
	}

	/**
	 * Register all of the hooks related to the public-facing functionality
	 * of the plugin.
	 */
	private function define_public_hooks() {
		$plugin_public = new Ducky_Translator_Public( $this->get_plugin_name(), $this->get_version() );
		
		$this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_styles' );
		$this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_scripts' );
		$this->loader->add_action( 'wp_footer', $plugin_public, 'display_language_selector' );
		
		$this->loader->add_action( 'wp_ajax_ducky_translate_text', $plugin_public, 'ajax_translate_text' );
		$this->loader->add_action( 'wp_ajax_nopriv_ducky_translate_text', $plugin_public, 'ajax_translate_text' );
		$this->loader->add_action( 'wp_ajax_ducky_translate_batch', $plugin_public, 'ajax_translate_batch' );
		$this->loader->add_action( 'wp_ajax_nopriv_ducky_translate_batch', $plugin_public, 'ajax_translate_batch' );
	}

	/**
	 * Run the loader to execute all of the hooks with WordPress.
	 */
	public function run() {
		$this->loader->run();
	}

	/**
	 * The name of the plugin used to uniquely identify it within the context of
	 * WordPress and to define internationalization functionality.
	 *
	 * @return    string    The name of the plugin.
	 */
	public function get_plugin_name() {
		return $this->plugin_name;
	}

	/**
	 * The reference to the class that orchestrates the hooks with the plugin.
	 *
	 * @return    Ducky_Translator_Loader    Orchestrates the hooks of the plugin.
	 */
	public function get_loader() {
		return $this->loader;
	}

	/**
	 * Retrieve the version number of the plugin.
	 *
	 * @return    string    The version number of the plugin.
	 */
	public function get_version() {
		return $this->version;
	}
}


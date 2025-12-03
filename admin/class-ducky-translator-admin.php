<?php
/**
 * The admin-specific functionality of the plugin.
 *
 * @package    Ducky_Translator
 * @subpackage Ducky_Translator/admin
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * The admin-specific functionality of the plugin.
 */
class Ducky_Translator_Admin {

	/**
	 * The ID of this plugin.
	 *
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @param      string    $plugin_name       The name of this plugin.
	 * @param      string    $version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {
		$this->plugin_name = $plugin_name;
		$this->version     = $version;
	}

	/**
	 * Register the stylesheets for the admin area.
	 */
	public function enqueue_styles() {
		$screen = get_current_screen();
		if ( 'settings_page_ducky-translator' === $screen->id ) {
			wp_enqueue_style( $this->plugin_name, DUCKY_TRANSLATOR_PLUGIN_URL . 'admin/css/ducky-translator-admin.css', array(), $this->version, 'all' );
		}
	}

	/**
	 * Register the JavaScript for the admin area.
	 */
	public function enqueue_scripts() {
		$screen = get_current_screen();
		if ( 'settings_page_ducky-translator' === $screen->id ) {
			wp_enqueue_script( $this->plugin_name, DUCKY_TRANSLATOR_PLUGIN_URL . 'admin/js/ducky-translator-admin.js', array( 'jquery' ), $this->version, false );
		}
	}

	/**
	 * Add admin menu.
	 */
	public function add_admin_menu() {
		add_submenu_page(
			'options-general.php',
			__( 'Ducky Translator', 'ducky-translator' ),
			__( 'Ducky Translator', 'ducky-translator' ),
			'manage_options',
			'ducky-translator',
			array( $this, 'display_admin_page' )
		);
	}

	/**
	 * Display admin page.
	 */
	public function display_admin_page() {
		if ( isset( $_POST['test_api_connection'] ) && check_admin_referer( 'ducky_translator_save', 'ducky_translator_nonce' ) ) {
			$this->test_api_connection();
		}
		
		if ( isset( $_POST['ducky_translator_save'] ) && check_admin_referer( 'ducky_translator_save', 'ducky_translator_nonce' ) ) {
			$this->save_settings();
		}

		$options = get_option( 'ducky_translator_options', array() );
		$available_languages = isset( $options['available_languages'] ) ? $options['available_languages'] : array();
		$license_key         = isset( $options['license_key'] ) ? $options['license_key'] : '';
		$deepl_api_key       = isset( $options['deepl_api_key'] ) ? $options['deepl_api_key'] : '';
		$display_show        = isset( $options['display_show'] ) ? $options['display_show'] : 'flags_text';
		
		$site_lang = get_locale();
		$default_primary_lang = $site_lang ? substr( $site_lang, 0, 2 ) : 'en';
		$primary_language = isset( $options['primary_language'] ) ? $options['primary_language'] : $default_primary_lang;
		
		if ( ! in_array( $primary_language, $available_languages, true ) ) {
			$available_languages[] = $primary_language;
		}

		$all_languages = $this->get_all_languages();

		include_once DUCKY_TRANSLATOR_PLUGIN_DIR . 'admin/partials/ducky-translator-admin-display.php';
	}

	/**
	 * Save settings.
	 */
	private function save_settings() {
		$options = array();

		$primary_language = isset( $_POST['primary_language'] ) ? sanitize_text_field( $_POST['primary_language'] ) : 'en';
		$options['primary_language'] = $primary_language;

		if ( isset( $_POST['available_languages'] ) && is_array( $_POST['available_languages'] ) ) {
			$options['available_languages'] = array_map( 'sanitize_text_field', $_POST['available_languages'] );
		} else {
			$options['available_languages'] = array();
		}
		
		if ( ! in_array( $primary_language, $options['available_languages'], true ) ) {
			$options['available_languages'][] = $primary_language;
		}

		$options['license_key'] = isset( $_POST['license_key'] ) ? sanitize_text_field( $_POST['license_key'] ) : '';

		$options['deepl_api_key'] = isset( $_POST['deepl_api_key'] ) ? sanitize_text_field( $_POST['deepl_api_key'] ) : '';

		$options['display_show'] = isset( $_POST['display_show'] ) ? sanitize_text_field( $_POST['display_show'] ) : 'flags_text';

		update_option( 'ducky_translator_options', $options );

		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved successfully!', 'ducky-translator' ) . '</p></div>';
	}

	/**
	 * Test API connection
	 */
	private function test_api_connection() {
		require_once DUCKY_TRANSLATOR_PLUGIN_DIR . 'includes/class-ducky-translator-deepl.php';
		
		$options = get_option( 'ducky_translator_options', array() );
		$api_key = isset( $options['deepl_api_key'] ) ? $options['deepl_api_key'] : '';
		
		error_log( '=== API TEST START ===' );
		error_log( 'Testing API with key: ' . substr( $api_key, 0, 10 ) . '...' );
		
		$test_result = Ducky_Translator_DeepL::translate( 'Hello', 'BG', 'EN' );
		
		error_log( 'API Test result: ' . ( is_wp_error( $test_result ) ? 'ERROR - ' . $test_result->get_error_message() : 'SUCCESS - ' . $test_result ) );
		error_log( '=== API TEST END ===' );
		
		if ( is_wp_error( $test_result ) ) {
			$error_code = $test_result->get_error_code();
			$error_message = $test_result->get_error_message();
			
			$openssl_loaded = extension_loaded( 'openssl' );
			$curl_available = function_exists( 'curl_init' );
			
			echo '<div class="notice notice-error is-dismissible"><p><strong>' . esc_html__( 'API Test Failed:', 'ducky-translator' ) . '</strong><br>';
			echo esc_html__( 'Error Code:', 'ducky-translator' ) . ' ' . esc_html( $error_code ) . '<br>';
			echo esc_html__( 'Error Message:', 'ducky-translator' ) . ' ' . esc_html( $error_message ) . '<br><br>';
			
			if ( ! $openssl_loaded ) {
				echo '<strong>' . esc_html__( 'Critical Issue: OpenSSL Extension is NOT LOADED', 'ducky-translator' ) . '</strong><br>';
				echo esc_html__( 'To fix this issue:', 'ducky-translator' ) . '<br>';
				echo '<ol style="margin-left: 20px;">';
				echo '<li>' . esc_html__( 'Open your php.ini file (usually located in your PHP installation directory or in your server configuration)', 'ducky-translator' ) . '</li>';
				echo '<li>' . esc_html__( 'Find the line that says: ;extension=openssl (or extension=openssl)', 'ducky-translator' ) . '</li>';
				echo '<li>' . esc_html__( 'Remove the semicolon (;) at the beginning if present, so it reads: extension=openssl', 'ducky-translator' ) . '</li>';
				echo '<li>' . esc_html__( 'Save the file and restart your web server (Apache/Nginx/etc.)', 'ducky-translator' ) . '</li>';
				echo '<li>' . esc_html__( 'Verify by checking: PHP Version: ' . PHP_VERSION . ' | OpenSSL: ' . ( extension_loaded( 'openssl' ) ? 'LOADED' : 'NOT LOADED' ), 'ducky-translator' ) . '</li>';
				echo '</ol>';
				echo '<strong>' . esc_html__( 'Note:', 'ducky-translator' ) . '</strong> ' . esc_html__( 'Without OpenSSL, HTTPS requests cannot be made. This is required for DeepL API.', 'ducky-translator' ) . '<br><br>';
			}
			
			if ( ! $curl_available && ! $openssl_loaded ) {
				echo '<strong>' . esc_html__( 'Additional Issue: cURL Extension is also not available', 'ducky-translator' ) . '</strong><br>';
				echo esc_html__( 'You can also enable cURL in php.ini by uncommenting: extension=curl', 'ducky-translator' ) . '<br><br>';
			}
			
			echo esc_html__( 'Please check error logs for more details.', 'ducky-translator' ) . '</p></div>';
		} else {
			echo '<div class="notice notice-success is-dismissible"><p><strong>' . esc_html__( 'API Test Successful!', 'ducky-translator' ) . '</strong><br>';
			echo esc_html__( 'Translation test: "Hello" (EN) -> "', 'ducky-translator' ) . esc_html( $test_result ) . '" (BG)</p></div>';
		}
	}

	/**
	 * Get all available languages.
	 *
	 * @return array
	 */
	private function get_all_languages() {
		return array(
			'en' => __( 'English', 'ducky-translator' ),
			'bg' => __( 'Bulgarian', 'ducky-translator' ),
			'es' => __( 'Spanish', 'ducky-translator' ),
			'fr' => __( 'French', 'ducky-translator' ),
			'de' => __( 'German', 'ducky-translator' ),
			'it' => __( 'Italian', 'ducky-translator' ),
			'pt' => __( 'Portuguese', 'ducky-translator' ),
			'ru' => __( 'Russian', 'ducky-translator' ),
			'zh' => __( 'Chinese', 'ducky-translator' ),
			'ja' => __( 'Japanese', 'ducky-translator' ),
			'ko' => __( 'Korean', 'ducky-translator' ),
			'ar' => __( 'Arabic', 'ducky-translator' ),
			'hi' => __( 'Hindi', 'ducky-translator' ),
			'nl' => __( 'Dutch', 'ducky-translator' ),
			'pl' => __( 'Polish', 'ducky-translator' ),
			'tr' => __( 'Turkish', 'ducky-translator' ),
			'sv' => __( 'Swedish', 'ducky-translator' ),
			'da' => __( 'Danish', 'ducky-translator' ),
			'fi' => __( 'Finnish', 'ducky-translator' ),
			'no' => __( 'Norwegian', 'ducky-translator' ),
			'el' => __( 'Greek', 'ducky-translator' ),
			'cs' => __( 'Czech', 'ducky-translator' ),
			'ro' => __( 'Romanian', 'ducky-translator' ),
			'hu' => __( 'Hungarian', 'ducky-translator' ),
			'th' => __( 'Thai', 'ducky-translator' ),
			'vi' => __( 'Vietnamese', 'ducky-translator' ),
			'id' => __( 'Indonesian', 'ducky-translator' ),
			'he' => __( 'Hebrew', 'ducky-translator' ),
			'uk' => __( 'Ukrainian', 'ducky-translator' ),
		);
	}
}


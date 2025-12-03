<?php
/**
 * The public-facing functionality of the plugin.
 *
 * @package    Ducky_Translator
 * @subpackage Ducky_Translator/public
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * The public-facing functionality of the plugin.
 */
class Ducky_Translator_Public {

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
	 * @param      string    $plugin_name       The name of the plugin.
	 * @param      string    $version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {
		$this->plugin_name = $plugin_name;
		$this->version     = $version;
	}

	/**
	 * Register the stylesheets for the public-facing side of the site.
	 */
	public function enqueue_styles() {
		wp_enqueue_style( $this->plugin_name, DUCKY_TRANSLATOR_PLUGIN_URL . 'public/css/ducky-translator-public.css', array(), $this->version, 'all' );
	}

	/**
	 * Register the JavaScript for the public-facing side of the site.
	 */
	public function enqueue_scripts() {
		wp_enqueue_script( $this->plugin_name, DUCKY_TRANSLATOR_PLUGIN_URL . 'public/js/ducky-translator-public.js', array( 'jquery' ), $this->version, false );
		
		$options = get_option( 'ducky_translator_options', array() );
		$available_languages = isset( $options['available_languages'] ) ? $options['available_languages'] : array();
		$primary_language = isset( $options['primary_language'] ) ? $options['primary_language'] : 'en';
		$current_language = $this->get_current_language();
		
		if ( ! in_array( $primary_language, $available_languages, true ) ) {
			$available_languages[] = $primary_language;
		}
		
		wp_localize_script( $this->plugin_name, 'duckyTranslator', array(
			'availableLanguages' => $available_languages,
			'primaryLanguage'    => $primary_language,
			'currentLanguage'    => $current_language,
			'ajaxUrl'            => admin_url( 'admin-ajax.php' ),
			'nonce'              => wp_create_nonce( 'ducky_translator_nonce' ),
		) );
	}

	/**
	 * Display the language selector in the footer.
	 */
	public function display_language_selector() {
		$options = get_option( 'ducky_translator_options', array() );
		$available_languages = isset( $options['available_languages'] ) ? $options['available_languages'] : array();
		$primary_language = isset( $options['primary_language'] ) ? $options['primary_language'] : 'en';
		$display_show = isset( $options['display_show'] ) ? $options['display_show'] : 'flags_text';
		
		if ( ! in_array( $primary_language, $available_languages, true ) ) {
			$available_languages[] = $primary_language;
		}

		if ( empty( $available_languages ) ) {
			return;
		}

		$all_languages = $this->get_all_languages();
		$current_language = $this->get_current_language();
		
		include_once DUCKY_TRANSLATOR_PLUGIN_DIR . 'public/partials/ducky-translator-public-display.php';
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

	/**
	 * Get current language from cookie or default.
	 *
	 * @return string
	 */
	private function get_current_language() {
		if ( isset( $_COOKIE['ducky_translator_lang'] ) ) {
			return sanitize_text_field( $_COOKIE['ducky_translator_lang'] );
		}
		
		$site_lang = get_locale();
		if ( $site_lang ) {
			$lang_code = substr( $site_lang, 0, 2 );
			return $lang_code;
		}
		
		return 'en';
	}

	/**
	 * AJAX handler for translating text
	 */
	public function ajax_translate_text() {
		check_ajax_referer( 'ducky_translator_nonce', 'nonce' );

		if ( ! isset( $_POST['text'] ) || ! isset( $_POST['target_lang'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Missing required parameters.', 'ducky-translator' ) ) );
		}

		$text = sanitize_text_field( wp_unslash( $_POST['text'] ) );
		$target_lang = sanitize_text_field( $_POST['target_lang'] );
		$source_lang = isset( $_POST['source_lang'] ) ? sanitize_text_field( $_POST['source_lang'] ) : 'auto';

		if ( empty( $text ) ) {
			wp_send_json_error( array( 'message' => __( 'Text is empty.', 'ducky-translator' ) ) );
		}

		$translated = Ducky_Translator_DeepL::translate( $text, $target_lang, $source_lang );

		if ( is_wp_error( $translated ) ) {
			wp_send_json_error( array( 'message' => $translated->get_error_message() ) );
		}

		wp_send_json_success( array( 'translated_text' => $translated ) );
	}

	/**
	 * AJAX handler for translating multiple texts
	 */
	public function ajax_translate_batch() {
		check_ajax_referer( 'ducky_translator_nonce', 'nonce' );

		if ( ! isset( $_POST['texts'] ) || ! isset( $_POST['target_lang'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Missing required parameters.', 'ducky-translator' ) ) );
		}

		$texts = array();
		if ( isset( $_POST['texts'] ) && is_array( $_POST['texts'] ) ) {
			$texts = array_map( 'sanitize_text_field', wp_unslash( $_POST['texts'] ) );
		} else {
			$i = 0;
			while ( isset( $_POST[ 'texts[' . $i . ']' ] ) ) {
				$texts[] = sanitize_text_field( wp_unslash( $_POST[ 'texts[' . $i . ']' ] ) );
				$i++;
			}
		}
		$target_lang = sanitize_text_field( $_POST['target_lang'] );
		
		$options = get_option( 'ducky_translator_options', array() );
		$primary_language = isset( $options['primary_language'] ) ? $options['primary_language'] : 'en';
		$source_lang = isset( $_POST['source_lang'] ) ? sanitize_text_field( $_POST['source_lang'] ) : $primary_language;

		if ( empty( $texts ) || ! is_array( $texts ) ) {
			wp_send_json_error( array( 'message' => __( 'Texts array is empty or invalid.', 'ducky-translator' ) ) );
		}

		if ( $target_lang === $source_lang ) {
			wp_send_json_success( array( 'translated_texts' => $texts ) );
		}

		error_log( '=== DUCKY TRANSLATOR DEBUG START ===' );
		error_log( 'Ducky Translator: Starting batch translation. Texts count: ' . count( $texts ) . ', Target: ' . $target_lang . ', Source: ' . $source_lang );
		error_log( 'PHP allow_url_fopen: ' . ini_get( 'allow_url_fopen' ) );
		error_log( 'PHP curl extension: ' . ( function_exists( 'curl_init' ) ? 'available' : 'not available' ) );
		error_log( 'PHP stream_socket_client: ' . ( function_exists( 'stream_socket_client' ) ? 'available' : 'not available' ) );
		error_log( 'First text sample: ' . ( isset( $texts[0] ) ? substr( $texts[0], 0, 50 ) : 'none' ) );
		
		$translated = Ducky_Translator_DeepL::translate_batch( $texts, $target_lang, $source_lang );
		
		error_log( '=== DUCKY TRANSLATOR DEBUG END ===' );

		if ( is_wp_error( $translated ) ) {
			$error_message = $translated->get_error_message();
			$error_code = $translated->get_error_code();
			
			error_log( 'Ducky Translator AJAX Error [' . $error_code . ']: ' . $error_message );
			
			$user_message = $error_message;
			if ( 'transport_error' === $error_code || false !== strpos( $error_message, 'No working transports' ) || false !== strpos( $error_message, 'transport' ) ) {
				$user_message = __( 'Unable to connect to DeepL API. Please check error logs for details. Trying alternative methods...', 'ducky-translator' );
			}
			
			wp_send_json_error( array( 
				'message' => $user_message,
				'error_code' => $error_code,
				'debug_info' => array(
					'allow_url_fopen' => ini_get( 'allow_url_fopen' ),
					'curl_available' => function_exists( 'curl_init' ),
				),
			) );
		}
		
		error_log( 'Ducky Translator: Batch translation succeeded. Translated texts count: ' . count( $translated ) );

		wp_send_json_success( array( 'translated_texts' => $translated ) );
	}
}


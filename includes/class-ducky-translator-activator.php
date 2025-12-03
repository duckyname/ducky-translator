<?php
/**
 * Fired during plugin activation
 *
 * @package    Ducky_Translator
 * @subpackage Ducky_Translator/includes
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Fired during plugin activation.
 */
class Ducky_Translator_Activator {

	/**
	 * Short Description. (use period)
	 *
	 * Long Description.
	 */
	public static function activate() {
		$site_lang = get_locale();
		$default_primary_lang = $site_lang ? substr( $site_lang, 0, 2 ) : 'en';
		
		$default_options = array(
			'primary_language'    => $default_primary_lang,
			'available_languages' => array( $default_primary_lang ),
			'license_key'          => '',
			'deepl_api_key'        => '',
			'display_show'         => 'flags_text',
		);

		if ( ! get_option( 'ducky_translator_options' ) ) {
			add_option( 'ducky_translator_options', $default_options );
		}
	}
}


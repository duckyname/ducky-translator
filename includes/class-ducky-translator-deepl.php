<?php
/**
 * DeepL API integration class
 *
 * @package    Ducky_Translator
 * @subpackage Ducky_Translator/includes
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * DeepL API integration class.
 */
class Ducky_Translator_DeepL {

	/**
	 * DeepL API endpoint for free tier
	 */
	const API_FREE_ENDPOINT = 'https://api-free.deepl.com/v2/translate';

	/**
	 * DeepL API endpoint for paid tier
	 */
	const API_PAID_ENDPOINT = 'https://api.deepl.com/v2/translate';

	/**
	 * Translate text using DeepL API
	 *
	 * @param string $text Text to translate.
	 * @param string $target_lang Target language code.
	 * @param string $source_lang Source language code (optional).
	 * @return array|WP_Error Translated text or error.
	 */
	public static function translate( $text, $target_lang, $source_lang = 'auto' ) {
		$options = get_option( 'ducky_translator_options', array() );
		$api_key = isset( $options['deepl_api_key'] ) ? $options['deepl_api_key'] : '';

		if ( empty( $api_key ) ) {
			return new WP_Error( 'no_api_key', __( 'DeepL API key is not configured.', 'ducky-translator' ) );
		}

		$cache_key = 'ducky_translate_' . md5( $text . $target_lang . $source_lang );
		$cached = get_transient( $cache_key );
		
		if ( false !== $cached ) {
			return $cached;
		}

		$endpoint = ( strpos( $api_key, ':fx' ) !== false ) ? self::API_FREE_ENDPOINT : self::API_PAID_ENDPOINT;

		$request_data = array(
			'text'        => array( $text ),
			'target_lang' => self::map_language_code( $target_lang ),
		);

		if ( 'auto' !== $source_lang ) {
			$request_data['source_lang'] = self::map_language_code( $source_lang );
		}

		$body = json_encode( $request_data );

		$args = array(
			'timeout' => 30,
			'body'    => $body,
			'headers' => array(
				'Content-Type'  => 'application/json',
				'Authorization' => 'DeepL-Auth-Key ' . $api_key,
				'User-Agent'    => 'WordPress/Ducky-Translator',
			),
			'sslverify' => false,
		);
		
		$response = wp_remote_post( $endpoint, $args );

		if ( is_wp_error( $response ) ) {
			$error_code = $response->get_error_code();
			$error_message = $response->get_error_message();
			
			$diagnostics = array();
			$diagnostics[] = 'PHP Version: ' . PHP_VERSION;
			$diagnostics[] = 'OpenSSL Extension: ' . ( extension_loaded( 'openssl' ) ? 'LOADED' : 'NOT LOADED' );
			$diagnostics[] = 'allow_url_fopen: ' . ( ini_get( 'allow_url_fopen' ) ? 'enabled' : 'disabled' );
			$diagnostics[] = 'cURL Extension: ' . ( function_exists( 'curl_init' ) ? 'available' : 'not available' );
			$diagnostics[] = 'wp_remote_post error: ' . $error_message;
			
			error_log( 'wp_remote_post failed, attempting alternative request method using file_get_contents (single translate)' );
			error_log( 'Diagnostics: ' . implode( ' | ', $diagnostics ) );
			
			$response = self::make_alternative_request( $endpoint, $body, $api_key );
			
			if ( is_wp_error( $response ) ) {
				$alt_error = $response->get_error_message();
				error_log( 'Alternative request (file_get_contents) also failed: ' . $alt_error );
				$diagnostics[] = 'file_get_contents error: ' . $alt_error;
				
				error_log( 'Trying stream_socket_client as next fallback (single translate)...' );
				$response = self::make_socket_request( $endpoint, $body, $api_key );
				
				if ( is_wp_error( $response ) ) {
					$socket_error = $response->get_error_message();
					error_log( 'stream_socket_client also failed: ' . $socket_error );
					$diagnostics[] = 'stream_socket_client error: ' . $socket_error;
					
					if ( function_exists( 'curl_init' ) ) {
						error_log( 'Trying cURL as last resort (single translate)...' );
						$response = self::make_curl_request( $endpoint, $body, $api_key );
						if ( is_wp_error( $response ) ) {
							$curl_error = $response->get_error_message();
							error_log( 'All request methods failed. cURL error: ' . $curl_error );
							$diagnostics[] = 'cURL error: ' . $curl_error;
							return new WP_Error( 'transport_error', __( 'Unable to connect to DeepL API. Diagnostics: ', 'ducky-translator' ) . implode( ' | ', $diagnostics ) );
						}
						error_log( 'cURL request succeeded!' );
					} else {
						error_log( 'cURL not available. All request methods failed.' );
						return new WP_Error( 'transport_error', __( 'Unable to connect to DeepL API. Diagnostics: ', 'ducky-translator' ) . implode( ' | ', $diagnostics ) );
					}
				} else {
					error_log( 'stream_socket_client request succeeded!' );
				}
			} else {
				error_log( 'Alternative request (file_get_contents) succeeded!' );
			}
		}

		$response_data = self::get_response_data( $response );
		$response_code = $response_data['code'];
		$response_body = $response_data['body'];

		if ( $response_code !== 200 ) {
			return new WP_Error( 'api_error', sprintf( __( 'DeepL API error: %s', 'ducky-translator' ), $response_body ) );
		}

		$result = json_decode( $response_body, true );

		if ( ! isset( $result['translations'][0]['text'] ) ) {
			return new WP_Error( 'invalid_response', __( 'Invalid response from DeepL API.', 'ducky-translator' ) );
		}

		$translated_text = $result['translations'][0]['text'];

		set_transient( $cache_key, $translated_text, 30 * DAY_IN_SECONDS );

		return $translated_text;
	}

	/**
	 * Translate multiple texts in batch
	 *
	 * @param array  $texts Array of texts to translate.
	 * @param string $target_lang Target language code.
	 * @param string $source_lang Source language code (optional).
	 * @return array|WP_Error Array of translated texts or error.
	 */
	public static function translate_batch( $texts, $target_lang, $source_lang = 'auto' ) {
		if ( empty( $texts ) || ! is_array( $texts ) ) {
			return new WP_Error( 'invalid_input', __( 'Invalid input for batch translation.', 'ducky-translator' ) );
		}

		$options = get_option( 'ducky_translator_options', array() );
		$api_key = isset( $options['deepl_api_key'] ) ? $options['deepl_api_key'] : '';

		if ( empty( $api_key ) ) {
			return new WP_Error( 'no_api_key', __( 'DeepL API key is not configured.', 'ducky-translator' ) );
		}

		$endpoint = ( strpos( $api_key, ':fx' ) !== false ) ? self::API_FREE_ENDPOINT : self::API_PAID_ENDPOINT;

		$request_data = array(
			'text'        => $texts,
			'target_lang' => self::map_language_code( $target_lang ),
		);

		if ( 'auto' !== $source_lang ) {
			$request_data['source_lang'] = self::map_language_code( $source_lang );
		}

		$body = json_encode( $request_data );

		$args = array(
			'timeout' => 30,
			'body'    => $body,
			'headers' => array(
				'Content-Type'  => 'application/json',
				'Authorization' => 'DeepL-Auth-Key ' . $api_key,
				'User-Agent'    => 'WordPress/Ducky-Translator',
			),
			'sslverify' => false,
			'httpversion' => '1.1',
		);
		
		$response = wp_remote_post( $endpoint, $args );

		if ( is_wp_error( $response ) ) {
			$error_code = $response->get_error_code();
			$error_message = $response->get_error_message();
			
			$diagnostics = array();
			$diagnostics[] = 'PHP Version: ' . PHP_VERSION;
			$diagnostics[] = 'OpenSSL Extension: ' . ( extension_loaded( 'openssl' ) ? 'LOADED' : 'NOT LOADED' );
			$diagnostics[] = 'allow_url_fopen: ' . ( ini_get( 'allow_url_fopen' ) ? 'enabled' : 'disabled' );
			$diagnostics[] = 'cURL Extension: ' . ( function_exists( 'curl_init' ) ? 'available' : 'not available' );
			$diagnostics[] = 'wp_remote_post error: ' . $error_message;
			
			error_log( 'DeepL API Error [' . $error_code . ']: ' . $error_message );
			error_log( 'Diagnostics: ' . implode( ' | ', $diagnostics ) );
			
			error_log( 'wp_remote_post failed, attempting alternative request method using file_get_contents (batch)' );
			$options = get_option( 'ducky_translator_options', array() );
			$api_key_alt = isset( $options['deepl_api_key'] ) ? $options['deepl_api_key'] : '';
			$response = self::make_alternative_request( $endpoint, $body, $api_key_alt );
			
			if ( is_wp_error( $response ) ) {
				$alt_error = $response->get_error_message();
				error_log( 'Alternative request (file_get_contents) also failed: ' . $alt_error );
				$diagnostics[] = 'file_get_contents error: ' . $alt_error;
				
				error_log( 'Trying stream_socket_client as next fallback (batch)...' );
				$response = self::make_socket_request( $endpoint, $body, $api_key_alt );
				
				if ( is_wp_error( $response ) ) {
					$socket_error = $response->get_error_message();
					error_log( 'stream_socket_client also failed: ' . $socket_error );
					$diagnostics[] = 'stream_socket_client error: ' . $socket_error;
					
					if ( function_exists( 'curl_init' ) ) {
						error_log( 'Trying cURL as last resort (batch)...' );
						$response = self::make_curl_request( $endpoint, $body, $api_key_alt );
						if ( is_wp_error( $response ) ) {
							$curl_error = $response->get_error_message();
							error_log( 'All request methods failed. cURL error: ' . $curl_error );
							$diagnostics[] = 'cURL error: ' . $curl_error;
							return new WP_Error( 'transport_error', __( 'Unable to connect to DeepL API. Diagnostics: ', 'ducky-translator' ) . implode( ' | ', $diagnostics ) );
						}
						error_log( 'cURL request succeeded!' );
					} else {
						error_log( 'cURL not available. All request methods failed.' );
						return new WP_Error( 'transport_error', __( 'Unable to connect to DeepL API. Diagnostics: ', 'ducky-translator' ) . implode( ' | ', $diagnostics ) );
					}
				} else {
					error_log( 'stream_socket_client request succeeded!' );
				}
			} else {
				error_log( 'Alternative request (file_get_contents) succeeded!' );
			}
		}

		$response_data = self::get_response_data( $response );
		$response_code = $response_data['code'];
		$response_body = $response_data['body'];

		if ( $response_code !== 200 ) {
			return new WP_Error( 'api_error', sprintf( __( 'DeepL API error: %s', 'ducky-translator' ), $response_body ) );
		}

		$result = json_decode( $response_body, true );

		if ( ! isset( $result['translations'] ) || ! is_array( $result['translations'] ) ) {
			return new WP_Error( 'invalid_response', __( 'Invalid response from DeepL API.', 'ducky-translator' ) );
		}

		$translated_texts = array();
		foreach ( $result['translations'] as $translation ) {
			if ( isset( $translation['text'] ) ) {
				$translated_text = $translation['text'];
				$translated_texts[] = $translated_text;
				
				$text_index = count( $translated_texts ) - 1;
				if ( isset( $texts[ $text_index ] ) ) {
					$cache_key = 'ducky_translate_' . md5( $texts[ $text_index ] . $target_lang . $source_lang );
					set_transient( $cache_key, $translated_text, 30 * DAY_IN_SECONDS );
				}
			} else {
				$translated_texts[] = '';
			}
		}

		return $translated_texts;
	}

	/**
	 * Get response code and body from response (handles both wp_remote_post and file_get_contents formats)
	 *
	 * @param array|WP_Error $response Response from API.
	 * @return array Array with 'code' and 'body' keys.
	 */
	private static function get_response_data( $response ) {
		if ( isset( $response['body'] ) && isset( $response['response'] ) ) {
			return array(
				'code' => isset( $response['response']['code'] ) ? $response['response']['code'] : 200,
				'body' => $response['body'],
			);
		} else {
			return array(
				'code' => wp_remote_retrieve_response_code( $response ),
				'body' => wp_remote_retrieve_body( $response ),
			);
		}
	}

	/**
	 * Alternative request method using file_get_contents (fallback for localhost)
	 *
	 * @param string $endpoint API endpoint URL.
	 * @param string $body Request body (JSON).
	 * @param string $api_key API key for Authorization header.
	 * @return array|WP_Error Response array or error.
	 */
	private static function make_alternative_request( $endpoint, $body, $api_key = '' ) {
		$allow_url_fopen = ini_get( 'allow_url_fopen' );
		error_log( '=== make_alternative_request called ===' );
		error_log( 'PHP Version: ' . PHP_VERSION );
		error_log( 'OpenSSL Extension: ' . ( extension_loaded( 'openssl' ) ? 'LOADED' : 'NOT LOADED' ) );
		error_log( 'allow_url_fopen status: ' . ( $allow_url_fopen ? 'enabled' : 'disabled' ) );
		error_log( 'Endpoint: ' . $endpoint );
		error_log( 'Body length: ' . strlen( $body ) );
		
		if ( ! $allow_url_fopen ) {
			if ( function_exists( 'curl_init' ) ) {
				error_log( 'Trying cURL directly...' );
				return self::make_curl_request( $endpoint, $body, $api_key );
			}
			return new WP_Error( 'url_fopen_disabled', __( 'allow_url_fopen is disabled. Please enable it in php.ini.', 'ducky-translator' ) );
		}

		if ( empty( $api_key ) ) {
			$options = get_option( 'ducky_translator_options', array() );
			$api_key = isset( $options['deepl_api_key'] ) ? $options['deepl_api_key'] : '';
		}
		
		error_log( 'Using file_get_contents for API request to: ' . $endpoint );
		error_log( 'Request body length: ' . strlen( $body ) );
		error_log( 'Request body preview: ' . substr( $body, 0, 200 ) );
		
		$context_options = array(
			'http' => array(
				'method'  => 'POST',
				'header'  => "Content-Type: application/json\r\n" .
				             "Authorization: DeepL-Auth-Key " . $api_key . "\r\n" .
				             "User-Agent: WordPress/Ducky-Translator\r\n" .
				             "Content-Length: " . strlen( $body ) . "\r\n" .
				             "Connection: close\r\n",
				'content' => $body,
				'timeout' => 30,
				'ignore_errors' => true,
				'follow_location' => true,
				'max_redirects' => 5,
			),
		);
		
		if ( strpos( $endpoint, 'https://' ) === 0 ) {
			$context_options['ssl'] = array(
				'verify_peer' => false,
				'verify_peer_name' => false,
				'allow_self_signed' => true,
				'cafile' => false,
				'capath' => false,
			);
		}
		
		$context = stream_context_create( $context_options );

		error_log( 'Attempting file_get_contents request...' );
		
		$old_error_handler = set_error_handler( function( $errno, $errstr, $errfile, $errline ) {
			error_log( 'PHP Error in file_get_contents: ' . $errstr . ' (Line: ' . $errline . ')' );
		}, E_WARNING | E_NOTICE );
		
		$response_body = @file_get_contents( $endpoint, false, $context );
		
		if ( $old_error_handler ) {
			set_error_handler( $old_error_handler );
		} else {
			restore_error_handler();
		}

		if ( false === $response_body || empty( $response_body ) ) {
			$error = error_get_last();
			$error_msg = 'Unknown error';
			if ( $error && isset( $error['message'] ) ) {
				$error_msg = $error['message'];
			}
			error_log( 'file_get_contents failed: ' . $error_msg );
			error_log( 'Endpoint: ' . $endpoint );
			error_log( 'Body preview: ' . substr( $body, 0, 200 ) );
			error_log( 'Context options: ' . print_r( $context_options, true ) );
			
			if ( strpos( $error_msg, 'SSL' ) !== false || strpos( $error_msg, 'ssl' ) !== false || strpos( $error_msg, 'certificate' ) !== false ) {
				error_log( 'SSL/HTTPS issue detected. This is common on localhost.' );
			}
			
			error_log( 'Trying stream_socket_client as alternative...' );
			$socket_response = self::make_socket_request( $endpoint, $body, $api_key );
			if ( ! is_wp_error( $socket_response ) ) {
				error_log( 'stream_socket_client succeeded!' );
				return $socket_response;
			}
			error_log( 'stream_socket_client also failed: ' . $socket_response->get_error_message() );
			
			if ( function_exists( 'curl_init' ) ) {
				error_log( 'Trying cURL as last resort...' );
				return self::make_curl_request( $endpoint, $body, $api_key );
			}
			
			return new WP_Error( 'file_get_contents_failed', __( 'Failed to make request using file_get_contents. Error: ', 'ducky-translator' ) . $error_msg );
		}
		
		error_log( 'file_get_contents succeeded! Response length: ' . strlen( $response_body ) );

		$headers = array();
		$response_code = 200;
		
		if ( isset( $http_response_header ) && is_array( $http_response_header ) && ! empty( $http_response_header ) ) {
			error_log( 'Response headers found: ' . count( $http_response_header ) . ' headers' );
			foreach ( $http_response_header as $header ) {
				error_log( 'Header: ' . $header );
				if ( preg_match( '/HTTP\/[\d.]+ (\d+)/', $header, $matches ) ) {
					$response_code = (int) $matches[1];
					break;
				}
			}
		} else {
			if ( ! empty( $response_body ) && ( $response_body[0] === '{' || $response_body[0] === '[' ) ) {
				error_log( 'No HTTP headers found, but response looks like valid JSON. Assuming 200 OK.' );
				$response_code = 200;
			} else {
				error_log( 'Warning: No HTTP headers and response does not look valid' );
			}
		}

		error_log( 'Alternative request response code: ' . $response_code );
		error_log( 'Response body preview: ' . substr( $response_body, 0, 500 ) );

		if ( $response_code !== 200 ) {
			$error_msg = substr( $response_body, 0, 200 );
			error_log( 'API returned error code: ' . $response_code . ' - ' . $error_msg );
			return new WP_Error( 'api_error', sprintf( __( 'DeepL API error: HTTP %d - %s', 'ducky-translator' ), $response_code, $error_msg ) );
		}

		return array(
			'body' => $response_body,
			'response' => array(
				'code' => $response_code,
			),
		);
	}

	/**
	 * Make request using cURL directly (last resort fallback)
	 *
	 * @param string $endpoint API endpoint URL.
	 * @param string $body Request body (JSON).
	 * @param string $api_key API key for Authorization header.
	 * @return array|WP_Error Response array or error.
	 */
	private static function make_curl_request( $endpoint, $body, $api_key = '' ) {
		if ( empty( $api_key ) ) {
			$options = get_option( 'ducky_translator_options', array() );
			$api_key = isset( $options['deepl_api_key'] ) ? $options['deepl_api_key'] : '';
		}
		
		error_log( 'Using cURL directly for API request to: ' . $endpoint );
		
		$ch = curl_init( $endpoint );
		
		curl_setopt_array( $ch, array(
			CURLOPT_POST => true,
			CURLOPT_POSTFIELDS => $body,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_HTTPHEADER => array(
				'Content-Type: application/json',
				'Authorization: DeepL-Auth-Key ' . $api_key,
				'User-Agent: WordPress/Ducky-Translator',
			),
			CURLOPT_TIMEOUT => 30,
			CURLOPT_SSL_VERIFYPEER => false,
			CURLOPT_SSL_VERIFYHOST => false,
		) );

		$response_body = curl_exec( $ch );
		$response_code = curl_getinfo( $ch, CURLINFO_HTTP_CODE );
		$curl_error = curl_error( $ch );
		
		curl_close( $ch );

		if ( false === $response_body || ! empty( $curl_error ) ) {
			error_log( 'cURL request failed: ' . $curl_error );
			return new WP_Error( 'curl_failed', __( 'cURL request failed: ', 'ducky-translator' ) . $curl_error );
		}

		error_log( 'cURL request succeeded with code: ' . $response_code );

		if ( $response_code !== 200 ) {
			return new WP_Error( 'api_error', sprintf( __( 'DeepL API error: HTTP %d - %s', 'ducky-translator' ), $response_code, substr( $response_body, 0, 200 ) ) );
		}

		return array(
			'body' => $response_body,
			'response' => array(
				'code' => $response_code,
			),
		);
	}

	/**
	 * Make request using stream_socket_client (alternative to file_get_contents)
	 *
	 * @param string $endpoint API endpoint URL.
	 * @param string $body Request body (JSON).
	 * @param string $api_key API key for Authorization header.
	 * @return array|WP_Error Response array or error.
	 */
	private static function make_socket_request( $endpoint, $body, $api_key ) {
		error_log( '=== make_socket_request START ===' );
		error_log( 'Using stream_socket_client for API request to: ' . $endpoint );
		
		$url_parts = parse_url( $endpoint );
		if ( ! $url_parts || ! isset( $url_parts['host'] ) ) {
			error_log( 'Failed to parse URL: ' . $endpoint );
			return new WP_Error( 'invalid_url', __( 'Invalid endpoint URL.', 'ducky-translator' ) );
		}
		
		$host = $url_parts['host'];
		$port = isset( $url_parts['port'] ) ? $url_parts['port'] : ( $url_parts['scheme'] === 'https' ? 443 : 80 );
		$path = isset( $url_parts['path'] ) ? $url_parts['path'] : '/';
		$query = isset( $url_parts['query'] ) ? '?' . $url_parts['query'] : '';
		$path .= $query;
		
		error_log( 'Connecting to: ' . $host . ':' . $port );
		
		$context_options = array();
		if ( $url_parts['scheme'] === 'https' ) {
			$context_options['ssl'] = array(
				'verify_peer' => false,
				'verify_peer_name' => false,
				'allow_self_signed' => true,
				'cafile' => false,
				'capath' => false,
				'disable_compression' => true,
				'peer_name' => $host,
			);
			
			if ( strtoupper( substr( PHP_OS, 0, 3 ) ) === 'WIN' ) {
				$context_options['ssl']['crypto_method'] = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
			}
		}
		
		$context = stream_context_create( $context_options );
		
		$socket_url = ( $url_parts['scheme'] === 'https' ? 'tls://' : 'tcp://' ) . $host . ':' . $port;
		error_log( 'Socket URL: ' . $socket_url );
		
		$socket = @stream_socket_client(
			$socket_url,
			$errno,
			$errstr,
			30,
			STREAM_CLIENT_CONNECT,
			$context
		);
		
		if ( ! $socket ) {
			error_log( 'Socket connection failed with tls://, trying ssl://...' );
			$socket_url_ssl = 'ssl://' . $host . ':' . $port;
			$socket = @stream_socket_client(
				$socket_url_ssl,
				$errno,
				$errstr,
				30,
				STREAM_CLIENT_CONNECT,
				$context
			);
			
			if ( ! $socket ) {
				error_log( 'Socket connection failed with both tls:// and ssl://: ' . $errstr . ' (' . $errno . ')' );
				error_log( 'Error details: errno=' . $errno . ', errstr=' . $errstr );
				error_log( 'PHP version: ' . PHP_VERSION );
				error_log( 'OpenSSL extension: ' . ( extension_loaded( 'openssl' ) ? 'loaded' : 'not loaded' ) );
				return new WP_Error( 'socket_failed', __( 'Failed to create socket connection. Error: ', 'ducky-translator' ) . $errstr . ' (' . $errno . ')' );
			}
			error_log( 'Socket connected successfully with ssl://!' );
		} else {
			error_log( 'Socket connected successfully with tls://!' );
		}
		
		error_log( 'Socket connected successfully!' );
		
		$request = "POST {$path} HTTP/1.1\r\n";
		$request .= "Host: {$host}\r\n";
		$request .= "Content-Type: application/json\r\n";
		$request .= "Authorization: DeepL-Auth-Key {$api_key}\r\n";
		$request .= "User-Agent: WordPress/Ducky-Translator\r\n";
		$request .= "Content-Length: " . strlen( $body ) . "\r\n";
		$request .= "Connection: close\r\n\r\n";
		$request .= $body;
		
		error_log( 'Sending request...' );
		error_log( 'Request preview: ' . substr( $request, 0, 300 ) );
		
		$bytes_written = fwrite( $socket, $request );
		if ( false === $bytes_written ) {
			error_log( 'Failed to write to socket' );
			fclose( $socket );
			return new WP_Error( 'socket_write_failed', __( 'Failed to write request to socket.', 'ducky-translator' ) );
		}
		error_log( 'Wrote ' . $bytes_written . ' bytes to socket' );
		
		stream_set_timeout( $socket, 30 );
		$response = '';
		$start_time = time();
		
		while ( ! feof( $socket ) && ( time() - $start_time ) < 30 ) {
			$chunk = fgets( $socket, 8192 );
			if ( $chunk === false ) {
				$meta = stream_get_meta_data( $socket );
				if ( $meta['timed_out'] ) {
					error_log( 'Socket read timeout' );
					break;
				}
				break;
			}
			$response .= $chunk;
		}
		fclose( $socket );
		
		error_log( 'Received response length: ' . strlen( $response ) );
		
		if ( empty( $response ) ) {
			error_log( 'Empty response received' );
			return new WP_Error( 'empty_response', __( 'Empty response from server.', 'ducky-translator' ) );
		}
		
		$parts = explode( "\r\n\r\n", $response, 2 );
		$headers = isset( $parts[0] ) ? $parts[0] : '';
		$response_body = isset( $parts[1] ) ? $parts[1] : '';
		
		$response_code = 200;
		if ( preg_match( '/HTTP\/[\d.]+ (\d+)/', $headers, $matches ) ) {
			$response_code = (int) $matches[1];
		}
		
		error_log( 'stream_socket_client response code: ' . $response_code );
		error_log( 'Response body preview: ' . substr( $response_body, 0, 500 ) );
		error_log( '=== make_socket_request END ===' );
		
		if ( $response_code !== 200 ) {
			return new WP_Error( 'api_error', sprintf( __( 'DeepL API error: HTTP %d - %s', 'ducky-translator' ), $response_code, substr( $response_body, 0, 200 ) ) );
		}
		
		return array(
			'body' => $response_body,
			'response' => array(
				'code' => $response_code,
			),
		);
	}

	/**
	 * Map language code to DeepL format
	 *
	 * @param string $lang_code Language code.
	 * @return string DeepL language code.
	 */
	private static function map_language_code( $lang_code ) {
		$mapping = array(
			'en' => 'EN',
			'bg' => 'BG',
			'es' => 'ES',
			'fr' => 'FR',
			'de' => 'DE',
			'it' => 'IT',
			'pt' => 'PT',
			'ru' => 'RU',
			'zh' => 'ZH',
			'ja' => 'JA',
			'ko' => 'KO',
			'ar' => 'AR',
			'hi' => 'HI',
			'nl' => 'NL',
			'pl' => 'PL',
			'tr' => 'TR',
			'sv' => 'SV',
			'da' => 'DA',
			'fi' => 'FI',
			'no' => 'NB', // Norwegian Bokmål
			'el' => 'EL',
			'cs' => 'CS',
			'ro' => 'RO',
			'hu' => 'HU',
			'th' => 'TH',
			'vi' => 'VI',
			'id' => 'ID',
			'he' => 'HE',
			'uk' => 'UK',
		);

		$lang_code = strtolower( $lang_code );
		return isset( $mapping[ $lang_code ] ) ? $mapping[ $lang_code ] : strtoupper( $lang_code );
	}
}


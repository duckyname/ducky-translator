<?php
/**
 * Provide a admin area view for the plugin
 *
 * @package    Ducky_Translator
 * @subpackage Ducky_Translator/admin/partials
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}
?>

<div class="wrap ducky-translator-admin">
	<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

	<div class="ducky-translator-tabs">
		<nav class="nav-tab-wrapper">
			<a href="#tab-available-langs" class="nav-tab nav-tab-active" data-tab="available-langs">
				<?php esc_html_e( 'Available Langs', 'ducky-translator' ); ?>
			</a>
			<a href="#tab-license" class="nav-tab" data-tab="license">
				<?php esc_html_e( 'License Key', 'ducky-translator' ); ?>
			</a>
			<a href="#tab-settings" class="nav-tab" data-tab="settings">
				<?php esc_html_e( 'Settings', 'ducky-translator' ); ?>
			</a>
		</nav>

		<form method="post" action="" id="ducky-translator-form">
			<?php wp_nonce_field( 'ducky_translator_save', 'ducky_translator_nonce' ); ?>

			<!-- Tab 1: Available Langs -->
			<div id="tab-available-langs" class="tab-content active">
				<div class="ducky-translator-section">
					<h2><?php esc_html_e( 'Primary Language', 'ducky-translator' ); ?></h2>
					<p class="description">
						<?php esc_html_e( 'Select the main language of your website. This is the language from which all translations will be made.', 'ducky-translator' ); ?>
					</p>
					
					<div class="form-field">
						<label for="primary_language"><?php esc_html_e( 'Primary Language', 'ducky-translator' ); ?></label>
						<select id="primary_language" name="primary_language" class="regular-text">
							<?php foreach ( $all_languages as $code => $name ) : ?>
								<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $primary_language, $code ); ?>>
									<?php echo esc_html( $name . ' (' . strtoupper( $code ) . ')' ); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<p class="description">
							<?php esc_html_e( 'The primary language will always be included in the language selector.', 'ducky-translator' ); ?>
						</p>
					</div>
				</div>
				
				<div class="ducky-translator-section" style="margin-top: 40px;">
					<h2><?php esc_html_e( 'Available Languages', 'ducky-translator' ); ?></h2>
					<p class="description">
						<?php esc_html_e( 'Select the languages that will be available for translation on your website.', 'ducky-translator' ); ?>
					</p>
					
					<div class="languages-grid">
						<?php foreach ( $all_languages as $code => $name ) : ?>
							<?php 
							$is_primary = ( $code === $primary_language );
							$is_checked = in_array( $code, $available_languages, true );
							?>
							<label class="language-checkbox <?php echo $is_primary ? 'language-primary' : ''; ?>">
								<input 
									type="checkbox" 
									name="available_languages[]" 
									value="<?php echo esc_attr( $code ); ?>"
									<?php checked( $is_checked || $is_primary ); ?>
									<?php disabled( $is_primary ); ?>
									data-primary="<?php echo $is_primary ? 'true' : 'false'; ?>"
								>
								<span class="language-label">
									<span class="language-flag"><?php echo esc_html( strtoupper( $code ) ); ?></span>
									<span class="language-name">
										<?php echo esc_html( $name ); ?>
										<?php if ( $is_primary ) : ?>
											<span class="primary-badge"><?php esc_html_e( '(Primary)', 'ducky-translator' ); ?></span>
										<?php endif; ?>
									</span>
								</span>
							</label>
						<?php endforeach; ?>
					</div>
				</div>
			</div>

			<!-- Tab 2: License Key -->
			<div id="tab-license" class="tab-content">
				<div class="ducky-translator-section">
					<h2><?php esc_html_e( 'License Key', 'ducky-translator' ); ?></h2>
					<p class="description">
						<?php esc_html_e( 'Enter your license key to activate premium features.', 'ducky-translator' ); ?>
					</p>
					
					<div class="form-field">
						<label for="license_key"><?php esc_html_e( 'License Key', 'ducky-translator' ); ?></label>
						<input 
							type="text" 
							id="license_key" 
							name="license_key" 
							value="<?php echo esc_attr( $license_key ); ?>"
							placeholder="Free License"
							class="regular-text"
						>
					</div>
					
					<div class="form-field">
						<label for="deepl_api_key"><?php esc_html_e( 'DeepL API Key', 'ducky-translator' ); ?></label>
						<input 
							type="text" 
							id="deepl_api_key" 
							name="deepl_api_key" 
							value="<?php echo esc_attr( $deepl_api_key ); ?>"
							placeholder=""
							class="regular-text"
						>
						<p class="description">
							<?php esc_html_e( 'Enter your DeepL API key for translation functionality.', 'ducky-translator' ); ?>
						</p>
					</div>
				</div>
			</div>

			<!-- Tab 3: Settings -->
			<div id="tab-settings" class="tab-content">
				<div class="ducky-translator-section">
					<h2><?php esc_html_e( 'Display Settings', 'ducky-translator' ); ?></h2>
					<p class="description">
						<?php esc_html_e( 'Choose how the language selector should be displayed on your website.', 'ducky-translator' ); ?>
					</p>
					
					<div class="form-field">
						<label><?php esc_html_e( 'Display Show', 'ducky-translator' ); ?></label>
						<div class="radio-group">
							<label class="radio-option">
								<input 
									type="radio" 
									name="display_show" 
									value="flags_text"
									<?php checked( $display_show, 'flags_text' ); ?>
								>
								<span class="radio-label">
									<span class="radio-icon">🏳️</span>
									<?php esc_html_e( 'Flags + Text', 'ducky-translator' ); ?>
								</span>
							</label>
							
							<label class="radio-option">
								<input 
									type="radio" 
									name="display_show" 
									value="flags"
									<?php checked( $display_show, 'flags' ); ?>
								>
								<span class="radio-label">
									<span class="radio-icon">🏳️</span>
									<?php esc_html_e( 'Flags', 'ducky-translator' ); ?>
								</span>
							</label>
							
							<label class="radio-option">
								<input 
									type="radio" 
									name="display_show" 
									value="text"
									<?php checked( $display_show, 'text' ); ?>
								>
								<span class="radio-label">
									<span class="radio-icon">📝</span>
									<?php esc_html_e( 'Text', 'ducky-translator' ); ?>
								</span>
							</label>
						</div>
					</div>
				</div>
			</div>

			<p class="submit">
				<input type="submit" name="ducky_translator_save" class="button button-primary" value="<?php esc_attr_e( 'Save Changes', 'ducky-translator' ); ?>">
			</p>
		</form>
		
		<!-- Separate form for API test -->
		<form method="post" action="" style="margin-top: 20px;">
			<?php wp_nonce_field( 'ducky_translator_save', 'ducky_translator_nonce' ); ?>
			<p>
				<input type="submit" name="test_api_connection" class="button button-secondary" value="<?php esc_attr_e( 'Test API Connection', 'ducky-translator' ); ?>">
				<span class="description" style="margin-left: 10px;"><?php esc_html_e( 'Test if DeepL API is working correctly.', 'ducky-translator' ); ?></span>
			</p>
		</form>
		</form>
	</div>
</div>


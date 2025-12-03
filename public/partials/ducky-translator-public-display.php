<?php
/**
 * Provide a public-facing view for the plugin
 *
 * @package    Ducky_Translator
 * @subpackage Ducky_Translator/public/partials
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

// Filter available languages to only show selected ones
$filtered_languages = array();
foreach ( $available_languages as $lang_code ) {
	if ( isset( $all_languages[ $lang_code ] ) ) {
		$filtered_languages[ $lang_code ] = $all_languages[ $lang_code ];
	}
}

// Determine display mode classes
$display_class = 'ducky-lang-display-' . esc_attr( $display_show );
?>

<div id="ducky-translator-selector" class="ducky-translator-selector <?php echo esc_attr( $display_class ); ?>" data-display-mode="<?php echo esc_attr( $display_show ); ?>">
	<div class="ducky-translator-current">
		<?php
		$current_lang_name = isset( $filtered_languages[ $current_language ] ) ? $filtered_languages[ $current_language ] : ( isset( $all_languages[ $current_language ] ) ? $all_languages[ $current_language ] : 'English' );
		?>
		<button class="ducky-translator-toggle" type="button" aria-label="<?php esc_attr_e( 'Select Language', 'ducky-translator' ); ?>">
			<?php if ( 'text' !== $display_show ) : ?>
				<span class="ducky-lang-flag" data-lang="<?php echo esc_attr( $current_language ); ?>">
					<?php echo esc_html( strtoupper( $current_language ) ); ?>
				</span>
			<?php endif; ?>
			<?php if ( 'flags' !== $display_show ) : ?>
				<span class="ducky-lang-name"><?php echo esc_html( $current_lang_name ); ?></span>
			<?php endif; ?>
			<span class="ducky-lang-arrow">▼</span>
		</button>
	</div>
	
	<div class="ducky-translator-dropdown" style="display: none;">
		<ul class="ducky-translator-languages">
			<?php foreach ( $filtered_languages as $lang_code => $lang_name ) : ?>
				<li class="ducky-lang-item <?php echo ( $current_language === $lang_code ) ? 'active' : ''; ?>" data-lang="<?php echo esc_attr( $lang_code ); ?>">
					<a href="#" class="ducky-lang-link" data-lang="<?php echo esc_attr( $lang_code ); ?>">
						<?php if ( 'text' !== $display_show ) : ?>
							<span class="ducky-lang-flag" data-lang="<?php echo esc_attr( $lang_code ); ?>">
								<?php echo esc_html( strtoupper( $lang_code ) ); ?>
							</span>
						<?php endif; ?>
						<?php if ( 'flags' !== $display_show ) : ?>
							<span class="ducky-lang-name"><?php echo esc_html( $lang_name ); ?></span>
						<?php endif; ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</div>


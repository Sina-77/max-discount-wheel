<?php
/**
 * Front-end wheel markup.
 *
 * @package MaxDiscountWheel
 *
 * @var array<string,mixed> $settings Plugin settings.
 */

defined( 'ABSPATH' ) || exit;

if ( ! isset( $settings ) || ! is_array( $settings ) ) {
	return;
}

$mdwheel_trigger = (string) $settings['trigger'];
$mdwheel_classes = 'mdwheel mdwheel--' . sanitize_html_class( $mdwheel_trigger );
?>
<div id="mdwheel" class="<?php echo esc_attr( $mdwheel_classes ); ?>" data-trigger="<?php echo esc_attr( $mdwheel_trigger ); ?>"
	style="--mdw-primary:<?php echo esc_attr( $settings['color_primary'] ); ?>;--mdw-accent:<?php echo esc_attr( $settings['color_accent'] ); ?>;--mdw-text:<?php echo esc_attr( $settings['color_text'] ); ?>;--mdw-overlay:<?php echo esc_attr( (string) ( (int) $settings['overlay_opacity'] / 100 ) ); ?>;">

	<?php if ( 'button' === $mdwheel_trigger ) : ?>
		<button type="button" class="mdwheel-float" aria-haspopup="dialog" aria-controls="mdwheel-modal">
			<svg class="mdwheel-float-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
				<circle cx="12" cy="12" r="9"></circle>
				<path d="M12 3v9l6.4 6.4"></path>
			</svg>
			<span><?php echo esc_html( $settings['title'] ); ?></span>
		</button>
	<?php endif; ?>

	<div class="mdwheel-overlay" aria-hidden="true"></div>

	<div id="mdwheel-modal" class="mdwheel-modal" role="dialog" aria-modal="true" aria-labelledby="mdwheel-title" aria-describedby="mdwheel-desc" hidden>
		<div class="mdwheel-panel">
			<button type="button" class="mdwheel-close" aria-label="<?php esc_attr_e( 'بستن', 'max-discount-wheel' ); ?>">
				<span aria-hidden="true">&times;</span>
			</button>

			<?php if ( ! empty( $settings['logo_url'] ) ) : ?>
				<img class="mdwheel-logo" src="<?php echo esc_url( $settings['logo_url'] ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" loading="lazy" decoding="async" />
			<?php endif; ?>

			<h2 id="mdwheel-title" class="mdwheel-title"><?php echo esc_html( $settings['title'] ); ?></h2>
			<div id="mdwheel-desc" class="mdwheel-desc"><?php echo wp_kses_post( $settings['description'] ); ?></div>

			<div class="mdwheel-stage">
				<div class="mdwheel-pointer" aria-hidden="true">
					<svg viewBox="0 0 32 44" focusable="false">
						<path d="M16 44 1 16a16 16 0 1 1 30 0z"></path>
					</svg>
				</div>
				<canvas id="mdwheel-canvas" class="mdwheel-canvas" width="640" height="640" role="img" aria-label="<?php esc_attr_e( 'گردونه جایزه', 'max-discount-wheel' ); ?>"></canvas>
			</div>

			<ul class="screen-reader-text mdwheel-legend">
				<?php foreach ( $settings['sections'] as $mdwheel_section ) : ?>
					<li><?php echo esc_html( $mdwheel_section['label'] ); ?></li>
				<?php endforeach; ?>
			</ul>

			<form id="mdwheel-form" class="mdwheel-form" novalidate>
				<label class="mdwheel-label" for="mdwheel-email"><?php esc_html_e( 'آدرس ایمیل', 'max-discount-wheel' ); ?></label>
				<input id="mdwheel-email" class="mdwheel-email" type="email" name="email" required autocomplete="email" placeholder="<?php esc_attr_e( 'you@example.com', 'max-discount-wheel' ); ?>" aria-describedby="mdwheel-privacy" />
				<div class="mdwheel-honeypot" aria-hidden="true">
					<label for="mdwheel-hp"><?php esc_html_e( 'این فیلد را خالی بگذارید', 'max-discount-wheel' ); ?></label>
					<input id="mdwheel-hp" type="text" name="mdwheel_hp" value="" tabindex="-1" autocomplete="off" />
				</div>
				<button type="submit" class="mdwheel-submit"><?php echo esc_html( $settings['button_text'] ); ?></button>
				<?php if ( ! empty( $settings['email_note'] ) ) : ?>
					<p id="mdwheel-privacy" class="mdwheel-privacy"><?php echo esc_html( $settings['email_note'] ); ?></p>
				<?php endif; ?>
			</form>

			<div class="mdwheel-result" aria-live="polite" hidden>
				<p class="mdwheel-result-message"></p>
				<div class="mdwheel-coupon" hidden>
					<span class="mdwheel-coupon-label"><?php esc_html_e( 'کد کوپن شما', 'max-discount-wheel' ); ?></span>
					<span class="mdwheel-coupon-code"></span>
					<button type="button" class="mdwheel-copy"><?php esc_html_e( 'کپی کد', 'max-discount-wheel' ); ?></button>
				</div>
				<p class="mdwheel-expiry"></p>
				<p class="mdwheel-email-note"></p>
			</div>

			<p class="mdwheel-error" role="alert"></p>
		</div>
	</div>
</div>

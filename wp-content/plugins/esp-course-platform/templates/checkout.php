<?php
/**
 * Checkout. Override: your-theme/course-platform/checkout.php
 *
 * @package ESP\CoursePlatform
 * @var array $vars
 */

use ESP\CoursePlatform\Billing\Tax;
use ESP\CoursePlatform\Support\Dates;
use ESP\CoursePlatform\Support\Money;
use ESP\CoursePlatform\Support\Settings;

defined( 'ABSPATH' ) || exit;

$p   = $vars['package'];
$b   = $vars['billing'];
$q   = $vars['quote'];
$cur = $p['currency'];
$req = (bool) Settings::get( 'tax.require_billing_address' );
$field = static function ( $key, $label, $type = 'text', $required = false, $auto = '', $full = false, $placeholder = '' ) use ( $b ) {
	printf(
		'<p class="espcp-field espcp-field--%1$s%8$s"><label for="espcp-b-%1$s">%2$s%3$s</label><input id="espcp-b-%1$s" name="billing[%1$s]" type="%4$s" value="%5$s" %6$s %7$s%9$s></p>',
		esc_attr( $key ),
		esc_html( $label ),
		$required ? ' <span aria-hidden="true">*</span>' : '',
		esc_attr( $type ),
		esc_attr( $b[ $key ] ?? '' ),
		$required ? 'required aria-required="true"' : '',
		$auto ? 'autocomplete="' . esc_attr( $auto ) . '"' : '',
		$full ? ' espcp-field--full' : '',
		$placeholder ? ' placeholder="' . esc_attr( $placeholder ) . '"' : ''
	);
};
?>
<div class="espcp espcp-checkout espcp-wide">
	<?php if ( $vars['sandbox'] ) : ?>
		<p class="espcp-alert espcp-alert--info"><?php esc_html_e( 'Test mode: PayPal sandbox. No real money is taken.', 'esp-course-platform' ); ?></p>
	<?php endif; ?>
	<div class="espcp-checkout__grid">
		<form class="espcp-panel" id="espcp-billing" novalidate>
			<h2 class="espcp-h3"><?php esc_html_e( 'Billing details', 'esp-course-platform' ); ?></h2>
			<p class="espcp-hint espcp-checkout__intro"><?php esc_html_e( 'These details appear on your invoice and decide the tax that applies. Fields marked * are required.', 'esp-course-platform' ); ?></p>
			<fieldset class="espcp-fieldset">
				<legend><?php esc_html_e( 'Contact', 'esp-course-platform' ); ?></legend>
				<div class="espcp-fields">
					<?php
					$field( 'name', __( 'Full name', 'esp-course-platform' ), 'text', true, 'name' );
					$field( 'email', __( 'Email', 'esp-course-platform' ), 'email', true, 'email' );
					?>
				</div>
				<p class="espcp-hint espcp-fieldset__hint"><?php esc_html_e( 'Your invoice and receipt are sent to this email.', 'esp-course-platform' ); ?></p>
			</fieldset>

			<fieldset class="espcp-fieldset">
				<legend><?php esc_html_e( 'Billing address', 'esp-course-platform' ); ?></legend>
				<div class="espcp-fields">
					<?php
					$field( 'address1', __( 'Street address', 'esp-course-platform' ), 'text', $req, 'address-line1', true, __( 'House number and street name', 'esp-course-platform' ) );
					$field( 'address2', __( 'Apartment, suite, etc. (optional)', 'esp-course-platform' ), 'text', false, 'address-line2', true );
					$field( 'city', __( 'City', 'esp-course-platform' ), 'text', $req, 'address-level2' );
					$field( 'postcode', __( 'Postcode / ZIP', 'esp-course-platform' ), 'text', $req, 'postal-code' );
					$selected_country = ! empty( $b['country'] ) ? strtoupper( (string) $b['country'] ) : 'BG';
					$selected_region  = isset( $b['region'] ) && '' !== trim( (string) $b['region'] )
						? (string) $b['region']
						: ( 'BG' === $selected_country ? 'Sofia District' : '' );
					$bg_districts     = array(
						'Blagoevgrad', 'Burgas', 'Dobrich', 'Gabrovo', 'Haskovo', 'Kardzhali', 'Kyustendil',
						'Lovech', 'Montana', 'Pazardzhik', 'Pernik', 'Pleven', 'Plovdiv', 'Razgrad', 'Ruse',
						'Shumen', 'Silistra', 'Sliven', 'Smolyan', 'Sofia City', 'Sofia District', 'Stara Zagora',
						'Targovishte', 'Varna', 'Veliko Tarnovo', 'Vidin', 'Vratsa', 'Yambol',
					);
					$region_options   = $bg_districts;
					if ( '' !== $selected_region && ! in_array( $selected_region, $region_options, true ) ) {
						array_unshift( $region_options, $selected_region );
					}
					?>
					<p class="espcp-field espcp-field--region">
						<label for="espcp-b-region"><?php esc_html_e( 'State / province', 'esp-course-platform' ); ?></label>
						<select id="espcp-b-region" name="billing[region]" autocomplete="address-level1">
							<option value=""><?php esc_html_e( 'Select or type state / province…', 'esp-course-platform' ); ?></option>
							<?php foreach ( $region_options as $reg ) : ?>
								<option value="<?php echo esc_attr( $reg ); ?>" <?php selected( $selected_region, $reg ); ?>><?php echo esc_html( $reg ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
					<p class="espcp-field espcp-field--country">
						<label for="espcp-b-country"><?php esc_html_e( 'Country', 'esp-course-platform' ); ?> <span aria-hidden="true">*</span></label>
						<select id="espcp-b-country" name="billing[country]" required aria-required="true" autocomplete="country">
							<option value=""><?php esc_html_e( 'Choose your country…', 'esp-course-platform' ); ?></option>
							<?php foreach ( $vars['countries'] as $code => $name ) : ?>
								<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $selected_country, $code ); ?>><?php echo esc_html( $name ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
				</div>
			</fieldset>
			<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.min.css">
			<style>
				.espcp-field .ts-control { min-height: 44px; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 15px; align-items: center; }
				.espcp-field .ts-dropdown { border-radius: 8px; border-color: #cbd5e1; font-size: 15px; z-index: 50; }
			</style>
			<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
			<script>
			(function () {
				function initSearchSelects() {
					if (typeof TomSelect === 'undefined') return;
					var countryEl = document.getElementById('espcp-b-country');
					var regionEl  = document.getElementById('espcp-b-region');
					var regionTS  = null;
					if (regionEl && !regionEl.tomselect) {
						regionTS = new TomSelect(regionEl, {
							create: true,
							sortField: { field: 'text', direction: 'asc' },
							placeholder: 'Select or type state / province…',
							onChange: function () {
								regionEl.dispatchEvent(new Event('change', { bubbles: true }));
							}
						});
					}
					if (countryEl && !countryEl.tomselect) {
						new TomSelect(countryEl, {
							sortField: { field: 'text', direction: 'asc' },
							placeholder: 'Choose your country…',
							onChange: function (val) {
								countryEl.dispatchEvent(new Event('change', { bubbles: true }));
								if (regionTS && val === 'BG' && !regionTS.getValue()) {
									regionTS.setValue('Sofia District', false);
								}
							}
						});
					}
				}
				if (document.readyState === 'loading') {
					document.addEventListener('DOMContentLoaded', initSearchSelects);
				} else {
					initSearchSelects();
				}
			})();
			</script>

			<fieldset class="espcp-fieldset">
				<legend><?php esc_html_e( 'Business purchase', 'esp-course-platform' ); ?> <span class="espcp-optional"><?php esc_html_e( 'optional', 'esp-course-platform' ); ?></span></legend>
				<div class="espcp-fields">
					<?php
					$field( 'company', __( 'Company name', 'esp-course-platform' ), 'text', false, 'organization' );
					$field( 'tax_id', __( 'VAT / tax ID', 'esp-course-platform' ), 'text', false );
					?>
				</div>
				<p class="espcp-hint espcp-fieldset__hint"><?php esc_html_e( 'Shown on your invoice. A valid EU VAT number can change the tax applied.', 'esp-course-platform' ); ?></p>
			</fieldset>
		</form>

		<aside class="espcp-panel espcp-summary" aria-live="polite">
			<h2 class="espcp-h3"><?php esc_html_e( 'Order summary', 'esp-course-platform' ); ?></h2>
			<p class="espcp-summary__title"><?php echo esc_html( $p['title'] ); ?></p>
			<p class="espcp-meta">
				<?php echo esc_html( Dates::label( (int) $p['duration_value'], $p['duration_unit'] ) ); ?> ·
				<?php
				/* translators: %d: videos. */
				echo esc_html( sprintf( _n( '%d video', '%d videos', count( $vars['videos'] ), 'esp-course-platform' ), count( $vars['videos'] ) ) );
				?>
			</p>
			<?php if ( $vars['renewal'] ) : ?>
				<p class="espcp-status espcp-status--ok">
					<?php
					/* translators: %s: date. */
					echo esc_html( sprintf( __( 'You already have access until %s. This purchase extends it from that date.', 'esp-course-platform' ), Dates::display( $vars['renewal'] ) ) );
					?>
				</p>
			<?php endif; ?>
			<dl class="espcp-totals" id="espcp-totals">
				<div><dt><?php esc_html_e( 'Price', 'esp-course-platform' ); ?></dt><dd><?php echo esc_html( Money::format( (int) $p['charge_minor'], $cur ) ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Subtotal (before tax)', 'esp-course-platform' ); ?></dt><dd data-k="subtotal"><?php echo esc_html( Money::format( $q['taxable_minor'], $cur ) ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Tax', 'esp-course-platform' ); ?></dt><dd data-k="tax"><?php echo esc_html( Money::format( $q['tax_minor'], $cur ) ); ?></dd></div>
				<div class="espcp-totals__grand"><dt><?php esc_html_e( 'Total', 'esp-course-platform' ); ?></dt><dd data-k="total"><?php echo esc_html( Money::format( $q['total_minor'], $cur ) ); ?></dd></div>
			</dl>
			<ul class="espcp-taxlines" id="espcp-taxlines">
				<?php foreach ( $q['components'] as $c ) : ?>
					<li><?php echo esc_html( $c['label'] . ' ' . Tax::rate_label( $c['rate_ppm'] ) . ': ' . Money::format( $c['tax_minor'], $cur ) ); ?></li>
				<?php endforeach; ?>
				<?php foreach ( $q['notes'] as $n ) : ?><li><?php echo esc_html( $n ); ?></li><?php endforeach; ?>
			</ul>
			<p class="espcp-hint"><?php esc_html_e( 'Tax is confirmed on our server when you pay. Access starts as soon as the payment is confirmed.', 'esp-course-platform' ); ?></p>

			<div class="espcp-msg" id="espcp-msg" role="alert" hidden></div>
			<?php if ( $vars['paypal_ok'] ) : ?>
				<div id="espcp-paypal" class="espcp-paypal"></div>
				<p class="espcp-hint"><?php esc_html_e( 'Pay securely with PayPal.', 'esp-course-platform' ); ?></p>
			<?php else : ?>
				<p class="espcp-alert"><?php esc_html_e( 'Online payment is not available yet. Please contact us.', 'esp-course-platform' ); ?></p>
			<?php endif; ?>
		</aside>
	</div>
</div>

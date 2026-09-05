<?php
/**
 * Currency and exchange rate settings.
 *
 * @package WPDMPP\Admin\Settings
 * @since   7.2.0
 */

use WPDMPP\Core\CurrencyService;
use WPDMPP\Currency\ExchangeRateService;
use WPDMPP\Currency\Providers\ManualRateProvider;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$settings   = get_option( '_wpdmpp_settings' );
$currencies = CurrencyService::getInstance()->getCurrencies();
$rateSvc    = ExchangeRateService::getInstance();
$health     = $rateSvc->getHealth();
$providers  = $rateSvc->getProviders();

$baseCurrency  = wpdmpp_base_currency_code();
$activeProvider = (string) ( $settings['rate_provider'] ?? ManualRateProvider::ID );
$maxAge        = $rateSvc->getMaxAgeHours();
$lastError     = get_option( '__wpdmpp_rates_last_error', '' );
$legacyForeign = method_exists( '\WPDMPP_INSTALLER', 'countLegacyForeignOrders' )
	? \WPDMPP_INSTALLER::countLegacyForeignOrders()
	: 0;
?>

<style>
	.wpdmpp-cur-health { display: flex; flex-wrap: wrap; gap: 12px; margin-bottom: 20px; }
	.wpdmpp-cur-health__item { flex: 1 1 170px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px 16px; }
	.wpdmpp-cur-health__label { font-size: 11px; letter-spacing: .06em; text-transform: uppercase; color: #64748b; font-weight: 600; }
	.wpdmpp-cur-health__value { font-size: 18px; font-weight: 700; color: #1e293b; margin-top: 4px; word-break: break-word; }
	.wpdmpp-cur-health__item--warn { background: #fffbeb; border-color: #fcd34d; }
	.wpdmpp-cur-health__item--warn .wpdmpp-cur-health__value { color: #b45309; }
	.wpdmpp-cur-rates { width: 100%; border-collapse: collapse; margin-top: 8px; }
	.wpdmpp-cur-rates th { text-align: left; font-size: 11px; letter-spacing: .06em; text-transform: uppercase; color: #64748b; border-bottom: 1px solid #e2e8f0; padding: 8px 10px; }
	.wpdmpp-cur-rates td { padding: 9px 10px; border-bottom: 1px solid #f1f5f9; font-size: 13px; }
	.wpdmpp-cur-rates td.num { text-align: right; font-variant-numeric: tabular-nums; }
	.wpdmpp-cur-empty { padding: 22px; text-align: center; color: #94a3b8; font-size: 13px; }
</style>

<div class="panel panel-default">
	<div class="panel-heading"><?php esc_html_e( 'Currency', 'wpdm-premium-packages' ); ?></div>
	<div class="panel-body">

		<div class="row">
			<div class="col-md-6 form-group">
				<label><?php esc_html_e( 'Store currency', 'wpdm-premium-packages' ); ?></label>
				<select name="_wpdmpp_settings[currency]" class="form-control">
					<?php foreach ( $currencies as $code => $c ) : ?>
						<option value="<?php echo esc_attr( $code ); ?>" <?php selected( ( $settings['currency'] ?? 'USD' ), $code ); ?>>
							<?php echo esc_html( $code . ' — ' . ( $c['name'] ?? $code ) ); ?>
						</option>
					<?php endforeach; ?>
				</select>
				<span class="help-block"><?php esc_html_e( 'The currency prices are entered and charged in.', 'wpdm-premium-packages' ); ?></span>
			</div>

			<div class="col-md-6 form-group">
				<label><?php esc_html_e( 'Reporting currency', 'wpdm-premium-packages' ); ?></label>
				<select name="_wpdmpp_settings[base_currency]" class="form-control">
					<option value=""><?php esc_html_e( 'Same as store currency', 'wpdm-premium-packages' ); ?></option>
					<?php foreach ( $currencies as $code => $c ) : ?>
						<option value="<?php echo esc_attr( $code ); ?>" <?php selected( ( $settings['base_currency'] ?? '' ), $code ); ?>>
							<?php echo esc_html( $code . ' — ' . ( $c['name'] ?? $code ) ); ?>
						</option>
					<?php endforeach; ?>
				</select>
				<span class="help-block"><?php esc_html_e( 'Every sales report is converted to this currency so totals across currencies can be added. Changing it does not alter what customers were charged.', 'wpdm-premium-packages' ); ?></span>
			</div>
		</div>

		<hr/>

		<div class="row">
			<div class="col-md-12 form-group">
				<label>
					<input type="hidden" name="_wpdmpp_settings[multicurrency_enabled]" value="0"/>
					<input type="checkbox" name="_wpdmpp_settings[multicurrency_enabled]" value="1"
						<?php checked( (int) ( $settings['multicurrency_enabled'] ?? 0 ), 1 ); ?> />
					<?php esc_html_e( 'Let shoppers choose their currency', 'wpdm-premium-packages' ); ?>
				</label>
				<span class="help-block">
					<?php esc_html_e( 'Prices are shown and charged in the currency the shopper picks. Switching is disabled automatically whenever rates are stale, so a price is never quoted from an out-of-date rate.', 'wpdm-premium-packages' ); ?>
				</span>
			</div>
		</div>

		<div class="row">
			<div class="col-md-12 form-group">
				<label><?php esc_html_e( 'Currencies offered', 'wpdm-premium-packages' ); ?></label>
				<?php
				$enabledCurrencies = get_wpdmpp_option( 'enabled_currencies', [] );
				$enabledCurrencies = is_array( $enabledCurrencies ) ? array_map( 'strtoupper', $enabledCurrencies ) : [];
				$gatewaySupported  = \WPDMPP\Currency\PresentmentService::getInstance()->getGatewaySupportedCurrencies();
				?>
				<select name="_wpdmpp_settings[enabled_currencies][]" class="form-control" multiple size="8">
					<?php foreach ( $currencies as $code => $c ) : ?>
						<?php
						if ( $code === $baseCurrency ) {
							continue;
						}
						$unsupported = ! empty( $gatewaySupported ) && ! in_array( $code, $gatewaySupported, true );
						?>
						<option value="<?php echo esc_attr( $code ); ?>"
							<?php selected( in_array( $code, $enabledCurrencies, true ) ); ?>
							<?php disabled( $unsupported ); ?>>
							<?php
							echo esc_html( $code . ' — ' . ( $c['name'] ?? $code ) );
							if ( $unsupported ) {
								echo esc_html__( '  (no enabled gateway accepts this)', 'wpdm-premium-packages' );
							}
							?>
						</option>
					<?php endforeach; ?>
				</select>
				<span class="help-block">
					<?php esc_html_e( 'The store currency is always offered. A currency only appears to shoppers once it also has a usable exchange rate; currencies no enabled payment gateway accepts cannot be selected, because checkout would fail at the final step.', 'wpdm-premium-packages' ); ?>
				</span>
			</div>
		</div>

	</div>
</div>

<div class="panel panel-default">
	<div class="panel-heading"><?php esc_html_e( 'Exchange rates', 'wpdm-premium-packages' ); ?></div>
	<div class="panel-body">

		<div class="wpdmpp-cur-health">
			<div class="wpdmpp-cur-health__item">
				<div class="wpdmpp-cur-health__label"><?php esc_html_e( 'Reporting in', 'wpdm-premium-packages' ); ?></div>
				<div class="wpdmpp-cur-health__value"><?php echo esc_html( $baseCurrency ); ?></div>
			</div>
			<div class="wpdmpp-cur-health__item<?php echo $health['stale'] ? ' wpdmpp-cur-health__item--warn' : ''; ?>">
				<div class="wpdmpp-cur-health__label"><?php esc_html_e( 'Rates updated', 'wpdm-premium-packages' ); ?></div>
				<div class="wpdmpp-cur-health__value"><?php echo esc_html( $health['age_human'] ); ?></div>
			</div>
			<div class="wpdmpp-cur-health__item">
				<div class="wpdmpp-cur-health__label"><?php esc_html_e( 'Pairs stored', 'wpdm-premium-packages' ); ?></div>
				<div class="wpdmpp-cur-health__value"><?php echo (int) $health['pairs']; ?></div>
			</div>
			<div class="wpdmpp-cur-health__item">
				<div class="wpdmpp-cur-health__label"><?php esc_html_e( 'Source', 'wpdm-premium-packages' ); ?></div>
				<div class="wpdmpp-cur-health__value"><?php echo esc_html( $health['provider'] !== '' ? $health['provider'] : '—' ); ?></div>
			</div>
		</div>

		<?php if ( $lastError !== '' ) : ?>
			<div class="alert alert-warning">
				<strong><?php esc_html_e( 'Last refresh failed:', 'wpdm-premium-packages' ); ?></strong>
				<?php echo esc_html( $lastError ); ?>
			</div>
		<?php endif; ?>

		<?php if ( $legacyForeign > 0 ) : ?>
			<div class="alert alert-warning">
				<?php
				printf(
					/* translators: 1: order count, 2: reporting currency */
					esc_html( _n(
						'%1$d order was taken in a currency other than %2$s before rates were recorded. It is counted at face value in reports until a rate is entered for its currency below.',
						'%1$d orders were taken in a currency other than %2$s before rates were recorded. They are counted at face value in reports until rates are entered for their currencies below.',
						$legacyForeign,
						'wpdm-premium-packages'
					) ),
					(int) $legacyForeign,
					esc_html( $baseCurrency )
				);
				?>
			</div>
		<?php endif; ?>

		<div class="row">
			<div class="col-md-6 form-group">
				<label><?php esc_html_e( 'Rate source', 'wpdm-premium-packages' ); ?></label>
				<select name="_wpdmpp_settings[rate_provider]" class="form-control">
					<?php foreach ( $providers as $id => $provider ) : ?>
						<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $activeProvider, $id ); ?>>
							<?php echo esc_html( $provider->getTitle() ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="col-md-3 form-group">
				<label><?php esc_html_e( 'API key', 'wpdm-premium-packages' ); ?></label>
				<input type="password" class="form-control" name="_wpdmpp_settings[rate_provider_key]"
				       value="<?php echo esc_attr( $settings['rate_provider_key'] ?? '' ); ?>"
				       autocomplete="off" />
			</div>
			<div class="col-md-3 form-group">
				<label><?php esc_html_e( 'Treat rates as stale after', 'wpdm-premium-packages' ); ?></label>
				<div class="input-group">
					<input type="number" min="1" class="form-control" name="_wpdmpp_settings[rate_max_age_hours]"
					       value="<?php echo esc_attr( $maxAge ); ?>" />
					<span class="input-group-addon"><?php esc_html_e( 'hours', 'wpdm-premium-packages' ); ?></span>
				</div>
			</div>
		</div>

		<p>
			<button type="button" class="btn btn-secondary" id="wpdmpp-refresh-rates">
				<?php esc_html_e( 'Refresh rates now', 'wpdm-premium-packages' ); ?>
			</button>
			<span id="wpdmpp-refresh-rates-msg" style="margin-left:10px;color:#64748b;"></span>
		</p>

		<h4><?php esc_html_e( 'Current rates', 'wpdm-premium-packages' ); ?></h4>
		<?php $latest = $rateSvc->getLatestRates(); ?>
		<?php if ( empty( $latest ) ) : ?>
			<div class="wpdmpp-cur-empty">
				<?php esc_html_e( 'No rates stored yet. Refresh from a provider, or enter one manually below.', 'wpdm-premium-packages' ); ?>
			</div>
		<?php else : ?>
			<div style="overflow-x:auto;">
				<table class="wpdmpp-cur-rates">
					<thead>
					<tr>
						<th><?php esc_html_e( 'Pair', 'wpdm-premium-packages' ); ?></th>
						<th style="text-align:right"><?php esc_html_e( 'Rate', 'wpdm-premium-packages' ); ?></th>
						<th><?php esc_html_e( 'Source', 'wpdm-premium-packages' ); ?></th>
						<th><?php esc_html_e( 'Fetched', 'wpdm-premium-packages' ); ?></th>
					</tr>
					</thead>
					<tbody>
					<?php foreach ( $latest as $row ) : ?>
						<tr>
							<td><?php echo esc_html( $row->base_currency . ' → ' . $row->quote_currency ); ?></td>
							<td class="num"><?php echo esc_html( rtrim( rtrim( number_format( (float) $row->rate, 6, '.', '' ), '0' ), '.' ) ); ?></td>
							<td><?php echo esc_html( $row->provider !== '' ? $row->provider : '—' ); ?></td>
							<td><?php echo esc_html( human_time_diff( (int) $row->fetched_at, time() ) . ' ' . __( 'ago', 'wpdm-premium-packages' ) ); ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>

		<h4 style="margin-top:24px;"><?php esc_html_e( 'Manual rate', 'wpdm-premium-packages' ); ?></h4>
		<p class="help-block">
			<?php
			printf(
				/* translators: %s: reporting currency code */
				esc_html__( 'Overrides whatever a provider supplies. Enter how many units of the quote currency one %s buys.', 'wpdm-premium-packages' ),
				esc_html( $baseCurrency )
			);
			?>
		</p>
		<div class="row">
			<div class="col-md-4 form-group">
				<label><?php esc_html_e( 'Quote currency', 'wpdm-premium-packages' ); ?></label>
				<select id="wpdmpp-manual-quote" class="form-control">
					<?php foreach ( $currencies as $code => $c ) : ?>
						<?php if ( $code === $baseCurrency ) { continue; } ?>
						<option value="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( $code ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="col-md-4 form-group">
				<label><?php esc_html_e( 'Rate', 'wpdm-premium-packages' ); ?></label>
				<input type="number" step="0.000001" min="0" id="wpdmpp-manual-rate" class="form-control" placeholder="1.085000" />
			</div>
			<div class="col-md-4 form-group" style="padding-top:26px;">
				<button type="button" class="btn btn-secondary" id="wpdmpp-save-manual-rate">
					<?php esc_html_e( 'Save rate', 'wpdm-premium-packages' ); ?>
				</button>
				<span id="wpdmpp-manual-rate-msg" style="margin-left:8px;color:#64748b;"></span>
			</div>
		</div>

	</div>
</div>

<script>
	jQuery(function ($) {
		var nonce = <?php echo wp_json_encode( wp_create_nonce( 'wpdmpp_rates' ) ); ?>;

		$('#wpdmpp-refresh-rates').on('click', function () {
			var $btn = $(this), $msg = $('#wpdmpp-refresh-rates-msg');
			$btn.prop('disabled', true);
			$msg.text(<?php echo wp_json_encode( __( 'Refreshing…', 'wpdm-premium-packages' ) ); ?>);

			$.post(ajaxurl, { action: 'wpdmpp_refresh_rates', _wpnonce: nonce }, function (res) {
				$msg.text(res && res.data ? res.data.message : '');
				if (res && res.success) { setTimeout(function () { location.reload(); }, 700); }
			}).fail(function () {
				$msg.text(<?php echo wp_json_encode( __( 'The request failed.', 'wpdm-premium-packages' ) ); ?>);
			}).always(function () {
				$btn.prop('disabled', false);
			});
		});

		$('#wpdmpp-save-manual-rate').on('click', function () {
			var $btn = $(this), $msg = $('#wpdmpp-manual-rate-msg');
			$btn.prop('disabled', true);

			$.post(ajaxurl, {
				action: 'wpdmpp_save_manual_rate',
				_wpnonce: nonce,
				quote: $('#wpdmpp-manual-quote').val(),
				rate: $('#wpdmpp-manual-rate').val()
			}, function (res) {
				$msg.text(res && res.data ? res.data.message : '');
				if (res && res.success) { setTimeout(function () { location.reload(); }, 700); }
			}).fail(function () {
				$msg.text(<?php echo wp_json_encode( __( 'The request failed.', 'wpdm-premium-packages' ) ); ?>);
			}).always(function () {
				$btn.prop('disabled', false);
			});
		});
	});
</script>

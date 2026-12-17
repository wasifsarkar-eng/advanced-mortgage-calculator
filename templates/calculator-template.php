<?php
/**
 * Frontend calculator template.
 *
 * @package AdvancedMortgageCalculator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$labels  = $settings['labels'];
$general = $settings['general'];
$styling = $settings['styling'];
?>
<div
	class="amc-calculator"
	id="<?php echo esc_attr( $instance_id ); ?>"
	data-instance="<?php echo esc_attr( $instance_id ); ?>"
	data-calculator="mortgage"
	data-settings="<?php echo esc_attr( wp_json_encode( $settings ) ); ?>"
	data-loan-terms="<?php echo esc_attr( wp_json_encode( $loan_terms ) ); ?>"
	style="<?php
	echo esc_attr(
		sprintf(
			'--amc-primary:%1$s;--amc-secondary:%2$s;--amc-surface:%3$s;--amc-button:%4$s;--amc-button-text:%5$s;--amc-radius:%6$s;--amc-shadow:%7$s;--amc-font-size:%8$s;--amc-max-width:%9$s;',
			$styling['primary_color'],
			$styling['secondary_color'],
			$styling['background_color'],
			$styling['button_color'],
			$styling['button_text_color'],
			$styling['border_radius'],
			$styling['card_shadow'],
			$styling['font_size'],
			$styling['calculator_width']
		)
	);
	?>
	"
>
	<?php if ( ! empty( $styling['custom_css'] ) ) : ?>
		<style><?php echo esc_html( $styling['custom_css'] ); ?></style>
	<?php endif; ?>

	<div class="amc-shell">
		<div class="amc-header">
			<div>
				<h2><?php echo esc_html( $labels['calculator_title'] ); ?></h2>
				<p><?php echo esc_html( $labels['results_disclaimer'] ); ?></p>
			</div>
			<button type="button" class="amc-reset-button"><?php echo esc_html( $labels['reset_button'] ); ?></button>
		</div>

		<div class="amc-grid">
			<section class="amc-panel amc-input-panel" aria-labelledby="<?php echo esc_attr( $instance_id ); ?>-inputs">
				<h3 id="<?php echo esc_attr( $instance_id ); ?>-inputs"><?php echo esc_html( $labels['loan_inputs'] ); ?></h3>

				<div class="amc-field-grid">
					<div class="amc-field">
						<label for="<?php echo esc_attr( $instance_id ); ?>-home-value"><?php echo esc_html( $labels['home_value'] ); ?></label>
						<input id="<?php echo esc_attr( $instance_id ); ?>-home-value" type="number" step="0.01" min="0" data-field="home_value" />
					</div>

					<div class="amc-field">
						<label for="<?php echo esc_attr( $instance_id ); ?>-down-payment"><?php echo esc_html( $labels['down_payment_amount'] ); ?></label>
						<input id="<?php echo esc_attr( $instance_id ); ?>-down-payment" type="number" step="0.01" min="0" data-field="down_payment" />
					</div>

					<div class="amc-field">
						<label for="<?php echo esc_attr( $instance_id ); ?>-down-payment-percent"><?php echo esc_html( $labels['down_payment_percent'] ); ?></label>
						<input id="<?php echo esc_attr( $instance_id ); ?>-down-payment-percent" type="number" step="0.01" min="0" max="100" data-field="down_payment_percent" />
					</div>

					<div class="amc-field">
						<label for="<?php echo esc_attr( $instance_id ); ?>-loan-amount"><?php echo esc_html( $labels['loan_amount'] ); ?></label>
						<input id="<?php echo esc_attr( $instance_id ); ?>-loan-amount" type="number" step="0.01" min="0" data-field="loan_amount" <?php disabled( 'yes' !== $general['loan_amount_editable'] ); ?> />
					</div>

					<div class="amc-field">
						<label for="<?php echo esc_attr( $instance_id ); ?>-interest-rate"><?php echo esc_html( $labels['interest_rate'] ); ?></label>
						<input id="<?php echo esc_attr( $instance_id ); ?>-interest-rate" type="number" step="0.01" min="0" data-field="annual_interest_rate" />
					</div>

					<div class="amc-field">
						<label for="<?php echo esc_attr( $instance_id ); ?>-loan-term"><?php echo esc_html( $labels['loan_term'] ); ?></label>
						<input id="<?php echo esc_attr( $instance_id ); ?>-loan-term" type="number" step="1" min="1" list="<?php echo esc_attr( $instance_id ); ?>-loan-term-options" data-field="loan_term_years" />
						<datalist id="<?php echo esc_attr( $instance_id ); ?>-loan-term-options">
							<?php foreach ( $loan_terms as $term ) : ?>
								<option value="<?php echo esc_attr( (string) $term ); ?>"></option>
							<?php endforeach; ?>
						</datalist>
					</div>

					<div class="amc-field">
						<label for="<?php echo esc_attr( $instance_id ); ?>-start-month"><?php echo esc_html( $labels['start_date'] ); ?></label>
						<div class="amc-inline-selects">
							<select id="<?php echo esc_attr( $instance_id ); ?>-start-month" data-field="start_month">
								<?php foreach ( $this->get_month_options() as $month_value => $month_label ) : ?>
									<option value="<?php echo esc_attr( (string) $month_value ); ?>"><?php echo esc_html( $month_label ); ?></option>
								<?php endforeach; ?>
							</select>
							<input type="number" step="1" min="1970" data-field="start_year" aria-label="<?php esc_attr_e( 'Loan start year', 'advanced-mortgage-calculator' ); ?>" />
						</div>
					</div>

					<div class="amc-field">
						<label for="<?php echo esc_attr( $instance_id ); ?>-property-tax-mode"><?php echo esc_html( $labels['property_tax_mode'] ); ?></label>
						<select id="<?php echo esc_attr( $instance_id ); ?>-property-tax-mode" data-field="property_tax_mode">
							<option value="percentage"><?php echo esc_html( $labels['property_tax_percentage'] ); ?></option>
							<option value="fixed"><?php echo esc_html( $labels['property_tax_fixed'] ); ?></option>
						</select>
					</div>

					<div class="amc-field">
						<label for="<?php echo esc_attr( $instance_id ); ?>-property-tax"><?php echo esc_html( $labels['property_tax'] ); ?></label>
						<input id="<?php echo esc_attr( $instance_id ); ?>-property-tax" type="number" step="0.01" min="0" data-field="property_tax_value" />
					</div>

					<div class="amc-field">
						<label for="<?php echo esc_attr( $instance_id ); ?>-pmi-rate"><?php echo esc_html( $labels['pmi_rate'] ); ?></label>
						<input id="<?php echo esc_attr( $instance_id ); ?>-pmi-rate" type="number" step="0.01" min="0" data-field="pmi_rate" />
					</div>

					<div class="amc-field">
						<label for="<?php echo esc_attr( $instance_id ); ?>-home-insurance"><?php echo esc_html( $labels['home_insurance'] ); ?></label>
						<input id="<?php echo esc_attr( $instance_id ); ?>-home-insurance" type="number" step="0.01" min="0" data-field="annual_home_insurance" />
					</div>

					<div class="amc-field">
						<label for="<?php echo esc_attr( $instance_id ); ?>-hoa-fee"><?php echo esc_html( $labels['hoa_fee'] ); ?></label>
						<input id="<?php echo esc_attr( $instance_id ); ?>-hoa-fee" type="number" step="0.01" min="0" data-field="monthly_hoa" />
					</div>

					<?php if ( 'yes' === $general['enable_extra_payments'] ) : ?>
						<div class="amc-field">
							<label for="<?php echo esc_attr( $instance_id ); ?>-extra-payment"><?php echo esc_html( $labels['extra_payment'] ); ?></label>
							<input id="<?php echo esc_attr( $instance_id ); ?>-extra-payment" type="number" step="0.01" min="0" data-field="extra_payment" />
						</div>
					<?php endif; ?>

					<?php if ( 'yes' === $general['enable_biweekly'] ) : ?>
						<div class="amc-field">
							<label for="<?php echo esc_attr( $instance_id ); ?>-payment-frequency"><?php echo esc_html( $labels['payment_frequency'] ); ?></label>
							<select id="<?php echo esc_attr( $instance_id ); ?>-payment-frequency" data-field="payment_frequency">
								<option value="monthly"><?php echo esc_html( $labels['payment_monthly'] ); ?></option>
								<option value="biweekly"><?php echo esc_html( $labels['payment_biweekly'] ); ?></option>
							</select>
						</div>
					<?php endif; ?>
				</div>

				<p class="amc-validation-message" role="status" aria-live="polite"></p>
			</section>

			<section class="amc-panel amc-results-panel" aria-labelledby="<?php echo esc_attr( $instance_id ); ?>-results">
				<h3 id="<?php echo esc_attr( $instance_id ); ?>-results"><?php echo esc_html( $labels['estimated_monthly_payment'] ); ?></h3>

				<div class="amc-primary-result">
					<div class="amc-payment-amount" data-output="estimated_monthly_payment"></div>
					<div class="amc-payment-frequency-note" data-output="selected_frequency_note"></div>
				</div>

				<div class="amc-breakdown-cards">
					<div class="amc-breakdown-card"><span><?php echo esc_html( $labels['principal_interest'] ); ?></span><strong data-output="monthly_principal_interest"></strong></div>
					<div class="amc-breakdown-card"><span><?php echo esc_html( $labels['property_tax_monthly'] ); ?></span><strong data-output="monthly_property_tax"></strong></div>
					<div class="amc-breakdown-card"><span><?php echo esc_html( $labels['pmi_monthly'] ); ?></span><strong data-output="monthly_pmi"></strong></div>
					<div class="amc-breakdown-card"><span><?php echo esc_html( $labels['home_insurance_monthly'] ); ?></span><strong data-output="monthly_home_insurance"></strong></div>
					<div class="amc-breakdown-card"><span><?php echo esc_html( $labels['hoa_monthly'] ); ?></span><strong data-output="monthly_hoa"></strong></div>
					<div class="amc-breakdown-card"><span><?php echo esc_html( $labels['extra_payment'] ); ?></span><strong data-output="extra_payment"></strong></div>
					<div class="amc-breakdown-card"><span><?php echo esc_html( $labels['monthly_payment_after_pmi'] ); ?></span><strong data-output="monthly_payment_after_pmi"></strong></div>
				</div>

				<div class="amc-summary-grid">
					<div class="amc-summary-card">
						<h4><?php echo esc_html( $labels['loan_summary'] ); ?></h4>
						<dl class="amc-summary-list" data-summary="loan"></dl>
					</div>

					<?php if ( 'yes' === $general['enable_biweekly'] ) : ?>
						<div class="amc-summary-card">
							<h4><?php echo esc_html( $labels['monthly_vs_biweekly'] ); ?></h4>
							<dl class="amc-summary-list" data-summary="biweekly"></dl>
						</div>
					<?php endif; ?>
				</div>

				<?php if ( 'yes' === $general['enable_chart'] ) : ?>
					<div class="amc-chart-card">
						<h4><?php echo esc_html( $labels['visual_breakdown'] ); ?></h4>
						<div class="amc-chart-layout">
							<div class="amc-donut-chart" data-chart></div>
							<ul class="amc-chart-legend" data-chart-legend></ul>
						</div>
					</div>
				<?php endif; ?>
			</section>
		</div>

		<?php if ( 'yes' === $general['enable_amortization'] ) : ?>
			<section class="amc-panel amc-amortization-panel">
				<div class="amc-amortization-header">
					<h3><?php echo esc_html( $labels['amortization_table'] ); ?></h3>
					<button type="button" class="amc-toggle-table"><?php echo esc_html( $labels['show_amortization'] ); ?></button>
				</div>

				<div class="amc-amortization-tools" hidden>
					<select data-filter="year" aria-label="<?php echo esc_attr( $labels['year_filter'] ); ?>"></select>
					<input type="search" data-filter="search" placeholder="<?php echo esc_attr( $labels['search_schedule'] ); ?>" aria-label="<?php echo esc_attr( $labels['search_schedule'] ); ?>" />
					<?php if ( 'yes' === $general['enable_csv'] ) : ?>
						<button type="button" class="amc-secondary-button" data-action="download-csv"><?php echo esc_html( $labels['download_csv'] ); ?></button>
					<?php endif; ?>
					<?php if ( 'yes' === $general['enable_print'] ) : ?>
						<button type="button" class="amc-secondary-button" data-action="print"><?php echo esc_html( $labels['print'] ); ?></button>
					<?php endif; ?>
				</div>

				<div class="amc-table-wrap" hidden>
					<table class="amc-amortization-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Payment #', 'advanced-mortgage-calculator' ); ?></th>
								<th><?php esc_html_e( 'Payment Date', 'advanced-mortgage-calculator' ); ?></th>
								<th><?php esc_html_e( 'Beginning Balance', 'advanced-mortgage-calculator' ); ?></th>
								<th><?php esc_html_e( 'Monthly Payment', 'advanced-mortgage-calculator' ); ?></th>
								<th><?php esc_html_e( 'Principal Paid', 'advanced-mortgage-calculator' ); ?></th>
								<th><?php esc_html_e( 'Interest Paid', 'advanced-mortgage-calculator' ); ?></th>
								<th><?php esc_html_e( 'PMI Paid', 'advanced-mortgage-calculator' ); ?></th>
								<th><?php esc_html_e( 'Property Tax', 'advanced-mortgage-calculator' ); ?></th>
								<th><?php esc_html_e( 'Insurance', 'advanced-mortgage-calculator' ); ?></th>
								<th><?php esc_html_e( 'HOA', 'advanced-mortgage-calculator' ); ?></th>
								<th><?php esc_html_e( 'Extra', 'advanced-mortgage-calculator' ); ?></th>
								<th><?php esc_html_e( 'Ending Balance', 'advanced-mortgage-calculator' ); ?></th>
							</tr>
						</thead>
						<tbody data-amortization-body></tbody>
					</table>
				</div>
			</section>
		<?php endif; ?>
	</div>
</div>

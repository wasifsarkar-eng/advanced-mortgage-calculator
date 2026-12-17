<?php
/**
 * ROI / NOI calculator template.
 *
 * @package AdvancedMortgageCalculator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$styling = $settings['styling'];
?>
<div
	class="amc-calculator amc-roi-calculator"
	id="<?php echo esc_attr( $instance_id ); ?>"
	data-calculator="roi"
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
	<div class="amc-shell">
		<div class="amc-header">
			<div>
				<h2><?php esc_html_e( 'ROI / NOI Calculator', 'advanced-mortgage-calculator' ); ?></h2>
				<p><?php esc_html_e( 'Estimate potential gross income, vacancy loss, operating expenses, and net operating income for an investment property.', 'advanced-mortgage-calculator' ); ?></p>
			</div>
			<button type="button" class="amc-reset-button" data-action="reset-roi"><?php esc_html_e( 'Reset Calculator', 'advanced-mortgage-calculator' ); ?></button>
		</div>

		<div class="amc-grid">
			<section class="amc-panel amc-input-panel">
				<h3><?php esc_html_e( 'Property Inputs', 'advanced-mortgage-calculator' ); ?></h3>
				<div class="amc-field-grid">
					<div class="amc-field">
						<label for="<?php echo esc_attr( $instance_id ); ?>-monthly-rent"><?php esc_html_e( 'Monthly Rent per Unit', 'advanced-mortgage-calculator' ); ?></label>
						<input id="<?php echo esc_attr( $instance_id ); ?>-monthly-rent" type="number" min="0" step="0.01" data-field="monthly_rent" data-required="true" />
					</div>

					<div class="amc-field">
						<label for="<?php echo esc_attr( $instance_id ); ?>-unit-count"><?php esc_html_e( 'Number of Units', 'advanced-mortgage-calculator' ); ?></label>
						<input id="<?php echo esc_attr( $instance_id ); ?>-unit-count" type="number" min="0" step="1" data-field="unit_count" data-required="true" />
					</div>

					<div class="amc-field">
						<label for="<?php echo esc_attr( $instance_id ); ?>-vacancy-rate"><?php esc_html_e( 'Vacancy & Collection Loss (%)', 'advanced-mortgage-calculator' ); ?></label>
						<input id="<?php echo esc_attr( $instance_id ); ?>-vacancy-rate" type="number" min="0" step="0.01" data-field="vacancy_rate" data-required="true" />
					</div>

					<div class="amc-field">
						<label for="<?php echo esc_attr( $instance_id ); ?>-fixed-expenses"><?php esc_html_e( 'Fixed Expenses', 'advanced-mortgage-calculator' ); ?></label>
						<input id="<?php echo esc_attr( $instance_id ); ?>-fixed-expenses" type="number" min="0" step="0.01" data-field="fixed_expenses" data-required="true" />
					</div>

					<div class="amc-field">
						<label for="<?php echo esc_attr( $instance_id ); ?>-variable-expenses"><?php esc_html_e( 'Variable Expenses', 'advanced-mortgage-calculator' ); ?></label>
						<input id="<?php echo esc_attr( $instance_id ); ?>-variable-expenses" type="number" min="0" step="0.01" data-field="variable_expenses" data-required="true" />
					</div>

					<div class="amc-field">
						<label for="<?php echo esc_attr( $instance_id ); ?>-reserves"><?php esc_html_e( 'Reserves for Replacements', 'advanced-mortgage-calculator' ); ?></label>
						<input id="<?php echo esc_attr( $instance_id ); ?>-reserves" type="number" min="0" step="0.01" data-field="reserves" data-required="true" />
					</div>

					<div class="amc-field">
						<label for="<?php echo esc_attr( $instance_id ); ?>-debt-service"><?php esc_html_e( 'Annual Debt Service', 'advanced-mortgage-calculator' ); ?></label>
						<input id="<?php echo esc_attr( $instance_id ); ?>-debt-service" type="number" min="0" step="0.01" data-field="annual_debt_service" />
						<p class="amc-note"><?php esc_html_e( 'For display/reference only. Debt service is excluded from NOI.', 'advanced-mortgage-calculator' ); ?></p>
					</div>
				</div>
				<p class="amc-validation-message" role="status" aria-live="polite"></p>
			</section>

			<section class="amc-panel amc-results-panel">
				<h3><?php esc_html_e( 'Results', 'advanced-mortgage-calculator' ); ?></h3>
				<div class="amc-primary-result">
					<div class="amc-payment-amount" data-output="noi"></div>
					<div class="amc-payment-frequency-note"><?php esc_html_e( 'Net Operating Income (NOI)', 'advanced-mortgage-calculator' ); ?></div>
				</div>

				<div class="amc-summary-grid amc-results-stack">
					<div class="amc-summary-card">
						<h4><?php esc_html_e( 'Income Summary', 'advanced-mortgage-calculator' ); ?></h4>
						<dl class="amc-summary-list" data-summary="roi-results"></dl>
					</div>

					<div class="amc-summary-card">
						<h4><?php esc_html_e( 'Formula Breakdown', 'advanced-mortgage-calculator' ); ?></h4>
						<div class="amc-formula-list" data-summary="roi-formulas"></div>
					</div>
				</div>
			</section>
		</div>
	</div>
</div>

<?php
/**
 * Buyer / seller net sheet template.
 *
 * @package AdvancedMortgageCalculator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$styling = $settings['styling'];
?>
<div
	class="amc-calculator amc-net-sheet-calculator"
	id="<?php echo esc_attr( $instance_id ); ?>"
	data-calculator="net-sheet"
	data-mode="<?php echo esc_attr( $mode ); ?>"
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
				<h2><?php esc_html_e( 'Buyer & Seller Net Sheet', 'advanced-mortgage-calculator' ); ?></h2>
				<p><?php esc_html_e( 'Estimate cash to close for buyers or estimated net proceeds for sellers. All values update instantly as you enter them.', 'advanced-mortgage-calculator' ); ?></p>
			</div>
			<div class="amc-header-actions">
				<button type="button" class="amc-secondary-button" data-action="print"><?php esc_html_e( 'Print Net Sheet', 'advanced-mortgage-calculator' ); ?></button>
				<button type="button" class="amc-reset-button" data-action="reset-net-sheet"><?php esc_html_e( 'Reset Calculator', 'advanced-mortgage-calculator' ); ?></button>
			</div>
		</div>

		<div class="amc-net-sheet-mode" role="tablist" aria-label="<?php esc_attr_e( 'Net sheet type', 'advanced-mortgage-calculator' ); ?>">
			<button type="button" class="amc-mode-button<?php echo 'buyer' === $mode ? ' is-active' : ''; ?>" data-mode-switch="buyer"><?php esc_html_e( 'Buyer', 'advanced-mortgage-calculator' ); ?></button>
			<button type="button" class="amc-mode-button<?php echo 'seller' === $mode ? ' is-active' : ''; ?>" data-mode-switch="seller"><?php esc_html_e( 'Seller', 'advanced-mortgage-calculator' ); ?></button>
		</div>

		<div class="amc-grid">
			<section class="amc-panel amc-input-panel">
				<h3><?php esc_html_e( 'Inputs', 'advanced-mortgage-calculator' ); ?></h3>

				<div class="amc-net-sheet-fields<?php echo 'buyer' === $mode ? '' : ' amc-hidden'; ?>" data-mode-panel="buyer">
					<div class="amc-field-grid">
						<div class="amc-field">
							<label for="<?php echo esc_attr( $instance_id ); ?>-buyer-purchase-price"><?php esc_html_e( 'Purchase Price', 'advanced-mortgage-calculator' ); ?></label>
							<input id="<?php echo esc_attr( $instance_id ); ?>-buyer-purchase-price" type="number" min="0" step="0.01" data-field="buyer_purchase_price" data-required="true" />
						</div>
						<div class="amc-field">
							<label for="<?php echo esc_attr( $instance_id ); ?>-buyer-down-payment"><?php esc_html_e( 'Down Payment', 'advanced-mortgage-calculator' ); ?></label>
							<input id="<?php echo esc_attr( $instance_id ); ?>-buyer-down-payment" type="number" min="0" step="0.01" data-field="buyer_down_payment" data-required="true" />
						</div>
						<div class="amc-field">
							<label for="<?php echo esc_attr( $instance_id ); ?>-buyer-closing-costs"><?php esc_html_e( 'Closing Costs', 'advanced-mortgage-calculator' ); ?></label>
							<input id="<?php echo esc_attr( $instance_id ); ?>-buyer-closing-costs" type="number" min="0" step="0.01" data-field="buyer_closing_costs" />
						</div>
						<div class="amc-field">
							<label for="<?php echo esc_attr( $instance_id ); ?>-buyer-lender-fees"><?php esc_html_e( 'Lender Fees', 'advanced-mortgage-calculator' ); ?></label>
							<input id="<?php echo esc_attr( $instance_id ); ?>-buyer-lender-fees" type="number" min="0" step="0.01" data-field="buyer_lender_fees" />
						</div>
						<div class="amc-field">
							<label for="<?php echo esc_attr( $instance_id ); ?>-buyer-inspection"><?php esc_html_e( 'Inspection / Appraisal', 'advanced-mortgage-calculator' ); ?></label>
							<input id="<?php echo esc_attr( $instance_id ); ?>-buyer-inspection" type="number" min="0" step="0.01" data-field="buyer_inspection_appraisal" />
						</div>
						<div class="amc-field">
							<label for="<?php echo esc_attr( $instance_id ); ?>-buyer-title"><?php esc_html_e( 'Title / Escrow Fees', 'advanced-mortgage-calculator' ); ?></label>
							<input id="<?php echo esc_attr( $instance_id ); ?>-buyer-title" type="number" min="0" step="0.01" data-field="buyer_title_escrow" />
						</div>
						<div class="amc-field">
							<label for="<?php echo esc_attr( $instance_id ); ?>-buyer-tax"><?php esc_html_e( 'Tax', 'advanced-mortgage-calculator' ); ?></label>
							<input id="<?php echo esc_attr( $instance_id ); ?>-buyer-tax" type="number" min="0" step="0.01" data-field="buyer_tax" />
							<p class="amc-note"><?php esc_html_e( "Estimated Property Tax: Approximately 0.80%-0.83% of the home's purchase price/value.", 'advanced-mortgage-calculator' ); ?></p>
						</div>
						<div class="amc-field">
							<label for="<?php echo esc_attr( $instance_id ); ?>-buyer-insurance"><?php esc_html_e( 'Prepaid Insurance / HOA / Other', 'advanced-mortgage-calculator' ); ?></label>
							<input id="<?php echo esc_attr( $instance_id ); ?>-buyer-insurance" type="number" min="0" step="0.01" data-field="buyer_other_costs" />
						</div>
						<div class="amc-field">
							<label for="<?php echo esc_attr( $instance_id ); ?>-buyer-credit"><?php esc_html_e( 'Seller Credits', 'advanced-mortgage-calculator' ); ?></label>
							<input id="<?php echo esc_attr( $instance_id ); ?>-buyer-credit" type="number" min="0" step="0.01" data-field="buyer_seller_credits" />
						</div>
						<div class="amc-field">
							<label for="<?php echo esc_attr( $instance_id ); ?>-buyer-earnest"><?php esc_html_e( 'Earnest Money Deposit', 'advanced-mortgage-calculator' ); ?></label>
							<input id="<?php echo esc_attr( $instance_id ); ?>-buyer-earnest" type="number" min="0" step="0.01" data-field="buyer_earnest_money" />
						</div>
					</div>
				</div>

				<div class="amc-net-sheet-fields<?php echo 'seller' === $mode ? '' : ' amc-hidden'; ?>" data-mode-panel="seller">
					<div class="amc-field-grid">
						<div class="amc-field">
							<label for="<?php echo esc_attr( $instance_id ); ?>-seller-sale-price"><?php esc_html_e( 'Sale Price', 'advanced-mortgage-calculator' ); ?></label>
							<input id="<?php echo esc_attr( $instance_id ); ?>-seller-sale-price" type="number" min="0" step="0.01" data-field="seller_sale_price" data-required="true" />
						</div>
						<div class="amc-field">
							<label for="<?php echo esc_attr( $instance_id ); ?>-seller-payoff"><?php esc_html_e( 'Mortgage Payoff', 'advanced-mortgage-calculator' ); ?></label>
							<input id="<?php echo esc_attr( $instance_id ); ?>-seller-payoff" type="number" min="0" step="0.01" data-field="seller_mortgage_payoff" />
						</div>
						<div class="amc-field">
							<label for="<?php echo esc_attr( $instance_id ); ?>-seller-commission-rate"><?php esc_html_e( 'Commission (%)', 'advanced-mortgage-calculator' ); ?></label>
							<input id="<?php echo esc_attr( $instance_id ); ?>-seller-commission-rate" type="number" min="0" step="0.01" data-field="seller_commission_rate" />
						</div>
						<div class="amc-field">
							<label for="<?php echo esc_attr( $instance_id ); ?>-seller-closing-costs"><?php esc_html_e( 'Closing Costs', 'advanced-mortgage-calculator' ); ?></label>
							<input id="<?php echo esc_attr( $instance_id ); ?>-seller-closing-costs" type="number" min="0" step="0.01" data-field="seller_closing_costs" />
						</div>
						<div class="amc-field">
							<label for="<?php echo esc_attr( $instance_id ); ?>-seller-title"><?php esc_html_e( 'Title / Escrow Fees', 'advanced-mortgage-calculator' ); ?></label>
							<input id="<?php echo esc_attr( $instance_id ); ?>-seller-title" type="number" min="0" step="0.01" data-field="seller_title_escrow" />
						</div>
						<div class="amc-field">
							<label for="<?php echo esc_attr( $instance_id ); ?>-seller-tax"><?php esc_html_e( 'Tax', 'advanced-mortgage-calculator' ); ?></label>
							<input id="<?php echo esc_attr( $instance_id ); ?>-seller-tax" type="number" min="0" step="0.01" data-field="seller_tax" />
							<p class="amc-note"><?php esc_html_e( "Estimated Property Tax: Approximately 0.80%-0.83% of the home's purchase price/value.", 'advanced-mortgage-calculator' ); ?></p>
						</div>
						<div class="amc-field">
							<label for="<?php echo esc_attr( $instance_id ); ?>-seller-hoa"><?php esc_html_e( 'HOA / Prorations', 'advanced-mortgage-calculator' ); ?></label>
							<input id="<?php echo esc_attr( $instance_id ); ?>-seller-hoa" type="number" min="0" step="0.01" data-field="seller_hoa_prorations" />
						</div>
						<div class="amc-field">
							<label for="<?php echo esc_attr( $instance_id ); ?>-seller-concessions"><?php esc_html_e( 'Concessions / Repairs', 'advanced-mortgage-calculator' ); ?></label>
							<input id="<?php echo esc_attr( $instance_id ); ?>-seller-concessions" type="number" min="0" step="0.01" data-field="seller_concessions_repairs" />
						</div>
						<div class="amc-field">
							<label for="<?php echo esc_attr( $instance_id ); ?>-seller-other"><?php esc_html_e( 'Other Fees', 'advanced-mortgage-calculator' ); ?></label>
							<input id="<?php echo esc_attr( $instance_id ); ?>-seller-other" type="number" min="0" step="0.01" data-field="seller_other_fees" />
						</div>
					</div>
				</div>

				<p class="amc-validation-message" role="status" aria-live="polite"></p>
			</section>

			<section class="amc-panel amc-results-panel">
				<h3><?php esc_html_e( 'Estimated Results', 'advanced-mortgage-calculator' ); ?></h3>
				<div class="amc-primary-result">
					<div class="amc-payment-amount" data-output="net-sheet-primary"></div>
					<div class="amc-payment-frequency-note" data-output="net-sheet-primary-label"></div>
				</div>

				<div class="amc-summary-grid amc-results-stack">
					<div class="amc-summary-card">
						<h4><?php esc_html_e( 'Summary', 'advanced-mortgage-calculator' ); ?></h4>
						<dl class="amc-summary-list" data-summary="net-sheet-results"></dl>
					</div>

					<div class="amc-summary-card">
						<h4><?php esc_html_e( 'Contact', 'advanced-mortgage-calculator' ); ?></h4>
						<div class="amc-contact-card">
							<p><?php esc_html_e( 'Questions about this estimate?', 'advanced-mortgage-calculator' ); ?></p>
							<p><strong><?php esc_html_e( 'Email:', 'advanced-mortgage-calculator' ); ?></strong> <a href="mailto:richard@richierealtorfl.com">richard@richierealtorfl.com</a></p>
							<p class="amc-note"><?php esc_html_e( 'Print or save this page as a PDF from your browser to keep a copy of the net sheet.', 'advanced-mortgage-calculator' ); ?></p>
						</div>
					</div>
				</div>

				<div class="amc-print-footer">
					<strong><?php esc_html_e( 'Contact:', 'advanced-mortgage-calculator' ); ?></strong>
					<a href="mailto:richard@richierealtorfl.com">richard@richierealtorfl.com</a>
				</div>
			</section>
		</div>
	</div>
</div>

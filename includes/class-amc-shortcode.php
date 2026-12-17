<?php
/**
 * Shortcode renderer.
 *
 * @package AdvancedMortgageCalculator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AMC_Shortcode {
	/**
	 * Assets manager.
	 *
	 * @var AMC_Assets
	 */
	private $assets;

	/**
	 * Constructor.
	 *
	 * @param AMC_Assets $assets Assets.
	 */
	public function __construct( $assets ) {
		$this->assets = $assets;
		add_shortcode( 'advanced_mortgage_calculator', array( $this, 'render_mortgage' ) );
		add_shortcode( 'amc_roi_calculator', array( $this, 'render_roi' ) );
		add_shortcode( 'amc_net_sheet_calculator', array( $this, 'render_net_sheet' ) );
		add_shortcode( 'buyer_seller_net_sheet', array( $this, 'render_net_sheet' ) );
	}

	/**
	 * Render mortgage calculator shortcode.
	 *
	 * @param array<string, mixed> $atts Attributes.
	 * @return string
	 */
	public function render_mortgage( $atts ) {
		$settings      = AMC_Plugin::get_settings();
		$general       = $settings['general'];
		$loan_terms    = $this->parse_loan_terms( $general['loan_term_options'] );
		$instance_id   = 'amc-' . wp_generate_uuid4();
		$style_payload = $settings['styling'];

		$this->assets->enqueue_frontend_assets(
			array(
				'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
				'nonce'        => wp_create_nonce( 'amc_frontend_nonce' ),
				'settings'     => $settings,
				'loanTerms'    => $loan_terms,
				'months'       => $this->get_month_options(),
				'currency'     => array(
					'symbol'     => $general['currency_symbol'],
					'position'   => $general['currency_position'],
					'decimals'   => (int) $general['decimal_places'],
					'thousands'  => $general['thousands_separator'],
				),
				'styleVars'    => array(
					'--amc-primary'         => $style_payload['primary_color'],
					'--amc-secondary'       => $style_payload['secondary_color'],
					'--amc-surface'         => $style_payload['background_color'],
					'--amc-button'          => $style_payload['button_color'],
					'--amc-button-text'     => $style_payload['button_text_color'],
					'--amc-radius'          => $style_payload['border_radius'],
					'--amc-shadow'          => $style_payload['card_shadow'],
					'--amc-font-size'       => $style_payload['font_size'],
					'--amc-max-width'       => $style_payload['calculator_width'],
				),
				'csvAction'    => 'amc_export_csv',
				'i18n'         => array(
					'allYears'           => __( 'All Years', 'advanced-mortgage-calculator' ),
					'paymentNumber'      => __( 'Payment #', 'advanced-mortgage-calculator' ),
					'paymentDate'        => __( 'Payment Date', 'advanced-mortgage-calculator' ),
					'beginningBalance'   => __( 'Beginning Balance', 'advanced-mortgage-calculator' ),
					'monthlyPayment'     => __( 'Monthly Payment', 'advanced-mortgage-calculator' ),
					'principalPaid'      => __( 'Principal Paid', 'advanced-mortgage-calculator' ),
					'interestPaid'       => __( 'Interest Paid', 'advanced-mortgage-calculator' ),
					'pmiPaid'            => __( 'PMI Paid', 'advanced-mortgage-calculator' ),
					'propertyTaxPaid'    => __( 'Property Tax Paid', 'advanced-mortgage-calculator' ),
					'homeInsurance'      => __( 'Home Insurance', 'advanced-mortgage-calculator' ),
					'hoaFee'             => __( 'HOA Fee', 'advanced-mortgage-calculator' ),
					'extraPayment'       => __( 'Extra Payment', 'advanced-mortgage-calculator' ),
					'endingBalance'      => __( 'Ending Balance', 'advanced-mortgage-calculator' ),
					'downloadFailed'     => __( 'Unable to generate CSV.', 'advanced-mortgage-calculator' ),
				),
			)
		);

		ob_start();
		include AMC_PLUGIN_DIR . 'templates/calculator-template.php';
		return ob_get_clean();
	}

	/**
	 * Render ROI calculator shortcode.
	 *
	 * @param array<string, mixed> $atts Attributes.
	 * @return string
	 */
	public function render_roi( $atts ) {
		$settings    = AMC_Plugin::get_settings();
		$general     = $settings['general'];
		$instance_id = 'amc-roi-' . wp_generate_uuid4();

		$this->assets->enqueue_frontend_assets(
			array(
				'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
				'nonce'        => wp_create_nonce( 'amc_frontend_nonce' ),
				'settings'     => $settings,
				'months'       => $this->get_month_options(),
				'currency'     => array(
					'symbol'    => $general['currency_symbol'],
					'position'  => $general['currency_position'],
					'decimals'  => (int) $general['decimal_places'],
					'thousands' => $general['thousands_separator'],
				),
				'csvAction'    => 'amc_export_csv',
				'contactEmail' => 'richard@richierealtorfl.com',
				'i18n'         => array(
					'downloadFailed' => __( 'Unable to generate CSV.', 'advanced-mortgage-calculator' ),
				),
			)
		);

		ob_start();
		include AMC_PLUGIN_DIR . 'templates/roi-template.php';
		return ob_get_clean();
	}

	/**
	 * Render buyer/seller net sheet shortcode.
	 *
	 * @param array<string, mixed> $atts Attributes.
	 * @return string
	 */
	public function render_net_sheet( $atts ) {
		$settings    = AMC_Plugin::get_settings();
		$general     = $settings['general'];
		$instance_id = 'amc-net-sheet-' . wp_generate_uuid4();
		$atts        = shortcode_atts(
			array(
				'mode' => 'buyer',
			),
			$atts,
			'amc_net_sheet_calculator'
		);
		$mode        = 'seller' === $atts['mode'] ? 'seller' : 'buyer';

		$this->assets->enqueue_frontend_assets(
			array(
				'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
				'nonce'        => wp_create_nonce( 'amc_frontend_nonce' ),
				'settings'     => $settings,
				'months'       => $this->get_month_options(),
				'currency'     => array(
					'symbol'    => $general['currency_symbol'],
					'position'  => $general['currency_position'],
					'decimals'  => (int) $general['decimal_places'],
					'thousands' => $general['thousands_separator'],
				),
				'csvAction'    => 'amc_export_csv',
				'contactEmail' => 'richard@richierealtorfl.com',
				'i18n'         => array(
					'downloadFailed' => __( 'Unable to generate CSV.', 'advanced-mortgage-calculator' ),
				),
			)
		);

		ob_start();
		include AMC_PLUGIN_DIR . 'templates/net-sheet-template.php';
		return ob_get_clean();
	}

	/**
	 * Parse loan terms.
	 *
	 * @param string $terms CSV loan terms.
	 * @return array<int, int>
	 */
	private function parse_loan_terms( $terms ) {
		$items = array_filter( array_map( 'trim', explode( ',', (string) $terms ) ) );
		$items = array_map( 'intval', $items );
		$items = array_values( array_unique( array_filter( $items ) ) );
		sort( $items );

		return $items;
	}

	/**
	 * Month options.
	 *
	 * @return array<int, string>
	 */
	private function get_month_options() {
		return array(
			1  => __( 'January', 'advanced-mortgage-calculator' ),
			2  => __( 'February', 'advanced-mortgage-calculator' ),
			3  => __( 'March', 'advanced-mortgage-calculator' ),
			4  => __( 'April', 'advanced-mortgage-calculator' ),
			5  => __( 'May', 'advanced-mortgage-calculator' ),
			6  => __( 'June', 'advanced-mortgage-calculator' ),
			7  => __( 'July', 'advanced-mortgage-calculator' ),
			8  => __( 'August', 'advanced-mortgage-calculator' ),
			9  => __( 'September', 'advanced-mortgage-calculator' ),
			10 => __( 'October', 'advanced-mortgage-calculator' ),
			11 => __( 'November', 'advanced-mortgage-calculator' ),
			12 => __( 'December', 'advanced-mortgage-calculator' ),
		);
	}
}

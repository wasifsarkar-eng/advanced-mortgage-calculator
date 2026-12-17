<?php
/**
 * Plugin Name: Advanced Mortgage Calculator
 * Plugin URI: https://example.com/
 * Description: Standalone, configurable mortgage calculator with amortization, PMI handling, chart, CSV export, and bi-weekly comparison.
 * Version: 2.7.1
 * Author: Muhammad Wasif
 * Text Domain: advanced-mortgage-calculator
 * Domain Path: /languages
 *
 * @package AdvancedMortgageCalculator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AMC_VERSION', '1.0.0' );
define( 'AMC_PLUGIN_FILE', __FILE__ );
define( 'AMC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'AMC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once AMC_PLUGIN_DIR . 'includes/class-amc-formula-engine.php';
require_once AMC_PLUGIN_DIR . 'includes/class-amc-calculator.php';
require_once AMC_PLUGIN_DIR . 'includes/class-amc-assets.php';
require_once AMC_PLUGIN_DIR . 'includes/class-amc-shortcode.php';
require_once AMC_PLUGIN_DIR . 'includes/class-amc-admin-settings.php';
require_once AMC_PLUGIN_DIR . 'includes/class-amc-csv-export.php';

final class AMC_Plugin {
	/**
	 * Singleton instance.
	 *
	 * @var AMC_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Admin settings.
	 *
	 * @var AMC_Admin_Settings
	 */
	private $admin_settings;

	/**
	 * Assets manager.
	 *
	 * @var AMC_Assets
	 */
	private $assets;

	/**
	 * Shortcode manager.
	 *
	 * @var AMC_Shortcode
	 */
	private $shortcode;

	/**
	 * CSV export manager.
	 *
	 * @var AMC_CSV_Export
	 */
	private $csv_export;

	/**
	 * Return instance.
	 *
	 * @return AMC_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
		add_action( 'init', array( $this, 'bootstrap' ) );
		register_activation_hook( AMC_PLUGIN_FILE, array( __CLASS__, 'activate' ) );
	}

	/**
	 * Load translations.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'advanced-mortgage-calculator', false, dirname( plugin_basename( AMC_PLUGIN_FILE ) ) . '/languages' );
	}

	/**
	 * Bootstrap runtime classes.
	 *
	 * @return void
	 */
	public function bootstrap() {
		$this->assets         = new AMC_Assets();
		$this->shortcode      = new AMC_Shortcode( $this->assets );
		$this->admin_settings = new AMC_Admin_Settings();
		$this->csv_export     = new AMC_CSV_Export();
	}

	/**
	 * Activation defaults.
	 *
	 * @return void
	 */
	public static function activate() {
		$existing = get_option( 'amc_settings', array() );
		update_option( 'amc_settings', self::merge_settings( $existing ) );
	}

	/**
	 * Get merged settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_settings() {
		$settings = get_option( 'amc_settings', array() );
		return self::merge_settings( $settings );
	}

	/**
	 * Merge settings with defaults.
	 *
	 * @param array<string, mixed> $settings Raw settings.
	 * @return array<string, mixed>
	 */
	public static function merge_settings( $settings ) {
		return wp_parse_args( $settings, self::get_default_settings() );
	}

	/**
	 * Default settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_default_settings() {
		$current_month = (int) gmdate( 'n' );
		$current_year  = (int) gmdate( 'Y' );

		return array(
			'general'  => array(
				'currency_symbol'          => '$',
				'currency_position'        => 'before',
				'decimal_places'           => 2,
				'thousands_separator'      => ',',
				'default_home_value'       => 425000,
				'default_down_payment'     => 85000,
				'default_interest_rate'    => 6.5,
				'default_loan_term'        => 30,
				'loan_term_options'        => '10,15,20,25,30,40',
				'default_property_tax'     => 1.2,
				'property_tax_mode'        => 'percentage',
				'default_pmi_rate'         => 0.5,
				'default_home_insurance'   => 1800,
				'default_hoa_fee'          => 0,
				'default_extra_payment'    => 0,
				'default_start_month'      => $current_month,
				'default_start_year'       => $current_year,
				'pmi_ltv_threshold'        => 80,
				'enable_extra_payments'    => 'yes',
				'enable_biweekly'          => 'yes',
				'enable_amortization'      => 'yes',
				'enable_chart'             => 'yes',
				'enable_csv'               => 'yes',
				'enable_print'             => 'yes',
				'loan_amount_editable'     => 'no',
			),
			'formulas' => array(
				'loan_amount'                      => '{home_value} - {down_payment}',
				'monthly_interest_rate'           => '{annual_interest_rate} / 100 / 12',
				'total_months'                    => '{loan_term_years} * 12',
				'monthly_property_tax_percentage' => '({home_value} * {property_tax_rate} / 100) / 12',
				'monthly_property_tax_fixed'      => '{annual_property_tax} / 12',
				'monthly_home_insurance'          => '{annual_home_insurance} / 12',
				'monthly_pmi'                     => '({loan_balance} * {pmi_rate} / 100) / 12',
				'pmi_threshold'                   => '80',
				'total_monthly_payment'           => '{monthly_principal_interest} + {monthly_property_tax} + {monthly_pmi} + {monthly_home_insurance} + {monthly_hoa} + {extra_payment}',
				'extra_payment_handling'          => '{scheduled_extra_payment}',
				'biweekly_payment_multiplier'     => '0.5',
				'payments_per_year'               => '26',
			),
			'styling'  => array(
				'primary_color'     => '#1f6feb',
				'secondary_color'   => '#0f172a',
				'background_color'  => '#f8fafc',
				'button_color'      => '#1d4ed8',
				'button_text_color' => '#ffffff',
				'border_radius'     => '18px',
				'input_style'       => 'rounded',
				'card_shadow'       => '0 18px 50px rgba(15, 23, 42, 0.10)',
				'font_size'         => '16px',
				'calculator_width'  => '1200px',
				'chart_colors'      => '#1f6feb,#0f172a,#38bdf8,#10b981,#f59e0b,#ef4444,#94a3b8',
				'custom_css'        => '',
			),
			'labels'   => array(
				'calculator_title'           => __( 'Advanced Mortgage Calculator', 'advanced-mortgage-calculator' ),
				'loan_inputs'                => __( 'Loan Inputs', 'advanced-mortgage-calculator' ),
				'reset_button'               => __( 'Reset Calculator', 'advanced-mortgage-calculator' ),
				'home_value'                 => __( 'Home Value / Purchase Price', 'advanced-mortgage-calculator' ),
				'down_payment_amount'        => __( 'Down Payment Amount', 'advanced-mortgage-calculator' ),
				'down_payment_percent'       => __( 'Down Payment %', 'advanced-mortgage-calculator' ),
				'loan_amount'                => __( 'Loan Amount', 'advanced-mortgage-calculator' ),
				'interest_rate'              => __( 'Annual Interest Rate (%)', 'advanced-mortgage-calculator' ),
				'loan_term'                  => __( 'Loan Term (Years)', 'advanced-mortgage-calculator' ),
				'start_date'                 => __( 'Loan Start Date', 'advanced-mortgage-calculator' ),
				'property_tax'               => __( 'Property Tax', 'advanced-mortgage-calculator' ),
				'property_tax_mode'          => __( 'Property Tax Mode', 'advanced-mortgage-calculator' ),
				'property_tax_percentage'    => __( 'Percent of Home Value', 'advanced-mortgage-calculator' ),
				'property_tax_fixed'         => __( 'Fixed Annual Amount', 'advanced-mortgage-calculator' ),
				'pmi_rate'                   => __( 'PMI Rate (%)', 'advanced-mortgage-calculator' ),
				'home_insurance'             => __( 'Home Insurance (Annual)', 'advanced-mortgage-calculator' ),
				'hoa_fee'                    => __( 'Monthly HOA Fee', 'advanced-mortgage-calculator' ),
				'extra_payment'              => __( 'Extra Monthly Payment', 'advanced-mortgage-calculator' ),
				'payment_frequency'          => __( 'Payment Frequency', 'advanced-mortgage-calculator' ),
				'payment_monthly'            => __( 'Monthly', 'advanced-mortgage-calculator' ),
				'payment_biweekly'           => __( 'Bi-weekly', 'advanced-mortgage-calculator' ),
				'estimated_monthly_payment'  => __( 'Estimated Monthly Payment', 'advanced-mortgage-calculator' ),
				'principal_interest'         => __( 'Principal & Interest', 'advanced-mortgage-calculator' ),
				'property_tax_monthly'       => __( 'Property Tax', 'advanced-mortgage-calculator' ),
				'pmi_monthly'                => __( 'PMI', 'advanced-mortgage-calculator' ),
				'home_insurance_monthly'     => __( 'Home Insurance', 'advanced-mortgage-calculator' ),
				'hoa_monthly'                => __( 'HOA', 'advanced-mortgage-calculator' ),
				'monthly_vs_biweekly'        => __( 'Monthly vs Bi-Weekly Payment', 'advanced-mortgage-calculator' ),
				'show_amortization'          => __( 'Show Amortization Table', 'advanced-mortgage-calculator' ),
				'hide_amortization'          => __( 'Hide Amortization Table', 'advanced-mortgage-calculator' ),
				'download_csv'               => __( 'Download CSV', 'advanced-mortgage-calculator' ),
				'print'                      => __( 'Print', 'advanced-mortgage-calculator' ),
				'loan_summary'               => __( 'Loan Summary', 'advanced-mortgage-calculator' ),
				'visual_breakdown'           => __( 'Visual Breakdown', 'advanced-mortgage-calculator' ),
				'amortization_table'         => __( 'Amortization Table', 'advanced-mortgage-calculator' ),
				'total_interest_paid'        => __( 'Total Interest Paid', 'advanced-mortgage-calculator' ),
				'total_property_tax_paid'    => __( 'Total Property Tax Paid', 'advanced-mortgage-calculator' ),
				'total_pmi_paid'             => __( 'Total PMI Paid', 'advanced-mortgage-calculator' ),
				'total_home_insurance_paid'  => __( 'Total Home Insurance Paid', 'advanced-mortgage-calculator' ),
				'total_hoa_paid'             => __( 'Total HOA Paid', 'advanced-mortgage-calculator' ),
				'total_amount_paid'          => __( 'Total Amount Paid Over Life', 'advanced-mortgage-calculator' ),
				'loan_payoff_date'           => __( 'Loan Payoff Date', 'advanced-mortgage-calculator' ),
				'monthly_payment_amount'     => __( 'Monthly Payment Amount', 'advanced-mortgage-calculator' ),
				'biweekly_payment_amount'    => __( 'Bi-Weekly Payment Amount', 'advanced-mortgage-calculator' ),
				'standard_payoff_date'       => __( 'Standard Payoff Date', 'advanced-mortgage-calculator' ),
				'biweekly_payoff_date'       => __( 'Bi-Weekly Payoff Date', 'advanced-mortgage-calculator' ),
				'standard_total_interest'    => __( 'Standard Total Interest', 'advanced-mortgage-calculator' ),
				'biweekly_total_interest'    => __( 'Bi-Weekly Total Interest', 'advanced-mortgage-calculator' ),
				'total_interest_savings'     => __( 'Total Interest Savings', 'advanced-mortgage-calculator' ),
				'time_saved'                 => __( 'Time Saved', 'advanced-mortgage-calculator' ),
				'results_disclaimer'         => __( 'This calculator provides estimates only and does not represent a loan offer, approval, or financial advice.', 'advanced-mortgage-calculator' ),
				'year_filter'                => __( 'Filter by Year', 'advanced-mortgage-calculator' ),
				'search_schedule'            => __( 'Search payment # or date', 'advanced-mortgage-calculator' ),
				'monthly_payment_after_pmi'  => __( 'Monthly Payment After PMI Ends', 'advanced-mortgage-calculator' ),
				'pmi_end_date'               => __( 'PMI End Date', 'advanced-mortgage-calculator' ),
				'number_of_pmi_payments'     => __( 'Number of PMI Payments', 'advanced-mortgage-calculator' ),
			),
		);
	}
}

AMC_Plugin::instance();

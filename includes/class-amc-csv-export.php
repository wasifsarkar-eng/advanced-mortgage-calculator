<?php
/**
 * CSV export handler.
 *
 * @package AdvancedMortgageCalculator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AMC_CSV_Export {
	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wp_ajax_amc_export_csv', array( $this, 'handle_export' ) );
		add_action( 'wp_ajax_nopriv_amc_export_csv', array( $this, 'handle_export' ) );
	}

	/**
	 * AJAX export.
	 *
	 * @return void
	 */
	public function handle_export() {
		check_ajax_referer( 'amc_frontend_nonce', 'nonce' );

		$schedule = isset( $_POST['schedule'] ) ? json_decode( wp_unslash( $_POST['schedule'] ), true ) : array();

		if ( empty( $schedule ) || ! is_array( $schedule ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Missing amortization data.', 'advanced-mortgage-calculator' ),
				),
				400
			);
		}

		$handle = fopen( 'php://temp', 'r+' );

		fputcsv(
			$handle,
			array(
				__( 'Payment #', 'advanced-mortgage-calculator' ),
				__( 'Payment Date', 'advanced-mortgage-calculator' ),
				__( 'Beginning Balance', 'advanced-mortgage-calculator' ),
				__( 'Monthly Payment', 'advanced-mortgage-calculator' ),
				__( 'Principal Paid', 'advanced-mortgage-calculator' ),
				__( 'Interest Paid', 'advanced-mortgage-calculator' ),
				__( 'PMI Paid', 'advanced-mortgage-calculator' ),
				__( 'Property Tax Paid', 'advanced-mortgage-calculator' ),
				__( 'Home Insurance', 'advanced-mortgage-calculator' ),
				__( 'HOA Fee', 'advanced-mortgage-calculator' ),
				__( 'Extra Payment', 'advanced-mortgage-calculator' ),
				__( 'Ending Balance', 'advanced-mortgage-calculator' ),
			)
		);

		foreach ( $schedule as $row ) {
			fputcsv(
				$handle,
				array(
					isset( $row['payment_number'] ) ? (int) $row['payment_number'] : '',
					isset( $row['payment_date'] ) ? sanitize_text_field( $row['payment_date'] ) : '',
					isset( $row['beginning_balance'] ) ? (float) $row['beginning_balance'] : 0,
					isset( $row['monthly_payment'] ) ? (float) $row['monthly_payment'] : 0,
					isset( $row['principal_paid'] ) ? (float) $row['principal_paid'] : 0,
					isset( $row['interest_paid'] ) ? (float) $row['interest_paid'] : 0,
					isset( $row['pmi_paid'] ) ? (float) $row['pmi_paid'] : 0,
					isset( $row['property_tax_paid'] ) ? (float) $row['property_tax_paid'] : 0,
					isset( $row['home_insurance'] ) ? (float) $row['home_insurance'] : 0,
					isset( $row['hoa_fee'] ) ? (float) $row['hoa_fee'] : 0,
					isset( $row['extra_payment'] ) ? (float) $row['extra_payment'] : 0,
					isset( $row['ending_balance'] ) ? (float) $row['ending_balance'] : 0,
				)
			);
		}

		rewind( $handle );
		$csv = stream_get_contents( $handle );
		fclose( $handle );

		wp_send_json_success(
			array(
				'filename' => 'amortization-schedule-' . gmdate( 'Ymd-His' ) . '.csv',
				'content'  => base64_encode( (string) $csv ),
			)
		);
	}
}

<?php
/**
 * Mortgage calculator engine.
 *
 * @package AdvancedMortgageCalculator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AMC_Calculator {
	/**
	 * Formula engine.
	 *
	 * @var AMC_Formula_Engine
	 */
	private $formula_engine;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->formula_engine = new AMC_Formula_Engine();
	}

	/**
	 * Calculate mortgage data.
	 *
	 * @param array<string, mixed> $input Input values.
	 * @param array<string, mixed> $settings Settings.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function calculate( $input, $settings ) {
		$general  = $settings['general'];
		$formulas = $settings['formulas'];

		$home_value           = max( 0, (float) $input['home_value'] );
		$down_payment         = max( 0, (float) $input['down_payment'] );
		$annual_interest_rate = max( 0, (float) $input['annual_interest_rate'] );
		$loan_term_years      = max( 1, (float) $input['loan_term_years'] );
		$property_tax_mode    = 'fixed' === $input['property_tax_mode'] ? 'fixed' : 'percentage';
		$property_tax_value   = max( 0, (float) $input['property_tax_value'] );
		$pmi_rate             = max( 0, (float) $input['pmi_rate'] );
		$annual_insurance     = max( 0, (float) $input['annual_home_insurance'] );
		$monthly_hoa          = max( 0, (float) $input['monthly_hoa'] );
		$extra_payment        = max( 0, (float) $input['extra_payment'] );
		$start_month          = min( 12, max( 1, (int) $input['start_month'] ) );
		$start_year           = max( 1970, (int) $input['start_year'] );

		$loan_amount = $this->evaluate_formula(
			$formulas['loan_amount'],
			array(
				'home_value'    => $home_value,
				'down_payment'  => $down_payment,
				'loan_amount'   => max( 0, $home_value - $down_payment ),
			)
		);

		if ( is_wp_error( $loan_amount ) ) {
			return $loan_amount;
		}

		$loan_amount = max( 0, (float) $loan_amount );

		$monthly_interest_rate = $this->evaluate_formula(
			$formulas['monthly_interest_rate'],
			array(
				'annual_interest_rate'  => $annual_interest_rate,
				'monthly_interest_rate' => $annual_interest_rate / 100 / 12,
			)
		);
		if ( is_wp_error( $monthly_interest_rate ) ) {
			return $monthly_interest_rate;
		}

		$total_months = $this->evaluate_formula(
			$formulas['total_months'],
			array(
				'loan_term_years' => $loan_term_years,
				'total_months'    => $loan_term_years * 12,
			)
		);
		if ( is_wp_error( $total_months ) ) {
			return $total_months;
		}

		$total_months           = max( 1, (int) round( (float) $total_months ) );
		$monthly_interest_rate  = (float) $monthly_interest_rate;
		$monthly_pi             = $this->calculate_monthly_pi( $loan_amount, $monthly_interest_rate, $total_months );
		$property_tax_variables = array(
			'home_value'         => $home_value,
			'property_tax_rate'  => $property_tax_value,
			'annual_property_tax'=> $property_tax_value,
		);
		$monthly_property_tax   = $this->evaluate_formula(
			'fixed' === $property_tax_mode ? $formulas['monthly_property_tax_fixed'] : $formulas['monthly_property_tax_percentage'],
			$property_tax_variables
		);

		if ( is_wp_error( $monthly_property_tax ) ) {
			return $monthly_property_tax;
		}

		$monthly_home_insurance = $this->evaluate_formula(
			$formulas['monthly_home_insurance'],
			array(
				'annual_home_insurance' => $annual_insurance,
			)
		);
		if ( is_wp_error( $monthly_home_insurance ) ) {
			return $monthly_home_insurance;
		}

		$pmi_threshold = $this->evaluate_formula(
			$formulas['pmi_threshold'],
			array(
				'ltv'                 => 100,
				'loan_balance'        => $loan_amount,
				'home_value'          => $home_value,
				'pmi_threshold_value' => (float) $general['pmi_ltv_threshold'],
			)
		);
		if ( is_wp_error( $pmi_threshold ) ) {
			return $pmi_threshold;
		}

		$pmi_threshold         = max( 0, (float) $pmi_threshold );
		$scheduled_extra       = $this->evaluate_formula(
			$formulas['extra_payment_handling'],
			array(
				'scheduled_extra_payment' => $extra_payment,
				'extra_payment'           => $extra_payment,
			)
		);
		$scheduled_extra       = is_wp_error( $scheduled_extra ) ? $extra_payment : max( 0, (float) $scheduled_extra );
		$amortization          = $this->build_amortization_schedule(
			$loan_amount,
			$monthly_pi,
			$monthly_interest_rate,
			$total_months,
			array(
				'monthly_property_tax'   => (float) $monthly_property_tax,
				'monthly_home_insurance' => (float) $monthly_home_insurance,
				'monthly_hoa'            => $monthly_hoa,
				'pmi_rate'               => $pmi_rate,
				'pmi_threshold'          => $pmi_threshold,
				'extra_payment'          => $scheduled_extra,
				'home_value'             => $home_value,
				'start_month'            => $start_month,
				'start_year'             => $start_year,
				'monthly_pmi_formula'    => $formulas['monthly_pmi'],
				'total_monthly_formula'  => $formulas['total_monthly_payment'],
			)
		);

		if ( is_wp_error( $amortization ) ) {
			return $amortization;
		}

		$biweekly = $this->calculate_biweekly_comparison(
			$loan_amount,
			$annual_interest_rate,
			$monthly_pi,
			$loan_term_years,
			$this->evaluate_formula( $formulas['biweekly_payment_multiplier'], array( 'monthly_principal_interest' => $monthly_pi ) ),
			$this->evaluate_formula( $formulas['payments_per_year'], array( 'payments_per_year' => 26 ) ),
			$start_month,
			$start_year
		);

		if ( is_wp_error( $biweekly ) ) {
			return $biweekly;
		}

		return array(
			'loan_amount'              => $loan_amount,
			'monthly_principal_interest' => $monthly_pi,
			'monthly_property_tax'     => (float) $monthly_property_tax,
			'monthly_home_insurance'   => (float) $monthly_home_insurance,
			'amortization'             => $amortization,
			'biweekly'                 => $biweekly,
		);
	}

	/**
	 * Evaluate a formula with variables.
	 *
	 * @param string               $formula Formula.
	 * @param array<string, float> $variables Variables.
	 * @return float|\WP_Error
	 */
	private function evaluate_formula( $formula, $variables ) {
		return $this->formula_engine->evaluate( $formula, $variables );
	}

	/**
	 * Fixed-rate principal and interest payment.
	 *
	 * @param float $principal Principal.
	 * @param float $rate Monthly rate.
	 * @param int   $months Months.
	 * @return float
	 */
	private function calculate_monthly_pi( $principal, $rate, $months ) {
		if ( $months <= 0 ) {
			return 0.0;
		}

		if ( $rate <= 0 ) {
			return $principal / $months;
		}

		$factor = pow( 1 + $rate, $months );
		return $principal * ( $rate * $factor ) / ( $factor - 1 );
	}

	/**
	 * Build amortization schedule.
	 *
	 * @param float                $loan_amount Principal.
	 * @param float                $monthly_pi Monthly PI.
	 * @param float                $monthly_rate Monthly rate.
	 * @param int                  $total_months Number of months.
	 * @param array<string, mixed> $context Context.
	 * @return array<string, mixed>|\WP_Error
	 */
	private function build_amortization_schedule( $loan_amount, $monthly_pi, $monthly_rate, $total_months, $context ) {
		$schedule              = array();
		$balance               = $loan_amount;
		$total_interest        = 0.0;
		$total_tax             = 0.0;
		$total_pmi             = 0.0;
		$total_insurance       = 0.0;
		$total_hoa             = 0.0;
		$total_paid            = 0.0;
		$pmi_end_date          = '';
		$pmi_payments          = 0;
		$start_date            = DateTimeImmutable::createFromFormat( '!Y-n-j', $context['start_year'] . '-' . $context['start_month'] . '-1', wp_timezone() );
		$monthly_property_tax  = (float) $context['monthly_property_tax'];
		$monthly_insurance     = (float) $context['monthly_home_insurance'];
		$monthly_hoa           = (float) $context['monthly_hoa'];
		$pmi_threshold         = (float) $context['pmi_threshold'];
		$extra_payment         = (float) $context['extra_payment'];
		$monthly_pmi_formula   = $context['monthly_pmi_formula'];
		$total_monthly_formula = $context['total_monthly_formula'];
		$monthly_after_pmi     = 0.0;

		for ( $payment = 1; $payment <= $total_months && $balance > 0.01; $payment++ ) {
			$interest     = $balance * $monthly_rate;
			$principal    = $monthly_pi - $interest;
			$principal    = max( 0, $principal );
			$ltv          = $context['home_value'] > 0 ? ( $balance / $context['home_value'] ) * 100 : 0;
			$monthly_pmi  = 0.0;
			$payment_date = $start_date->modify( '+' . ( $payment - 1 ) . ' months' );

			if ( $ltv > $pmi_threshold ) {
				$monthly_pmi = $this->evaluate_formula(
					$monthly_pmi_formula,
					array(
						'loan_balance' => $balance,
						'pmi_rate'     => (float) $context['pmi_rate'],
						'ltv'          => $ltv,
					)
				);
				if ( is_wp_error( $monthly_pmi ) ) {
					return $monthly_pmi;
				}
				$monthly_pmi = max( 0, (float) $monthly_pmi );
				++$pmi_payments;
			} elseif ( '' === $pmi_end_date ) {
				$pmi_end_date      = $payment_date->format( 'F Y' );
				$monthly_after_pmi = $monthly_pi + $monthly_property_tax + $monthly_insurance + $monthly_hoa + $extra_payment;
			}

			$applied_extra = min( $extra_payment, max( 0, $balance - $principal ) );
			if ( $principal + $applied_extra > $balance ) {
				$principal     = min( $principal, $balance );
				$applied_extra = max( 0, $balance - $principal );
			}

			$ending_balance = max( 0, $balance - $principal - $applied_extra );
			$total_payment  = $this->evaluate_formula(
				$total_monthly_formula,
				array(
					'monthly_principal_interest' => $monthly_pi,
					'monthly_property_tax'       => $monthly_property_tax,
					'monthly_pmi'                => $monthly_pmi,
					'monthly_home_insurance'     => $monthly_insurance,
					'monthly_hoa'                => $monthly_hoa,
					'extra_payment'              => $applied_extra,
				)
			);

			if ( is_wp_error( $total_payment ) ) {
				return $total_payment;
			}

			$total_interest  += $interest;
			$total_tax       += $monthly_property_tax;
			$total_pmi       += $monthly_pmi;
			$total_insurance += $monthly_insurance;
			$total_hoa       += $monthly_hoa;
			$total_paid      += (float) $total_payment;

			$schedule[] = array(
				'payment_number'   => $payment,
				'payment_date'     => $payment_date->format( 'Y-m-d' ),
				'beginning_balance'=> $balance,
				'monthly_payment'  => (float) $total_payment,
				'principal_paid'   => $principal,
				'interest_paid'    => $interest,
				'pmi_paid'         => $monthly_pmi,
				'property_tax_paid'=> $monthly_property_tax,
				'home_insurance'   => $monthly_insurance,
				'hoa_fee'          => $monthly_hoa,
				'extra_payment'    => $applied_extra,
				'ending_balance'   => $ending_balance,
				'year'             => (int) $payment_date->format( 'Y' ),
			);

			$balance = $ending_balance;
		}

		if ( '' === $pmi_end_date ) {
			$pmi_end_date      = __( 'Never', 'advanced-mortgage-calculator' );
			$monthly_after_pmi = $monthly_pi + $monthly_property_tax + $monthly_insurance + $monthly_hoa + $extra_payment;
		}

		$last_payment = end( $schedule );

		return array(
			'schedule'                  => $schedule,
			'total_interest'            => $total_interest,
			'total_property_tax'        => $total_tax,
			'total_pmi'                 => $total_pmi,
			'total_home_insurance'      => $total_insurance,
			'total_hoa'                 => $total_hoa,
			'total_amount_paid'         => $total_paid,
			'payoff_date'               => $last_payment ? gmdate( 'F Y', strtotime( $last_payment['payment_date'] ) ) : '',
			'pmi_end_date'              => $pmi_end_date,
			'pmi_payments'              => $pmi_payments,
			'monthly_payment_after_pmi' => $monthly_after_pmi,
		);
	}

	/**
	 * Calculate bi-weekly comparison.
	 *
	 * @param float      $principal Loan principal.
	 * @param float      $annual_rate Annual rate.
	 * @param float      $monthly_pi Monthly PI payment.
	 * @param float      $term_years Loan term in years.
	 * @param float|WP_Error $multiplier Formula result.
	 * @param float|WP_Error $payments_per_year Formula result.
	 * @param int        $start_month Start month.
	 * @param int        $start_year Start year.
	 * @return array<string, mixed>|\WP_Error
	 */
	private function calculate_biweekly_comparison( $principal, $annual_rate, $monthly_pi, $term_years, $multiplier, $payments_per_year, $start_month, $start_year ) {
		if ( is_wp_error( $multiplier ) ) {
			return $multiplier;
		}

		if ( is_wp_error( $payments_per_year ) ) {
			return $payments_per_year;
		}

		$payments_per_year = max( 1, (int) round( (float) $payments_per_year ) );
		$biweekly_payment  = $monthly_pi * (float) $multiplier;
		$periodic_rate     = $annual_rate / 100 / $payments_per_year;
		$balance           = $principal;
		$total_interest    = 0.0;
		$periods           = 0;
		$start_date        = DateTimeImmutable::createFromFormat( '!Y-n-j', $start_year . '-' . $start_month . '-1', wp_timezone() );

		while ( $balance > 0.01 && $periods < 3000 ) {
			$interest  = $balance * $periodic_rate;
			$principal_paid = max( 0, $biweekly_payment - $interest );
			if ( $principal_paid > $balance ) {
				$principal_paid = $balance;
			}
			$balance        -= $principal_paid;
			$total_interest += $interest;
			++$periods;
		}

		$standard_months         = (int) round( $term_years * 12 );
		$biweekly_months         = (int) round( ( $periods / $payments_per_year ) * 12 );
		$standard_interest_total = ( $monthly_pi * $standard_months ) - $principal;
		$payoff_date             = $start_date->modify( '+' . floor( ( $periods / $payments_per_year ) * 365 ) . ' days' );

		return array(
			'monthly_payment'       => $monthly_pi,
			'biweekly_payment'      => $biweekly_payment,
			'standard_payoff_date'  => $start_date->modify( '+' . $standard_months . ' months' )->format( 'F Y' ),
			'biweekly_payoff_date'  => $payoff_date->format( 'F Y' ),
			'standard_total_interest' => $standard_interest_total,
			'biweekly_total_interest' => $total_interest,
			'total_interest_savings'  => max( 0, $standard_interest_total - $total_interest ),
			'months_saved'            => max( 0, $standard_months - $biweekly_months ),
			'years_saved'             => max( 0, round( ( $standard_months - $biweekly_months ) / 12, 1 ) ),
		);
	}
}

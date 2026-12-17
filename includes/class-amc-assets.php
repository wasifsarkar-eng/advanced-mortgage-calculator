<?php
/**
 * Asset registration.
 *
 * @package AdvancedMortgageCalculator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AMC_Assets {
	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'register_frontend_assets' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
	}

	/**
	 * Register frontend assets.
	 *
	 * @return void
	 */
	public function register_frontend_assets() {
		wp_register_style(
			'amc-frontend',
			AMC_PLUGIN_URL . 'assets/css/frontend.css',
			array(),
			AMC_VERSION
		);

		wp_register_script(
			'amc-frontend',
			AMC_PLUGIN_URL . 'assets/js/frontend.js',
			array(),
			AMC_VERSION,
			true
		);
	}

	/**
	 * Enqueue frontend assets with settings.
	 *
	 * @param array<string, mixed> $payload Localized payload.
	 * @return void
	 */
	public function enqueue_frontend_assets( $payload ) {
		wp_enqueue_style( 'amc-frontend' );
		wp_enqueue_script( 'amc-frontend' );
		wp_localize_script( 'amc-frontend', 'amcFrontend', $payload );
	}

	/**
	 * Enqueue admin assets on plugin page.
	 *
	 * @param string $hook Hook suffix.
	 * @return void
	 */
	public function enqueue_admin_assets( $hook ) {
		if ( false === strpos( $hook, 'mortgage-calculator' ) ) {
			return;
		}

		wp_enqueue_style(
			'amc-admin',
			AMC_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			AMC_VERSION
		);

		wp_enqueue_script(
			'amc-admin',
			AMC_PLUGIN_URL . 'assets/js/admin.js',
			array(),
			AMC_VERSION,
			true
		);

		wp_localize_script(
			'amc-admin',
			'amcAdmin',
			array(
				'exampleVariables' => AMC_Admin_Settings::get_formula_example_variables(),
				'i18n'             => array(
					'valid'   => __( 'Formula preview ready', 'advanced-mortgage-calculator' ),
					'invalid' => __( 'Invalid formula', 'advanced-mortgage-calculator' ),
				),
			)
		);
	}
}

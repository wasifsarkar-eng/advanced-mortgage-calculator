<?php
/**
 * Admin settings page.
 *
 * @package AdvancedMortgageCalculator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AMC_Admin_Settings {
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

		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_post_amc_export_settings', array( $this, 'export_settings' ) );
		add_action( 'admin_post_amc_import_settings', array( $this, 'import_settings' ) );
		add_action( 'admin_post_amc_reset_settings', array( $this, 'reset_settings' ) );
	}

	/**
	 * Example variables for formula previews.
	 *
	 * @return array<string, float>
	 */
	public static function get_formula_example_variables() {
		return array(
			'home_value'                => 425000,
			'down_payment'              => 85000,
			'loan_amount'               => 340000,
			'annual_interest_rate'      => 6.5,
			'monthly_interest_rate'     => 0.065 / 12,
			'loan_term_years'           => 30,
			'total_months'              => 360,
			'property_tax_rate'         => 1.2,
			'annual_property_tax'       => 5100,
			'annual_home_insurance'     => 1800,
			'monthly_hoa'               => 120,
			'pmi_rate'                  => 0.5,
			'ltv'                       => 80,
			'loan_balance'              => 340000,
			'extra_payment'             => 150,
			'monthly_principal_interest'=> 2148.37,
			'monthly_property_tax'      => 425,
			'monthly_pmi'               => 141.67,
			'monthly_home_insurance'    => 150,
			'scheduled_extra_payment'   => 150,
			'payments_per_year'         => 26,
			'pmi_threshold_value'       => 80,
		);
	}

	/**
	 * Register admin menu.
	 *
	 * @return void
	 */
	public function register_menu() {
		add_menu_page(
			__( 'Mortgage Calculator', 'advanced-mortgage-calculator' ),
			__( 'Mortgage Calculator', 'advanced-mortgage-calculator' ),
			'manage_options',
			'mortgage-calculator',
			array( $this, 'render_page' ),
			'dashicons-calculator',
			56
		);
	}

	/**
	 * Register settings, sections, fields.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'amc_settings_group',
			'amc_settings',
			array( $this, 'sanitize_settings' )
		);

		$this->register_tab_fields( 'general', $this->get_general_fields(), __( 'General Settings', 'advanced-mortgage-calculator' ) );
		$this->register_tab_fields( 'formulas', $this->get_formula_fields(), __( 'Formula Settings', 'advanced-mortgage-calculator' ) );
		$this->register_tab_fields( 'styling', $this->get_styling_fields(), __( 'Styling Settings', 'advanced-mortgage-calculator' ) );
		$this->register_tab_fields( 'labels', $this->get_label_fields(), __( 'Text & Labels', 'advanced-mortgage-calculator' ) );
	}

	/**
	 * Register fields for tab.
	 *
	 * @param string               $tab Tab.
	 * @param array<string, mixed> $fields Fields.
	 * @param string               $title Section title.
	 * @return void
	 */
	private function register_tab_fields( $tab, $fields, $title ) {
		add_settings_section(
			'amc_section_' . $tab,
			$title,
			'__return_false',
			'amc_' . $tab
		);

		foreach ( $fields as $key => $args ) {
			add_settings_field(
				'amc_' . $tab . '_' . $key,
				$args['label'],
				array( $this, 'render_field' ),
				'amc_' . $tab,
				'amc_section_' . $tab,
				array(
					'tab' => $tab,
					'key' => $key,
					'args'=> $args,
				)
			);
		}
	}

	/**
	 * Sanitize settings.
	 *
	 * @param array<string, mixed> $input Submitted values.
	 * @return array<string, mixed>
	 */
	public function sanitize_settings( $input ) {
		$defaults = AMC_Plugin::get_default_settings();
		$current  = AMC_Plugin::get_settings();
		$output   = $current;

		foreach ( $this->get_field_map() as $tab => $fields ) {
			$output[ $tab ] = isset( $output[ $tab ] ) && is_array( $output[ $tab ] ) ? $output[ $tab ] : array();
			foreach ( $fields as $key => $field ) {
				$value = isset( $input[ $tab ][ $key ] ) ? $input[ $tab ][ $key ] : null;

				if ( 'checkbox' === $field['type'] ) {
					$output[ $tab ][ $key ] = $value ? 'yes' : 'no';
					continue;
				}

				if ( null === $value ) {
					$output[ $tab ][ $key ] = $current[ $tab ][ $key ] ?? $defaults[ $tab ][ $key ];
					continue;
				}

				switch ( $field['type'] ) {
					case 'number':
						$output[ $tab ][ $key ] = is_numeric( $value ) ? 0 + $value : 0;
						break;
					case 'textarea':
						$output[ $tab ][ $key ] = wp_kses_post( $value );
						break;
					case 'color':
						$output[ $tab ][ $key ] = sanitize_hex_color( $value ) ? sanitize_hex_color( $value ) : $defaults[ $tab ][ $key ];
						break;
					case 'formula':
						$formula = sanitize_text_field( $value );
						$valid   = $this->formula_engine->validate( $formula, self::get_formula_example_variables() );
						if ( is_wp_error( $valid ) ) {
							add_settings_error(
								'amc_settings',
								'amc_formula_' . $key,
								sprintf(
									/* translators: 1: formula label, 2: error */
									__( '%1$s: %2$s', 'advanced-mortgage-calculator' ),
									$field['label'],
									$valid->get_error_message()
								),
								'error'
							);
							$output[ $tab ][ $key ] = $current[ $tab ][ $key ] ?? $defaults[ $tab ][ $key ];
						} else {
							$output[ $tab ][ $key ] = $formula;
						}
						break;
					case 'select':
						$options = array_keys( $field['options'] );
						$output[ $tab ][ $key ] = in_array( (string) $value, $options, true ) ? (string) $value : $defaults[ $tab ][ $key ];
						break;
					default:
						$output[ $tab ][ $key ] = sanitize_text_field( $value );
						break;
				}
			}
		}

		add_settings_error( 'amc_settings', 'amc_settings_saved', __( 'Settings saved.', 'advanced-mortgage-calculator' ), 'updated' );
		return $output;
	}

	/**
	 * Render page.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$tab      = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general';
		$tabs     = $this->get_tabs();
		$settings = AMC_Plugin::get_settings();
		?>
		<div class="wrap amc-admin-wrap">
			<h1><?php esc_html_e( 'Mortgage Calculator', 'advanced-mortgage-calculator' ); ?></h1>
			<?php settings_errors( 'amc_settings' ); ?>
			<nav class="nav-tab-wrapper amc-nav-tabs">
				<?php foreach ( $tabs as $slug => $label ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=mortgage-calculator&tab=' . $slug ) ); ?>" class="nav-tab <?php echo $slug === $tab ? 'nav-tab-active' : ''; ?>">
						<?php echo esc_html( $label ); ?>
					</a>
				<?php endforeach; ?>
			</nav>

			<?php if ( 'import-export' === $tab ) : ?>
				<?php $this->render_import_export_tab( $settings ); ?>
			<?php else : ?>
				<form method="post" action="options.php" class="amc-settings-form">
					<?php
					settings_fields( 'amc_settings_group' );
					do_settings_sections( 'amc_' . $tab );
					submit_button();
					?>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render field.
	 *
	 * @param array<string, mixed> $meta Metadata.
	 * @return void
	 */
	public function render_field( $meta ) {
		$settings = AMC_Plugin::get_settings();
		$tab      = $meta['tab'];
		$key      = $meta['key'];
		$args     = $meta['args'];
		$value    = $settings[ $tab ][ $key ] ?? '';
		$name     = 'amc_settings[' . $tab . '][' . $key . ']';
		$type     = $args['type'];

		echo '<div class="amc-field amc-field-' . esc_attr( $type ) . '">';

		switch ( $type ) {
			case 'textarea':
				printf(
					'<textarea class="large-text" rows="%d" name="%s" %s>%s</textarea>',
					isset( $args['rows'] ) ? (int) $args['rows'] : 4,
					esc_attr( $name ),
					isset( $args['placeholder'] ) ? 'placeholder="' . esc_attr( $args['placeholder'] ) . '"' : '',
					esc_textarea( $value )
				);
				break;
			case 'number':
				printf(
					'<input type="number" class="regular-text" step="%s" min="%s" name="%s" value="%s" />',
					esc_attr( $args['step'] ?? '0.01' ),
					esc_attr( $args['min'] ?? '0' ),
					esc_attr( $name ),
					esc_attr( (string) $value )
				);
				break;
			case 'select':
				printf( '<select name="%s">', esc_attr( $name ) );
				foreach ( $args['options'] as $option_value => $option_label ) {
					printf(
						'<option value="%s" %s>%s</option>',
						esc_attr( (string) $option_value ),
						selected( (string) $value, (string) $option_value, false ),
						esc_html( $option_label )
					);
				}
				echo '</select>';
				break;
			case 'checkbox':
				printf(
					'<label><input type="checkbox" name="%s" value="yes" %s /> %s</label>',
					esc_attr( $name ),
					checked( 'yes', $value, false ),
					esc_html__( 'Enabled', 'advanced-mortgage-calculator' )
				);
				break;
			case 'color':
				printf(
					'<input type="text" class="regular-text amc-color-field" name="%s" value="%s" />',
					esc_attr( $name ),
					esc_attr( (string) $value )
				);
				break;
			case 'formula':
				printf(
					'<input type="text" class="large-text amc-formula-input" name="%s" value="%s" data-default="%s" data-preview-target="preview-%s" />',
					esc_attr( $name ),
					esc_attr( (string) $value ),
					esc_attr( (string) $args['default_formula'] ),
					esc_attr( $key )
				);
				echo '<div class="amc-formula-tools">';
				printf(
					'<button type="button" class="button button-secondary amc-restore-formula" data-target="%s">%s</button>',
					esc_attr( $key ),
					esc_html__( 'Restore Default Formula', 'advanced-mortgage-calculator' )
				);
				echo '</div>';
				printf(
					'<div id="preview-%s" class="amc-formula-preview" data-formula="%s"></div>',
					esc_attr( $key ),
					esc_attr( (string) $value )
				);
				break;
			default:
				printf(
					'<input type="text" class="regular-text" name="%s" value="%s" %s />',
					esc_attr( $name ),
					esc_attr( (string) $value ),
					isset( $args['placeholder'] ) ? 'placeholder="' . esc_attr( $args['placeholder'] ) . '"' : ''
				);
				break;
		}

		if ( ! empty( $args['description'] ) ) {
			echo '<p class="description">' . wp_kses_post( $args['description'] ) . '</p>';
		}

		echo '</div>';
	}

	/**
	 * Export settings JSON.
	 *
	 * @return void
	 */
	public function export_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized request.', 'advanced-mortgage-calculator' ) );
		}

		check_admin_referer( 'amc_export_settings' );
		$settings = AMC_Plugin::get_settings();

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=amc-settings-' . gmdate( 'Ymd-His' ) . '.json' );
		echo wp_json_encode( $settings, JSON_PRETTY_PRINT );
		exit;
	}

	/**
	 * Import settings JSON.
	 *
	 * @return void
	 */
	public function import_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized request.', 'advanced-mortgage-calculator' ) );
		}

		check_admin_referer( 'amc_import_settings' );

		if ( empty( $_FILES['amc_settings_file']['tmp_name'] ) ) {
			$this->redirect_with_notice( 'import-error' );
		}

		$tmp_name = isset( $_FILES['amc_settings_file']['tmp_name'] ) ? $_FILES['amc_settings_file']['tmp_name'] : '';
		$contents = $tmp_name ? file_get_contents( $tmp_name ) : false;
		$data     = json_decode( (string) $contents, true );

		if ( ! is_array( $data ) ) {
			$this->redirect_with_notice( 'import-invalid' );
		}

		update_option( 'amc_settings', $this->sanitize_settings( $data ) );
		$this->redirect_with_notice( 'import-success' );
	}

	/**
	 * Reset settings.
	 *
	 * @return void
	 */
	public function reset_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized request.', 'advanced-mortgage-calculator' ) );
		}

		check_admin_referer( 'amc_reset_settings' );
		update_option( 'amc_settings', AMC_Plugin::get_default_settings() );
		$this->redirect_with_notice( 'reset-success' );
	}

	/**
	 * Redirect helper.
	 *
	 * @param string $notice Notice key.
	 * @return void
	 */
	private function redirect_with_notice( $notice ) {
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'   => 'mortgage-calculator',
					'tab'    => 'import-export',
					'notice' => $notice,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Import/export tab.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @return void
	 */
	private function render_import_export_tab( $settings ) {
		$notice = isset( $_GET['notice'] ) ? sanitize_key( wp_unslash( $_GET['notice'] ) ) : '';
		$map    = array(
			'import-success' => __( 'Settings imported successfully.', 'advanced-mortgage-calculator' ),
			'import-error'   => __( 'Please choose a JSON file to import.', 'advanced-mortgage-calculator' ),
			'import-invalid' => __( 'The uploaded file is not valid settings JSON.', 'advanced-mortgage-calculator' ),
			'reset-success'  => __( 'Settings reset to defaults.', 'advanced-mortgage-calculator' ),
		);

		if ( isset( $map[ $notice ] ) ) {
			echo '<div class="notice notice-info"><p>' . esc_html( $map[ $notice ] ) . '</p></div>';
		}
		?>
		<div class="amc-import-export-grid">
			<div class="amc-panel">
				<h2><?php esc_html_e( 'Export Settings', 'advanced-mortgage-calculator' ); ?></h2>
				<p><?php esc_html_e( 'Download the full calculator configuration as a JSON file.', 'advanced-mortgage-calculator' ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'amc_export_settings' ); ?>
					<input type="hidden" name="action" value="amc_export_settings" />
					<?php submit_button( __( 'Export JSON', 'advanced-mortgage-calculator' ), 'secondary', 'submit', false ); ?>
				</form>
			</div>
			<div class="amc-panel">
				<h2><?php esc_html_e( 'Import Settings', 'advanced-mortgage-calculator' ); ?></h2>
				<p><?php esc_html_e( 'Upload a previously exported JSON file.', 'advanced-mortgage-calculator' ); ?></p>
				<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'amc_import_settings' ); ?>
					<input type="hidden" name="action" value="amc_import_settings" />
					<input type="file" name="amc_settings_file" accept="application/json,.json" required />
					<?php submit_button( __( 'Import JSON', 'advanced-mortgage-calculator' ), 'primary', 'submit', false ); ?>
				</form>
			</div>
			<div class="amc-panel">
				<h2><?php esc_html_e( 'Reset Settings', 'advanced-mortgage-calculator' ); ?></h2>
				<p><?php esc_html_e( 'Restore all plugin settings to their original defaults.', 'advanced-mortgage-calculator' ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return window.confirm('Reset all mortgage calculator settings to defaults?');">
					<?php wp_nonce_field( 'amc_reset_settings' ); ?>
					<input type="hidden" name="action" value="amc_reset_settings" />
					<?php submit_button( __( 'Reset to Defaults', 'advanced-mortgage-calculator' ), 'delete', 'submit', false ); ?>
				</form>
			</div>
		</div>
		<div class="amc-panel">
			<h2><?php esc_html_e( 'Current Configuration Snapshot', 'advanced-mortgage-calculator' ); ?></h2>
			<textarea class="large-text code" rows="18" readonly><?php echo esc_textarea( wp_json_encode( $settings, JSON_PRETTY_PRINT ) ); ?></textarea>
		</div>
		<?php
	}

	/**
	 * Tabs map.
	 *
	 * @return array<string, string>
	 */
	private function get_tabs() {
		return array(
			'general'       => __( 'General Settings', 'advanced-mortgage-calculator' ),
			'formulas'      => __( 'Formula Settings', 'advanced-mortgage-calculator' ),
			'styling'       => __( 'Styling Settings', 'advanced-mortgage-calculator' ),
			'labels'        => __( 'Text & Labels', 'advanced-mortgage-calculator' ),
			'import-export' => __( 'Import / Export', 'advanced-mortgage-calculator' ),
		);
	}

	/**
	 * Field map.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function get_field_map() {
		return array(
			'general'  => $this->get_general_fields(),
			'formulas' => $this->get_formula_fields(),
			'styling'  => $this->get_styling_fields(),
			'labels'   => $this->get_label_fields(),
		);
	}

	/**
	 * General fields.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function get_general_fields() {
		return array(
			'currency_symbol'        => array( 'label' => __( 'Currency Symbol', 'advanced-mortgage-calculator' ), 'type' => 'text' ),
			'currency_position'      => array( 'label' => __( 'Currency Position', 'advanced-mortgage-calculator' ), 'type' => 'select', 'options' => array( 'before' => __( 'Before', 'advanced-mortgage-calculator' ), 'after' => __( 'After', 'advanced-mortgage-calculator' ) ) ),
			'decimal_places'         => array( 'label' => __( 'Decimal Places', 'advanced-mortgage-calculator' ), 'type' => 'number', 'step' => '1', 'min' => '0' ),
			'thousands_separator'    => array( 'label' => __( 'Thousands Separator', 'advanced-mortgage-calculator' ), 'type' => 'text' ),
			'default_home_value'     => array( 'label' => __( 'Default Home Value', 'advanced-mortgage-calculator' ), 'type' => 'number', 'step' => '0.01' ),
			'default_down_payment'   => array( 'label' => __( 'Default Down Payment', 'advanced-mortgage-calculator' ), 'type' => 'number', 'step' => '0.01' ),
			'default_interest_rate'  => array( 'label' => __( 'Default Interest Rate', 'advanced-mortgage-calculator' ), 'type' => 'number', 'step' => '0.01' ),
			'default_loan_term'      => array( 'label' => __( 'Default Loan Term', 'advanced-mortgage-calculator' ), 'type' => 'number', 'step' => '1' ),
			'loan_term_options'      => array( 'label' => __( 'Loan Term Options', 'advanced-mortgage-calculator' ), 'type' => 'text', 'description' => __( 'Comma-separated values, e.g. 10,15,20,25,30,40', 'advanced-mortgage-calculator' ) ),
			'default_property_tax'   => array( 'label' => __( 'Default Property Tax', 'advanced-mortgage-calculator' ), 'type' => 'number', 'step' => '0.01' ),
			'property_tax_mode'      => array( 'label' => __( 'Property Tax Mode', 'advanced-mortgage-calculator' ), 'type' => 'select', 'options' => array( 'percentage' => __( 'Percentage', 'advanced-mortgage-calculator' ), 'fixed' => __( 'Fixed Annual Amount', 'advanced-mortgage-calculator' ) ) ),
			'default_pmi_rate'       => array( 'label' => __( 'Default PMI Rate', 'advanced-mortgage-calculator' ), 'type' => 'number', 'step' => '0.01' ),
			'default_home_insurance' => array( 'label' => __( 'Default Home Insurance', 'advanced-mortgage-calculator' ), 'type' => 'number', 'step' => '0.01' ),
			'default_hoa_fee'        => array( 'label' => __( 'Default HOA Fee', 'advanced-mortgage-calculator' ), 'type' => 'number', 'step' => '0.01' ),
			'default_extra_payment'  => array( 'label' => __( 'Default Extra Payment', 'advanced-mortgage-calculator' ), 'type' => 'number', 'step' => '0.01' ),
			'default_start_month'    => array( 'label' => __( 'Default Start Month', 'advanced-mortgage-calculator' ), 'type' => 'number', 'step' => '1', 'min' => '1' ),
			'default_start_year'     => array( 'label' => __( 'Default Start Year', 'advanced-mortgage-calculator' ), 'type' => 'number', 'step' => '1' ),
			'pmi_ltv_threshold'      => array( 'label' => __( 'PMI Cancellation LTV Threshold', 'advanced-mortgage-calculator' ), 'type' => 'number', 'step' => '0.01' ),
			'loan_amount_editable'   => array( 'label' => __( 'Allow Manual Loan Amount Editing', 'advanced-mortgage-calculator' ), 'type' => 'checkbox' ),
			'enable_extra_payments'  => array( 'label' => __( 'Enable Extra Monthly Payments', 'advanced-mortgage-calculator' ), 'type' => 'checkbox' ),
			'enable_biweekly'        => array( 'label' => __( 'Enable Bi-Weekly Comparison', 'advanced-mortgage-calculator' ), 'type' => 'checkbox' ),
			'enable_amortization'    => array( 'label' => __( 'Enable Amortization Schedule', 'advanced-mortgage-calculator' ), 'type' => 'checkbox' ),
			'enable_chart'           => array( 'label' => __( 'Enable Chart', 'advanced-mortgage-calculator' ), 'type' => 'checkbox' ),
			'enable_csv'             => array( 'label' => __( 'Enable CSV Download', 'advanced-mortgage-calculator' ), 'type' => 'checkbox' ),
			'enable_print'           => array( 'label' => __( 'Enable Print Button', 'advanced-mortgage-calculator' ), 'type' => 'checkbox' ),
		);
	}

	/**
	 * Formula fields.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function get_formula_fields() {
		$defaults = AMC_Plugin::get_default_settings()['formulas'];
		$vars     = implode( ', ', array_map( static function ( $key ) { return '{' . $key . '}'; }, array_keys( self::get_formula_example_variables() ) ) );

		return array(
			'loan_amount'                      => array( 'label' => __( 'Loan Amount Formula', 'advanced-mortgage-calculator' ), 'type' => 'formula', 'default_formula' => $defaults['loan_amount'], 'description' => $vars ),
			'monthly_interest_rate'           => array( 'label' => __( 'Monthly Interest Rate Formula', 'advanced-mortgage-calculator' ), 'type' => 'formula', 'default_formula' => $defaults['monthly_interest_rate'], 'description' => $vars ),
			'total_months'                    => array( 'label' => __( 'Total Months Formula', 'advanced-mortgage-calculator' ), 'type' => 'formula', 'default_formula' => $defaults['total_months'], 'description' => $vars ),
			'monthly_property_tax_percentage' => array( 'label' => __( 'Property Tax Percentage Formula', 'advanced-mortgage-calculator' ), 'type' => 'formula', 'default_formula' => $defaults['monthly_property_tax_percentage'], 'description' => $vars ),
			'monthly_property_tax_fixed'      => array( 'label' => __( 'Property Tax Fixed Formula', 'advanced-mortgage-calculator' ), 'type' => 'formula', 'default_formula' => $defaults['monthly_property_tax_fixed'], 'description' => $vars ),
			'monthly_home_insurance'          => array( 'label' => __( 'Monthly Insurance Formula', 'advanced-mortgage-calculator' ), 'type' => 'formula', 'default_formula' => $defaults['monthly_home_insurance'], 'description' => $vars ),
			'monthly_pmi'                     => array( 'label' => __( 'PMI Formula', 'advanced-mortgage-calculator' ), 'type' => 'formula', 'default_formula' => $defaults['monthly_pmi'], 'description' => $vars ),
			'pmi_threshold'                   => array( 'label' => __( 'PMI Cancellation Threshold Formula', 'advanced-mortgage-calculator' ), 'type' => 'formula', 'default_formula' => $defaults['pmi_threshold'], 'description' => $vars ),
			'total_monthly_payment'           => array( 'label' => __( 'Total Monthly Payment Formula', 'advanced-mortgage-calculator' ), 'type' => 'formula', 'default_formula' => $defaults['total_monthly_payment'], 'description' => $vars ),
			'extra_payment_handling'          => array( 'label' => __( 'Extra Payment Handling Formula', 'advanced-mortgage-calculator' ), 'type' => 'formula', 'default_formula' => $defaults['extra_payment_handling'], 'description' => $vars ),
			'biweekly_payment_multiplier'     => array( 'label' => __( 'Bi-Weekly Payment Multiplier', 'advanced-mortgage-calculator' ), 'type' => 'formula', 'default_formula' => $defaults['biweekly_payment_multiplier'], 'description' => $vars ),
			'payments_per_year'               => array( 'label' => __( 'Number of Payments per Year', 'advanced-mortgage-calculator' ), 'type' => 'formula', 'default_formula' => $defaults['payments_per_year'], 'description' => $vars ),
		);
	}

	/**
	 * Styling fields.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function get_styling_fields() {
		return array(
			'primary_color'     => array( 'label' => __( 'Primary Color', 'advanced-mortgage-calculator' ), 'type' => 'color' ),
			'secondary_color'   => array( 'label' => __( 'Secondary Color', 'advanced-mortgage-calculator' ), 'type' => 'color' ),
			'background_color'  => array( 'label' => __( 'Background Color', 'advanced-mortgage-calculator' ), 'type' => 'color' ),
			'button_color'      => array( 'label' => __( 'Button Color', 'advanced-mortgage-calculator' ), 'type' => 'color' ),
			'button_text_color' => array( 'label' => __( 'Button Text Color', 'advanced-mortgage-calculator' ), 'type' => 'color' ),
			'border_radius'     => array( 'label' => __( 'Border Radius', 'advanced-mortgage-calculator' ), 'type' => 'text' ),
			'input_style'       => array( 'label' => __( 'Input Field Style', 'advanced-mortgage-calculator' ), 'type' => 'select', 'options' => array( 'rounded' => __( 'Rounded', 'advanced-mortgage-calculator' ), 'square' => __( 'Square', 'advanced-mortgage-calculator' ) ) ),
			'card_shadow'       => array( 'label' => __( 'Card Shadow', 'advanced-mortgage-calculator' ), 'type' => 'text' ),
			'font_size'         => array( 'label' => __( 'Font Size', 'advanced-mortgage-calculator' ), 'type' => 'text' ),
			'calculator_width'  => array( 'label' => __( 'Calculator Width', 'advanced-mortgage-calculator' ), 'type' => 'text' ),
			'chart_colors'      => array( 'label' => __( 'Chart Colors', 'advanced-mortgage-calculator' ), 'type' => 'text', 'description' => __( 'Comma-separated colors used in the visual breakdown chart.', 'advanced-mortgage-calculator' ) ),
			'custom_css'        => array( 'label' => __( 'Custom CSS', 'advanced-mortgage-calculator' ), 'type' => 'textarea', 'rows' => 8 ),
		);
	}

	/**
	 * Label fields.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function get_label_fields() {
		$labels = AMC_Plugin::get_default_settings()['labels'];
		$fields = array();

		foreach ( $labels as $key => $label ) {
			$fields[ $key ] = array(
				'label' => ucwords( str_replace( '_', ' ', $key ) ),
				'type'  => 'results_disclaimer' === $key ? 'textarea' : 'text',
				'rows'  => 3,
			);
		}

		$fields['results_disclaimer']['type'] = 'textarea';
		$fields['results_disclaimer']['rows'] = 4;

		return $fields;
	}
}

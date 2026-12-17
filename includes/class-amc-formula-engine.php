<?php
/**
 * Safe formula engine.
 *
 * @package AdvancedMortgageCalculator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AMC_Formula_Engine {
	/**
	 * Evaluate a formula against variables.
	 *
	 * @param string               $formula Formula string.
	 * @param array<string, float> $variables Variables.
	 * @return float|\WP_Error
	 */
	public function evaluate( $formula, $variables ) {
		$validation = $this->validate( $formula, $variables );
		if ( is_wp_error( $validation ) ) {
			return $validation;
		}

		$rpn   = $this->to_rpn( $validation['tokens'] );
		$value = $this->evaluate_rpn( $rpn );

		if ( is_wp_error( $value ) ) {
			return $value;
		}

		return (float) $value;
	}

	/**
	 * Validate and resolve a formula.
	 *
	 * @param string               $formula Formula string.
	 * @param array<string, float> $variables Variables.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function validate( $formula, $variables ) {
		$formula = trim( (string) $formula );
		if ( '' === $formula ) {
			return new WP_Error( 'amc_empty_formula', __( 'Formula cannot be empty.', 'advanced-mortgage-calculator' ) );
		}

		$tokens   = $this->tokenize( $formula );
		$resolved = array();

		if ( is_wp_error( $tokens ) ) {
			return $tokens;
		}

		$balance = 0;

		foreach ( $tokens as $token ) {
			if ( '(' === $token ) {
				++$balance;
			} elseif ( ')' === $token ) {
				--$balance;
			}

			if ( $balance < 0 ) {
				return new WP_Error( 'amc_formula_parentheses', __( 'Formula contains mismatched parentheses.', 'advanced-mortgage-calculator' ) );
			}

			if ( preg_match( '/^\{([a-z0-9_]+)\}$/i', $token, $matches ) ) {
				$key = $matches[1];
				if ( ! array_key_exists( $key, $variables ) ) {
					return new WP_Error(
						'amc_formula_variable',
						sprintf(
							/* translators: %s: variable name */
							__( 'Unknown formula variable: %s', 'advanced-mortgage-calculator' ),
							$key
						)
					);
				}
				$resolved[] = (string) (float) $variables[ $key ];
			} else {
				$resolved[] = $token;
			}
		}

		if ( 0 !== $balance ) {
			return new WP_Error( 'amc_formula_parentheses', __( 'Formula contains mismatched parentheses.', 'advanced-mortgage-calculator' ) );
		}

		$rpn = $this->to_rpn( $resolved );
		if ( is_wp_error( $rpn ) ) {
			return $rpn;
		}

		$result = $this->evaluate_rpn( $rpn );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return array(
			'tokens'   => $resolved,
			'resolved' => implode( ' ', $resolved ),
			'result'   => (float) $result,
		);
	}

	/**
	 * Tokenize formula.
	 *
	 * @param string $formula Formula string.
	 * @return array<int, string>|\WP_Error
	 */
	private function tokenize( $formula ) {
		$length   = strlen( $formula );
		$tokens   = array();
		$buffer   = '';
		$previous = null;

		for ( $i = 0; $i < $length; $i++ ) {
			$char = $formula[ $i ];

			if ( preg_match( '/\s/', $char ) ) {
				continue;
			}

			if ( preg_match( '/[0-9.]/', $char ) ) {
				$buffer = $char;
				while ( $i + 1 < $length && preg_match( '/[0-9.]/', $formula[ $i + 1 ] ) ) {
					$buffer .= $formula[ ++$i ];
				}
				if ( substr_count( $buffer, '.' ) > 1 ) {
					return new WP_Error( 'amc_formula_number', __( 'Formula contains an invalid number.', 'advanced-mortgage-calculator' ) );
				}
				$tokens[] = $buffer;
				$previous = $buffer;
				continue;
			}

			if ( '{' === $char ) {
				$buffer = $char;
				while ( $i + 1 < $length && '}' !== $formula[ $i + 1 ] ) {
					$buffer .= $formula[ ++$i ];
				}
				if ( $i + 1 >= $length ) {
					return new WP_Error( 'amc_formula_variable', __( 'Formula contains an unclosed variable token.', 'advanced-mortgage-calculator' ) );
				}
				$buffer .= $formula[ ++$i ];
				if ( ! preg_match( '/^\{[a-z0-9_]+\}$/i', $buffer ) ) {
					return new WP_Error( 'amc_formula_variable', __( 'Formula contains an invalid variable token.', 'advanced-mortgage-calculator' ) );
				}
				$tokens[] = $buffer;
				$previous = $buffer;
				continue;
			}

			if ( in_array( $char, array( '+', '-', '*', '/', '(', ')' ), true ) ) {
				if ( '-' === $char && ( null === $previous || in_array( $previous, array( '+', '-', '*', '/', '(' ), true ) ) ) {
					$tokens[] = '0';
				}
				$tokens[] = $char;
				$previous = $char;
				continue;
			}

			return new WP_Error(
				'amc_formula_character',
				sprintf(
					/* translators: %s: unsupported character */
					__( 'Formula contains an unsupported character: %s', 'advanced-mortgage-calculator' ),
					$char
				)
			);
		}

		return $tokens;
	}

	/**
	 * Convert infix tokens to RPN.
	 *
	 * @param array<int, string> $tokens Tokens.
	 * @return array<int, string>|\WP_Error
	 */
	private function to_rpn( $tokens ) {
		$output     = array();
		$operators  = array();
		$precedence = array(
			'+' => 1,
			'-' => 1,
			'*' => 2,
			'/' => 2,
		);

		foreach ( $tokens as $token ) {
			if ( is_numeric( $token ) ) {
				$output[] = $token;
				continue;
			}

			if ( isset( $precedence[ $token ] ) ) {
				while ( ! empty( $operators ) ) {
					$top = end( $operators );
					if ( isset( $precedence[ $top ] ) && $precedence[ $top ] >= $precedence[ $token ] ) {
						$output[] = array_pop( $operators );
						continue;
					}
					break;
				}
				$operators[] = $token;
				continue;
			}

			if ( '(' === $token ) {
				$operators[] = $token;
				continue;
			}

			if ( ')' === $token ) {
				while ( ! empty( $operators ) && '(' !== end( $operators ) ) {
					$output[] = array_pop( $operators );
				}
				if ( empty( $operators ) ) {
					return new WP_Error( 'amc_formula_parentheses', __( 'Formula contains mismatched parentheses.', 'advanced-mortgage-calculator' ) );
				}
				array_pop( $operators );
			}
		}

		while ( ! empty( $operators ) ) {
			$operator = array_pop( $operators );
			if ( in_array( $operator, array( '(', ')' ), true ) ) {
				return new WP_Error( 'amc_formula_parentheses', __( 'Formula contains mismatched parentheses.', 'advanced-mortgage-calculator' ) );
			}
			$output[] = $operator;
		}

		return $output;
	}

	/**
	 * Evaluate RPN tokens.
	 *
	 * @param array<int, string> $tokens Tokens.
	 * @return float|\WP_Error
	 */
	private function evaluate_rpn( $tokens ) {
		$stack = array();

		foreach ( $tokens as $token ) {
			if ( is_numeric( $token ) ) {
				$stack[] = (float) $token;
				continue;
			}

			if ( count( $stack ) < 2 ) {
				return new WP_Error( 'amc_formula_operands', __( 'Formula is missing operands.', 'advanced-mortgage-calculator' ) );
			}

			$right = array_pop( $stack );
			$left  = array_pop( $stack );

			switch ( $token ) {
				case '+':
					$stack[] = $left + $right;
					break;
				case '-':
					$stack[] = $left - $right;
					break;
				case '*':
					$stack[] = $left * $right;
					break;
				case '/':
					if ( 0.0 === (float) $right ) {
						return new WP_Error( 'amc_formula_division', __( 'Formula division by zero is not allowed.', 'advanced-mortgage-calculator' ) );
					}
					$stack[] = $left / $right;
					break;
			}
		}

		if ( 1 !== count( $stack ) ) {
			return new WP_Error( 'amc_formula_invalid', __( 'Formula could not be resolved.', 'advanced-mortgage-calculator' ) );
		}

		return (float) $stack[0];
	}
}

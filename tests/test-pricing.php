<?php
/**
 * Standalone assertions for pricing and page detection: php tests/test-pricing.php
 *
 * @package pdf-print-order
 */

require __DIR__ . '/bootstrap.php';

$failures = 0;

/**
 * Compares an actual value with the expected one and prints the result.
 *
 * @param string $label    Assertion label.
 * @param mixed  $actual   Actual value.
 * @param mixed  $expected Expected value.
 */
function ppo_check( $label, $actual, $expected ) {
	global $failures;

	$passed = $actual === $expected;
	if ( ! $passed ) {
		++$failures;
	}

	printf( "%s %s: got %s, expected %s\n", $passed ? 'PASS' : 'FAIL', $label, var_export( $actual, true ), var_export( $expected, true ) );
}

// Single sided A4 black and white: 10 pages -> 10 sides at 500 each.
$config = PPO_Pricing::normalize(
	array(
		'pages_total' => 10,
		'page_from'   => 1,
		'page_to'     => 10,
		'size'        => 'a4',
		'color'       => 'bw',
		'copies'      => 1,
	)
);
$quote = PPO_Pricing::calculate( $config );
ppo_check( 'single sided sides', $quote['total_sides'], 10 );
ppo_check( 'single sided sheets', $quote['total_sheets'], 10 );
ppo_check( 'single sided print cost', $quote['print_cost'], 5000.0 );
ppo_check( 'shipping charged below threshold', $quote['shipping'], 40000.0 );

// Duplex with two pages per side: 10 pages -> 5 sides -> 3 sheets.
$config = PPO_Pricing::normalize(
	array(
		'pages_total'    => 10,
		'page_from'      => 1,
		'page_to'        => 10,
		'size'           => 'a4',
		'color'          => 'bw',
		'copies'         => 1,
		'duplex'         => 'duplex',
		'pages_per_side' => 2,
	)
);
$quote = PPO_Pricing::calculate( $config );
ppo_check( 'duplex two-up sides', $quote['sides_per_copy'], 5 );
ppo_check( 'duplex two-up sheets', $quote['sheets_per_copy'], 3 );

// Free shipping once the printed side threshold is reached.
$config = PPO_Pricing::normalize(
	array(
		'pages_total' => 120,
		'page_from'   => 1,
		'page_to'     => 120,
		'size'        => 'a4',
		'color'       => 'bw',
	)
);
$quote = PPO_Pricing::calculate( $config );
ppo_check( 'free shipping flag', $quote['free_shipping'], true );
ppo_check( 'free shipping amount', $quote['shipping'], 0.0 );

// Extras: per copy staple, percentage rush surcharge, unknown key ignored.
$config = PPO_Pricing::normalize(
	array(
		'pages_total' => 4,
		'page_from'   => 2,
		'page_to'     => 3,
		'size'        => 'a4',
		'color'       => 'color',
		'copies'      => 3,
		'extras'      => array( 'staple', 'rush', 'does-not-exist' ),
	)
);
$quote = PPO_Pricing::calculate( $config );
ppo_check( 'selected pages', $quote['selected_pages'], 2 );
ppo_check( 'colour multiplier applied', $quote['print_cost'], 15000.0 );
ppo_check( 'unknown extra dropped', count( $quote['extras'] ), 2 );
ppo_check( 'extras cost', $quote['extras_cost'], 9000.0 );
ppo_check( 'items total', $quote['items_total'], 24000.0 );

// Ranges are clamped to the document and invalid input is rejected.
$config = PPO_Pricing::normalize(
	array(
		'pages_total' => 5,
		'page_from'   => 9,
		'page_to'     => 2,
		'size'        => 'a4',
		'color'       => 'bw',
	)
);
ppo_check( 'clamped page_from', $config['page_from'], 5 );
ppo_check( 'clamped page_to', $config['page_to'], 5 );
ppo_check( 'missing page count rejected', PPO_Pricing::normalize( array( 'pages_total' => 0 ) ) instanceof WP_Error, true );
ppo_check(
	'unknown size rejected',
	PPO_Pricing::normalize(
		array(
			'pages_total' => 3,
			'size'        => 'nope',
			'color'       => 'bw',
		)
	) instanceof WP_Error,
	true
);

// Page detection.
ppo_check( 'pdf page count', PPO_Page_Counter::count( __DIR__ . '/fixtures/sample.pdf', 'pdf' ), 3 );
ppo_check( 'docx page count', PPO_Page_Counter::count( __DIR__ . '/fixtures/sample.docx', 'docx' ), 2 );
ppo_check( 'legacy doc not detected', PPO_Page_Counter::count( __DIR__ . '/fixtures/sample.pdf', 'doc' ), 0 );

printf( "\n%s\n", $failures > 0 ? $failures . ' assertion(s) failed' : 'All assertions passed' );
exit( $failures > 0 ? 1 : 0 );

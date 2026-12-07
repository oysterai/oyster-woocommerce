<?php
/**
 * @package Oyster\Woo
 */

declare( strict_types=1 );

namespace Oyster\Woo\Tests\Integration;

use Oyster\Woo\Api\Api_Exception;
use Oyster\Woo\Api\Client;
use Oyster\Woo\Support\Connection;
use WP_UnitTestCase;

final class KeyHealthTest extends WP_UnitTestCase {

	private int $status = 200;

	/** @var callable */
	private $stub;

	public function set_up(): void {
		parent::set_up();
		( new Connection() )->save( array( 'bearer' => 'store-key', 'vendor_id' => 7 ) );
		$this->stub = fn() => array(
			'response' => array( 'code' => $this->status ),
			'body'     => '{}',
		);
		add_filter( 'pre_http_request', $this->stub );
	}

	public function tear_down(): void {
		remove_filter( 'pre_http_request', $this->stub );
		delete_option( Connection::OPTION_KEY );
		parent::tear_down();
	}

	private function call( string $bearer ): void {
		try {
			( new Client() )->get_vendor_profile( $bearer );
		} catch ( Api_Exception $e ) {
			unset( $e );
		}
	}

	public function test_a_refused_store_key_is_recorded(): void {
		$this->status = 401;
		$this->call( 'store-key' );

		$this->assertGreaterThan( 0, ( new Connection() )->key_rejected_at() );
	}

	public function test_a_refused_login_session_says_nothing_about_the_store(): void {
		$this->status = 401;
		$this->call( 'someone-elses-session' );

		$this->assertSame( 0, ( new Connection() )->key_rejected_at() );
	}

	public function test_other_failures_do_not_mark_the_key(): void {
		$this->status = 503;
		$this->call( 'store-key' );

		$this->assertSame( 0, ( new Connection() )->key_rejected_at() );
	}

	public function test_the_warning_lifts_once_the_key_works_again(): void {
		$this->status = 401;
		$this->call( 'store-key' );
		$this->status = 200;
		$this->call( 'store-key' );

		$this->assertSame( 0, ( new Connection() )->key_rejected_at() );
	}

	public function test_a_new_key_clears_the_warning(): void {
		$this->status = 401;
		$this->call( 'store-key' );
		( new Connection() )->replace_bearer( 'new-key' );

		$this->assertSame( 0, ( new Connection() )->key_rejected_at() );
		$this->assertSame( 7, ( new Connection() )->vendor_id() );
	}
}

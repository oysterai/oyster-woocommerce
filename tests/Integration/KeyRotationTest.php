<?php
/**
 * @package Oyster\Woo
 */

declare( strict_types=1 );

namespace Oyster\Woo\Tests\Integration;

use Oyster\Woo\Api\Client;
use Oyster\Woo\Support\Connection;
use Oyster\Woo\Support\Key_Rotation;
use WP_Error;
use WP_UnitTestCase;

final class KeyRotationTest extends WP_UnitTestCase {

	/** @var array<int, array{url: string, method: string, auth: string}> */
	private array $sent = array();

	/** @var callable|null */
	private $stub = null;

	public function set_up(): void {
		parent::set_up();
		( new Connection() )->save(
			array(
				'bearer'        => 'old-key',
				'vendor_id'     => 7,
				'business_name' => 'Glow',
				'public_key'    => 'pk_live',
			)
		);
	}

	public function tear_down(): void {
		if ( null !== $this->stub ) {
			remove_filter( 'pre_http_request', $this->stub, 10 );
		}
		delete_option( Connection::OPTION_KEY );
		parent::tear_down();
	}

	public function test_the_store_switches_to_the_new_key_and_keeps_its_binding(): void {
		$connected_at = ( new Connection() )->connected_at();
		$this->answer( array( 'rotate' => $this->json( 200, array( 'data' => array( 'connection_token' => 'new-key' ) ) ) ) );

		$failure = $this->rotate();

		$connection = new Connection();
		$this->assertSame( '', $failure );
		$this->assertSame( 'new-key', $connection->bearer() );
		$this->assertSame( 7, $connection->vendor_id() );
		$this->assertSame( 'pk_live', $connection->public_key() );
		$this->assertSame( $connected_at, $connection->connected_at() );
		$this->assertGreaterThan( 0, $connection->key_rotated_at() );
		$this->assertStringEndsWith( '/api/v1/integrations/woocommerce/connect/rotate', $this->sent[0]['url'] );
		$this->assertSame( 'POST', $this->sent[0]['method'] );
		$this->assertSame( 'Bearer old-key', $this->sent[0]['auth'] );
	}

	public function test_an_answer_without_a_key_keeps_the_old_one(): void {
		$this->answer( array( 'rotate' => $this->json( 200, array( 'data' => array() ) ) ) );

		$this->assertStringContainsString( 'did not return a new connection key', $this->rotate() );
		$this->assertSame( 'old-key', ( new Connection() )->bearer() );
	}

	public function test_a_rejected_key_says_to_reconnect(): void {
		$this->answer( array( 'rotate' => $this->json( 401, array( 'message' => 'Unauthenticated.' ) ) ) );

		$this->assertStringContainsString( 'Disconnect and connect again', $this->rotate() );
		$this->assertSame( 'old-key', ( new Connection() )->bearer() );
	}

	public function test_too_many_rotations_says_to_wait(): void {
		$this->answer( array( 'rotate' => $this->json( 429, array( 'message' => 'Too Many Attempts.' ) ) ) );

		$this->assertStringContainsString( 'Wait an hour', $this->rotate() );
	}

	public function test_a_lost_answer_after_oyster_rotated_says_to_reconnect(): void {
		$this->answer(
			array(
				'rotate'  => new WP_Error( 'http_request_failed', 'timed out' ),
				'profile' => $this->json( 401, array( 'message' => 'Unauthenticated.' ) ),
			)
		);

		$this->assertStringContainsString( 'did not receive the new one', $this->rotate() );
	}

	public function test_a_lost_answer_before_oyster_rotated_is_a_plain_network_error(): void {
		$this->answer(
			array(
				'rotate'  => new WP_Error( 'http_request_failed', 'timed out' ),
				'profile' => $this->json( 200, array( 'vendor' => array( 'id' => 7 ) ) ),
			)
		);

		$this->assertStringContainsString( 'Could not reach Oyster', $this->rotate() );
		$this->assertSame( 'old-key', ( new Connection() )->bearer() );
	}

	private function rotate(): string {
		return ( new Key_Rotation( new Connection(), new Client() ) )->rotate();
	}

	/**
	 * @param array<string, mixed> $answers Keyed 'rotate' or 'profile'.
	 */
	private function answer( array $answers ): void {
		$this->stub = function ( $pre, $args, $url ) use ( $answers ) {
			$this->sent[] = array(
				'url'    => $url,
				'method' => $args['method'] ?? '',
				'auth'   => $args['headers']['Authorization'] ?? '',
			);

			return str_ends_with( $url, '/connect/rotate' ) ? $answers['rotate'] : ( $answers['profile'] ?? $pre );
		};
		add_filter( 'pre_http_request', $this->stub, 10, 3 );
	}

	/**
	 * @param array<string, mixed> $body
	 * @return array<string, mixed>
	 */
	private function json( int $status, array $body ): array {
		return array(
			'response' => array( 'code' => $status ),
			'body'     => (string) wp_json_encode( $body ),
		);
	}
}

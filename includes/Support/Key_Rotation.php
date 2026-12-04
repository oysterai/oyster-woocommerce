<?php
/**
 * Swaps this store's Oyster connection key for a new one.
 *
 * @package Oyster\Woo
 */

declare( strict_types=1 );

namespace Oyster\Woo\Support;

use Oyster\Woo\Api\Api_Exception;
use Oyster\Woo\Api\Client;

defined( 'ABSPATH' ) || exit;

/**
 * Replaces a key that may have leaked without disconnecting the store: Oyster
 * retires the current key and hands back its replacement in one call.
 */
final class Key_Rotation {

	public function __construct(
		private Connection $connection,
		private Client $client
	) {}

	/**
	 * @return string Empty on success, otherwise what to tell the merchant.
	 */
	public function rotate(): string {
		$bearer = $this->connection->bearer();
		if ( null === $bearer ) {
			return __( 'This store is not connected to Oyster.', 'oyster-woocommerce' );
		}

		try {
			$response = $this->client->rotate_connection( $bearer );
		} catch ( Api_Exception $e ) {
			return $this->failure_message( $e, $bearer );
		}

		$data      = is_array( $response['data'] ?? null ) ? $response['data'] : array();
		$new_token = is_string( $data['connection_token'] ?? null ) ? $data['connection_token'] : '';

		if ( '' === $new_token ) {
			return __( 'Oyster did not return a new connection key. Disconnect and connect again to get one.', 'oyster-woocommerce' );
		}

		$this->connection->replace_bearer( $new_token );

		return '';
	}

	/**
	 * A rotation that timed out may still have happened at Oyster, leaving this
	 * store holding a key that no longer works, so a transport failure is
	 * checked against the old key before it is reported as harmless.
	 */
	private function failure_message( Api_Exception $e, string $old_bearer ): string {
		if ( 401 === $e->status() ) {
			return __( 'Oyster no longer accepts this store\'s connection key. Disconnect and connect again.', 'oyster-woocommerce' );
		}
		if ( 429 === $e->status() ) {
			return __( 'The connection key was rotated too often. Wait an hour and try again.', 'oyster-woocommerce' );
		}
		if ( ! $e->is_transport_error() ) {
			return sprintf(
				/* translators: %s: error detail from the API */
				__( 'Oyster returned an error: %s', 'oyster-woocommerce' ),
				$e->user_message()
			);
		}

		try {
			$this->client->get_vendor_profile( $old_bearer );
		} catch ( Api_Exception $probe ) {
			if ( 401 === $probe->status() ) {
				return __( 'The connection key was rotated, but this store did not receive the new one. Disconnect and connect again.', 'oyster-woocommerce' );
			}
		}

		return __( 'Could not reach Oyster. Check your connection and try again.', 'oyster-woocommerce' );
	}
}

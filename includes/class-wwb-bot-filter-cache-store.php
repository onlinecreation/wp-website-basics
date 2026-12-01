<?php
/**
 * onlcBotFilter key store backed by the persistent object cache (Redis,
 * Memcached…). Only loaded on PHP 8.2+, by WWB_Module_Bot_Filter.
 *
 * @package WP_Website_Basics
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WWB_Bot_Filter_Cache_Store.
 *
 * The "used" mark is set with wp_cache_add(), which only succeeds for the first
 * caller on the persistent backends: consume() is atomic.
 */
final class WWB_Bot_Filter_Cache_Store implements \OnlineCreation\BotFilter\KeyStore {

	/**
	 * Cache group.
	 *
	 * @var string
	 */
	const GROUP = 'wwb_bot_filter';

	/**
	 * Store an issued key.
	 *
	 * @param string $id         Key id.
	 * @param array  $record     Key record.
	 * @param int    $ttlSeconds Lifetime.
	 * @return void
	 */
	public function save( string $id, array $record, int $ttlSeconds ): void { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- interface signature.
		wp_cache_set( 'k_' . $id, $record, self::GROUP, $ttlSeconds ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase
	}

	/**
	 * Read a key and mark it as used.
	 *
	 * @param string $id Key id.
	 * @return array|null
	 */
	public function consume( string $id ): ?array {
		$record = wp_cache_get( 'k_' . $id, self::GROUP, true );

		if ( ! is_array( $record ) ) {
			return null;
		}

		$first = wp_cache_add( 'u_' . $id, 1, self::GROUP, 7 * DAY_IN_SECONDS );

		return array(
			'record'      => $record,
			'alreadyUsed' => ! $first,
		);
	}
}

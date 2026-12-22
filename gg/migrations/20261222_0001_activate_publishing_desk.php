<?php
/**
 * Activate MCP Adapter and Publishing Desk after Composer has installed them.
 *
 * Publishing Desk needs MCP Adapter active first. Its activation hook creates
 * the OAuth tables and records the schema version. The plugin re-creates the
 * tables later only when that recorded version is older, not when the tables
 * are missing, so this migration checks that they exist. If they do not, it
 * clears the recorded version and fails, which stops the deploy and leaves the
 * migration pending for the next one. Re-running is harmless.
 */

return static function () {
	global $wpdb;

	require_once ABSPATH . 'wp-admin/includes/plugin.php';

	foreach ( array( 'mcp-adapter/mcp-adapter.php', 'publishing-desk/publishing-desk.php' ) as $plugin ) {
		if ( ! file_exists( WP_PLUGIN_DIR . '/' . $plugin ) ) {
			throw new RuntimeException( "{$plugin} is missing from the assembled WordPress tree." );
		}

		if ( is_plugin_active( $plugin ) ) {
			continue;
		}

		$result = activate_plugin( $plugin );

		if ( is_wp_error( $result ) ) {
			throw new RuntimeException( "Could not activate {$plugin}: " . $result->get_error_message() );
		}
	}

	foreach ( array( 'clients', 'codes', 'tokens' ) as $suffix ) {
		$table = $wpdb->prefix . 'publishing_desk_oauth_' . $suffix;

		if ( $table !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) {
			delete_option( 'publishing_desk_oauth_schema' );
			throw new RuntimeException( "Publishing Desk's OAuth table {$table} was not created." );
		}
	}
};

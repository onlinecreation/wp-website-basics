<?php
/**
 * Module: updates delivered by the GitHub releases of the plugin.
 *
 * The plugin header declares an "Update URI" on github.com: WordPress then
 * never asks wordpress.org about this plugin and calls the
 * update_plugins_github.com filter instead.
 *
 * @package WP_Website_Basics
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WWB_Module_Updates.
 */
class WWB_Module_Updates extends WWB_Module {

	/**
	 * Module id.
	 *
	 * @var string
	 */
	protected $id = 'updates';

	/**
	 * GitHub repository publishing the releases.
	 *
	 * @var string
	 */
	const REPOSITORY = 'onlinecreation/wp-website-basics';

	/**
	 * Release asset holding the installable plugin.
	 *
	 * @var string
	 */
	const ASSET = 'wp-website-basics.zip';

	/**
	 * Slug used by the plugin details screen.
	 *
	 * @var string
	 */
	const SLUG = 'wp-website-basics';

	/**
	 * Transient caching the latest release of a channel.
	 *
	 * @var string
	 */
	const CACHE = 'wwb_update_release_';

	/**
	 * Manual check action.
	 *
	 * @var string
	 */
	const CHECK_ACTION = 'wwb_check_updates';

	/**
	 * Module title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Updates', 'wp-website-basics' );
	}

	/**
	 * Settings tab icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'dashicons-update';
	}

	/**
	 * Module description.
	 *
	 * @return string
	 */
	public function get_description() {
		return __( 'New versions are published as releases of the plugin GitHub repository and appear in Dashboard → Updates like any other plugin, automatic updates included. This is the only feature enabled by default: disable it to stop looking for new versions.', 'wp-website-basics' );
	}

	/**
	 * Settings sections.
	 *
	 * @return array
	 */
	public function get_sections() {
		return array(
			'channel' => array(
				'title' => __( 'Update channel', 'wp-website-basics' ),
			),
		);
	}

	/**
	 * Settings fields.
	 *
	 * @return array
	 */
	public function get_fields() {
		return array(
			'channel' => array(
				'section'     => 'channel',
				'label'       => __( 'Channel', 'wp-website-basics' ),
				'type'        => 'select',
				'default'     => 'stable',
				'options'     => array(
					'stable' => __( 'Stable: final versions only (recommended)', 'wp-website-basics' ),
					'beta'   => __( 'Beta: also the pre-release versions, to test them before everybody', 'wp-website-basics' ),
				),
				'description' => __( 'A beta version can contain bugs: only choose this channel on a test website.', 'wp-website-basics' ),
			),
		);
	}

	/**
	 * Updates are the exception to the "disabled by default" rule.
	 *
	 * @return array
	 */
	public function get_defaults() {
		return array_merge( parent::get_defaults(), array( 'enabled' => 1 ) );
	}

	/**
	 * Current and available versions.
	 *
	 * @return array[]
	 */
	public function get_notices() {
		if ( ! $this->is_enabled() ) {
			return array();
		}

		$release = $this->get_release();
		$check   = wp_nonce_url( admin_url( 'admin-post.php?action=' . self::CHECK_ACTION ), self::CHECK_ACTION );
		$link    = ' <a href="' . esc_url( $check ) . '">' . esc_html__( 'Check now', 'wp-website-basics' ) . '</a>';

		if ( null === $release ) {
			return array(
				array(
					'type'    => 'warning',
					'message' => sprintf(
						/* translators: %s: installed version. */
						esc_html__( 'Installed version: %s. The releases could not be read from GitHub, the next attempt is in 30 minutes.', 'wp-website-basics' ),
						esc_html( WWB_VERSION )
					) . $link,
				),
			);
		}

		if ( version_compare( $release['version'], WWB_VERSION, '>' ) ) {
			return array(
				array(
					'type'    => 'warning',
					'message' => sprintf(
						/* translators: 1: installed version, 2: available version, 3: updates screen URL. */
						__( 'Installed version: %1$s. Version %2$s is available in <a href="%3$s">Dashboard → Updates</a>.', 'wp-website-basics' ),
						esc_html( WWB_VERSION ),
						esc_html( $release['version'] ),
						esc_url( self_admin_url( 'update-core.php' ) )
					),
				),
			);
		}

		return array(
			array(
				'type'    => 'success',
				'message' => sprintf(
					/* translators: %s: installed version. */
					esc_html__( 'Installed version: %s, up to date.', 'wp-website-basics' ),
					esc_html( WWB_VERSION )
				) . $link,
			),
		);
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function boot() {
		add_filter( 'update_plugins_github.com', array( $this, 'filter_update' ), 10, 3 );
		add_filter( 'plugins_api', array( $this, 'filter_plugin_information' ), 10, 3 );
		add_action( 'admin_post_' . self::CHECK_ACTION, array( $this, 'handle_check' ) );
		add_action( 'update_option_' . $this->get_option_name(), array( $this, 'clear_cache' ) );
	}

	/**
	 * Selected channel.
	 *
	 * @return string stable or beta.
	 */
	public function get_channel() {
		$channel = 'beta' === $this->get_setting( 'channel' ) ? 'beta' : 'stable';

		/**
		 * Filters the update channel.
		 *
		 * @param string $channel stable or beta.
		 */
		return 'beta' === apply_filters( 'wwb_update_channel', $channel ) ? 'beta' : 'stable';
	}

	/**
	 * Latest installable release of the selected channel, cached for 6 hours.
	 *
	 * @return array|null Keys: version, package, url, notes, prerelease, date. Null when GitHub could not be read.
	 */
	public function get_release() {
		$channel = $this->get_channel();
		$cached  = get_site_transient( self::CACHE . $channel );

		if ( is_array( $cached ) ) {
			return empty( $cached['version'] ) ? null : $cached;
		}

		$release = $this->fetch_release( $channel );

		// A failure is cached too, for a shorter time: GitHub limits anonymous requests.
		set_site_transient( self::CACHE . $channel, null === $release ? array() : $release, null === $release ? 30 * MINUTE_IN_SECONDS : 6 * HOUR_IN_SECONDS );

		return $release;
	}

	/**
	 * Read the releases from the GitHub API.
	 *
	 * @param string $channel stable or beta.
	 * @return array|null
	 */
	protected function fetch_release( $channel ) {
		$base     = 'https://api.github.com/repos/' . self::REPOSITORY . '/releases';
		$url      = 'beta' === $channel ? $base . '?per_page=20' : $base . '/latest';
		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 10,
				'headers' => array( 'Accept' => 'application/vnd.github+json' ),
			)
		);

		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return null;
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( ! is_array( $data ) ) {
			return null;
		}

		// The "latest" endpoint returns one release, the list several: keep the highest version.
		$best = null;

		foreach ( 'beta' === $channel ? $data : array( $data ) as $item ) {
			$release = $this->parse_release( $item );

			if ( null !== $release && ( null === $best || version_compare( $release['version'], $best['version'], '>' ) ) ) {
				$best = $release;
			}
		}

		return $best;
	}

	/**
	 * Keep the useful parts of a GitHub release.
	 *
	 * @param mixed $item Release from the API.
	 * @return array|null Null for drafts and releases without the plugin zip.
	 */
	protected function parse_release( $item ) {
		if ( ! is_array( $item ) || ! empty( $item['draft'] ) || empty( $item['tag_name'] ) || empty( $item['assets'] ) ) {
			return null;
		}

		$version = ltrim( (string) $item['tag_name'], 'vV' );

		if ( ! preg_match( '/^\d+\.\d+\.\d+([.-][0-9A-Za-z.-]+)?$/', $version ) ) {
			return null;
		}

		foreach ( (array) $item['assets'] as $asset ) {
			if ( is_array( $asset ) && isset( $asset['name'], $asset['browser_download_url'] ) && self::ASSET === $asset['name'] ) {
				return array(
					'version'    => $version,
					'package'    => esc_url_raw( $asset['browser_download_url'] ),
					'url'        => isset( $item['html_url'] ) ? esc_url_raw( $item['html_url'] ) : '',
					'notes'      => isset( $item['body'] ) ? (string) $item['body'] : '',
					'prerelease' => ! empty( $item['prerelease'] ),
					'date'       => isset( $item['published_at'] ) ? (string) $item['published_at'] : '',
				);
			}
		}

		return null;
	}

	/**
	 * Tell WordPress about the latest version.
	 *
	 * @param array|false $update      Update data.
	 * @param array       $plugin_data Plugin headers.
	 * @param string      $plugin_file Plugin file, relative to the plugins directory.
	 * @return array|false
	 */
	public function filter_update( $update, $plugin_data, $plugin_file ) {
		if ( plugin_basename( WWB_FILE ) !== $plugin_file ) {
			return $update;
		}

		$release = $this->get_release();

		if ( null === $release ) {
			return $update;
		}

		return array(
			'id'           => isset( $plugin_data['UpdateURI'] ) ? $plugin_data['UpdateURI'] : 'https://github.com/' . self::REPOSITORY,
			'slug'         => self::SLUG,
			'version'      => $release['version'],
			'url'          => $release['url'],
			'package'      => $release['package'],
			'requires_php' => isset( $plugin_data['RequiresPHP'] ) ? $plugin_data['RequiresPHP'] : '',
		);
	}

	/**
	 * Content of the "View details" window.
	 *
	 * @param false|object|array $result Result.
	 * @param string             $action API action.
	 * @param object             $args   Arguments.
	 * @return false|object|array
	 */
	public function filter_plugin_information( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || ! isset( $args->slug ) || self::SLUG !== $args->slug ) {
			return $result;
		}

		$release = $this->get_release();

		if ( null === $release ) {
			return $result;
		}

		$data = get_plugin_data( WWB_FILE, false, false );

		return (object) array(
			'name'          => $data['Name'],
			'slug'          => self::SLUG,
			'version'       => $release['version'],
			'author'        => $data['Author'],
			'homepage'      => $data['PluginURI'],
			'requires'      => $data['RequiresWP'],
			'requires_php'  => $data['RequiresPHP'],
			'last_updated'  => $release['date'],
			'download_link' => $release['package'],
			'sections'      => array(
				'changelog' => wpautop( make_clickable( esc_html( $release['notes'] ) ) ),
			),
		);
	}

	/**
	 * Forget the cached releases.
	 *
	 * @return void
	 */
	public function clear_cache() {
		delete_site_transient( self::CACHE . 'stable' );
		delete_site_transient( self::CACHE . 'beta' );
		delete_site_transient( 'update_plugins' );
	}

	/**
	 * "Check now" link of the settings tab.
	 *
	 * @return void
	 */
	public function handle_check() {
		if ( ! current_user_can( 'update_plugins' ) ) {
			wp_die( esc_html__( 'You are not allowed to update plugins.', 'wp-website-basics' ), 403 );
		}

		check_admin_referer( self::CHECK_ACTION );

		$this->clear_cache();
		wp_update_plugins();

		wp_safe_redirect( admin_url( 'options-general.php?page=wp-website-basics&tab=' . $this->get_id() ) );
		exit;
	}
}

<?php
/**
 * AI Story Maker Plugin Main Class
 *
 * This class serves as the core plugin class, handling initialization,
 * dependencies, and core functionality for the AI Story Maker plugin.
 *
 * @package AI_Story_Maker
 * @since   0.1.0
 */

// phpcs:disable WordPress.Files.FileName.NotClassName
// phpcs:disable WordPress.Files.FileName.NotClass

namespace exedotcom\aistorymaker;

use exedotcom\aistorymaker\AISTMA_Log_Manager;


/**
 * Main plugin class.
 */
class AISTMA_Plugin {


	/**
	 * Constructor to initialize plugin.
	 */
	public function __construct() {
		add_action( 'admin_enqueue_scripts', array( $this, 'aistma_enqueue_admin_styles' ) );
		add_filter( 'template_include', array( $this, 'aistma_template_include_filter' ) );
		$this->aistma_load_dependencies(
			array(
				'includes/class-aistma-log-manager.php',
				'includes/class-aistma-traffic-logger.php',
				'includes/class-aistma-gateway-logger.php',
				'includes/class-aistma-story-generator.php',
				'includes/shortcode-story-scroller.php',
				'includes/shortcode-dashboard-widgets.php',
				'admin/class-aistma-admin.php',
			)
		);

		// Log traffic on front-end single post views.
		if ( ! is_admin() ) {
			add_action( 'template_redirect', array( '\\exedotcom\\aistorymaker\\AISTMA_Traffic_Logger', 'maybe_log_current_view' ), 5 );
		}
		add_action( 'admin_post_aistma_clear_logs', array( AISTMA_Log_Manager::class, 'aistma_clear_logs' ) );
	}

	/**
	 * Load required class files.
	 *
	 * @param array $files List of relative file paths to include.
	 */
	public static function aistma_load_dependencies( $files = array() ) {
		foreach ( $files as $file ) {
			$path = AISTMA_PATH . $file;
			if ( file_exists( $path ) ) {
				include_once $path;
			} elseif ( class_exists( 'exedotcom\aistorymaker\AISTMA_Log_Manager' ) ) {
				( new AISTMA_Log_Manager() )->log( "Missing dependency file: $path" );
			}
		}
	}

	/**
	 * Enqueue admin styles on plugin settings page.
	 *
	 * @param string $hook Admin page slug.
	 */
	public function aistma_enqueue_admin_styles( $hook ) {
		if ( 'toplevel_page_aistma-settings' !== $hook ) {
			return;
		}
		wp_enqueue_style(
			'ai-storymaker-admin-css',
			AISTMA_URL . 'admin/css/admin.css',
			array(),
			filemtime( AISTMA_PATH . 'admin/css/admin.css' )
		);
	}

	/**
	 * Use custom template for AI Story Maker posts.
	 *
	 * @param  string $template Template file path.
	 * @return string
	 */
	public function aistma_template_include_filter( $template ) {
		if ( is_single() ) {
			$post_id = get_the_ID();
			if ( get_post_meta( $post_id, 'ai_story_maker_request_id', true ) ) {
				$plugin_template = AISTMA_PATH . '/public/templates/aistma-post-template.php';
				if ( file_exists( $plugin_template ) ) {
					return $plugin_template;
				}
			}
		}
		return $template;
	}

	/**
	 * Activate the plugin and schedule cron events.
	 */
	public static function aistma_activate() {
		$log_manager = new AISTMA_Log_Manager();

		if ( function_exists( 'ai_storymaker_aistma_create_log_table' ) ) {
			ai_storymaker_aistma_create_log_table();
		}

		// Ensure traffic logging table exists
		if ( class_exists( __NAMESPACE__ . '\\AISTMA_Traffic_Logger' ) ) {
			AISTMA_Traffic_Logger::ensure_tables();
		}

		// Record first-activation timestamp for the review notice engagement threshold.
		// Uses add_option() internally — safe to call on every activation; written once.
		if ( class_exists( __NAMESPACE__ . '\\AISTMA_Review_Notice' ) ) {
			AISTMA_Review_Notice::record_activation_time();
		}

		// Credits are owned by the gateway (per-domain). Nothing is granted
		// locally on activation; just log the activation event to the gateway.
		$current_user_id = get_current_user_id();
		if ( $current_user_id > 0 && class_exists( __NAMESPACE__ . '\\AISTMA_Gateway_Logger' ) ) {
			AISTMA_Gateway_Logger::log_wizard_activated( $current_user_id );
		}

		// Show the "Get started" notice until setup is opened or dismissed.
		update_option( 'aistma_setup_notice', 1, false );

		// Migration: Populate original subscription email for existing users
		$subscription_email = get_option( 'aistma_subscription_email' );
		$original_subscription_email = get_option( 'aistma_original_subscription_email' );
		if ( ! empty( $subscription_email ) && empty( $original_subscription_email ) ) {
			update_option( 'aistma_original_subscription_email', $subscription_email );
			$log_manager->log( 'info', 'Migration: Populated original_subscription_email from existing subscription_email' );
		}

		if ( ! wp_next_scheduled( 'aistma_generate_story_event' ) ) {
			$n = absint( get_option( 'aistma_generate_story_cron', 0 ) );
			if ( 0 !== $n ) {
				$next_schedule_timestamp = time() + $n * DAY_IN_SECONDS;
				wp_schedule_single_event( $next_schedule_timestamp, 'aistma_generate_story_event' );
				/* translators: Formatting the date for the next schedule to be come readable. */
				// $log_manager->log( 'info', sprintf( __( 'Set next schedule to %s', 'ai-story-maker' ), self::format_date_for_display( $next_schedule_timestamp ) ) );
			}
		}

		// Migrate existing subscription email to original_subscription_email for v2.3.0+ compatibility
		$existing_subscription_email = get_option( 'aistma_subscription_email' );
		$existing_original_email = get_option( 'aistma_original_subscription_email' );
		if ( ! empty( $existing_subscription_email ) && empty( $existing_original_email ) ) {
			update_option( 'aistma_original_subscription_email', $existing_subscription_email );
			$log_manager->log( 'info', 'Migrated existing subscription email to original_subscription_email for v2.3.0 compatibility.' );
		}
	}

	/**
	 * Scheduling is now off unless chosen. Sites that were already running on the
	 * old implicit default of 2 days (a run is scheduled, nothing saved) keep it.
	 *
	 * @return void
	 */
	public static function aistma_keep_existing_schedule() {
		if ( false === get_option( 'aistma_generate_story_cron' ) && wp_next_scheduled( 'aistma_generate_story_event' ) ) {
			add_option( 'aistma_generate_story_cron', 2 );
		}
	}

	/**
	 * One-time reset of the public credit link for sites that are not on a paid
	 * plan: earlier versions could switch it on without the user choosing it.
	 * Retries later when the plan cannot be looked up.
	 *
	 * @return void
	 */
	public static function aistma_reset_unchosen_attribution() {
		if ( get_option( 'aistma_attribution_optin_checked' ) ) {
			return;
		}

		if ( get_option( 'aistma_show_exedotcom_attribution' ) ) {
			if ( get_transient( 'aistma_attribution_check_wait' ) ) {
				return;
			}
			$plan = ( new AISTMA_Story_Generator() )->get_subscription_info();
			if ( ! empty( $plan['error'] ) ) {
				set_transient( 'aistma_attribution_check_wait', 1, HOUR_IN_SECONDS );
				return;
			}
			if ( empty( $plan['valid'] ) || floatval( $plan['price'] ?? 0 ) <= 0 ) {
				update_option( 'aistma_show_exedotcom_attribution', 0 );
			}
		}

		update_option( 'aistma_attribution_optin_checked', 1 );
	}

	/**
	 * Deactivate plugin and clean up.
	 */
	public static function aistma_deactivate() {
		wp_clear_scheduled_hook( 'aistma_generate_story_event' );
		wp_clear_scheduled_hook( 'aistma_weekly_story_event' );
		delete_transient( 'aistma_generating_lock' );
		
		// Reset wizard for all users on deactivation
		if ( class_exists( __NAMESPACE__ . '\\AISTMA_Activation_Wizard' ) ) {
			AISTMA_Activation_Wizard::reset_wizard();
		}
	}

	/**
	 * Convert GMT timestamp to WordPress timezone for display.
	 *
	 * @param int $gmt_timestamp The GMT timestamp to convert.
	 * @return string The formatted date/time in WordPress timezone.
	 */
	private static function format_date_for_display( $gmt_timestamp ) {
		// Convert GMT timestamp to WordPress timezone
		$wp_timestamp = get_date_from_gmt( gmdate( 'Y-m-d H:i:s', $gmt_timestamp ), 'Y-m-d H:i:s' );
		return $wp_timestamp;
	}
}

new AISTMA_Plugin();

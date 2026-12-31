<?php
/**
 * Plugin Name: AI Story Maker
 * Plugin URI: https://www.storymakerplugin.com/
 * Description: AI-powered content generator for WordPress — create engaging stories with a single click.
 * Version: 2.3.6
 * Author: Hayan Mamoun
 * Author URI: https://exedotcom.ca
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: ai-story-maker
 * Domain Path: /languages
 * Requires PHP: 7.4
 * Requires at least: 5.8
 * Tested up to: 7.0
 *
 * @package AI_Story_Maker
 */

// phpcs:disable WordPress.Files.FileName.NotClassName
// phpcs:disable WordPress.Files.FileName.NotClass


if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
define( 'AISTMA_PATH', plugin_dir_path( __FILE__ ) );
define( 'AISTMA_URL', plugin_dir_url( __FILE__ ) );
define( 'AISTMA_VERSION', '2.3.6' );
define( 'AISTMA_PRICING_URL', 'https://www.storymakerplugin.com/#pricing' );


use exedotcom\aistorymaker\AISTMA_Story_Generator;

require_once plugin_dir_path( __FILE__ ) . 'includes/class-aistma-plugin.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-aistma-posts-gadget.php';
require_once plugin_dir_path( __FILE__ ) . 'admin/class-aistma-standalone-editor.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-aistma-content-editor-handler.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-aistma-open-graph.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-aistma-activation-wizard.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-aistma-weekly-scheduler.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-aistma-abilities.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-aistma-review-notice.php';

// Hooks.
register_activation_hook( __FILE__, array( 'exedotcom\\aistorymaker\\AISTMA_Plugin', 'aistma_activate' ) );
register_deactivation_hook( __FILE__, array( 'exedotcom\\aistorymaker\\AISTMA_Plugin', 'aistma_deactivate' ) );

// Initialize Posts Gadget
if ( class_exists( '\\exedotcom\\aistorymaker\\AISTMA_Posts_Gadget' ) ) {
    new \exedotcom\aistorymaker\AISTMA_Posts_Gadget( new \exedotcom\aistorymaker\AISTMA_Plugin() );
}

// Initialize Standalone Content Editor
if ( class_exists( '\\exedotcom\\aistorymaker\\AISTMA_Standalone_Editor' ) ) {
    new \exedotcom\aistorymaker\AISTMA_Standalone_Editor();
}

// Initialize Content Editor Handler
if ( class_exists( '\\exedotcom\\aistorymaker\\AISTMA_Content_Editor_Handler' ) ) {
    new \exedotcom\aistorymaker\AISTMA_Content_Editor_Handler();
}

// Initialize Open Graph Meta Tags Handler
if ( class_exists( '\\exedotcom\\aistorymaker\\AISTMA_Open_Graph' ) ) {
    new \exedotcom\aistorymaker\AISTMA_Open_Graph();
}

// Register WP 7.0 Abilities (no-op on WP < 7.0 — wp_register_ability won't exist).
if ( class_exists( '\\exedotcom\\aistorymaker\\AISTMA_Abilities' ) ) {
    new \exedotcom\aistorymaker\AISTMA_Abilities();
}

// Admin review notice — only registers hooks for manage_options users.
if ( is_admin() && class_exists( '\\exedotcom\\aistorymaker\\AISTMA_Review_Notice' ) ) {
    new \exedotcom\aistorymaker\AISTMA_Review_Notice();
}

/**
 * Handle AJAX request to generate stories.
 */
add_action(
	'wp_ajax_generate_ai_stories',
	function () {
		if ( ! check_ajax_referer( 'generate_story_nonce', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => 'Security check failed.' ) );
		}
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => 'You do not have permission to perform this action.' ) );
		}
		try {
			$story_generator = new AISTMA_Story_Generator();
			$result = $story_generator->generate_ai_stories_with_lock();
			
			if ( $result['success'] ) {
				wp_send_json_success( array( 'message' => $result['message'] ) );
			} else {
				wp_send_json_error( array( 'message' => $result['message'] ) );
			}
		} catch ( \Throwable $e ) {
			wp_send_json_error( array( 'message' => 'Fatal error: ' . $e->getMessage() ) );
		}
	}
);




// Initialize Settings Page instance early to handle AJAX and OAuth
add_action( 'plugins_loaded', function() {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- OAuth callback parameter check, actual security verification in Settings Page class
    if ( is_admin() || ( defined( 'DOING_AJAX' ) && DOING_AJAX ) || isset( $_GET['aistma_facebook_oauth'] ) ) {
        new \exedotcom\aistorymaker\AISTMA_Settings_Page();
    }
});

// Clear a public credit link that was switched on without consent (runs once).
add_action( 'admin_init', array( 'exedotcom\\aistorymaker\\AISTMA_Plugin', 'aistma_reset_unchosen_attribution' ) );

// Mask keys that earlier versions wrote to the log (runs once).
add_action( 'admin_init', function () {
	require_once plugin_dir_path( __FILE__ ) . 'includes/class-aistma-log-manager.php';
	\exedotcom\aistorymaker\AISTMA_Log_Manager::redact_stored_logs();
} );

// Keep the schedule of sites that relied on the old default (runs once).
add_action( 'init', array( 'exedotcom\\aistorymaker\\AISTMA_Plugin', 'aistma_keep_existing_schedule' ) );

/**
 * Hook for scheduled story generation.
 */
add_action( 'aistma_generate_story_event', __NAMESPACE__ . '\\aistma_handle_generate_story_event' );

/**
 * Callback for WP-Cron to generate new stories.
 */
function aistma_handle_generate_story_event() {
	$result = exedotcom\aistorymaker\AISTMA_Story_Generator::generate_ai_stories_with_lock();
	// Log the result for cron jobs (only in debug mode)
	if ( defined( 'WP_DEBUG' ) && WP_DEBUG && function_exists( 'wp_debug_log' ) ) {
		if ( $result['success'] ) {
			wp_debug_log( 'AI Story Maker Cron: ' . $result['message'] );
		} else {
			wp_debug_log( 'AI Story Maker Cron Error: ' . $result['message'] );
		}
	}
}

// Weekly auto-generation has its own event, so it does not depend on the main schedule.
add_action(
	\exedotcom\aistorymaker\AISTMA_Weekly_Scheduler::HOOK,
	function () {
		aistma_process_weekly_generations();
		\exedotcom\aistorymaker\AISTMA_Weekly_Scheduler::sync_schedule();
	}
);

add_action( 'admin_init', array( 'exedotcom\\aistorymaker\\AISTMA_Weekly_Scheduler', 'handle_opt_in_again' ) );
add_action( 'admin_notices', array( 'exedotcom\\aistorymaker\\AISTMA_Weekly_Scheduler', 'render_opt_in_again_notice' ) );

// Restore the event after reactivation.
add_action(
	'admin_init',
	function () {
		if ( ! wp_next_scheduled( \exedotcom\aistorymaker\AISTMA_Weekly_Scheduler::HOOK ) ) {
			\exedotcom\aistorymaker\AISTMA_Weekly_Scheduler::sync_schedule();
		}
	}
);

/**
 * Process weekly auto-generation for eligible users.
 */
function aistma_process_weekly_generations() {
	$log_manager = new exedotcom\aistorymaker\AISTMA_Log_Manager();
	$weekly_users = exedotcom\aistorymaker\AISTMA_Weekly_Scheduler::get_weekly_enabled_users();
	
	if ( empty( $weekly_users ) ) {
		return;
	}
	
	foreach ( $weekly_users as $user_id ) {
		// Check if it's time to generate
		if ( ! exedotcom\aistorymaker\AISTMA_Weekly_Scheduler::should_generate_weekly( $user_id ) ) {
			continue;
		}
		
		// Get saved prompt
		$prompt_id = exedotcom\aistorymaker\AISTMA_Weekly_Scheduler::get_weekly_prompt( $user_id );
		if ( ! $prompt_id ) {
			$log_manager->log( 'warning', sprintf( 'User %d has weekly enabled but no prompt saved.', $user_id ) );
			continue;
		}
		
		// Credits are owned and enforced by the gateway. generate_ai_story_for_user()
		// authorizes against the gateway and the gateway deducts server-side.
		try {
			$post_id = exedotcom\aistorymaker\AISTMA_Story_Generator::generate_ai_story_for_user( $user_id, $prompt_id );

			if ( $post_id ) {
				// Update last generated timestamp
				exedotcom\aistorymaker\AISTMA_Weekly_Scheduler::update_last_generated( $user_id );
				
				// Log event
				if ( class_exists( 'exedotcom\\aistorymaker\\AISTMA_Gateway_Logger' ) ) {
					exedotcom\aistorymaker\AISTMA_Gateway_Logger::log_event( array(
						'event_type' => 'aistma_weekly_generated',
						'user_id' => $user_id,
						'post_id' => $post_id,
						'prompt_id' => $prompt_id,
					) );
				}
				
				$log_manager->log( 'info', sprintf( 'Weekly story generated for user %d (post %d)', $user_id, $post_id ) );
			} else {
				$log_manager->log( 'error', sprintf( 'Failed to generate weekly story for user %d', $user_id ) );
			}
		} catch ( \Throwable $e ) {
			$log_manager->log( 'error', sprintf( 'Weekly generation error for user %d: %s', $user_id, $e->getMessage() ) );
		}
	}
}
function aistma_get_master_url(string $path = ''): string {
	$base_url = defined('AISTMA_MASTER_URL') ? AISTMA_MASTER_URL : 'https://www.storymakerplugin.com';
    return rtrim($base_url, '/') . '/' . ltrim($path, '/');
}
function aistma_get_api_url(string $path = ''): string {
    $base_url = defined('AISTMA_MASTER_API') ? AISTMA_MASTER_API : 'https://www.storymakerplugin.com';
    return rtrim($base_url, '/') . '/' . ltrim($path, '/');
}
/**
 * The site's host, with its port if it has one, as the gateway knows it.
 * Command-line runs (server cron, WP-CLI) have no HTTP_HOST.
 *
 * @return string
 */
function aistma_get_site_domain(): string {
	if ( ! empty( $_SERVER['HTTP_HOST'] ) ) {
		return sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) );
	}
	$port = wp_parse_url( home_url(), PHP_URL_PORT );
	return wp_parse_url( home_url(), PHP_URL_HOST ) . ( $port ? ':' . $port : '' );
}
function aistma_get_instructions_url(): string {
    $default_url = aistma_get_api_url('wp-json/exaig/v1/aistma-general-instructions');
	return apply_filters('aistma_instructions_url', $default_url);
}

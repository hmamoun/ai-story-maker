<?php
/**
 * AI Story Maker Weekly Scheduler Class
 *
 * Manages weekly auto-generation of stories for users.
 *
 * @package AI_Story_Maker
 * @since   2.3.0
 */

namespace exedotcom\aistorymaker;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class AISTMA_Weekly_Scheduler
 *
 * Handles weekly story auto-generation configuration and status tracking.
 */
class AISTMA_Weekly_Scheduler {

	/**
	 * User meta key for weekly enabled flag.
	 *
	 * @var string
	 */
	const META_KEY_WEEKLY_ENABLED = 'aistma_weekly_opted_in';

	/**
	 * Opt-ins saved before weekly generation actually ran. They are not honoured,
	 * so nobody is charged by surprise; those users are asked to opt in again.
	 */
	const META_KEY_OLD_OPT_IN = 'aistma_weekly_enabled';

	/**
	 * User meta key for weekly prompt ID.
	 *
	 * @var string
	 */
	const META_KEY_WEEKLY_PROMPT_ID = 'aistma_weekly_prompt_id';

	/**
	 * User meta key for last weekly generation timestamp.
	 *
	 * @var string
	 */
	const META_KEY_WEEKLY_LAST_GENERATED = 'aistma_weekly_last_generated';

	/**
	 * Daily cron hook that generates the stories that are due. Separate from the
	 * main schedule, so it runs when that is Off.
	 */
	const HOOK = 'aistma_weekly_story_event';

	/**
	 * Keep the cron event scheduled only while someone is opted in.
	 *
	 * @return void
	 */
	public static function sync_schedule() {
		if ( empty( self::get_weekly_enabled_users() ) ) {
			wp_clear_scheduled_hook( self::HOOK );
		} elseif ( ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_event( time() + DAY_IN_SECONDS, 'daily', self::HOOK );
		}
	}

	/**
	 * Handle the two links in the "opt in again" notice.
	 *
	 * @return void
	 */
	public static function handle_opt_in_again() {
		$choice = isset( $_GET['aistma_weekly_again'] ) ? sanitize_key( wp_unslash( $_GET['aistma_weekly_again'] ) ) : '';
		// Only administrators can stop a schedule, so only they can start one.
		if ( ! $choice || ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'aistma_weekly_again' ) ) {
			return;
		}

		$user_id = get_current_user_id();
		if ( 'on' === $choice && self::enable_weekly( $user_id, self::get_weekly_prompt( $user_id ) ) ) {
			self::update_last_generated( $user_id ); // First story in seven days.
		}
		delete_user_meta( $user_id, self::META_KEY_OLD_OPT_IN );
		wp_safe_redirect( remove_query_arg( array( 'aistma_weekly_again', '_wpnonce' ) ) );
		exit;
	}

	/**
	 * Ask a user with an old opt-in whether they still want weekly stories.
	 *
	 * @return void
	 */
	public static function render_opt_in_again_notice() {
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->id, array( 'plugins', 'dashboard', 'toplevel_page_aistma-settings' ), true )
			|| ! current_user_can( 'manage_options' ) || ! get_user_meta( get_current_user_id(), self::META_KEY_OLD_OPT_IN, true ) ) {
			return;
		}
		$link = function ( $choice ) {
			return wp_nonce_url( add_query_arg( 'aistma_weekly_again', $choice ), 'aistma_weekly_again' );
		};
		printf(
			'<div class="notice notice-warning"><p>%s</p><p><a class="button button-primary" href="%s">%s</a> <a href="%s">%s</a></p></div>',
			esc_html__( 'AI Story Maker: you ticked weekly auto-generation earlier, but it was not running. It is now off so you are not charged unexpectedly. Turn it on again to get one draft a week, using 1 credit each.', 'ai-story-maker' ),
			esc_url( $link( 'on' ) ),
			esc_html__( 'Turn weekly stories on', 'ai-story-maker' ),
			esc_url( $link( 'off' ) ),
			esc_html__( 'No thanks', 'ai-story-maker' )
		);
	}

	/**
	 * Check if weekly auto-generation is enabled for a user.
	 *
	 * @param int $user_id The user ID.
	 * @return bool True if weekly generation is enabled.
	 */
	public static function is_weekly_enabled( $user_id ) {
		$enabled = get_user_meta( $user_id, self::META_KEY_WEEKLY_ENABLED, true );
		return (bool) $enabled;
	}

	/**
	 * Get the saved prompt ID for weekly generation.
	 *
	 * @param int $user_id The user ID.
	 * @return int|string|false The prompt ID (numeric or string), or false if not set.
	 */
	public static function get_weekly_prompt( $user_id ) {
		$prompt_id = get_user_meta( $user_id, self::META_KEY_WEEKLY_PROMPT_ID, true );
		if ( ! $prompt_id ) {
			return false;
		}

		// Return numeric IDs as integers, string IDs as-is
		return is_numeric( $prompt_id ) ? absint( $prompt_id ) : sanitize_key( $prompt_id );
	}

	/**
	 * Enable weekly auto-generation and save the prompt.
	 *
	 * @param int    $user_id   The user ID.
	 * @param mixed  $prompt_id The prompt ID (numeric post ID or string wizard prompt ID).
	 * @return bool True on success.
	 */
	public static function enable_weekly( $user_id, $prompt_id ) {
		$user_id = absint( $user_id );

		if ( ! $user_id || ! $prompt_id ) {
			return false;
		}

		// Support both numeric post IDs and string wizard prompt IDs
		$is_numeric_id = is_numeric( $prompt_id );

		if ( $is_numeric_id ) {
			// Numeric ID: verify it's a valid aistma_prompt post
			$prompt_id = absint( $prompt_id );
			if ( ! $prompt_id ) {
				return false;
			}

			$prompt_post = get_post( $prompt_id );
			if ( ! $prompt_post || 'aistma_prompt' !== $prompt_post->post_type ) {
				return false;
			}
		} else {
			// String ID: verify it's a valid wizard prompt in settings
			$raw_json = get_option( 'aistma_prompts', '{}' );
			$settings = json_decode( $raw_json, true );
			$prompts = isset( $settings['prompts'] ) ? $settings['prompts'] : array();

			$prompt_found = false;
			foreach ( $prompts as $p ) {
				if ( isset( $p['prompt_id'] ) && $p['prompt_id'] === $prompt_id ) {
					$prompt_found = true;
					break;
				}
			}

			if ( ! $prompt_found ) {
				return false;
			}

			// Sanitize the string ID
			$prompt_id = sanitize_key( $prompt_id );
		}

		// Save the prompt ID
		update_user_meta( $user_id, self::META_KEY_WEEKLY_PROMPT_ID, $prompt_id );

		// Enable the flag
		update_user_meta( $user_id, self::META_KEY_WEEKLY_ENABLED, 1 );
		delete_user_meta( $user_id, self::META_KEY_OLD_OPT_IN );
		self::sync_schedule();

		return true;
	}

	/**
	 * Disable weekly auto-generation without deleting the saved prompt.
	 *
	 * @param int $user_id The user ID.
	 * @return bool True on success.
	 */
	public static function disable_weekly( $user_id ) {
		$user_id = absint( $user_id );

		if ( ! $user_id ) {
			return false;
		}

		update_user_meta( $user_id, self::META_KEY_WEEKLY_ENABLED, 0 );
		self::sync_schedule();
		return true;
	}

	/**
	 * Check if it's time to generate a weekly story for a user.
	 *
	 * Should be called during cron event to determine if weekly generation should proceed.
	 *
	 * @param int $user_id The user ID.
	 * @return bool True if weekly generation should happen now.
	 */
	public static function should_generate_weekly( $user_id ) {
		if ( ! self::is_weekly_enabled( $user_id ) ) {
			return false;
		}

		// Get last generation timestamp
		$last_generated = get_user_meta( $user_id, self::META_KEY_WEEKLY_LAST_GENERATED, true );
		if ( ! $last_generated ) {
			// Never generated before, so generate now
			return true;
		}

		// Check if 7 days have passed since last generation
		$last_generated_time = absint( $last_generated );
		$time_since_last      = time() - $last_generated_time;
		// The daily run is never exactly on time, and the stamp is taken after
		// generation, so allow half a day or "weekly" slips to every eighth day.
		$seven_days_in_seconds = 7 * DAY_IN_SECONDS - 12 * HOUR_IN_SECONDS;

		return $time_since_last >= $seven_days_in_seconds;
	}

	/**
	 * Update the last weekly generation timestamp.
	 *
	 * @param int $user_id The user ID.
	 * @return bool True on success.
	 */
	public static function update_last_generated( $user_id ) {
		$user_id = absint( $user_id );

		if ( ! $user_id ) {
			return false;
		}

		update_user_meta( $user_id, self::META_KEY_WEEKLY_LAST_GENERATED, time() );
		return true;
	}

	/**
	 * Get all users with weekly generation enabled.
	 *
	 * @return array Array of user IDs with weekly enabled.
	 */
	public static function get_weekly_enabled_users() {
		$args = array(
			'meta_key'     => self::META_KEY_WEEKLY_ENABLED,
			'meta_value'   => 1,
			'fields'       => 'ID',
			'number'       => -1,
		);

		return get_users( $args );
	}

	/**
	 * Get weekly generation data for a user.
	 *
	 * @param int $user_id The user ID.
	 * @return array|false Array with keys: enabled, prompt_id, last_generated, or false if disabled.
	 */
	public static function get_user_weekly_data( $user_id ) {
		if ( ! self::is_weekly_enabled( $user_id ) ) {
			return false;
		}

		return array(
			'enabled'        => true,
			'prompt_id'      => self::get_weekly_prompt( $user_id ),
			'last_generated' => get_user_meta( $user_id, self::META_KEY_WEEKLY_LAST_GENERATED, true ),
		);
	}
}

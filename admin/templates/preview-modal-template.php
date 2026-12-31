<?php
/**
 * Preview Modal Template
 *
 * Displays the generated story preview before saving.
 *
 * @package AI_Story_Maker
 * @since   2.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$aistma_share_targets = \exedotcom\aistorymaker\AISTMA_Admin::get_social_share_targets();
$aistma_destination   = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
if ( $aistma_share_targets ) {
	$aistma_destination .= ', ' . implode( ', ', $aistma_share_targets );
}
?>

<div id="aistma-preview-modal" class="aistma-preview-modal" style="display: none;">
	<div class="aistma-preview-overlay"></div>
	<div class="aistma-preview-content">
		<!-- Header -->
		<div class="aistma-preview-header">
			<h2 id="aistma-preview-title" class="aistma-preview-title">Loading...</h2>
			<button type="button" class="aistma-preview-close" aria-label="<?php esc_attr_e( 'Close preview', 'ai-story-maker' ); ?>">&times;</button>
		</div>

		<!-- Body -->
		<div class="aistma-preview-body">
			<!-- Featured Image -->
			<div id="aistma-preview-image-container" class="aistma-preview-image-container" style="display: none;">
				<img id="aistma-preview-image" class="aistma-preview-image" src="" alt="Featured Image" />
			</div>

			<!-- Credits Info -->
			<div class="aistma-preview-credits">
				<span><?php esc_html_e( 'Credits remaining:', 'ai-story-maker' ); ?> </span>
				<strong id="aistma-preview-credits-remaining">0</strong>
			</div>

			<!-- Excerpt -->
			<div id="aistma-preview-excerpt-container" class="aistma-preview-excerpt-container">
				<div id="aistma-preview-excerpt" class="aistma-preview-excerpt">Loading preview...</div>
			</div>

			<!-- Loading State -->
			<div id="aistma-preview-loading" class="aistma-preview-loading" style="display: none;">
				<div class="aistma-spinner"></div>
				<p><?php esc_html_e( 'Generating your story...', 'ai-story-maker' ); ?></p>
			</div>

			<!-- Error State -->
			<div id="aistma-preview-error" class="aistma-preview-error" style="display: none;">
				<p id="aistma-preview-error-message"></p>
			</div>
		</div>

		<?php // Only administrators can stop a schedule, so only they are offered one. ?>
		<?php if ( current_user_can( 'manage_options' ) ) : ?>
		<!-- Weekly Toggle -->
		<div class="aistma-preview-weekly-toggle">
			<strong><?php esc_html_e( 'Schedule (optional)', 'ai-story-maker' ); ?></strong><br>
			<label for="aistma-weekly-toggle" class="aistma-weekly-toggle-label">
				<input type="checkbox" id="aistma-weekly-toggle" class="aistma-weekly-toggle-checkbox">
				<span class="aistma-weekly-toggle-text"><?php esc_html_e( 'Generate a new story from this prompt every week', 'ai-story-maker' ); ?></span>
			</label>
			<p class="aistma-weekly-toggle-help"><?php esc_html_e( 'Off unless you tick it. Each weekly story uses 1 credit and is saved as a draft, never published automatically. The first one comes in 7 days. You can turn this off in Settings.', 'ai-story-maker' ); ?></p>
		</div>
		<?php endif; ?>

		<!-- Footer -->
		<div class="aistma-preview-footer">
			<p class="aistma-preview-destination">
				<?php
				/* translators: %s: site name and social accounts the story will be published to. */
				echo esc_html( sprintf( __( 'Save & Continue keeps this story as a draft. Publish now publishes it to: %s', 'ai-story-maker' ), $aistma_destination ) );
				?>
			</p>
			<div class="aistma-preview-actions">
				<button type="button" class="button button-secondary aistma-preview-cancel">
					<?php esc_html_e( 'Cancel', 'ai-story-maker' ); ?>
				</button>
				<button type="button" class="button aistma-preview-edit" id="aistma-preview-edit-button">
					<?php esc_html_e( 'Edit Content', 'ai-story-maker' ); ?>
				</button>
				<?php if ( current_user_can( 'publish_posts' ) ) : ?>
					<button type="button" class="button aistma-preview-publish" id="aistma-preview-publish-button" data-destination="<?php echo esc_attr( $aistma_destination ); ?>">
						<?php esc_html_e( 'Publish now', 'ai-story-maker' ); ?>
					</button>
				<?php endif; ?>
				<button type="button" class="button button-primary aistma-preview-save" id="aistma-preview-save-button">
					<?php esc_html_e( 'Save & Continue', 'ai-story-maker' ); ?>
				</button>
			</div>
		</div>
	</div>
</div>

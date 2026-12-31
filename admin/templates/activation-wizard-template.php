<?php
/**
 * Activation Wizard Modal Template
 *
 * Displays the wizard modal with prompt selection cards.
 *
 * @package AI_Story_Maker
 * @since   2.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div id="aistma-wizard-modal" class="aistma-wizard-modal" style="display: none;">
	<div class="aistma-wizard-overlay"></div>
	<div class="aistma-wizard-content">
		<!-- Top Control Bar -->
		<div class="aistma-wizard-top-bar">
			<label class="aistma-wizard-checkbox">
				<input type="checkbox" id="aistma-wizard-dont-show" />
				<?php esc_html_e( "Don't show again", 'ai-story-maker' ); ?>
			</label>
			<button type="button" class="button button-secondary aistma-wizard-close">
				<span class="aistma-close-label"><?php esc_html_e( 'Close', 'ai-story-maker' ); ?></span>
				<span class="aistma-close-icon" aria-hidden="true">&#x2715;</span>
			</button>
		</div>

		<!-- Header -->
		<div class="aistma-wizard-header">
			<h2><?php esc_html_e( 'Welcome to AI Story Maker', 'ai-story-maker' ); ?></h2>
			<p><?php esc_html_e( 'Choose a prompt below to generate your first AI story.', 'ai-story-maker' ); ?></p>
			<p style="font-size: 13px; color: #646970; margin-top: 10px;">
				<?php esc_html_e( 'Each story uses 1 credit. A new free plan includes 10 credits, one time.', 'ai-story-maker' ); ?>
			</p>
			<p style="font-size: 13px; margin-top: 6px;">
				<strong id="aistma-wizard-plan" aria-live="polite"><?php esc_html_e( 'Checking your plan...', 'ai-story-maker' ); ?></strong>
				<?php if ( current_user_can( 'manage_options' ) ) : ?>
					<a href="<?php echo esc_url( AISTMA_PRICING_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Change plan', 'ai-story-maker' ); ?></a>
				<?php endif; ?>
			</p>
		</div>

		<!-- Site Topic Section -->
		<div class="aistma-site-topic-section">
			<h3 class="aistma-site-topic-heading"><?php esc_html_e( 'Generate a story about YOUR site', 'ai-story-maker' ); ?></h3>
			<p class="aistma-site-topic-description"><?php esc_html_e( 'Describe your site and we will build a custom prompt — or pick a topic below.', 'ai-story-maker' ); ?></p>
			<div class="aistma-site-topic-controls">
				<div class="aistma-site-topic-input-wrap">
					<input
						type="text"
						id="aistma-site-topic"
						placeholder="<?php esc_attr_e( 'e.g. A blog about home gardening and urban farming', 'ai-story-maker' ); ?>"
					/>
					<button type="button" id="aistma-fetch-site-meta" class="aistma-ai-icon-btn" title="<?php esc_attr_e( 'Fill from WordPress site info', 'ai-story-maker' ); ?>" aria-label="<?php esc_attr_e( 'Fill from WordPress site info', 'ai-story-maker' ); ?>">
						<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" width="16" height="16" fill="currentColor" aria-hidden="true">
							<path d="M10 2a.75.75 0 0 1 .75.75v1.5a.75.75 0 0 1-1.5 0v-1.5A.75.75 0 0 1 10 2ZM10 15a.75.75 0 0 1 .75.75v1.5a.75.75 0 0 1-1.5 0v-1.5A.75.75 0 0 1 10 15ZM2 10a.75.75 0 0 1 .75-.75h1.5a.75.75 0 0 1 0 1.5h-1.5A.75.75 0 0 1 2 10ZM15 10a.75.75 0 0 1 .75-.75h1.5a.75.75 0 0 1 0 1.5h-1.5A.75.75 0 0 1 15 10ZM4.22 4.22a.75.75 0 0 1 1.06 0l1.06 1.06a.75.75 0 1 1-1.06 1.06L4.22 5.28a.75.75 0 0 1 0-1.06ZM13.66 13.66a.75.75 0 0 1 1.06 0l1.06 1.06a.75.75 0 1 1-1.06 1.06l-1.06-1.06a.75.75 0 0 1 0-1.06ZM4.22 15.78a.75.75 0 0 1 0-1.06l1.06-1.06a.75.75 0 1 1 1.06 1.06l-1.06 1.06a.75.75 0 0 1-1.06 0ZM13.66 6.34a.75.75 0 0 1 0-1.06l1.06-1.06a.75.75 0 1 1 1.06 1.06l-1.06 1.06a.75.75 0 0 1-1.06 0ZM10 6.5a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7Z"/>
						</svg>
					</button>
				</div>
				<button type="button" id="aistma-generate-my-prompt" class="button button-primary">
					<?php esc_html_e( 'Create my prompt', 'ai-story-maker' ); ?>
				</button>
			</div>
			<div id="aistma-site-prompt-status" class="aistma-site-prompt-status" style="display:none;"></div>
		</div>

		<!-- OR Divider -->
		<div class="aistma-or-divider">
			<span><?php esc_html_e( 'OR', 'ai-story-maker' ); ?></span>
		</div>

		<!-- Prompts Grid -->
		<div class="aistma-wizard-body">
			<div class="aistma-prompts-grid">
				<?php
				if ( ! empty( $prompts ) && is_array( $prompts ) ) {
					foreach ( $prompts as $prompt ) {
						$own = $saved_prompts[ $prompt['id'] ] ?? array();
						?>
						<div class="aistma-prompt-card" data-prompt-id="<?php echo esc_attr( $prompt['id'] ); ?>"
							data-text="<?php echo esc_attr( $own['text'] ?? $prompt['description'] ); ?>"
							data-category="<?php echo esc_attr( $own['category'] ?? $prompt['category'] ); ?>"
							data-length="<?php echo esc_attr( $own['length'] ?? 500 ); ?>">
							<div class="aistma-prompt-card-header">
								<h3><?php echo esc_html( $prompt['name'] ); ?></h3>
								<span class="aistma-prompt-category"><?php echo esc_html( $prompt['category'] ); ?></span>
							</div>
							<div class="aistma-prompt-card-body">
								<p><?php echo esc_html( $prompt['description'] ); ?></p>
								<div class="aistma-prompt-example">
									<small><?php echo esc_html( $prompt['example'] ); ?></small>
								</div>
							</div>
							<div class="aistma-prompt-card-footer">
								<button type="button" class="aistma-select-prompt button button-primary">
									<?php esc_html_e( 'Review prompt', 'ai-story-maker' ); ?>
								</button>
							</div>
						</div>
						<?php
					}
				}
				?>
			</div>
		</div>

		<!-- Review step: nothing is generated or charged until the button below -->
		<div class="aistma-review-step" style="display: none;">
			<p><label for="aistma-review-text"><strong><?php esc_html_e( 'Prompt (you can edit it)', 'ai-story-maker' ); ?></strong></label><br />
				<textarea id="aistma-review-text" rows="6" style="width:100%;"></textarea></p>
			<p><label for="aistma-review-category"><strong><?php esc_html_e( 'Category', 'ai-story-maker' ); ?></strong></label>
				<input type="text" id="aistma-review-category" />
				&nbsp; <label for="aistma-review-length"><strong><?php esc_html_e( 'Length', 'ai-story-maker' ); ?></strong></label>
				<select id="aistma-review-length">
					<option value="300"><?php esc_html_e( 'Short, about 300 words', 'ai-story-maker' ); ?></option>
					<option value="500"><?php esc_html_e( 'Medium, about 500 words', 'ai-story-maker' ); ?></option>
					<option value="800"><?php esc_html_e( 'Long, about 800 words', 'ai-story-maker' ); ?></option>
				</select></p>
			<p><?php esc_html_e( 'Cost: 1 credit. The story is saved as a draft; nothing is published unless you choose Publish now after previewing it.', 'ai-story-maker' ); ?></p>
			<p>
				<button type="button" class="button aistma-review-back"><?php esc_html_e( 'Back', 'ai-story-maker' ); ?></button>
				<button type="button" class="button button-primary aistma-review-generate"><?php esc_html_e( 'Generate draft (1 credit)', 'ai-story-maker' ); ?></button>
			</p>
		</div>

		<!-- Loading State -->
		<div class="aistma-wizard-loading" style="display: none;">
			<div class="aistma-spinner"></div>
			<p><?php esc_html_e( 'Generating your story...', 'ai-story-maker' ); ?></p>
		</div>
	</div>
</div>

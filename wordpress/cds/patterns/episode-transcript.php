<?php
/**
 * Title: Episode transcript disclosure
 * Slug: cds/episode-transcript
 * Categories: cds
 * Inserter: false
 * Description: Full episode transcript in the first HTML response, revealed in a full-screen panel.
 */
$ep             = function_exists( 'wppt_get_episode_data' ) ? wppt_get_episode_data() : array();
$transcript_url = $ep['transcript_file'] ?? '';
$transcript_raw = function_exists( 'wppt_get_episode_transcript_html' ) ? wppt_get_episode_transcript_html() : '';

if ( '' === $transcript_url && '' === $transcript_raw ) {
	return;
}

$episode_title = isset( $ep['title'] ) && '' !== (string) $ep['title'] ? (string) $ep['title'] : get_the_title();
?>
<!-- wp:html -->
<article id="transcript" class="wppt-transcript-panel">
	<div class="wppt-transcript-panel__sheet" role="dialog" aria-modal="true" aria-labelledby="wppt-transcript-title" tabindex="-1">
		<div class="wppt-transcript-panel__bar">
			<button type="button" class="wppt-transcript-panel__back" data-wppt-transcript-close>Back</button>
			<div class="wppt-transcript-panel__heading">
				<p class="wppt-transcript-panel__kicker">Transcript</p>
				<h2 id="wppt-transcript-title" class="wppt-transcript-panel__title"><?php echo esc_html( $episode_title ); ?></h2>
			</div>
		</div>
		<div class="wppt-transcript-panel__body">
			<?php if ( '' !== $transcript_raw ) : ?>
			<div class="wppt-episode__transcript-body">
				<?php echo wp_kses_post( $transcript_raw ); ?>
			</div>
			<?php endif; ?>
			<?php if ( '' !== $transcript_url ) : ?>
			<p class="wppt-episode__transcript-download"><a href="<?php echo esc_url( (string) $transcript_url ); ?>">Download the full transcript</a></p>
			<?php endif; ?>
		</div>
	</div>
</article>
<noscript>
	<style>
		.wppt-transcript-panel {
			visibility: visible;
			position: static;
			display: block;
			padding: 0;
			pointer-events: auto;
			background: none;
			backdrop-filter: none;
		}
		.wppt-transcript-panel__sheet {
			content-visibility: visible;
			position: static;
			inline-size: auto;
			max-block-size: none;
			transform: none;
			overflow: visible;
		}
	</style>
</noscript>
<!-- /wp:html -->

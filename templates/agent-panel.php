<?php
/**
 * Agent panel markup. Included by `Agents\Panel`.
 *
 * Expects in scope: WP_Query $properties, WP_Query $leads.
 *
 * @package RealStateHeadless
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="rsh-agent-panel">
	<section class="rsh-agent-panel-properties">
		<h2><?php esc_html_e( 'Mis inmuebles', 'real-state-headless' ); ?></h2>
		<?php if ( $properties->have_posts() ) : ?>
			<ul>
				<?php
				while ( $properties->have_posts() ) :
					$properties->the_post();
					?>
					<li><?php the_title(); ?></li>
					<?php
				endwhile;
				?>
			</ul>
		<?php else : ?>
			<p><?php esc_html_e( 'Todavía no tenés inmuebles asignados.', 'real-state-headless' ); ?></p>
		<?php endif; ?>
	</section>

	<section class="rsh-agent-panel-leads">
		<h2><?php esc_html_e( 'Mis consultas', 'real-state-headless' ); ?></h2>
		<?php if ( $leads->have_posts() ) : ?>
			<ul>
				<?php
				while ( $leads->have_posts() ) :
					$leads->the_post();
					$lead_id      = get_the_ID();
					$lead_email   = get_post_meta( $lead_id, 'rsh_email', true );
					$lead_phone   = get_post_meta( $lead_id, 'rsh_phone', true );
					$lead_message = get_post_meta( $lead_id, 'rsh_message', true );
					?>
					<li>
						<strong><?php the_title(); ?></strong>
						<span><?php echo esc_html( $lead_email ); ?></span>
						<?php if ( $lead_phone ) : ?>
							<span><?php echo esc_html( $lead_phone ); ?></span>
						<?php endif; ?>
						<p><?php echo esc_html( $lead_message ); ?></p>
					</li>
					<?php
				endwhile;
				?>
			</ul>
		<?php else : ?>
			<p><?php esc_html_e( 'Todavía no recibiste consultas.', 'real-state-headless' ); ?></p>
		<?php endif; ?>
	</section>
</div>

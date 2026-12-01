<?php
// Handgetekend pijltje (zelfde hand als de lijn): een licht golvende steel
// met een losse punt. Het vorige-pijltje is hetzelfde pad, gespiegeld.
$dv_arrow = '<svg viewBox="0 0 48 24" class="h-6 w-12 overflow-visible" aria-hidden="true" focusable="false"><g fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3.5 12.8c5.2-.9 10.6.5 16-.4 5.6-.9 11.4.3 20.6-.5"/><path d="M32.6 4.6c2.9 2.3 6.1 5 8.9 7.4-3.1 2.3-6.3 4.9-9.4 7.6"/></g></svg>';
$dv_classes = 'carousel-buttons sm:mt-6 sm:flex sm:justify-end sm:gap-3' . ( ! empty( $args['on_line'] ) ? ' lg:absolute lg:right-0 lg:top-7 lg:mt-0 lg:-translate-y-1/2 lg:bg-paper lg:pl-3' : '' );
// on_line: op brede schermen staan de pijltjes op de lijn zelf, aan het eind.
?>
<div class="<?php echo esc_attr( $dv_classes ); ?>"<?php echo ! empty( $args['on_line'] ) ? ' data-carousel-always' : ''; ?>>
	<button type="button" class="carousel-button left-0" data-carousel-prev hidden>
		<span class="-scale-x-100"><?php echo $dv_arrow; // phpcs:ignore -- vaste SVG ?></span>
		<span class="sr-only"><?php echo esc_html( $args['prev'] ); ?></span>
	</button>
	<button type="button" class="carousel-button right-0" data-carousel-next hidden<?php if ( ! empty( $args['next_url'] ) && ! is_wp_error( $args['next_url'] ) ) : ?> data-next-url="<?php echo esc_url( $args['next_url'] ); ?>" data-next-label="<?php echo esc_attr( sprintf( __( 'Naar %s', 'droomvrouw' ), $args['next_line'] ) ); ?>"<?php endif; ?>>
		<?php echo $dv_arrow; // phpcs:ignore -- vaste SVG ?>
		<span class="sr-only"><?php echo esc_html( $args['next'] ); ?></span>
	</button>
</div>

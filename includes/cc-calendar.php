<?php
/**
 * The annual library Calendar and shared grids for legacy shortcodes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cc_calendar_year( $raw, $fallback ) {
	return ctype_digit( (string) $raw ) && $raw >= 1900 && $raw <= 9999 ? (int) $raw : (int) $fallback;
}

function cc_calendar_pager_link( $url, $label, $text, $link_class = '' ) {
	if ( ! $url ) {
		return '<span class="' . esc_attr( $link_class . ' disabled' ) . '" aria-disabled="true" aria-label="' . esc_attr( $label ) . '">' . esc_html( $text ) . '</span>';
	}
	return '<a class="' . esc_attr( $link_class ) . '" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( $label ) . '">' . esc_html( $text ) . '</a>';
}

function cc_calendar_legend( $filtered = false, $has_future = false, $has_scheduled = false ) {
	if ( ! cc_library_options()['calendar_legend'] ) {
		return '';
	}
	$states = array(
		'today'     => __( 'Today', 'comic-calendar' ),
		'selected'  => __( 'Displayed comic', 'comic-calendar' ),
		'published' => __( 'Comic published', 'comic-calendar' ),
		'starred'   => cc_library_options()['star_label'],
	);
	if ( ! $filtered && cc_library_options()['missed'] ) {
		$states['missed'] = __( 'No comic published', 'comic-calendar' );
	}
	if ( $has_future ) {
		$states['future'] = __( 'Upcoming day', 'comic-calendar' );
	}
	if ( $has_scheduled ) {
		$states['scheduled'] = __( 'Comic scheduled', 'comic-calendar' );
	}
	$symbols = array(
		'scheduled' => '13',
		'published' => '12',
		'starred'   => '★',
	);

	$html = '<ul class="cc-calendar-legend" aria-label="' . esc_attr__( 'Calendar key', 'comic-calendar' ) . '">';
	foreach ( $states as $key => $label ) {
		$faces  = array( 'missed' => 'cc-missed-face', 'future' => 'cc-future-face' );
		$class  = $faces[ $key ] ?? 'cc-legend-' . $key;
		$symbol = $symbols[ $key ] ?? '';
		$html  .= '<li><span class="' . esc_attr( $class ) . '" aria-hidden="true">' . esc_html( $symbol ) . '</span>' . esc_html( $label ) . '</li>';
	}
	return $html . '</ul>';
}

/** Return calendar dates only. Scheduled posts never enter the public comic map. */
function cc_calendar_scheduled_days( $year, $collection ) {
	$now = current_datetime();
	if ( ! cc_library_options()['calendar_scheduled'] || $year < (int) $now->format( 'Y' ) ) {
		return array();
	}

	$args = array(
		'post_type'              => 'cc_comic',
		'post_status'            => 'future',
		'has_password'           => false,
		'posts_per_page'         => -1,
		'no_found_rows'          => true,
		'update_post_meta_cache' => false,
		'update_post_term_cache' => false,
		'date_query'             => array_merge(
			cc_calendar_date_query( $year ),
			array( array( 'after' => $now->format( 'Y-m-d H:i:s' ) ) )
		),
	);
	if ( $collection ) {
		$args['tax_query'] = array(
			array(
				'taxonomy'         => 'cc_collection',
				'field'            => 'term_id',
				'terms'            => (int) $collection->term_id,
				'include_children' => false,
			),
		);
	}

	$days  = array();
	$query = new WP_Query( $args );
	foreach ( $query->posts as $post ) {
		$days[ substr( $post->post_date, 0, 10 ) ] = true;
	}
	return $days;
}

function cc_library_calendar( $base = '' ) {
	$selected_id = absint( cc_library_param( 'cc_selected' ) );
	if ( ! cc_library_public( $selected_id ) ) {
		$selected_id = 0;
	}

	$current_year = current_datetime()->format( 'Y' );
	$default_year = $selected_id ? cc_calendar_year( get_post_time( 'Y', false, $selected_id ), $current_year ) : $current_year;
	$month        = cc_calendar_month( cc_library_param( 'cc_month' ) );
	$year         = cc_calendar_year( cc_library_param( 'cc_year' ), $month ? $month->format( 'Y' ) : $default_year );
	$collection   = cc_collection_by_slug( sanitize_title( cc_library_param( 'cc_collection' ) ) );
	$dates        = cc_calendar_posts_by_day( $year, 0, $collection ? $collection->term_id : 0 );
	$scheduled    = cc_calendar_scheduled_days( $year, $collection );
	$keep         = $selected_id ? array( 'cc_selected' => $selected_id ) : array();
	$year_args    = $keep + array( 'cc_year' => $year );
	if ( $collection ) {
		$keep['cc_collection'] = $collection->slug;
	}
	$prev_url     = $year > 1900 ? cc_library_url( 'calendar', $keep + array( 'cc_year' => $year - 1 ), $base ) : '';
	$next_url     = $year < 9999 ? cc_library_url( 'calendar', $keep + array( 'cc_year' => $year + 1 ), $base ) : '';

	ob_start();
	?>
	<section class="cc-library-calendar">
		<h2><?php echo esc_html( cc_get_calendar_title() ); ?></h2>
		<nav class="cc-library-strip-nav cc-calendar-pagination" aria-label="<?php esc_attr_e( 'Calendar navigation', 'comic-calendar' ); ?>">
			<?php echo cc_calendar_pager_link( $prev_url, __( 'Previous year', 'comic-calendar' ), is_rtl() ? '→' : '←' ); ?>
			<strong class="cc-calendar-period"><?php echo esc_html( $year ); ?></strong>
			<?php echo cc_calendar_pager_link( $next_url, __( 'Next year', 'comic-calendar' ), is_rtl() ? '←' : '→' ); ?>
		</nav>
		<?php echo cc_collections_index( $base, 'cc-calendar-controls', 'calendar', $year_args, $collection ? $collection->slug : '' ); ?>
		<?php if ( $collection ) : ?>
			<h3><?php echo esc_html( $collection->name ); ?></h3>
			<?php if ( ! $dates ) : ?>
				<p><?php esc_html_e( 'No comics in this collection were published this year.', 'comic-calendar' ); ?></p>
			<?php endif; ?>
		<?php endif; ?>
		<?php echo cc_calendar_legend( (bool) $collection, $year >= (int) $current_year, (bool) $scheduled ); ?>
		<div class="cc-library-months">
			<?php for ( $number = 1; $number <= 12; ++$number ) : ?>
				<?php echo cc_calendar_month_grid( $year, $number, $dates, $selected_id, 'library', (bool) $collection, $scheduled ); ?>
			<?php endfor; ?>
		</div>
	</section>
	<?php
	return ob_get_clean();
}

function cc_calendar_month_grid( $year, $month, $dates, $selected_id, $layout, $filtered = false, $scheduled = array() ) {
	global $wp_locale;
	$options = cc_library_options();
	if ( $filtered ) {
		$options['missed'] = false;
	}
	$modern  = 'library' === $layout;
	$annual  = 'year' === $layout;
	$start   = new DateTimeImmutable( sprintf( '%04d-%02d-01', $year, $month ), wp_timezone() );
	$today   = current_time( 'Y-m-d' );
	$first   = $modern ? (int) get_option( 'start_of_week', 0 ) % 7 : 0;
	$offset  = ( (int) $start->format( 'w' ) - $first + 7 ) % 7;
	$length  = (int) $start->format( 't' );
	$slots   = (int) ceil( ( $offset + $length ) / 7 ) * 7;
	$heading = wp_date( 'F', $start->getTimestamp() );

	ob_start();
	if ( $modern ) {
		echo '<section class="cc-library-month"><h3>' . esc_html( $heading ) . '</h3>';
	} elseif ( $annual ) {
		echo '<div class="cc-mini-month"><div class="cc-mini-month-name">' . esc_html( $heading ) . '</div>';
	} else {
		echo '<div class="cc-calendar-grid"><div class="cc-cal-table">';
	}
	?>
	<table class="<?php echo $annual ? 'cc-mini-cal' : ''; ?>" aria-label="<?php echo esc_attr( wp_date( 'F Y', $start->getTimestamp() ) ); ?>">
		<thead><tr>
			<?php
			for ( $col = 0; $col < 7; ++$col ) :
				$weekday = $wp_locale->get_weekday( ( $first + $col ) % 7 );
				$short   = $modern || $annual ? $wp_locale->get_weekday_initial( $weekday ) : $wp_locale->get_weekday_abbrev( $weekday );
				?>
				<th scope="col" aria-label="<?php echo esc_attr( $weekday ); ?>"><?php echo esc_html( $short ); ?></th>
			<?php endfor; ?>
		</tr></thead>
		<tbody>
			<?php
			for ( $cell = 0; $cell < $slots; ++$cell ) :
				if ( 0 === $cell % 7 ) {
					echo '<tr>';
				}
				$number = $cell - $offset + 1;
				if ( $number < 1 || $number > $length ) {
					echo '<td></td>';
				} else {
					$day = $start->setDate( $year, $month, $number );
					$key = $day->format( 'Y-m-d' );
					echo cc_calendar_day( $day, $dates[ $key ] ?? array(), $today, $selected_id, $layout, $options, isset( $scheduled[ $key ] ) );
				}
				if ( 6 === $cell % 7 ) {
					echo '</tr>';
				}
			endfor;
			?>
		</tbody>
	</table>
	<?php
	echo $modern ? '</section>' : ( $annual ? '</div>' : '</div></div>' );
	return ob_get_clean();
}

function cc_calendar_day( $day, $comics, $today, $selected_id, $layout, $options, $scheduled = false ) {
	$key      = $day->format( 'Y-m-d' );
	$number   = $day->format( 'j' );
	$label    = wp_date( get_option( 'date_format' ), $day->getTimestamp() );
	$is_today = $key === $today;
	$missed   = ! $comics && $key < $today && $options['missed'];
	$classes  = array();
	if ( $comics ) {
		$classes[] = 'library' === $layout ? 'cc-library-published' : 'cc-has-comic';
		foreach ( $comics as $comic ) {
			if ( $selected_id === (int) $comic->ID ) {
				$classes[] = 'year' === $layout ? 'cc-current-day' : ( 'month' === $layout ? 'cc-today' : 'cc-library-selected' );
				break;
			}
		}
	}
	if ( $is_today ) {
		$classes[] = 'library' === $layout ? 'cc-library-today' : 'cc-actual-today';
		/* translators: %s: the calendar date. */
		$label = sprintf( __( '%s, today', 'comic-calendar' ), $label );
	}
	if ( $missed ) {
		$classes[] = 'cc-missed';
	}
	$html = '<td class="' . esc_attr( implode( ' ', $classes ) ) . '">';
	if ( $comics ) {
		foreach ( $comics as $index => $comic ) {
			$id       = (int) $comic->ID;
			$title    = get_the_title( $id );
			$featured = '1' === get_post_meta( $id, 'cc_featured', true );
			$text     = $label . ' — ' . $title . ( $featured ? ' — ' . $options['star_label'] : '' );
			$current  = $selected_id === $id ? 'page' : ( $is_today && ! $index ? 'date' : '' );
			$marker   = $featured && 'library' === $layout
				? '<span class="cc-calendar-star" aria-hidden="true">★</span>'
				: esc_html( $index ? '+' . $index : $number );
			$html    .= '<a href="' . esc_url( cc_get_comic_pretty_url( $id ) ) . '" aria-label="' . esc_attr( $text ) . '"'
				. ( $current ? ' aria-current="' . esc_attr( $current ) . '"' : '' ) . '>'
				. $marker . '</a>';
		}
	} elseif ( $scheduled ) {
		/* translators: %s: the calendar date. */
		$text = sprintf( __( 'Comic scheduled for %s', 'comic-calendar' ), $label );
		$html .= '<time class="cc-unpublished-date cc-scheduled-date" datetime="' . esc_attr( $key ) . '"' . ( $is_today ? ' aria-current="date"' : '' ) . '>'
			. esc_html( $number ) . '<span class="cc-visually-hidden"> ' . esc_html( $text ) . '</span></time>';
	} elseif ( 'library' === $layout && $key > $today ) {
		$html .= '<time class="cc-future-date" datetime="' . esc_attr( $key ) . '"><span class="cc-future-face" aria-hidden="true"></span>'
			. '<span class="cc-visually-hidden">' . esc_html( $label ) . '</span></time>';
	} elseif ( $missed ) {
		/* translators: %s: the calendar date. */
		$missed_label = sprintf( __( 'No comic published on %s', 'comic-calendar' ), $label );
		$html        .= '<span class="cc-missed-date" title="' . esc_attr( $missed_label ) . '"><i class="cc-missed-face" aria-hidden="true"></i><span class="cc-visually-hidden">' . esc_html( $missed_label ) . '</span></span>';
	} else {
		$html .= '<time class="cc-unpublished-date muted" datetime="' . esc_attr( $key ) . '"' . ( $is_today ? ' aria-current="date"' : '' ) . '>'
			. esc_html( $number ) . '<span class="cc-visually-hidden"> ' . esc_html( $label ) . '</span></time>';
	}
	return $html . '</td>';
}

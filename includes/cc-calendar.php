<?php
/**
 * Monthly and annual calendars for the library and legacy shortcodes.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function cc_calendar_year( $raw, $fallback ) {
    return ctype_digit( (string) $raw ) && $raw >= 1900 && $raw <= 9999 ? (int) $raw : (int) $fallback;
}

function cc_calendar_pager_link( $url, $label, $text, $class = '' ) {
    if ( ! $url ) {
        return '<span class="' . esc_attr( $class . ' disabled' ) . '" aria-disabled="true" aria-label="' . esc_attr( $label ) . '">' . esc_html( $text ) . '</span>';
    }
    return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( $label ) . '">' . esc_html( $text ) . '</a>';
}

function cc_calendar_legend() {
    if ( ! cc_library_options()['calendar_legend'] ) {
        return '';
    }
    $states = array(
        'today'     => __( 'Today', 'comic-calendar' ),
        'selected'  => __( 'Displayed comic', 'comic-calendar' ),
        'published' => __( 'Comic published', 'comic-calendar' ),
        'starred'   => cc_library_options()['star_label'],
    );
    if ( cc_library_options()['missed'] ) {
        $states['missed'] = __( 'No comic published', 'comic-calendar' );
    }

    $html = '<ul class="cc-calendar-legend" aria-label="' . esc_attr__( 'Calendar key', 'comic-calendar' ) . '">';
    foreach ( $states as $key => $label ) {
        $class  = 'missed' === $key ? 'cc-missed-face' : 'cc-legend-' . $key;
        $symbol = 'starred' === $key ? '★' : '';
        $html  .= '<li><span class="' . esc_attr( $class ) . '" aria-hidden="true">' . esc_html( $symbol ) . '</span>' . esc_html( $label ) . '</li>';
    }
    return $html . '</ul>';
}

function cc_library_calendar( $base = '' ) {
    $options = cc_library_options();
    $now     = current_datetime();
    $month   = cc_calendar_month( cc_library_param( 'cc_month' ) );
    $year    = cc_calendar_year( cc_library_param( 'cc_year' ), $now->format( 'Y' ) );
    $mode    = cc_library_param( 'cc_calendar_mode', $month ? 'month' : $options['calendar_mode'] );
    $monthly = 'month' === $mode;
    $selected_id = absint( cc_library_param( 'cc_selected' ) );
    if ( ! cc_library_public( $selected_id ) ) {
        $selected_id = 0;
    }

    $month   = $month ?: cc_calendar_month( sprintf( '%04d-%s', $year, $now->format( 'm' ) ) );
    $year    = $monthly ? (int) $month->format( 'Y' ) : $year;
    $start   = $monthly ? (int) $month->format( 'n' ) : 1;
    $end     = $monthly ? $start : 12;
    $dates   = cc_calendar_posts_by_day( $year, $monthly ? $start : 0 );
    $keep    = $selected_id ? array( 'cc_selected' => $selected_id ) : array();
    $prev    = $monthly ? $month->modify( '-1 month' ) : null;
    $next    = $monthly ? $month->modify( '+1 month' ) : null;
    $prev_args = $monthly ? array( 'cc_month' => $prev->format( 'Y-m' ) ) : array( 'cc_year' => $year - 1, 'cc_calendar_mode' => 'year' );
    $next_args = $monthly ? array( 'cc_month' => $next->format( 'Y-m' ) ) : array( 'cc_year' => $year + 1, 'cc_calendar_mode' => 'year' );
    $prev_url  = $year > 1900 || ( $monthly && $start > 1 ) ? cc_library_url( 'calendar', $keep + $prev_args, $base ) : '';
    $next_url  = $year < 9999 || ( $monthly && $start < 12 ) ? cc_library_url( 'calendar', $keep + $next_args, $base ) : '';
    $switch    = $monthly
        ? array( 'cc_year' => $year, 'cc_calendar_mode' => 'year' )
        : array( 'cc_month' => sprintf( '%04d-%s', $year, $now->format( 'm' ) ) );

    ob_start();
    ?>
    <section class="cc-library-calendar">
        <h2><?php echo esc_html( cc_get_calendar_title() ); ?></h2>
        <nav class="cc-library-strip-nav" aria-label="<?php esc_attr_e( 'Calendar navigation', 'comic-calendar' ); ?>">
            <?php echo cc_calendar_pager_link( $prev_url, $monthly ? __( 'Previous month', 'comic-calendar' ) : __( 'Previous year', 'comic-calendar' ), __( '← Previous', 'comic-calendar' ) ); ?>
            <strong class="cc-calendar-period"><?php echo esc_html( $monthly ? wp_date( 'F Y', $month->getTimestamp() ) : $year ); ?></strong>
            <?php echo cc_calendar_pager_link( $next_url, $monthly ? __( 'Next month', 'comic-calendar' ) : __( 'Next year', 'comic-calendar' ), __( 'Next →', 'comic-calendar' ) ); ?>
            <?php if ( $options['calendar_switch'] ) : ?>
                <a href="<?php echo esc_url( cc_library_url( 'calendar', $keep + $switch, $base ) ); ?>"><?php echo esc_html( $monthly ? __( 'Annual view', 'comic-calendar' ) : __( 'Monthly view', 'comic-calendar' ) ); ?></a>
            <?php endif; ?>
        </nav>
        <?php echo cc_calendar_legend(); ?>
        <div class="cc-library-months<?php echo $monthly ? ' cc-library-monthly' : ''; ?>">
            <?php for ( $number = $start; $number <= $end; ++$number ) : ?>
                <?php echo cc_calendar_month_grid( $year, $number, $dates, $selected_id, 'library' ); ?>
            <?php endfor; ?>
        </div>
    </section>
    <?php
    return ob_get_clean();
}

function cc_calendar_month_grid( $year, $month, $dates, $selected_id, $layout ) {
    global $wp_locale;
    $options = cc_library_options();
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
            <?php for ( $col = 0; $col < 7; ++$col ) :
                $weekday = $wp_locale->get_weekday( ( $first + $col ) % 7 );
                $short   = $modern || $annual ? $wp_locale->get_weekday_initial( $weekday ) : $wp_locale->get_weekday_abbrev( $weekday );
                ?>
                <th scope="col" aria-label="<?php echo esc_attr( $weekday ); ?>"><?php echo esc_html( $short ); ?></th>
            <?php endfor; ?>
        </tr></thead>
        <tbody>
            <?php for ( $cell = 0; $cell < $slots; ++$cell ) :
                if ( 0 === $cell % 7 ) {
                    echo '<tr>';
                }
                $number = $cell - $offset + 1;
                if ( $number < 1 || $number > $length ) {
                    echo '<td></td>';
                } else {
                    $day = $start->setDate( $year, $month, $number );
                    $key = $day->format( 'Y-m-d' );
                    echo cc_calendar_day( $day, $dates[ $key ] ?? array(), $today, $selected_id, $layout, $options );
                }
                if ( 6 === $cell % 7 ) {
                    echo '</tr>';
                }
            endfor; ?>
        </tbody>
    </table>
    <?php
    echo $modern ? '</section>' : ( $annual ? '</div>' : '</div></div>' );
    return ob_get_clean();
}

function cc_calendar_day( $day, $comics, $today, $selected_id, $layout, $options ) {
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
        $label     = sprintf( __( '%s, today', 'comic-calendar' ), $label );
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
            $html    .= '<a href="' . esc_url( cc_get_comic_pretty_url( $id ) ) . '" aria-label="' . esc_attr( $text ) . '"'
                . ( $current ? ' aria-current="' . esc_attr( $current ) . '"' : '' ) . '>'
                . esc_html( $index ? '+' . $index : $number )
                . ( $featured && 'library' === $layout ? '<span class="cc-calendar-star" aria-hidden="true">★</span>' : '' ) . '</a>';
        }
    } elseif ( $missed ) {
        $missed_label = sprintf( __( 'No comic published on %s', 'comic-calendar' ), $label );
        $html .= '<span class="cc-missed-date" title="' . esc_attr( $missed_label ) . '"><i class="cc-missed-face" aria-hidden="true"></i><span class="cc-visually-hidden">' . esc_html( $missed_label ) . '</span></span>';
    } else {
        $html .= '<time class="cc-unpublished-date muted" datetime="' . esc_attr( $key ) . '"' . ( $is_today ? ' aria-current="date"' : '' ) . '>'
            . esc_html( $number ) . '<span class="cc-visually-hidden"> ' . esc_html( $label ) . '</span></time>';
    }
    return $html . '</td>';
}

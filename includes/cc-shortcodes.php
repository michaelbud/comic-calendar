<?php
/**
 * The original Comic Calendar shortcode and its legacy presentation.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function cc_shortcode_handler( $atts ) {
    $atts      = (array) $atts;
    $view      = $atts['view'] ?? '';
    $library   = 'library' === $view || ( ! isset( $atts['view'] ) && cc_library_options()['enabled'] );
    if ( $library ) {
        return cc_library_render();
    }

    $id = cc_resolve_current_comic_id();
    if ( ! $id ) {
        return '<p>' . esc_html__( 'No comics found.', 'comic-calendar' ) . '</p>';
    }

    $image     = get_the_post_thumbnail_url( $id, 'full' );
    $is_detail = $id === cc_library_explicit_id();
    $link      = $is_detail ? $image : cc_get_comic_pretty_url( $id );

    ob_start();
    ?>
    <div class="cc-wrapper">
        <?php if ( $image ) : ?>
            <div class="cc-comic-display">
                <?php
                $artwork = cc_library_image( $id, 'full', true );
                if ( $is_detail && cc_library_options()['lightbox'] ) {
                    echo cc_library_image_link( $id, $artwork, true );
                } else {
                    echo '<a href="' . esc_url( $link ) . '">' . $artwork . '</a>';
                }
                ?>
            </div>
        <?php endif; ?>
        <?php if ( $is_detail ) {
            echo cc_appreciation_control( $id );
            echo cc_sharing_controls( $id );
        } ?>
    </div>
    <?php
    echo cc_legacy_calendar( $id, 'year' === $view );
    return ob_get_clean();
}
add_shortcode( 'comic_calendar', 'cc_shortcode_handler' );

function cc_legacy_calendar( $id, $annual ) {
    $base   = cc_get_page_url();
    $oldest = cc_library_ids( array( 'orderby' => array( 'date' => 'ASC', 'ID' => 'ASC' ) ) );
    $latest = cc_library_ids();
    $first  = (int) ( $oldest[0] ?? $id );
    $last   = (int) ( $latest[0] ?? $id );
    $date   = get_post_datetime( $id );
    $period = cc_calendar_month( cc_library_param( 'cc_month' ) ) ?: $date->modify( 'first day of this month' );
    $year   = $annual ? cc_calendar_year( cc_library_param( 'cc_year' ), $date->format( 'Y' ) ) : (int) $period->format( 'Y' );
    $month  = (int) $period->format( 'n' );
    $dates  = cc_calendar_posts_by_day( $year, $annual ? 0 : $month );

    if ( $annual ) {
        $prev = $year > (int) get_the_date( 'Y', $first ) ? add_query_arg( 'cc_year', $year - 1, $base ) : '';
        $next = $year < (int) get_the_date( 'Y', $last ) ? add_query_arg( 'cc_year', $year + 1, $base ) : '';
    } else {
        $before = $period->modify( '-1 month' );
        $after  = $period->modify( '+1 month' );
        $prev   = cc_calendar_has_month( $before ) ? add_query_arg( 'cc_month', $before->format( 'Y-m' ), $base ) : '';
        $next   = cc_calendar_has_month( $after ) ? add_query_arg( 'cc_month', $after->format( 'Y-m' ), $base ) : '';
    }

    $nav = array(
        array( __( '« First', 'comic-calendar' ), $first ),
        array( __( 'Prev', 'comic-calendar' ), cc_library_neighbor( $id, true ) ),
        array( __( 'Random', 'comic-calendar' ), 0, true ),
        array( __( 'Next', 'comic-calendar' ), cc_library_neighbor( $id, false ) ),
        array( __( 'Today »', 'comic-calendar' ), $last ),
    );

    ob_start();
    ?>
    <div class="cc-controls-container<?php echo $annual ? ' cc-year-view' : ''; ?>">
        <div class="cc-calendar-eyebrow"><?php echo esc_html( cc_get_calendar_title() ); ?></div>
        <nav class="cc-month-pager" aria-label="<?php esc_attr_e( 'Calendar navigation', 'comic-calendar' ); ?>">
            <h3 class="cc-month-title">
                <?php echo cc_calendar_pager_link( $prev, $annual ? __( 'Previous year', 'comic-calendar' ) : __( 'Previous month', 'comic-calendar' ), '«', 'cc-month-nav cc-prev-month' ); ?>
                <?php echo esc_html( $annual ? $year : wp_date( 'F Y', $period->getTimestamp() ) ); ?>
                <?php echo cc_calendar_pager_link( $next, $annual ? __( 'Next year', 'comic-calendar' ) : __( 'Next month', 'comic-calendar' ), '»', 'cc-month-nav cc-next-month' ); ?>
            </h3>
        </nav>
        <nav class="cc-nav-buttons" aria-label="<?php esc_attr_e( 'Comic navigation', 'comic-calendar' ); ?>">
            <?php foreach ( $nav as $item ) :
                $target = $item[1];
                $url = $target && $id !== $target ? cc_get_comic_pretty_url( $target ) : '';
                if ( ! empty( $item[2] ) && $first !== $last ) {
                    $url = cc_library_random_url( $id );
                }
                echo cc_calendar_pager_link( $url, $item[0], $item[0], 'cc-btn' );
            endforeach; ?>
        </nav>
        <?php if ( $annual ) : ?>
            <div class="cc-year-grid">
                <?php for ( $number = 1; $number <= 12; ++$number ) : ?>
                    <?php echo cc_calendar_month_grid( $year, $number, $dates, $id, 'year' ); ?>
                <?php endfor; ?>
            </div>
        <?php else : ?>
            <?php echo cc_calendar_month_grid( $year, $month, $dates, $id, 'month' ); ?>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}

function cc_calendar_has_month( DateTimeImmutable $month ) {
    return (bool) cc_library_ids(
        array( 'date_query' => cc_calendar_date_query( (int) $month->format( 'Y' ), (int) $month->format( 'n' ) ) )
    );
}

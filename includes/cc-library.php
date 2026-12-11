<?php
if ( ! defined( 'ABSPATH' ) ) exit;

function cc_library_options() {
    return wp_parse_args( (array) get_option( 'cc_library_options', array() ), array(
        'enabled' => 0, 'default_view' => 'latest', 'masthead' => '', 'subtitle' => '',
        'per_page' => 24, 'caption' => 0, 'dates' => 1, 'missed' => 1,
        'latest' => 1, 'gallery' => 1, 'calendar' => 1,
        'latest_label' => 'Latest Comic', 'gallery_label' => 'Gallery', 'calendar_label' => 'Calendar',
        'picks_label' => "Editor's Picks", 'star_label' => "Editor's Choice",
    ) );
}

function cc_library_param( $key, $default = '' ) {
    return isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : $default;
}

function cc_library_explicit_id() {
    if ( get_query_var( 'cc_comic_id' ) ) {
        $raw = (string) get_query_var( 'cc_comic_id' );
        return ctype_digit( $raw ) && (int) $raw > 0 ? (int) $raw : -1;
    }
    foreach ( array( 'cc_comic_id', 'comic' ) as $key ) {
        if ( isset( $_GET[ $key ] ) ) {
            $raw = cc_library_param( $key );
            return ctype_digit( $raw ) && (int) $raw > 0 ? (int) $raw : -1;
        }
    }
    return 0;
}

function cc_library_public( $id ) {
    if ( (int) $id <= 0 ) return false;
    $p = get_post( $id );
    return $p && 'cc_comic' === $p->post_type && 'publish' === $p->post_status && '' === $p->post_password;
}

function cc_library_query( $args = array() ) {
    return new WP_Query( array_merge( array( 'post_type' => 'cc_comic', 'post_status' => 'publish',
        'has_password' => false, 'posts_per_page' => 1, 'no_found_rows' => true,
        'orderby' => array( 'date' => 'DESC', 'ID' => 'DESC' ) ), $args ) );
}

add_action( 'init', function() {
    foreach ( array( 'cc_category' => array( 'Comic Categories', true ), 'cc_tag' => array( 'Comic Tags', false ) ) as $tax => $config ) {
        register_taxonomy( $tax, 'cc_comic', array( 'label' => $config[0], 'hierarchical' => $config[1],
            'show_ui' => true, 'show_admin_column' => true, 'show_in_rest' => true, 'public' => false, 'rewrite' => false ) );
    }
} );

add_filter( 'posts_search', function( $sql, $query ) {
    $term = $query->get( 'cc_library_search' );
    if ( ! is_string( $term ) || '' === $term ) return $sql;
    global $wpdb;
    $like = '%' . $wpdb->esc_like( $term ) . '%';
    return $wpdb->prepare( " AND ({$wpdb->posts}.post_title LIKE %s OR {$wpdb->posts}.post_content LIKE %s OR {$wpdb->posts}.post_excerpt LIKE %s
        OR EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm WHERE pm.post_id = {$wpdb->posts}.ID AND pm.meta_key IN ('cc_caption','cc_transcript') AND pm.meta_value LIKE %s)
        OR EXISTS (SELECT 1 FROM {$wpdb->term_relationships} tr JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id JOIN {$wpdb->terms} t ON t.term_id = tt.term_id WHERE tr.object_id = {$wpdb->posts}.ID AND tt.taxonomy IN ('cc_category','cc_tag') AND t.name LIKE %s))", $like, $like, $like, $like, $like );
}, 10, 2 );

function cc_library_url( $view, $args = array() ) {
    return add_query_arg( array_merge( array( 'cc_view' => $view ), $args ), cc_get_page_url() );
}

function cc_library_star( $id ) {
    return '1' === get_post_meta( $id, 'cc_featured', true ) ? '<span class="cc-library-star">★ ' . esc_html( cc_library_options()['star_label'] ) . '</span>' : '';
}

function cc_library_image( $id, $size = 'full', $primary = false ) {
    $attachment = get_post_thumbnail_id( $id );
    if ( ! $attachment ) return '';
    return wp_get_attachment_image( $attachment, $size, false, array(
        'alt' => get_post_meta( $attachment, '_wp_attachment_image_alt', true ) ?: get_the_title( $id ),
        'loading' => $primary ? 'eager' : 'lazy' ) );
}

function cc_library_tile( $id ) {
    $html = '<article class="cc-library-tile"><a href="' . esc_url( cc_get_comic_pretty_url( $id ) ) . '">' . cc_library_image( $id ) . '<h3>' . esc_html( get_the_title( $id ) ) . '</h3></a>';
    if ( cc_library_options()['dates'] ) $html .= '<time datetime="' . esc_attr( get_the_date( 'Y-m-d', $id ) ) . '">' . esc_html( get_the_date( '', $id ) ) . '</time>';
    return $html . cc_library_star( $id ) . '</article>';
}

function cc_library_gallery( $atts = array() ) {
    $atts = shortcode_atts( array( 'featured' => '0', 'count' => 0, 'category' => '', 'tag' => '' ), (array) $atts );
    $s = cc_library_options();
    $term = cc_library_param( 'cc_search' );
    $sort = cc_library_param( 'cc_sort', 'newest' );
    $category = sanitize_title( cc_library_param( 'cc_category', $atts['category'] ) );
    $tag = sanitize_title( cc_library_param( 'cc_tag', $atts['tag'] ) );
    $year = absint( cc_library_param( 'cc_filter_year' ) );
    $picks = '1' === $atts['featured'] || '1' === cc_library_param( 'cc_picks' );
    $page = max( 1, absint( cc_library_param( 'cc_gallery_page', '1' ) ) );
    $count = max( 1, min( 100, absint( $atts['count'] ?: $s['per_page'] ) ) );
    $args = array( 'posts_per_page' => $count, 'paged' => $page, 'no_found_rows' => false, 'cc_library_search' => $term );
    if ( 'oldest' === $sort ) $args['orderby'] = array( 'date' => 'ASC', 'ID' => 'ASC' );
    if ( 'title' === $sort ) $args['orderby'] = array( 'title' => 'ASC', 'ID' => 'ASC' );
    if ( $year >= 1900 && $year <= 9999 ) $args['date_query'] = array( array( 'year' => $year ) );
    if ( $picks ) $args['meta_query'] = array( array( 'key' => 'cc_featured', 'value' => '1' ) );
    foreach ( array( 'cc_category' => $category, 'cc_tag' => $tag ) as $tax => $slug ) if ( $slug ) $args['tax_query'][] = array( 'taxonomy' => $tax, 'field' => 'slug', 'terms' => $slug );
    $q = cc_library_query( $args );
    ob_start(); ?>
    <form class="cc-library-filters" method="get" action="<?php echo esc_url( cc_get_page_url() ); ?>">
        <?php if ( ! get_option( 'permalink_structure' ) ) : ?><input type="hidden" name="page_id" value="<?php echo esc_attr( cc_get_page_id() ); ?>"><?php endif; ?>
        <input type="hidden" name="cc_view" value="gallery">
        <label>Search <input type="search" name="cc_search" value="<?php echo esc_attr( $term ); ?>" placeholder="Search comics, captions and topics..."></label>
        <?php foreach ( array( 'cc_category' => array( 'Category', $category ), 'cc_tag' => array( 'Tag', $tag ) ) as $tax => $filter ) :
            $terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => true ) ); ?>
            <label><?php echo esc_html( $filter[0] ); ?><select name="<?php echo esc_attr( $tax ); ?>"><option value="">All</option>
            <?php if ( ! is_wp_error( $terms ) ) foreach ( $terms as $item ) : ?><option value="<?php echo esc_attr( $item->slug ); ?>" <?php selected( $filter[1], $item->slug ); ?>><?php echo esc_html( $item->name ); ?></option><?php endforeach; ?>
            </select></label>
        <?php endforeach; ?>
        <label>Year <input type="number" min="1900" max="9999" name="cc_filter_year" value="<?php echo $year ? esc_attr( $year ) : ''; ?>"></label>
        <label>Sort <select name="cc_sort"><?php foreach ( array( 'newest' => 'Newest first', 'oldest' => 'Oldest first', 'title' => 'Title A–Z' ) as $key => $label ) : ?><option value="<?php echo esc_attr( $key ); ?>" <?php selected( $sort, $key ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></label>
        <label><input type="checkbox" name="cc_picks" value="1" <?php checked( $picks ); ?>> <?php echo esc_html( $s['picks_label'] ); ?></label>
        <button type="submit">Apply filters</button> <a href="<?php echo esc_url( cc_library_url( 'gallery' ) ); ?>">Clear Filters</a>
    </form>
    <?php if ( $q->have_posts() ) : ?>
        <p class="cc-library-count"><?php printf( esc_html__( 'Showing %1$d–%2$d of %3$d comics', 'comic-calendar' ), ( $page - 1 ) * $count + 1, min( $page * $count, $q->found_posts ), $q->found_posts ); ?></p>
        <div class="cc-library-grid"><?php foreach ( $q->posts as $comic ) echo cc_library_tile( $comic->ID ); ?></div>
        <nav class="cc-library-strip-nav" aria-label="Gallery pages"><?php
            $params = array( 'cc_search' => $term, 'cc_category' => $category, 'cc_tag' => $tag, 'cc_filter_year' => $year ?: '', 'cc_sort' => $sort, 'cc_picks' => $picks ? '1' : '' );
            if ( $page > 1 ) echo '<a href="' . esc_url( cc_library_url( 'gallery', array_merge( $params, array( 'cc_gallery_page' => $page - 1 ) ) ) ) . '">Previous page</a>';
            if ( $page < $q->max_num_pages ) echo '<a href="' . esc_url( cc_library_url( 'gallery', array_merge( $params, array( 'cc_gallery_page' => $page + 1 ) ) ) ) . '">Next page</a>';
        ?></nav>
    <?php else : ?><p>No comics match your filters.</p><?php endif; ?>
    <?php return ob_get_clean();
}

function cc_library_neighbor( $id, $previous ) {
    global $wpdb;
    $post = get_post( $id );
    $op = $previous ? '<' : '>';
    $order = $previous ? 'DESC' : 'ASC';
    return (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'cc_comic' AND post_status = 'publish' AND post_password = '' AND (post_date $op %s OR (post_date = %s AND ID $op %d)) ORDER BY post_date $order, ID $order LIMIT 1", $post->post_date, $post->post_date, $id ) );
}

function cc_library_latest( $id = 0 ) {
    if ( ! $id ) { $q = cc_library_query(); $id = $q->posts ? $q->posts[0]->ID : 0; }
    if ( ! $id || ! cc_library_public( $id ) ) return '<p>No comics found.</p>';
    $first = cc_library_query( array( 'orderby' => array( 'date' => 'ASC', 'ID' => 'ASC' ) ) );
    $last = cc_library_query();
    $random = cc_library_query( array( 'post__not_in' => array( $id ), 'orderby' => 'rand' ) );
    $image = cc_library_image( $id, 'full', true );
    $caption = get_post_meta( $id, 'cc_caption', true );
    $visibility = get_post_meta( $id, 'cc_caption_visibility', true );
    ob_start(); ?>
    <article class="cc-library-reading">
        <h2><?php echo esc_html( get_the_title( $id ) ); ?></h2>
        <time datetime="<?php echo esc_attr( get_the_date( 'Y-m-d', $id ) ); ?>"><?php echo esc_html( get_the_date( '', $id ) ); ?></time>
        <?php echo cc_library_star( $id ); ?>
        <?php if ( $image ) : ?><figure><a class="cc-lightbox-trigger" data-cc-lightbox href="<?php echo esc_url( get_the_post_thumbnail_url( $id, 'full' ) ); ?>" aria-label="<?php echo esc_attr( 'Enlarge comic: ' . get_the_title( $id ) ); ?>"><?php echo $image; ?></a>
            <?php if ( $caption && ( 'show' === $visibility || ( 'hide' !== $visibility && cc_library_options()['caption'] ) ) ) : ?><figcaption><?php echo esc_html( $caption ); ?></figcaption><?php endif; ?>
        </figure><?php endif; ?>
        <nav class="cc-library-strip-nav" aria-label="Comic navigation"><?php
        foreach ( array( 'First' => $first->posts[0]->ID, 'Previous' => cc_library_neighbor( $id, true ), 'Random Laugh' => $random->posts ? $random->posts[0]->ID : 0, 'Next' => cc_library_neighbor( $id, false ), 'Latest' => $last->posts[0]->ID ) as $label => $target ) {
            if ( $target && (int) $target !== (int) $id ) echo '<a href="' . esc_url( cc_get_comic_pretty_url( $target ) ) . '">' . esc_html( $label ) . '</a>';
            else echo '<span aria-disabled="true">' . esc_html( $label ) . '</span>';
        } ?></nav>
    </article>
    <?php return ob_get_clean();
}

function cc_library_active_view() {
    $s = cc_library_options();
    if ( cc_library_explicit_id() ) return 'latest';
    $view = cc_library_param( 'cc_view', $s['default_view'] );
    if ( in_array( $view, array( 'latest','gallery','calendar' ), true ) && $s[ $view ] ) return $view;
    foreach ( array( 'latest','gallery','calendar' ) as $key ) if ( $s[ $key ] ) return $key;
    return 'latest';
}

function cc_library_render() {
    $s = cc_library_options(); $view = cc_library_active_view();
    $html = '<div class="cc-library">';
    if ( $s['masthead'] ) $html .= '<h2>' . esc_html( $s['masthead'] ) . '</h2>';
    if ( $s['subtitle'] ) $html .= '<p>' . esc_html( $s['subtitle'] ) . '</p>';
    $html .= '<nav class="cc-library-tabs" aria-label="Comic library">';
    foreach ( array( 'latest','gallery','calendar' ) as $key ) if ( $s[ $key ] ) $html .= '<a href="' . esc_url( cc_library_url( $key ) ) . '"' . ( $key === $view ? ' aria-current="page"' : '' ) . '>' . esc_html( $s[ $key . '_label' ] ) . '</a>';
    $html .= '</nav>';
    if ( 'gallery' === $view ) $html .= cc_library_gallery();
    elseif ( 'calendar' === $view ) $html .= cc_library_calendar();
    else $html .= cc_library_latest( cc_library_explicit_id() );
    return $html . '</div>';
}

add_shortcode( 'comic_gallery', function( $atts ) { return '<div class="cc-library">' . cc_library_gallery( $atts ) . '</div>'; } );
add_shortcode( 'comic_latest', function() { return '<div class="cc-library">' . cc_library_latest() . '</div>'; } );
add_shortcode( 'comic_editors_picks', function( $atts ) { return '<div class="cc-library">' . cc_library_gallery( array_merge( (array) $atts, array( 'featured' => '1' ) ) ) . '</div>'; } );

/** Date-scoped calendar; every comic on a date remains accessible. */
function cc_library_calendar() {
    $year = absint( cc_library_param( 'cc_year', current_time( 'Y' ) ) );
    $month = cc_library_param( 'cc_month' );
    $monthly = preg_match( '/^\d{4}-(0[1-9]|1[0-2])$/', $month );
    if ( $monthly ) $year = (int) substr( $month, 0, 4 );
    if ( $year < 1900 || $year > 9998 ) { $year = (int) current_time( 'Y' ); $monthly = false; }
    $start = $monthly ? (int) substr( $month, 5, 2 ) : 1;
    $end = $monthly ? $start : 12;
    $date = array( 'year' => $year );
    if ( $monthly ) $date['month'] = $start;
    $q = cc_library_query( array( 'posts_per_page' => -1, 'fields' => 'ids', 'date_query' => array( $date ) ) );
    $map = array();
    foreach ( $q->posts as $id ) $map[ get_the_date( 'Y-m-d', $id ) ][] = $id;
    $today = current_time( 'Y-m-d' );
    $dt = new DateTimeImmutable( sprintf( '%04d-%02d-01', $year, $start ) );
    $prev = $monthly ? array( 'cc_month' => $dt->modify( '-1 month' )->format( 'Y-m' ) ) : array( 'cc_year' => $year - 1 );
    $next = $monthly ? array( 'cc_month' => $dt->modify( '+1 month' )->format( 'Y-m' ) ) : array( 'cc_year' => $year + 1 );
    $html = '<nav class="cc-library-strip-nav" aria-label="Calendar navigation"><a href="' . esc_url( cc_library_url( 'calendar', $prev ) ) . '">← Previous</a><strong>' . esc_html( $monthly ? $dt->format( 'F Y' ) : $year ) . '</strong><a href="' . esc_url( cc_library_url( 'calendar', $next ) ) . '">Next →</a><a href="' . esc_url( cc_library_url( 'calendar', $monthly ? array( 'cc_year' => $year ) : array( 'cc_month' => sprintf( '%04d-%02d', $year, (int) current_time( 'm' ) ) ) ) ) . '">' . ( $monthly ? 'Annual view' : 'Monthly view' ) . '</a></nav>';
    $html .= '<div class="cc-library-months' . ( $monthly ? ' cc-library-monthly' : '' ) . '">';
    for ( $m = $start; $m <= $end; $m++ ) {
        $d = new DateTimeImmutable( sprintf( '%04d-%02d-01', $year, $m ) );
        $offset = (int) $d->format( 'w' ); $days = (int) $d->format( 't' );
        $html .= '<section class="cc-library-month"><h3>' . esc_html( $d->format( 'F' ) ) . '</h3><table><thead><tr>';
        foreach ( array( 'S','M','T','W','T','F','S' ) as $day ) $html .= '<th scope="col">' . esc_html( $day ) . '</th>';
        $html .= '</tr></thead><tbody>';
        for ( $cell = 0; $cell < (int) ceil( ( $offset + $days ) / 7 ) * 7; $cell++ ) {
            if ( 0 === $cell % 7 ) $html .= '<tr>';
            $number = $cell - $offset + 1;
            if ( $number < 1 || $number > $days ) $html .= '<td></td>';
            else {
                $key = sprintf( '%04d-%02d-%02d', $year, $m, $number );
                $ids = isset( $map[ $key ] ) ? $map[ $key ] : array();
                $class = ( $key === $today ? ' cc-library-today' : '' ) . ( $ids ? ' cc-library-published' : '' );
                $html .= '<td class="' . esc_attr( $class ) . '">';
                if ( $ids ) {
                    foreach ( $ids as $index => $id ) $html .= '<a href="' . esc_url( cc_get_comic_pretty_url( $id ) ) . '" aria-label="' . esc_attr( $key . ': ' . get_the_title( $id ) ) . '">' . esc_html( $index ? '+' . $index : $number ) . ( '1' === get_post_meta( $id, 'cc_featured', true ) ? '<span aria-label="Editor’s Choice">★</span>' : '' ) . '</a>';
                } elseif ( $key < $today && cc_library_options()['missed'] ) {
                    $html .= '<span class="cc-missed-date" title="' . esc_attr( $key . ': No comic published' ) . '" aria-label="' . esc_attr( $key . ': No comic published' ) . '"><i class="cc-missed-face" aria-hidden="true"></i></span>';
                } else $html .= '<span>' . esc_html( $number ) . '</span>';
                $html .= '</td>';
            }
            if ( 6 === $cell % 7 ) $html .= '</tr>';
        }
        $html .= '</tbody></table></section>';
    }
    return $html . '</div>';
}

<?php
/**
 * Book promotion and optional library footer sections.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'init', function () {
    register_post_type(
        'cc_book',
        array(
            'labels' => array(
                'name'          => __( 'Comic Books', 'comic-calendar' ),
                'singular_name' => __( 'Comic Book', 'comic-calendar' ),
                'add_new_item'  => __( 'Add new book', 'comic-calendar' ),
                'edit_item'     => __( 'Edit book', 'comic-calendar' ),
                'menu_name'     => __( 'Books', 'comic-calendar' ),
            ),
            'public'              => false,
            'publicly_queryable'  => false,
            'show_ui'             => true,
            'show_in_menu'        => 'edit.php?post_type=cc_comic',
            'show_in_rest'        => false,
            'exclude_from_search' => true,
            'rewrite'             => false,
            'query_var'           => false,
            'map_meta_cap'        => true,
            'supports'            => array( 'title', 'editor', 'thumbnail', 'page-attributes' ),
        )
    );
} );

function cc_books_render( $atts = array() ) {
    $options = cc_library_options();
    if ( ! $options['books'] ) {
        return '';
    }
    $atts = shortcode_atts( array( 'count' => 0, 'title' => $options['books_title'] ), (array) $atts );
    $books = new WP_Query(
        array(
            'post_type'      => 'cc_book',
            'post_status'    => 'publish',
            'has_password'   => false,
            'posts_per_page' => $atts['count'] ? max( 1, min( 100, absint( $atts['count'] ) ) ) : -1,
            'no_found_rows'  => true,
            'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC', 'ID' => 'DESC' ),
        )
    );
    if ( ! $books->posts ) {
        return '';
    }

    ob_start();
    ?>
    <section class="cc-books">
        <?php if ( $atts['title'] ) : ?><h2><?php echo esc_html( $atts['title'] ); ?></h2><?php endif; ?>
        <div class="cc-library-grid">
            <?php foreach ( $books->posts as $book ) :
                $url   = get_post_meta( $book->ID, 'cc_book_link', true );
                $label = get_post_meta( $book->ID, 'cc_book_button', true ) ?: __( 'View book', 'comic-calendar' );
                $date  = get_post_meta( $book->ID, 'cc_book_date', true );
                $date  = $date ? DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() ) : false;
                ?>
                <article class="cc-library-tile">
                    <?php echo cc_library_image( $book->ID, 'medium_large' ); ?>
                    <h3><?php echo esc_html( get_the_title( $book ) ); ?></h3>
                    <?php if ( $date ) : ?>
                        <time datetime="<?php echo esc_attr( $date->format( 'Y-m-d' ) ); ?>"><?php echo esc_html( wp_date( get_option( 'date_format' ), $date->getTimestamp() ) ); ?></time>
                    <?php endif; ?>
                    <?php echo wp_kses_post( wpautop( $book->post_content ) ); ?>
                    <?php if ( $url ) : ?>
                        <a href="<?php echo esc_url( $url, array( 'https', 'http' ) ); ?>"><?php echo esc_html( $label ); ?></a>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
    <?php
    return ob_get_clean();
}

add_shortcode( 'comic_books', function ( $atts ) {
    $books = cc_books_render( $atts );
    return $books ? '<div class="cc-library">' . $books . '</div>' : '';
} );

function cc_editorial_footer() {
    $options = cc_library_options();
    $html    = '';
    foreach ( array( 'copyright', 'attribution', 'disclaimer', 'external' ) as $prefix ) {
        $title = $options[ $prefix . '_title' ];
        $body  = $options[ $prefix . '_text' ];
        $image = absint( $options[ $prefix . '_image' ] );
        $url   = $options[ $prefix . '_link' ];
        $label = $options[ $prefix . '_label' ] ?: __( 'Visit website', 'comic-calendar' );

        if ( ! $body && ! $image && ! $url ) {
            continue;
        }
        $html .= '<section>';
        if ( $title ) {
            $html .= '<h2>' . esc_html( $title ) . '</h2>';
        }
        if ( $image ) {
            $html .= cc_artwork_image( $image, 'medium', array( 'loading' => 'lazy' ) );
        }
        if ( $body ) {
            $html .= wp_kses_post( wpautop( $body ) );
        }
        if ( $url ) {
            $html .= '<p><a href="' . esc_url( $url, array( 'https', 'http' ) ) . '">' . esc_html( $label ) . '</a></p>';
        }
        $html .= '</section>';
    }
    return $html ? '<footer class="cc-editorial-content">' . $html . '</footer>' : '';
}

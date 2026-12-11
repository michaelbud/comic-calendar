<?php
/**
 * The original widget ID and controls, with additional discovery modes.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function cc_widget_modes() {
    return array(
        'random'     => __( 'Random comic', 'comic-calendar' ),
        'latest'     => __( 'Latest comic', 'comic-calendar' ),
        'featured'   => __( 'Star comic', 'comic-calendar' ),
        'archive'    => __( 'From the Archives', 'comic-calendar' ),
        'favorites'  => __( 'Reader Favorites', 'comic-calendar' ),
        'category'   => __( 'Comic category', 'comic-calendar' ),
        'tag'        => __( 'Comic tag', 'comic-calendar' ),
        'collection' => __( 'Curated collection', 'comic-calendar' ),
    );
}

function cc_widget_comics_markup( $ids, $spacing ) {
    if ( ! $ids ) {
        return '';
    }

    $style = 'display:flex;flex-direction:column;gap:' . absint( $spacing ) . 'px;';
    $html  = '<div class="cc-random-comic-widget" style="' . esc_attr( $style ) . '">';
    foreach ( $ids as $id ) {
        if ( ! cc_library_public( $id ) ) {
            continue;
        }
        $title = get_the_title( $id );
        $image = cc_library_image( $id, 'medium' );
        $html .= '<div class="cc-random-comic-item"><a href="' . esc_url( cc_get_comic_pretty_url( $id ) ) . '" aria-label="'
            . esc_attr( $title ) . '">' . ( $image ?: esc_html( $title ) ) . '</a></div>';
    }
    return $html . '</div>';
}

class CC_Random_Comic_Widget extends WP_Widget {

    public function __construct() {
        parent::__construct(
            'cc_random_comic_widget',
            __( 'Random Comic', 'comic-calendar' ),
            array( 'description' => __( 'Display comics from the Comic Calendar editorial library.', 'comic-calendar' ) )
        );
    }

    public function widget( $args, $instance ) {
        $mode    = $instance['comic_selection'] ?? 'random';
        $modes   = cc_widget_modes();
        $mode    = isset( $modes[ $mode ] ) ? $mode : 'random';
        $count   = max( 1, min( 10, absint( $instance['comic_count'] ?? 1 ) ) );
        $spacing = absint( $instance['comic_spacing'] ?? 0 );
        $slug    = sanitize_title( $instance['comic_term'] ?? '' );
        $options = cc_library_options();
        $query   = array( 'posts_per_page' => $count );
        $dynamic = in_array( $mode, array( 'random', 'featured', 'archive' ), true );

        switch ( $mode ) {
            case 'archive':
                $ids = cc_archive_ids( $count );
                break;
            case 'favorites':
                $ids = $options['favorites'] && function_exists( 'cc_favorites_ids' ) ? cc_favorites_ids( $count ) : array();
                break;
            case 'featured':
                $ids = cc_library_random_ids( $count, 0, array( 'meta_query' => array( array( 'key' => 'cc_featured', 'value' => '1' ) ) ) );
                break;
            case 'random':
                $ids = cc_library_random_ids( $count );
                break;
            case 'category':
            case 'tag':
            case 'collection':
                $terms = cc_discovery_tax_args( 'category' === $mode ? $slug : '', 'tag' === $mode ? $slug : '', 'collection' === $mode ? $slug : '' );
                $ids = $slug ? cc_library_ids( $query + $terms ) : array();
                break;
            default:
                $ids = cc_library_ids( $query );
                break;
        }

        $html = cc_widget_comics_markup( $ids, $spacing );
        if ( ! $html && ! in_array( $mode, array( 'latest', 'featured', 'random' ), true ) ) {
            return;
        }
        if ( $html && $dynamic ) {
            $until = 0;
            if ( 'archive' === $mode ) {
                list( , $end ) = cc_archive_window( current_datetime(), max( 1, (int) $options['archive_days'] ) );
                $until = $end->getTimestamp();
            }
            $html = cc_discovery_rotation(
                $html,
                array( 'mode' => $mode, 'count' => $count, 'spacing' => $spacing, 'layout' => 'widget' ),
                $until
            );
        }
        if ( ! $html ) {
            $html = '<p>' . esc_html( 'featured' === $mode ? __( 'No featured comics yet!', 'comic-calendar' ) : __( 'No comics published yet!', 'comic-calendar' ) ) . '</p>';
        }

        // Widget wrappers are provided by the active theme.
        echo $args['before_widget'];
        $title = apply_filters( 'widget_title', $instance['title'] ?? '', $instance, $this->id_base );
        if ( '' !== $title ) {
            echo $args['before_title'] . wp_kses_post( $title ) . $args['after_title'];
        }
        echo $html;
        echo $args['after_widget'];
    }

    public function form( $instance ) {
        $fields = array(
            'title'         => array( __( 'Title', 'comic-calendar' ), $instance['title'] ?? __( 'Random Comic', 'comic-calendar' ), 'text' ),
            'comic_term'    => array( __( 'Category, tag or collection slug', 'comic-calendar' ), $instance['comic_term'] ?? '', 'text' ),
            'comic_count'   => array( __( 'Number of comics', 'comic-calendar' ), $instance['comic_count'] ?? 1, 'number', 1 ),
            'comic_spacing' => array( __( 'Spacing between comics (px)', 'comic-calendar' ), $instance['comic_spacing'] ?? 0, 'number', 0 ),
        );
        $selection = $instance['comic_selection'] ?? 'random';
        ?>
        <p>
            <label for="<?php echo esc_attr( $this->get_field_id( 'comic_selection' ) ); ?>"><?php esc_html_e( 'Comic to display', 'comic-calendar' ); ?></label>
            <select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'comic_selection' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'comic_selection' ) ); ?>">
                <?php foreach ( cc_widget_modes() as $key => $label ) : ?>
                    <option value="<?php echo esc_attr( $key ); ?>" <?php selected( $selection, $key ); ?>><?php echo esc_html( $label ); ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <?php foreach ( $fields as $key => $field ) : ?>
            <p>
                <label for="<?php echo esc_attr( $this->get_field_id( $key ) ); ?>"><?php echo esc_html( $field[0] ); ?></label>
                <input class="widefat" id="<?php echo esc_attr( $this->get_field_id( $key ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( $key ) ); ?>" type="<?php echo esc_attr( $field[2] ); ?>" value="<?php echo esc_attr( $field[1] ); ?>"
                    <?php if ( 'number' === $field[2] ) : ?>min="<?php echo esc_attr( $field[3] ); ?>"<?php endif; ?> <?php if ( 'comic_count' === $key ) : ?>max="10"<?php endif; ?>>
            </p>
        <?php endforeach; ?>
        <?php
    }

    public function update( $new_instance, $old_instance ) {
        $mode  = sanitize_key( $new_instance['comic_selection'] ?? 'random' );
        $modes = cc_widget_modes();
        return array(
            'title'           => sanitize_text_field( $new_instance['title'] ?? '' ),
            'comic_selection' => isset( $modes[ $mode ] ) ? $mode : 'random',
            'comic_term'      => sanitize_title( $new_instance['comic_term'] ?? '' ),
            'comic_count'     => max( 1, min( 10, absint( $new_instance['comic_count'] ?? 1 ) ) ),
            'comic_spacing'   => absint( $new_instance['comic_spacing'] ?? 0 ),
        );
    }
}

add_action( 'widgets_init', function () {
    register_widget( 'CC_Random_Comic_Widget' );
} );

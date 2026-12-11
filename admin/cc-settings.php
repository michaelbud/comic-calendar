<?php
/**
 * Plugin settings organized by editorial workflow.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function cc_settings_tabs() {
    return array(
        'general'    => __( 'General', 'comic-calendar' ),
        'appearance' => __( 'Appearance', 'comic-calendar' ),
        'gallery'    => __( 'Gallery', 'comic-calendar' ),
        'calendar'   => __( 'Calendar', 'comic-calendar' ),
        'comic'      => __( 'Comic display', 'comic-calendar' ),
        'discovery'  => __( 'Discovery', 'comic-calendar' ),
        'content'    => __( 'Additional content', 'comic-calendar' ),
    );
}

function cc_settings_fields() {
    $views = array(
        'latest'   => __( 'Latest Comic', 'comic-calendar' ),
        'gallery'  => __( 'Gallery', 'comic-calendar' ),
        'calendar' => __( 'Calendar', 'comic-calendar' ),
    );
    $groups = array(
        'general' => array(
            'enabled'        => array( 'checkbox', __( 'Enable the editorial library for plain [comic_calendar] shortcodes', 'comic-calendar' ) ),
            'default_view'   => array( 'select', __( 'Default library view', 'comic-calendar' ), $views ),
            'latest'         => array( 'checkbox', __( 'Enable Latest Comic tab', 'comic-calendar' ) ),
            'gallery'        => array( 'checkbox', __( 'Enable Gallery tab', 'comic-calendar' ) ),
            'calendar'       => array( 'checkbox', __( 'Enable Calendar tab', 'comic-calendar' ) ),
            'masthead'       => array( 'text', __( 'Custom library masthead', 'comic-calendar' ) ),
            'subtitle'       => array( 'text', __( 'Library subtitle', 'comic-calendar' ) ),
            'default_author' => array( 'text', __( 'Default comic author attribution', 'comic-calendar' ) ),
            'latest_label'   => array( 'label', __( 'Latest Comic tab label', 'comic-calendar' ) ),
            'gallery_label'  => array( 'label', __( 'Gallery tab label', 'comic-calendar' ) ),
            'calendar_label' => array( 'label', __( 'Calendar tab label', 'comic-calendar' ) ),
            'nav_first'      => array( 'label', __( 'First comic link label', 'comic-calendar' ) ),
            'nav_previous'   => array( 'label', __( 'Previous comic link label', 'comic-calendar' ) ),
            'nav_random'     => array( 'label', __( 'Random comic link label', 'comic-calendar' ) ),
            'nav_next'       => array( 'label', __( 'Next comic link label', 'comic-calendar' ) ),
            'nav_latest'     => array( 'label', __( 'Latest comic link label', 'comic-calendar' ) ),
        ),
        'gallery' => array(
            'per_page'          => array( 'number', __( 'Comics per page', 'comic-calendar' ), 1, 100 ),
            'gallery_sort'      => array( 'select', __( 'Default Gallery sort', 'comic-calendar' ), cc_gallery_sort_labels() ),
            'dates'             => array( 'checkbox', __( 'Show publication dates in the Gallery', 'comic-calendar' ) ),
            'gallery_count'     => array( 'checkbox', __( 'Show Gallery result count', 'comic-calendar' ) ),
            'gallery_enlarge'   => array( 'checkbox', __( 'Show an Enlarge link in the Gallery', 'comic-calendar' ) ),
            'filter_search'     => array( 'checkbox', __( 'Enable comic search', 'comic-calendar' ) ),
            'filter_category'   => array( 'checkbox', __( 'Show category filter', 'comic-calendar' ) ),
            'filter_tag'        => array( 'checkbox', __( 'Show tag filter', 'comic-calendar' ) ),
            'filter_collection' => array( 'checkbox', __( 'Show collection filter', 'comic-calendar' ) ),
            'filter_year'       => array( 'checkbox', __( 'Show publication year filter', 'comic-calendar' ) ),
        ),
        'calendar' => array(
            'calendar_mode'   => array( 'select', __( 'Default calendar layout', 'comic-calendar' ), array( 'year' => __( 'Annual', 'comic-calendar' ), 'month' => __( 'Monthly', 'comic-calendar' ) ) ),
            'calendar_switch' => array( 'checkbox', __( 'Allow readers to switch between annual and monthly layouts', 'comic-calendar' ) ),
            'missed'          => array( 'checkbox', __( 'Show the missed-comic face on past dates', 'comic-calendar' ) ),
            'calendar_legend' => array( 'checkbox', __( 'Show the calendar key', 'comic-calendar' ) ),
        ),
        'comic' => array(
            'show_title'       => array( 'checkbox', __( 'Show comic title', 'comic-calendar' ) ),
            'show_date'        => array( 'checkbox', __( 'Show publication date', 'comic-calendar' ) ),
            'show_author'      => array( 'checkbox', __( 'Show comic author attribution', 'comic-calendar' ) ),
            'caption'          => array( 'checkbox', __( 'Show separately stored captions by default', 'comic-calendar' ) ),
            'show_description' => array( 'checkbox', __( 'Show editorial description from the excerpt or post content', 'comic-calendar' ) ),
            'lightbox'         => array( 'checkbox', __( 'Enable the artwork lightbox', 'comic-calendar' ) ),
            'lightbox_title'   => array( 'checkbox', __( 'Show the title in the lightbox', 'comic-calendar' ) ),
            'lightbox_date'    => array( 'checkbox', __( 'Show the publication date in the lightbox', 'comic-calendar' ) ),
            'lightbox_star'    => array( 'checkbox', __( 'Show the featured designation in the lightbox', 'comic-calendar' ) ),
            'lightbox_share'   => array( 'checkbox', __( 'Include enabled sharing controls in the lightbox', 'comic-calendar' ) ),
            'sharing'          => array( 'checkbox', __( 'Enable sharing controls', 'comic-calendar' ) ),
            'share_linkedin'   => array( 'checkbox', __( 'Offer LinkedIn sharing', 'comic-calendar' ) ),
            'share_facebook'   => array( 'checkbox', __( 'Offer Facebook sharing', 'comic-calendar' ) ),
            'share_email'      => array( 'checkbox', __( 'Offer sharing by email', 'comic-calendar' ) ),
            'share_copy'       => array( 'checkbox', __( 'Offer Copy Link', 'comic-calendar' ) ),
            'share_native'     => array( 'checkbox', __( 'Offer device sharing when available', 'comic-calendar' ) ),
            'related'          => array( 'checkbox', __( 'Show related comics', 'comic-calendar' ) ),
            'related_title'    => array( 'label', __( 'Related comics heading', 'comic-calendar' ) ),
            'related_count'    => array( 'number', __( 'Maximum related comics', 'comic-calendar' ), 1, 12 ),
            'related_dates'    => array( 'checkbox', __( 'Include dates for related comics', 'comic-calendar' ) ),
            'related_images'   => array( 'checkbox', __( 'Include artwork for related comics', 'comic-calendar' ) ),
        ),
        'discovery' => array(
            'picks'               => array( 'checkbox', __( 'Enable the Editor’s Picks collection and Gallery filter', 'comic-calendar' ) ),
            'picks_label'         => array( 'label', __( 'Editor’s Picks collection title', 'comic-calendar' ) ),
            'star_label'          => array( 'label', __( 'Featured comic designation', 'comic-calendar' ) ),
            'collections'         => array( 'checkbox', __( 'Enable public curated collections', 'comic-calendar' ) ),
            'archive'             => array( 'checkbox', __( 'Enable From the Archives', 'comic-calendar' ) ),
            'archive_title'       => array( 'label', __( 'From the Archives heading', 'comic-calendar' ) ),
            'archive_age'         => array( 'number', __( 'Minimum archive comic age in days', 'comic-calendar' ), 1, 36500 ),
            'archive_days'        => array( 'number', __( 'Days between archive selections', 'comic-calendar' ), 1, 365 ),
            'archive_featured'    => array( 'checkbox', __( 'Limit archive selection to featured comics', 'comic-calendar' ) ),
            'archive_categories'  => array( 'slugs', __( 'Limit archive selection to category slugs (comma-separated)', 'comic-calendar' ) ),
            'archive_collections' => array( 'slugs', __( 'Limit archive selection to public collection slugs (comma-separated)', 'comic-calendar' ) ),
            'favorites'           => array( 'checkbox', __( 'Enable anonymous Reader Favorites', 'comic-calendar' ) ),
            'favorites_counts'    => array( 'checkbox', __( 'Show public appreciation counts', 'comic-calendar' ) ),
            'favorites_label'     => array( 'label', __( 'Appreciation button label', 'comic-calendar' ) ),
        ),
        'content' => array(
            'books'       => array( 'checkbox', __( 'Enable book promotion', 'comic-calendar' ) ),
            'books_title' => array( 'label', __( 'Books section heading', 'comic-calendar' ) ),
        ),
    );
    $sections = array(
        'copyright'   => __( 'Copyright notice', 'comic-calendar' ),
        'attribution' => __( 'Author attribution', 'comic-calendar' ),
        'disclaimer'  => __( 'Publication disclaimer', 'comic-calendar' ),
        'external'    => __( 'External link section', 'comic-calendar' ),
    );
    $fields = array(
        'title' => array( 'text', __( 'heading', 'comic-calendar' ) ),
        'text'  => array( 'html', __( 'text', 'comic-calendar' ) ),
        'image' => array( 'image', __( 'Media Library image ID', 'comic-calendar' ) ),
        'link'  => array( 'url', __( 'destination URL', 'comic-calendar' ) ),
        'label' => array( 'text', __( 'link label', 'comic-calendar' ) ),
    );
    foreach ( $sections as $prefix => $label ) {
        foreach ( $fields as $key => $field ) {
            $groups['content'][ $prefix . '_' . $key ] = array( $field[0], $label . ' — ' . $field[1] );
        }
    }
    return $groups;
}

function cc_library_sanitize( $input ) {
    $options  = (array) get_option( 'cc_library_options', array() );
    $defaults = cc_library_defaults();
    $input    = is_array( $input ) ? $input : array();
    foreach ( cc_settings_fields() as $fields ) {
        foreach ( $fields as $key => $field ) {
            if ( ! isset( $input[ $key ] ) || ! is_scalar( $input[ $key ] ) ) {
                continue;
            }
            $value = $input[ $key ];
            switch ( $field[0] ) {
                case 'checkbox':
                    $options[ $key ] = (int) ( '1' === (string) $value );
                    break;
                case 'select':
                    $options[ $key ] = isset( $field[2][ $value ] ) ? $value : $defaults[ $key ];
                    break;
                case 'number':
                    $options[ $key ] = max( $field[2], min( $field[3], (int) $value ) );
                    break;
                case 'image':
                    $options[ $key ] = wp_attachment_is_image( absint( $value ) ) ? absint( $value ) : 0;
                    break;
                case 'url':
                    $options[ $key ] = esc_url_raw( $value, array( 'http', 'https' ) );
                    break;
                case 'html':
                    $options[ $key ] = wp_kses_post( $value );
                    break;
                case 'slugs':
                    $parts = explode( ',', $value );
                    $options[ $key ] = implode( ',', array_filter( array_unique( array_map( 'sanitize_title', $parts ) ) ) );
                    break;
                case 'label':
                    $options[ $key ] = sanitize_text_field( $value ) ?: $defaults[ $key ];
                    break;
                default:
                    $options[ $key ] = sanitize_text_field( $value );
                    break;
            }
        }
    }
    $checked = $options + $defaults;
    if ( ! $checked['latest'] && ! $checked['gallery'] && ! $checked['calendar'] ) {
        $options['latest'] = 1;
        add_settings_error( 'cc_library_options', 'cc_no_views', __( 'Enable at least one library view. Latest Comic was enabled.', 'comic-calendar' ), 'warning' );
    }
    return $options;
}

add_action( 'admin_init', function () {
    register_setting( 'cc_general_group', 'cc_comic_page_id', array( 'sanitize_callback' => 'absint' ) );
    foreach ( array( 'general', 'calendar' ) as $tab ) {
        register_setting( 'cc_' . $tab . '_group', 'cc_calendar_title', array( 'sanitize_callback' => 'sanitize_text_field' ) );
    }
    foreach ( array_keys( cc_settings_fields() ) as $tab ) {
        register_setting( 'cc_' . $tab . '_group', 'cc_library_options', array( 'sanitize_callback' => 'cc_library_sanitize' ) );
    }

    $page = cc_get_page_id();
    $hash = (string) $page . ':' . ( $page ? get_page_uri( $page ) : '' );
    if ( get_option( 'cc_rewrite_page' ) !== $hash || get_transient( 'cc_flush_rewrites' ) ) {
        flush_rewrite_rules( false );
        update_option( 'cc_rewrite_page', $hash, false );
        delete_transient( 'cc_flush_rewrites' );
    }
} );

add_action( 'update_option_cc_comic_page_id', function () {
    set_transient( 'cc_flush_rewrites', true );
} );

add_action( 'admin_menu', function () {
    add_submenu_page(
        'edit.php?post_type=cc_comic',
        __( 'Comic Calendar Settings', 'comic-calendar' ),
        __( 'Settings', 'comic-calendar' ),
        'manage_options',
        'cc-settings',
        'cc_render_settings_page'
    );
} );

function cc_render_settings_page() {
    $tabs     = cc_settings_tabs();
    $tab      = cc_library_param( 'tab', 'general' );
    $tab      = isset( $tabs[ $tab ] ) ? $tab : 'general';
    $settings = cc_library_options();
    $fields   = cc_settings_fields();
    $base     = admin_url( 'edit.php?post_type=cc_comic&page=cc-settings' );
    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'Comic Calendar Settings', 'comic-calendar' ); ?></h1>
        <nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Settings sections', 'comic-calendar' ); ?>">
            <?php foreach ( $tabs as $key => $label ) : ?>
                <a class="nav-tab<?php echo $key === $tab ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tab', $key, $base ) ); ?>" <?php echo $key === $tab ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
            <?php endforeach; ?>
        </nav>
        <?php settings_errors(); ?>
        <form method="post" action="options.php">
            <?php settings_fields( 'cc_' . $tab . '_group' ); ?>
            <?php if ( 'appearance' === $tab ) : ?>
                <?php cc_appearance_fields(); ?>
            <?php else : ?>
                <table class="form-table">
                    <?php if ( 'general' === $tab ) : ?>
                        <tr>
                            <th scope="row"><label for="cc_comic_page_id"><?php esc_html_e( 'Comic display page', 'comic-calendar' ); ?></label></th>
                            <td>
                                <?php wp_dropdown_pages( array( 'name' => 'cc_comic_page_id', 'selected' => cc_get_page_id(), 'show_option_none' => __( 'Select a page', 'comic-calendar' ) ) ); ?>
                                <p class="description"><?php esc_html_e( 'Use the page containing [comic_calendar]. Comic permalinks use this page’s address.', 'comic-calendar' ); ?></p>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <?php if ( in_array( $tab, array( 'general', 'calendar' ), true ) ) : ?>
                        <tr>
                            <th scope="row"><label for="cc_calendar_title"><?php esc_html_e( 'Calendar title', 'comic-calendar' ); ?></label></th>
                            <td><input class="regular-text" id="cc_calendar_title" name="cc_calendar_title" value="<?php echo esc_attr( cc_get_calendar_title() ); ?>"></td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ( $fields[ $tab ] as $key => $field ) {
                        cc_render_setting_field( $key, $field, $settings[ $key ] );
                    } ?>
                </table>
            <?php endif; ?>
            <?php submit_button(); ?>
        </form>
    </div>
    <?php
}

function cc_render_setting_field( $key, $field, $value ) {
    $name = 'cc_library_options[' . $key . ']';
    $id   = 'cc-setting-' . $key;
    ?>
    <tr>
        <th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $field[1] ); ?></label></th>
        <td>
            <?php if ( 'checkbox' === $field[0] ) : ?>
                <input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="0">
                <input id="<?php echo esc_attr( $id ); ?>" type="checkbox" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( $value, 1 ); ?>>
            <?php elseif ( 'select' === $field[0] ) : ?>
                <select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>">
                    <?php foreach ( $field[2] as $option => $label ) : ?>
                        <option value="<?php echo esc_attr( $option ); ?>" <?php selected( $value, $option ); ?>><?php echo esc_html( $label ); ?></option>
                    <?php endforeach; ?>
                </select>
            <?php elseif ( 'html' === $field[0] ) : ?>
                <textarea id="<?php echo esc_attr( $id ); ?>" class="large-text" rows="4" name="<?php echo esc_attr( $name ); ?>"><?php echo esc_textarea( $value ); ?></textarea>
            <?php elseif ( 'image' === $field[0] ) : ?>
                <?php cc_admin_media_field( $name, $id, $value ); ?>
            <?php elseif ( 'number' === $field[0] ) : ?>
                <input id="<?php echo esc_attr( $id ); ?>" type="number" min="<?php echo esc_attr( $field[2] ?? 0 ); ?>" max="<?php echo esc_attr( $field[3] ?? PHP_INT_MAX ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>">
            <?php else : ?>
                <input id="<?php echo esc_attr( $id ); ?>" class="regular-text" type="<?php echo 'url' === $field[0] ? 'url' : 'text'; ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>">
            <?php endif; ?>
        </td>
    </tr>
    <?php
}

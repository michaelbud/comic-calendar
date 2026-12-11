<?php
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'admin_init', function() {
    register_setting( 'cc_options_group', 'cc_appearance', array( 'sanitize_callback' => 'cc_appearance_sanitize' ) );
    add_settings_section( 'cc_appearance_section', __( 'Appearance', 'comic-calendar' ), '__return_false', 'cc_options_group' );
    add_settings_field( 'cc_appearance_fields', __( 'Calendar and library appearance', 'comic-calendar' ), 'cc_appearance_fields', 'cc_options_group', 'cc_appearance_section' );
} );

add_action( 'admin_enqueue_scripts', function() {
    if ( ! isset( $_GET['page'] ) || 'cc-settings' !== $_GET['page'] ) return;
    wp_enqueue_style( 'wp-color-picker' );
    wp_enqueue_script( 'cc-appearance-admin', CC_PLUGIN_URL . 'admin/cc-appearance.js', array( 'jquery', 'wp-color-picker' ), '3.0.0-dev', true );
    wp_localize_script( 'cc-appearance-admin', 'ccAppearancePresets', array( 'classic' => cc_appearance_defaults(), 'monochrome' => cc_appearance_defaults( 'monochrome' ) ) );
} );

function cc_appearance_fields() {
    $s = cc_appearance();
    $labels = array(
        'month' => 'Month title', 'today_bg' => 'Today background', 'today_text' => 'Today text',
        'selected_bg' => 'Selected date (annual) background', 'selected_text' => 'Selected date text',
        'month_selected_bg' => 'Selected date (monthly) background', 'published_bg' => 'Published date background (library)',
        'published_text' => 'Published date text (library)', 'star' => 'Editor’s Choice star',
        'missed' => 'Missed comic icon', 'active' => 'Active navigation', 'border' => 'Dividers and borders',
        'secondary' => 'Secondary text', 'primary' => 'Primary text (empty inherits theme)', 'background' => 'Background (empty inherits theme)',
    );
    echo '<label for="cc-preset">' . esc_html__( 'Preset', 'comic-calendar' ) . '</label> <select id="cc-preset" name="cc_appearance[preset]">';
    foreach ( array( 'classic' => 'Classic Comic Calendar', 'monochrome' => 'Monochrome Editorial', 'custom' => 'Custom' ) as $key => $label ) {
        printf( '<option value="%s" %s>%s</option>', esc_attr( $key ), selected( $s['preset'], $key, false ), esc_html( $label ) );
    }
    echo '</select> <button type="button" class="button" id="cc-reset-colors">' . esc_html__( 'Reset colors to defaults', 'comic-calendar' ) . '</button>';
    echo '<table class="form-table">';
    foreach ( $labels as $key => $label ) {
        printf( '<tr><th scope="row"><label for="cc-color-%1$s">%2$s</label></th><td><input id="cc-color-%1$s" class="cc-color" name="cc_appearance[%1$s]" value="%3$s" data-key="%1$s" data-default-color="%4$s"></td></tr>', esc_attr( $key ), esc_html( $label ), esc_attr( $s[ $key ] ), esc_attr( cc_appearance_defaults()[ $key ] ) );
    }
    foreach ( array( 'width' => array( 'Maximum artwork width (px)', 320, 2400 ), 'columns' => array( 'Desktop gallery columns', 1, 6 ), 'gallery_gap' => array( 'Gallery gap (px)', 0, 80 ), 'section_gap' => array( 'Section gap (px)', 0, 100 ), 'calendar_gap' => array( 'Calendar gap (px)', 0, 60 ) ) as $key => $field ) {
        printf( '<tr><th scope="row"><label for="cc-size-%1$s">%2$s</label></th><td><input id="cc-size-%1$s" type="number" min="%3$d" max="%4$d" name="cc_appearance[%1$s]" value="%5$d"></td></tr>', esc_attr( $key ), esc_html( $field[0] ), $field[1], $field[2], absint( $s[ $key ] ) );
    }
    echo '<tr><th scope="row"><label for="cc-alignment">Navigation alignment</label></th><td><select id="cc-alignment" name="cc_appearance[alignment]">';
    foreach ( array( 'start' => 'Left', 'center' => 'Center', 'end' => 'Right' ) as $key => $label ) {
        printf( '<option value="%s" %s>%s</option>', esc_attr( $key ), selected( $s['alignment'], $key, false ), esc_html( $label ) );
    }
    echo '</select></td></tr></table><p class="description">Typography inherits the active theme. Artwork colors are never changed.</p>';
}

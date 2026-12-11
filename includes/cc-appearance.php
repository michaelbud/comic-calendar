<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/** Defaults preserve the legacy selected-date treatments in each calendar. */
function cc_appearance_defaults( $preset = 'classic' ) {
    $colors = array(
        'month' => '#C0392B', 'today_bg' => '#2D6A0A', 'today_text' => '#FFFFFF',
        'selected_bg' => '#2D6A0A', 'selected_text' => '#FFFFFF',
        'month_selected_bg' => '#333333', 'published_bg' => '#000000',
        'published_text' => '#FFFFFF', 'star' => '#000000', 'missed' => '#AAAAAA',
        'active' => '#000000', 'border' => '#DDDDDD', 'secondary' => '#666666',
        'primary' => '', 'background' => '',
    );
    if ( 'monochrome' === $preset ) {
        foreach ( array( 'month', 'today_bg', 'selected_bg', 'month_selected_bg', 'primary' ) as $key ) {
            $colors[ $key ] = '#000000';
        }
        $colors['background'] = '#FFFFFF';
    }
    return $colors;
}

function cc_appearance_layout_defaults() {
    return array(
        'width' => 1000, 'columns' => 3, 'gallery_gap' => 24, 'section_gap' => 32,
        'calendar_gap' => 20, 'alignment' => 'center', 'inherit_type' => 1,
    );
}

function cc_appearance() {
    $saved = get_option( 'cc_appearance', array() );
    $saved   = is_array( $saved ) ? $saved : array();
    $preset  = isset( $saved['preset'] ) && 'monochrome' === $saved['preset'] ? 'monochrome' : 'classic';
    $options = wp_parse_args( $saved, cc_appearance_defaults( $preset ) + cc_appearance_layout_defaults() + array( 'preset' => 'classic' ) );
    if ( 'monochrome' === $preset ) {
        // Upgrade monochrome configurations saved before surface colors were defined.
        $options['primary']    = $options['primary'] ?: '#000000';
        $options['background'] = $options['background'] ?: '#FFFFFF';
    }
    return $options;
}

function cc_appearance_sanitize( $input ) {
    $input = is_array( $input ) ? $input : array();
    $preset = isset( $input['preset'] ) && in_array( $input['preset'], array( 'classic', 'monochrome', 'custom' ), true ) ? $input['preset'] : 'classic';
    $defaults = cc_appearance_defaults( 'monochrome' === $preset ? 'monochrome' : 'classic' );
    $out = array( 'preset' => $preset );
    foreach ( $defaults as $key => $default ) {
        $raw = isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? $input[ $key ] : $default;
        $value = sanitize_hex_color( $raw );
        $out[ $key ] = $value || ( '' === $raw && '' === $default ) ? strtoupper( $raw ) : $default;
        if ( $out[ $key ] !== $default ) $out['preset'] = 'custom';
    }
    foreach ( array( 'width' => array( 320, 2400, 1000 ), 'columns' => array( 1, 6, 3 ), 'gallery_gap' => array( 0, 80, 24 ), 'section_gap' => array( 0, 100, 32 ), 'calendar_gap' => array( 0, 60, 20 ) ) as $key => $bounds ) {
        $out[ $key ] = isset( $input[ $key ] ) ? max( $bounds[0], min( $bounds[1], absint( $input[ $key ] ) ) ) : $bounds[2];
    }
    $out['alignment'] = isset( $input['alignment'] ) && in_array( $input['alignment'], array( 'start', 'center', 'end' ), true ) ? $input['alignment'] : 'center';
    $out['inherit_type'] = isset( $input['inherit_type'] ) ? (int) ! empty( $input['inherit_type'] ) : 1;
    $pairs = array(
        'today'          => array( $out['today_bg'], $out['today_text'], __( 'Today', 'comic-calendar' ) ),
        'selected'       => array( $out['selected_bg'], $out['selected_text'], __( 'Selected date', 'comic-calendar' ) ),
        'month_selected' => array( $out['month_selected_bg'], $out['selected_text'], __( 'Classic monthly selection', 'comic-calendar' ) ),
        'published'      => array( $out['published_bg'], $out['published_text'], __( 'Published date', 'comic-calendar' ) ),
        'month'          => array( $out['background'] ?: '#FFFFFF', $out['month'], __( 'Month title', 'comic-calendar' ) ),
        'secondary'      => array( $out['background'] ?: '#FFFFFF', $out['secondary'], __( 'Secondary text', 'comic-calendar' ) ),
        'primary'        => array( $out['background'] ?: '#FFFFFF', $out['primary'] ?: '#000000', __( 'Primary text', 'comic-calendar' ) ),
    );
    foreach ( $pairs as $key => $pair ) {
        if ( cc_color_contrast( $pair[0], $pair[1] ) < 4.5 ) {
            add_settings_error(
                'cc_appearance',
                'cc_contrast_' . $key,
                /* translators: %s: appearance setting label. */
                sprintf( __( '%s falls below 4.5:1 text contrast. Check this color pair against your theme.', 'comic-calendar' ), $pair[2] ),
                'warning'
            );
        }
    }

    return $out;
}

function cc_color_contrast( $a, $b ) {
    $lum = function( $hex ) {
        $hex = ltrim( $hex, '#' );
        if ( strlen( $hex ) === 3 ) $hex = preg_replace( '/(.)/', '$1$1', $hex );
        $rgb = array_map( function( $v ) { $v = hexdec( $v ) / 255; return $v <= .04045 ? $v / 12.92 : pow( ( $v + .055 ) / 1.055, 2.4 ); }, str_split( $hex, 2 ) );
        return .2126 * $rgb[0] + .7152 * $rgb[1] + .0722 * $rgb[2];
    };
    $x = $lum( $a ); $y = $lum( $b );
    return ( max( $x, $y ) + .05 ) / ( min( $x, $y ) + .05 );
}

/** Emit only allowlisted CSS properties and validated values. */
function cc_appearance_rules() {
    $settings = cc_appearance();
    $rules = '';
    foreach ( cc_appearance_defaults() as $key => $default ) {
        $color = sanitize_hex_color( $settings[ $key ] );
        if ( $color ) $rules .= '--cc-' . str_replace( '_', '-', $key ) . ':' . $color . ';';
    }
    foreach ( array( 'width', 'gallery_gap', 'section_gap', 'calendar_gap', 'columns' ) as $key ) {
        $rules .= '--cc-' . str_replace( '_', '-', $key ) . ':' . absint( $settings[ $key ] ) . ( 'columns' === $key ? '' : 'px' ) . ';';
    }
    $rules .= '--cc-alignment:' . ( in_array( $settings['alignment'], array( 'start', 'center', 'end' ), true ) ? $settings['alignment'] : 'center' ) . ';';
    if ( sanitize_hex_color( $settings['month'] ) && '#C0392B' !== strtoupper( $settings['month'] ) ) {
        $rules .= '--cc-legacy-month:' . $settings['month'] . ';';
    }
    if ( ! $settings['inherit_type'] ) {
        $rules .= 'font-family:Georgia,"Times New Roman",serif;';
    }
    return $rules;
}

function cc_appearance_css() {
    return '.cc-library,.cc-wrapper,.cc-controls-container,.cc-random-comic-widget,.cc-lightbox-overlay{' . cc_appearance_rules() . '}';
}

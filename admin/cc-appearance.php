<?php
/**
 * Appearance settings and live preview.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'admin_init', function () {
    register_setting( 'cc_appearance_group', 'cc_appearance', array( 'sanitize_callback' => 'cc_appearance_sanitize' ) );
} );

add_action( 'admin_enqueue_scripts', function () {
    if ( 'cc-settings' !== cc_library_param( 'page' ) || 'appearance' !== cc_library_param( 'tab' ) ) {
        return;
    }
    wp_enqueue_style( 'wp-color-picker' );
    wp_enqueue_style( 'cc-appearance-preview', CC_PLUGIN_URL . 'assets/css/cc-public.css', array(), filemtime( CC_PLUGIN_PATH . 'assets/css/cc-public.css' ) );
    wp_enqueue_script( 'cc-appearance-admin', CC_PLUGIN_URL . 'admin/cc-appearance.js', array( 'jquery', 'wp-color-picker' ), filemtime( CC_PLUGIN_PATH . 'admin/cc-appearance.js' ), true );
    wp_localize_script(
        'cc-appearance-admin',
        'ccAppearancePresets',
        array(
            'classic'     => cc_appearance_defaults(),
            'monochrome'  => cc_appearance_defaults( 'monochrome' ),
            'layout'      => cc_appearance_layout_defaults(),
        )
    );
} );

function cc_appearance_fields() {
    $settings = cc_appearance();
    $labels   = array(
        'month'             => __( 'Month title', 'comic-calendar' ),
        'today_bg'          => __( 'Today background', 'comic-calendar' ),
        'today_text'        => __( 'Today text', 'comic-calendar' ),
        'selected_bg'       => __( 'Selected date background', 'comic-calendar' ),
        'selected_text'     => __( 'Selected date text', 'comic-calendar' ),
        'month_selected_bg' => __( 'Classic monthly selected background', 'comic-calendar' ),
        'published_bg'      => __( 'Published date background', 'comic-calendar' ),
        'published_text'    => __( 'Published date text', 'comic-calendar' ),
        'star'              => __( 'Editor’s Choice star', 'comic-calendar' ),
        'missed'            => __( 'Missed comic icon', 'comic-calendar' ),
        'active'            => __( 'Active navigation and focus accent', 'comic-calendar' ),
        'border'            => __( 'Dividers and borders', 'comic-calendar' ),
        'secondary'         => __( 'Secondary text', 'comic-calendar' ),
        'primary'           => __( 'Primary text (blank uses the theme)', 'comic-calendar' ),
        'background'        => __( 'Background (blank uses the theme)', 'comic-calendar' ),
    );
    $presets  = array(
        'classic'    => __( 'Classic Comic Calendar', 'comic-calendar' ),
        'monochrome' => __( 'Monochrome Editorial', 'comic-calendar' ),
        'custom'     => __( 'Custom', 'comic-calendar' ),
    );
    $layout   = array(
        'width'        => array( __( 'Maximum artwork width (px)', 'comic-calendar' ), 320, 2400 ),
        'columns'      => array( __( 'Desktop gallery columns', 'comic-calendar' ), 1, 6 ),
        'gallery_gap'  => array( __( 'Gallery spacing (px)', 'comic-calendar' ), 0, 80 ),
        'section_gap'  => array( __( 'Section spacing (px)', 'comic-calendar' ), 0, 100 ),
        'calendar_gap' => array( __( 'Calendar spacing (px)', 'comic-calendar' ), 0, 60 ),
    );
    ?>
    <p>
        <label for="cc-preset"><?php esc_html_e( 'Appearance preset', 'comic-calendar' ); ?></label>
        <select id="cc-preset" name="cc_appearance[preset]">
            <?php foreach ( $presets as $key => $label ) : ?>
                <option value="<?php echo esc_attr( $key ); ?>" <?php selected( $settings['preset'], $key ); ?>><?php echo esc_html( $label ); ?></option>
            <?php endforeach; ?>
        </select>
        <button type="button" class="button" id="cc-reset-colors"><?php esc_html_e( 'Reset to defaults', 'comic-calendar' ); ?></button>
    </p>
    <div class="cc-library cc-appearance-preview" id="cc-appearance-preview" style="<?php echo esc_attr( cc_appearance_rules() ); ?>">
        <strong class="cc-calendar-period"><?php esc_html_e( 'Calendar preview', 'comic-calendar' ); ?></strong>
        <div class="cc-library-month">
            <table aria-label="<?php esc_attr_e( 'Preview calendar colors', 'comic-calendar' ); ?>"><tbody><tr>
                <td class="cc-library-today"><time aria-current="date"><?php esc_html_e( 'Today', 'comic-calendar' ); ?></time></td>
                <td class="cc-library-selected"><a aria-current="page" href="#cc-appearance-preview"><?php esc_html_e( 'Selected', 'comic-calendar' ); ?></a></td>
                <td class="cc-library-published"><a href="#cc-appearance-preview"><?php esc_html_e( 'Published', 'comic-calendar' ); ?></a></td>
                <td><span class="cc-library-star"><?php esc_html_e( '★ Featured', 'comic-calendar' ); ?></span></td>
            </tr></tbody></table>
        </div>
    </div>
    <table class="form-table">
        <?php foreach ( $labels as $key => $label ) : ?>
            <tr>
                <th scope="row"><label for="cc-color-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
                <td>
                    <input id="cc-color-<?php echo esc_attr( $key ); ?>" class="cc-color" name="cc_appearance[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $settings[ $key ] ); ?>" data-key="<?php echo esc_attr( $key ); ?>">
                    <button type="button" class="button cc-reset-field" data-key="<?php echo esc_attr( $key ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Reset %s', 'comic-calendar' ), $label ) ); ?>"><?php esc_html_e( 'Reset', 'comic-calendar' ); ?></button>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php foreach ( $layout as $key => $field ) : ?>
            <tr>
                <th scope="row"><label for="cc-layout-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field[0] ); ?></label></th>
                <td><input id="cc-layout-<?php echo esc_attr( $key ); ?>" type="number" min="<?php echo esc_attr( $field[1] ); ?>" max="<?php echo esc_attr( $field[2] ); ?>" name="cc_appearance[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $settings[ $key ] ); ?>"></td>
            </tr>
        <?php endforeach; ?>
        <tr>
            <th scope="row"><label for="cc-layout-alignment"><?php esc_html_e( 'Navigation alignment', 'comic-calendar' ); ?></label></th>
            <td><select id="cc-layout-alignment" name="cc_appearance[alignment]">
                <?php foreach ( array( 'start' => __( 'Start', 'comic-calendar' ), 'center' => __( 'Center', 'comic-calendar' ), 'end' => __( 'End', 'comic-calendar' ) ) as $key => $label ) : ?>
                    <option value="<?php echo esc_attr( $key ); ?>" <?php selected( $settings['alignment'], $key ); ?>><?php echo esc_html( $label ); ?></option>
                <?php endforeach; ?>
            </select></td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e( 'Typography', 'comic-calendar' ); ?></th>
            <td><input type="hidden" name="cc_appearance[inherit_type]" value="0"><label>
                <input id="cc-layout-inherit_type" type="checkbox" name="cc_appearance[inherit_type]" value="1" <?php checked( $settings['inherit_type'], 1 ); ?>>
                <?php esc_html_e( 'Inherit the active theme font. Clear this setting to use the editorial serif stack.', 'comic-calendar' ); ?>
            </label></td>
        </tr>
    </table>
    <?php
}

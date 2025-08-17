<?php
/**
 * Plugin Name: Kadence Layout Debug Toggle
 * Description: Turn on a front-end "layout x-ray" stylesheet that outlines Kadence containers/columns. Only visible to admins.
 * Version: 1.0.0
 * Author: Yunke Inc.
 * License: GPL-2.0-or-later
 * Text Domain: kadence-layout-debug-toggle
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class KLDT_Debug_Borders {
    const OPTION_KEY = 'kldt_enabled';

    public function __construct() {
        add_action( 'init', [ $this, 'maybe_handle_toggle' ] );
        add_action( 'admin_bar_menu', [ $this, 'admin_bar_button' ], 100 );
        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_debug_css' ] );
    }

    private function can_use() {
        return is_user_logged_in() && current_user_can( 'manage_options' );
    }

    public function is_enabled() {
        return (bool) get_option( self::OPTION_KEY, false );
    }

    public function set_enabled( $enabled ) {
        update_option( self::OPTION_KEY, $enabled ? 1 : 0 );
    }

    public function toggle() {
        $this->set_enabled( ! $this->is_enabled() );
    }

    public function maybe_handle_toggle() {
        if ( ! $this->can_use() ) return;
        if ( isset( $_GET['kldt_toggle'] ) && isset( $_GET['_kldt'] ) ) {
            $nonce = sanitize_text_field( $_GET['_kldt'] );
            if ( wp_verify_nonce( $nonce, 'kldt_toggle_' . get_current_user_id() ) ) {
                $this->toggle();
                wp_safe_redirect( remove_query_arg( [ 'kldt_toggle', '_kldt' ] ) );
                exit;
            }
        }
    }

    public function admin_bar_button( $wp_admin_bar ) {
        if ( ! $this->can_use() ) return;
        $enabled = $this->is_enabled();

        $args = [
            'id'    => 'kldt-toggle',
            'title' => $enabled ? 'Layout Debug: On' : 'Layout Debug: Off',
            'href'  => add_query_arg( [
                'kldt_toggle' => '1',
                '_kldt'       => wp_create_nonce( 'kldt_toggle_' . get_current_user_id() ),
            ], home_url( add_query_arg( NULL, NULL ) ) ),
        ];

        $wp_admin_bar->add_node( $args );
    }

    public function enqueue_debug_css() {
        if ( is_admin() ) return;
        if ( ! $this->can_use() ) return;
        if ( ! $this->is_enabled() ) return;

        wp_enqueue_style(
            'kldt-layout-debug',
            plugin_dir_url( __FILE__ ) . 'css/layout-debug.css',
            [],
            filemtime( plugin_dir_path( __FILE__ ) . 'css/layout-debug.css' )
        );
    }
}

new KLDT_Debug_Borders();

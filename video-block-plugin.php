<?php
/**
 * Plugin Name: Video Block Plugin
 * Description: Gutenberg block with one or two videos, popup lightbox, background colour, video width, and thumbnail options.
 * Version:     1.0.0
 * Author:      Marius Cautis
 * Text Domain: video-block-plugin
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'VBP_DIR', plugin_dir_path( __FILE__ ) );
define( 'VBP_URL', plugin_dir_url( __FILE__ ) );

function vbp_register_block() {
    // Register editor script
    wp_register_script(
        'vbp-editor',
        VBP_URL . 'editor.js',
        array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ),
        filemtime( VBP_DIR . 'editor.js' ),
        true
    );

    // Pass the play icon URL to JS
    wp_localize_script( 'vbp-editor', 'vbpData', array(
        'playIconUrl' => VBP_URL . 'assets/play-icon-pink.png',
    ) );

    // Register front-end + editor styles
    wp_register_style(
        'vbp-style',
        VBP_URL . 'style.css',
        array(),
        filemtime( VBP_DIR . 'style.css' )
    );

    register_block_type( 'video-block/video-area', array(
        'editor_script'   => 'vbp-editor',
        'editor_style'    => 'vbp-style',
        'style'           => 'vbp-style',
        'render_callback' => 'vbp_render',
        'attributes'      => array(
            'numberOfVideos' => array( 'type' => 'string',  'default' => 'one'     ),
            'bgColour'       => array( 'type' => 'string',  'default' => '#f5f5f5' ),
            'videoWidth'     => array( 'type' => 'string',  'default' => 'medium'  ),
            'v1WallpaperUrl' => array( 'type' => 'string',  'default' => ''        ),
            'v1WallpaperId'  => array( 'type' => 'integer', 'default' => 0         ),
            'v1EmbedUrl'     => array( 'type' => 'string',  'default' => ''        ),
            'v1Desc'         => array( 'type' => 'string',  'default' => ''        ),
            'v2WallpaperUrl' => array( 'type' => 'string',  'default' => ''        ),
            'v2WallpaperId'  => array( 'type' => 'integer', 'default' => 0         ),
            'v2EmbedUrl'     => array( 'type' => 'string',  'default' => ''        ),
            'v2Desc'         => array( 'type' => 'string',  'default' => ''        ),
        ),
    ) );
}
add_action( 'init', 'vbp_register_block' );

/**
 * Server-side render callback.
 * Builds embed HTML from a raw URL (YouTube / Vimeo / direct file).
 */
function vbp_make_embed( $raw ) {
    if ( empty( $raw ) ) return '';
    if ( strpos( $raw, '<iframe' ) !== false ) return $raw;

    if ( preg_match( '/(?:youtube\.com\/watch\?v=|youtu\.be\/)([a-zA-Z0-9_-]+)/', $raw, $m ) ) {
        return '<iframe src="https://www.youtube.com/embed/' . esc_attr( $m[1] ) . '?autoplay=1&rel=0" allow="autoplay; fullscreen" allowfullscreen></iframe>';
    }
    if ( preg_match( '/vimeo\.com\/(\d+)/', $raw, $m ) ) {
        return '<iframe src="https://player.vimeo.com/video/' . esc_attr( $m[1] ) . '?autoplay=1" allow="autoplay; fullscreen" allowfullscreen></iframe>';
    }
    $ext = strtolower( pathinfo( parse_url( $raw, PHP_URL_PATH ), PATHINFO_EXTENSION ) );
    if ( in_array( $ext, array( 'mp4', 'webm', 'ogg' ), true ) ) {
        return '<video src="' . esc_url( $raw ) . '" controls autoplay></video>';
    }
    return '<iframe src="' . esc_url( $raw ) . '" allow="autoplay; fullscreen" allowfullscreen></iframe>';
}

function vbp_render( $attributes ) {
    $num    = $attributes['numberOfVideos'] ?? 'one';
    $bg     = $attributes['bgColour']       ?? '#f5f5f5';
    $width  = $attributes['videoWidth']     ?? 'medium';

    $v1_img   = $attributes['v1WallpaperUrl'] ?? '';
    $v1_embed = vbp_make_embed( $attributes['v1EmbedUrl'] ?? '' );
    $v1_desc  = $attributes['v1Desc']         ?? '';

    $v2_img   = $attributes['v2WallpaperUrl'] ?? '';
    $v2_embed = vbp_make_embed( $attributes['v2EmbedUrl'] ?? '' );
    $v2_desc  = $attributes['v2Desc']         ?? '';

    $play_icon = VBP_URL . 'assets/play-icon-pink.png';
    $uid       = 'vbp-' . wp_unique_id();

    ob_start();
    include VBP_DIR . 'render.php';
    return ob_get_clean();
}

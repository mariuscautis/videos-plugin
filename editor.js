/**
 * Video Block Plugin — Gutenberg editor UI.
 * No build step — uses globally available wp.* packages.
 */
(function () {
    'use strict';

    var el                = wp.element.createElement;
    var Fragment          = wp.element.Fragment;
    var __                = wp.i18n.__;
    var registerBlockType = wp.blocks.registerBlockType;
    var useBlockProps     = wp.blockEditor.useBlockProps;
    var InspectorControls = wp.blockEditor.InspectorControls;
    var MediaUpload       = wp.blockEditor.MediaUpload;
    var MediaUploadCheck  = wp.blockEditor.MediaUploadCheck;
    var PanelBody         = wp.components.PanelBody;
    var PanelRow          = wp.components.PanelRow;
    var SelectControl     = wp.components.SelectControl;
    var ColorPicker       = wp.components.ColorPicker;
    var TextControl       = wp.components.TextControl;
    var Button            = wp.components.Button;

    var PLAY_ICON = (typeof vbpData !== 'undefined') ? vbpData.playIconUrl : '';

    // ── Video settings panel (reused for each video slot) ──────────────────
    function VideoPanel( props ) {
        return el( PanelBody, { title: props.label, initialOpen: true },

            el( PanelRow, {},
                el( 'div', { style: { width: '100%' } },
                    el( 'p', { style: { fontWeight: 600, marginBottom: 6 } }, __( 'Thumbnail image' ) ),
                    el( MediaUploadCheck, {},
                        el( MediaUpload, {
                            onSelect: function ( media ) {
                                props.onChange( { wallpaperUrl: media.url, wallpaperId: media.id } );
                            },
                            allowedTypes: [ 'image' ],
                            value: props.wallpaperId,
                            render: function ( ref ) {
                                return el( 'div', {},
                                    props.wallpaperUrl
                                        ? el( 'div', { style: { position: 'relative', marginBottom: 8 } },
                                            el( 'img', { src: props.wallpaperUrl, style: { width: '100%', borderRadius: 10, display: 'block' }, alt: '' } ),
                                            el( Button, {
                                                onClick: function () { props.onChange( { wallpaperUrl: '', wallpaperId: 0 } ); },
                                                isDestructive: true, isSmall: true,
                                                style: { position: 'absolute', top: 6, right: 6 }
                                            }, __( 'Remove' ) )
                                          )
                                        : el( Button, { onClick: ref.open, variant: 'secondary', style: { width: '100%', justifyContent: 'center' } },
                                            __( 'Choose thumbnail' ) ),
                                    props.wallpaperUrl
                                        ? el( Button, { onClick: ref.open, isLink: true, style: { marginTop: 4 } }, __( 'Replace' ) )
                                        : null
                                );
                            }
                        } )
                    )
                )
            ),

            el( PanelRow, {},
                el( TextControl, {
                    label: __( 'Video URL (YouTube, Vimeo, or .mp4)' ),
                    value: props.embedUrl,
                    onChange: function ( val ) { props.onChange( { embedUrl: val } ); },
                    placeholder: 'https://www.youtube.com/watch?v=…',
                    help: __( 'Paste a YouTube or Vimeo link, or a direct video file URL.' )
                } )
            ),

            el( PanelRow, {},
                el( TextControl, {
                    label: __( 'Caption / description' ),
                    value: props.desc,
                    onChange: function ( val ) { props.onChange( { desc: val } ); }
                } )
            )
        );
    }

    // ── Canvas preview card ─────────────────────────────────────────────────
    function VideoCard( props ) {
        var descColor = props.index === 2 ? 'var(--green, #2e7d32)' : 'var(--orange, #f26522)';
        return el( 'div', { className: 'vbp-item' },
            el( 'div', { className: 'vbp-wallpaper', style: { cursor: 'default' } },
                props.wallpaperUrl
                    ? el( 'img', { src: props.wallpaperUrl, className: 'vbp-thumb', alt: '' } )
                    : el( 'div', { className: 'vbp-thumb-placeholder' },
                        el( 'span', {
                            style: { position: 'absolute', inset: 0, display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#999', fontSize: 13 }
                        }, __( 'No thumbnail' ) )
                      ),
                PLAY_ICON
                    ? el( 'span', { className: 'vbp-play-btn' },
                        el( 'img', { src: PLAY_ICON, alt: 'Play' } ) )
                    : null
            ),
            props.desc ? el( 'p', { className: 'vbp-desc', style: { color: descColor } }, props.desc ) : null
        );
    }

    // ── Register block ──────────────────────────────────────────────────────
    registerBlockType( 'video-block/video-area', {
        title:       __( 'Video Area' ),
        description: __( 'One or two videos with a popup lightbox, background colour, width and thumbnail options.' ),
        category:    'media',
        icon:        'video-alt2',
        keywords:    [ 'video', 'area', 'play', 'popup', 'lightbox' ],
        supports:    { align: [ 'full', 'wide' ], html: false },

        attributes: {
            numberOfVideos: { type: 'string',  default: 'one'     },
            bgColour:       { type: 'string',  default: '#f5f5f5' },
            videoWidth:     { type: 'string',  default: 'medium'  },
            v1WallpaperUrl: { type: 'string',  default: ''        },
            v1WallpaperId:  { type: 'integer', default: 0         },
            v1EmbedUrl:     { type: 'string',  default: ''        },
            v1Desc:         { type: 'string',  default: ''        },
            v2WallpaperUrl: { type: 'string',  default: ''        },
            v2WallpaperId:  { type: 'integer', default: 0         },
            v2EmbedUrl:     { type: 'string',  default: ''        },
            v2Desc:         { type: 'string',  default: ''        },
        },

        edit: function ( props ) {
            var attr = props.attributes;
            var set  = props.setAttributes;

            var blockProps = useBlockProps( {
                className: 'vbp-section vbp-videos-' + attr.numberOfVideos + ' vbp-width-' + attr.videoWidth,
                style: { backgroundColor: attr.bgColour, padding: '40px 0' }
            } );

            function v1Change( vals ) {
                var u = {};
                if ( vals.wallpaperUrl !== undefined ) u.v1WallpaperUrl = vals.wallpaperUrl;
                if ( vals.wallpaperId  !== undefined ) u.v1WallpaperId  = vals.wallpaperId;
                if ( vals.embedUrl     !== undefined ) u.v1EmbedUrl     = vals.embedUrl;
                if ( vals.desc         !== undefined ) u.v1Desc         = vals.desc;
                set( u );
            }
            function v2Change( vals ) {
                var u = {};
                if ( vals.wallpaperUrl !== undefined ) u.v2WallpaperUrl = vals.wallpaperUrl;
                if ( vals.wallpaperId  !== undefined ) u.v2WallpaperId  = vals.wallpaperId;
                if ( vals.embedUrl     !== undefined ) u.v2EmbedUrl     = vals.embedUrl;
                if ( vals.desc         !== undefined ) u.v2Desc         = vals.desc;
                set( u );
            }

            return el( Fragment, {},

                // ── Sidebar ───────────────────────────────────────────────
                el( InspectorControls, {},

                    el( PanelBody, { title: __( 'Layout' ), initialOpen: true },
                        el( SelectControl, {
                            label: __( 'Number of videos' ),
                            value: attr.numberOfVideos,
                            options: [
                                { label: __( 'One video'  ), value: 'one' },
                                { label: __( 'Two videos' ), value: 'two' },
                            ],
                            onChange: function ( v ) { set( { numberOfVideos: v } ); }
                        } ),
                        el( SelectControl, {
                            label: __( 'Video width' ),
                            value: attr.videoWidth,
                            options: [
                                { label: __( 'Small  — 480px' ), value: 'small'  },
                                { label: __( 'Medium — 700px' ), value: 'medium' },
                                { label: __( 'Large  — 960px' ), value: 'large'  },
                                { label: __( 'Full width'      ), value: 'full'  },
                            ],
                            onChange: function ( v ) { set( { videoWidth: v } ); }
                        } )
                    ),

                    el( PanelBody, { title: __( 'Background colour' ), initialOpen: false },
                        el( ColorPicker, {
                            color: attr.bgColour,
                            onChangeComplete: function ( val ) { set( { bgColour: val.hex } ); },
                            disableAlpha: true
                        } )
                    ),

                    el( VideoPanel, {
                        label: __( 'Video 1' ),
                        wallpaperUrl: attr.v1WallpaperUrl,
                        wallpaperId:  attr.v1WallpaperId,
                        embedUrl:     attr.v1EmbedUrl,
                        desc:         attr.v1Desc,
                        onChange:     v1Change
                    } ),

                    attr.numberOfVideos === 'two'
                        ? el( VideoPanel, {
                            label: __( 'Video 2' ),
                            wallpaperUrl: attr.v2WallpaperUrl,
                            wallpaperId:  attr.v2WallpaperId,
                            embedUrl:     attr.v2EmbedUrl,
                            desc:         attr.v2Desc,
                            onChange:     v2Change
                          } )
                        : null
                ),

                // ── Canvas preview ────────────────────────────────────────
                el( 'section', blockProps,
                    el( 'div', { className: 'vbp-container' },
                        el( 'div', { className: 'vbp-grid vbp-count-' + attr.numberOfVideos },
                            el( VideoCard, { wallpaperUrl: attr.v1WallpaperUrl, desc: attr.v1Desc, index: 1 } ),
                            attr.numberOfVideos === 'two'
                                ? el( VideoCard, { wallpaperUrl: attr.v2WallpaperUrl, desc: attr.v2Desc, index: 2 } )
                                : null
                        ),
                        ! attr.v1EmbedUrl
                            ? el( 'p', { style: { textAlign: 'center', color: '#999', fontSize: 13, marginTop: 12 } },
                                __( '← Add a video URL in the block settings panel' ) )
                            : null
                    )
                )
            );
        },

        // Dynamic block — PHP renders the front-end
        save: function () { return null; }
    } );

})();

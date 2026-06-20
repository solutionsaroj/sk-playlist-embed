<?php
/**
 * Shortcode handler for [sk_youtube].
 *
 * @package SK_Playlist_Embed
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Registers and renders the [sk_youtube] shortcode.
 */
class SYEP_Shortcode {

    private static $instance_count = 0;

    /**
     * Register the shortcode.
     */
    public function register() {
        add_shortcode( 'sk_youtube', array( $this, 'render_shortcode' ) );
    }

    /**
     * Shortcode callback.
     *
     * @param array  $atts    Shortcode attributes.
     * @param string $content Enclosed content.
     * @return string
     */
    public function render_shortcode( $atts, $content = '' ) {
        $atts = shortcode_atts( array(
            'type'        => '',
            'id'          => '',
            'source'      => '',
            'layout'      => 'grid',
            'columns'     => get_option( 'syep_default_columns', 5 ),
            'max'         => get_option( 'syep_max_results', 12 ),
            'thumbnail'   => get_option( 'syep_thumbnail_size', 'medium' ),
            'title'       => 'yes',
            'description' => 'yes',
            'show_count'  => 'yes',
            'paginate'    => 'no',
            'per_page'    => 12,
        ), $atts, 'sk_youtube' );

        if ( ! empty( $atts['source'] ) ) {
            $saved = get_option( 'syep_saved_sources', array() );
            foreach ( $saved as $s ) {
                if ( $s['name'] === $atts['source'] ) {
                    $atts['type'] = $s['type'];
                    $atts['id']   = $s['id'];
                    break;
                }
            }
        }

        $type      = sanitize_text_field( $atts['type'] );
        $id        = sanitize_text_field( $atts['id'] );
        $layout    = sanitize_text_field( $atts['layout'] );
        $columns   = absint( $atts['columns'] );
        $max       = absint( $atts['max'] );
        $thumbnail = sanitize_text_field( $atts['thumbnail'] );
        $title     = sanitize_text_field( $atts['title'] );
        $desc      = sanitize_text_field( $atts['description'] );
        $show_count = sanitize_text_field( $atts['show_count'] );
        $paginate  = sanitize_text_field( $atts['paginate'] );
        $per_page  = absint( $atts['per_page'] );

        if ( empty( $type ) || empty( $id ) ) {
            return '<p>' . esc_html__( 'SK Playlist Embed: type and id attributes are required.', 'sk-playlist-embed' ) . '</p>';
        }

        $api     = new SYEP_API();
        $videos  = array();

        if ( 'channel' === $type ) {
            $videos = $api->get_channel_videos( $id, $max );
        } elseif ( 'playlist' === $type ) {
            $videos = $api->get_playlist_videos( $id, $max );
        }

        if ( empty( $videos ) ) {
            return '<p>' . esc_html__( 'No videos found.', 'sk-playlist-embed' ) . '</p>';
        }

        return $this->render_videos( $videos, array(
            'layout'      => $layout,
            'columns'     => $columns,
            'thumbnail'   => $thumbnail,
            'title'       => $title,
            'description' => $desc,
            'show_count'  => $show_count,
            'paginate'    => $paginate,
            'per_page'    => $per_page,
        ) );
    }

    /**
     * Render video items as HTML.
     *
     * @param array $videos Array of video data.
     * @param array $args   Display arguments.
     * @return string
     */
    public function render_videos( $videos, $args = array() ) {
        $defaults = array(
            'layout'      => 'grid',
            'columns'     => 5,
            'thumbnail'   => 'medium',
            'title'       => 'yes',
            'description' => 'yes',
            'show_count'  => 'yes',
            'paginate'    => 'no',
            'per_page'    => 12,
        );

        $args = wp_parse_args( $args, $defaults );

        $layout    = sanitize_text_field( $args['layout'] );
        $columns   = absint( $args['columns'] );
        $thumb     = sanitize_text_field( $args['thumbnail'] );
        $show_title = sanitize_text_field( $args['title'] );
        $show_desc = sanitize_text_field( $args['description'] );
        $show_cnt  = sanitize_text_field( $args['show_count'] );
        $paginate  = sanitize_text_field( $args['paginate'] );
        $per_page  = max( 1, absint( $args['per_page'] ) );

        $columns = min( max( $columns, 1 ), 5 );

        self::$instance_count++;
        $instance_id = 'syep-' . self::$instance_count;

        $container_class = 'syep-wrapper syep-layout-' . esc_attr( $layout );
        $page_class = 'syep-page';
        if ( 'grid' === $layout ) {
            $page_class .= ' syep-grid syep-cols-' . esc_attr( $columns );
        }

        $total    = count( $videos );
        $total_pages = 'yes' === $paginate ? ceil( $total / $per_page ) : 1;

        $output = '<div id="' . esc_attr( $instance_id ) . '" class="' . esc_attr( $container_class ) . '" data-total-pages="' . esc_attr( $total_pages ) . '">';

        $global_count = 0;
        for ( $p = 1; $p <= $total_pages; $p++ ) {
            $page_style = $p > 1 ? ' style="display:none;"' : '';
            $output .= '<div class="' . esc_attr( $page_class ) . '" data-page="' . esc_attr( $p ) . '"' . $page_style . '>';

            $offset = ( $p - 1 ) * $per_page;
            $page_videos = array_slice( $videos, $offset, $per_page );

            foreach ( $page_videos as $video ) {
                $global_count++;
                $thumb_url = isset( $video['thumbnail'][ $thumb ] ) ? $video['thumbnail'][ $thumb ] : $video['thumbnail']['medium'];
                $title_text = isset( $video['title'] ) ? $video['title'] : '';
                $desc_text  = isset( $video['description'] ) ? $video['description'] : '';
                $embed_url  = isset( $video['embed_url'] ) ? $video['embed_url'] : '';
                $video_id   = isset( $video['id'] ) ? $video['id'] : '';

                $output .= '<div class="syep-card" data-video-id="' . esc_attr( $video_id ) . '" data-embed="' . esc_url( $embed_url ) . '">';

                $output .= '<div class="syep-card__thumbnail">';
                $output .= '<img src="' . esc_url( $thumb_url ) . '" alt="' . esc_attr( $title_text ) . '" loading="lazy">';
                $output .= '</div>';

                if ( 'yes' === $show_title || 'yes' === $show_desc || 'yes' === $show_cnt ) {
                    $output .= '<div class="syep-card__body">';

                    if ( 'yes' === $show_cnt ) {
                        $output .= '<span class="syep-card__count">' . esc_html( $global_count ) . '.</span>';
                    }

                    if ( 'yes' === $show_title ) {
                        $output .= '<h3 class="syep-card__title">' . esc_html( $title_text ) . '</h3>';
                    }

                    if ( 'yes' === $show_desc ) {
                        $excerpt = wp_trim_words( $desc_text, 20, '&hellip;' );
                        $output .= '<p class="syep-card__description">' . esc_html( $excerpt ) . '</p>';
                    }

                    $output .= '</div>';
                }

                $output .= '</div>';
            }

            $output .= '</div>';
        }

        $output .= '</div>';

        if ( $total_pages > 1 && 'yes' === $paginate ) {
            $output .= '<div class="syep-pagination" data-instance="' . esc_attr( $instance_id ) . '">';
            $output .= '<button type="button" class="syep-page-btn syep-prev-page" data-page="1" disabled>&larr; ' . esc_html__( 'Previous', 'sk-playlist-embed' ) . '</button>';
            for ( $p = 1; $p <= $total_pages; $p++ ) {
                $active = 1 === $p ? ' class="syep-page-num active" aria-current="page"' : ' class="syep-page-num"';
                $output .= '<button type="button"' . $active . ' data-page="' . esc_attr( $p ) . '">' . esc_html( $p ) . '</button>';
            }
            $next_disabled = $total_pages <= 1 ? ' disabled' : '';
            $output .= '<button type="button" class="syep-page-btn syep-next-page" data-page="' . esc_attr( min( 2, $total_pages ) ) . '"' . $next_disabled . '>' . esc_html__( 'Next', 'sk-playlist-embed' ) . ' &rarr;</button>';
            $output .= '</div>';
        }

        return $output;
    }
}

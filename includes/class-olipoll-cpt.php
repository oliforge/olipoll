<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class OliPoll_CPT {
    const POST_TYPE = 'olipoll';

    public static function init() {
        add_action( 'init', array( __CLASS__, 'register_post_type' ) );
        add_action( 'init', array( __CLASS__, 'register_meta' ) );
        add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( __CLASS__, 'columns' ), 100 );
        add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'column_content' ), 100, 2 );
        add_filter( 'manage_edit-' . self::POST_TYPE . '_sortable_columns', array( __CLASS__, 'sortable_columns' ) );
    }

    public static function sortable_columns( $columns ) {
        $columns['olipoll_total']      = 'olipoll_total';
        $columns['olipoll_start_date'] = 'olipoll_start_date';
        $columns['olipoll_end_date']   = 'olipoll_end_date';
        return $columns;
    }

    public static function register_post_type() {
        $labels = array(
            'name'               => __( 'Votes', 'olipoll' ),
            'singular_name'      => __( 'Vote', 'olipoll' ),
            'add_new'            => __( 'Add Vote', 'olipoll' ),
            'add_new_item'       => __( 'Add New Vote', 'olipoll' ),
            'edit_item'          => __( 'Edit Vote', 'olipoll' ),
            'new_item'           => __( 'New Vote', 'olipoll' ),
            'view_item'          => __( 'View Vote', 'olipoll' ),
            'search_items'       => __( 'Search Votes', 'olipoll' ),
            'not_found'          => __( 'No votes found', 'olipoll' ),
            'not_found_in_trash' => __( 'No votes found in Trash', 'olipoll' ),
            'all_items'          => __( 'All Votes', 'olipoll' ),
            'menu_name'          => __( 'Votes', 'olipoll' ),
        );

        register_post_type(
            self::POST_TYPE,
            array(
                'labels'            => $labels,
                'public'            => false,
                'show_ui'           => true,
                'show_in_menu'      => true,
                'show_in_rest'      => true,
                'supports'          => array( 'title' ),
                'menu_position'     => 26,
                'menu_icon'         => 'dashicons-chart-bar',
                'has_archive'       => false,
                'rewrite'           => false,
                'map_meta_cap'      => true,
            )
        );
    }

    public static function register_meta() {
        register_post_meta(
            self::POST_TYPE,
            '_olipoll_data',
            array(
                'single'            => true,
                'type'              => 'object',
                'show_in_rest'      => array(
                    'schema' => array(
                        'type'       => 'object',
                        'properties' => array(),
                    ),
                ),
                'sanitize_callback' => array( 'OliPoll_Util', 'sanitize_poll_data' ),
                'auth_callback'     => function() {
                    return current_user_can( 'edit_posts' );
                },
            )
        );
    }

    public static function columns( $columns ) {
        $new = array();
        foreach ( $columns as $key => $label ) {
            $new[ $key ] = $label;
            if ( 'title' === $key ) {
                $new['olipoll_question']      = __( 'Question', 'olipoll' );
                $new['olipoll_answers_count'] = __( 'Polls', 'olipoll' );
                $new['olipoll_total']         = __( 'Votes', 'olipoll' );
                $new['olipoll_shortcode']     = __( 'Shortcode', 'olipoll' );
                $new['olipoll_start_date']    = __( 'Start date', 'olipoll' );
                $new['olipoll_end_date']      = __( 'End date', 'olipoll' );
            }
        }
        return $new;
    }

    public static function column_content( $column, $post_id ) {
        $data = OliPoll_Util::get_poll_data( $post_id );
        switch ( $column ) {
            case 'olipoll_question':
                $question = ! empty( $data['question'] ) ? $data['question'] : '';
                if ( empty( $question ) ) {
                    $post = get_post( $post_id );
                    $question = $post ? $post->post_title : '';
                }
                echo esc_html( $question ?: '—' );
                break;
            case 'olipoll_answers_count':
                echo esc_html( (string) ( is_array( $data['answers'] ) ? count( $data['answers'] ) : 0 ) );
                break;
            case 'olipoll_total':
                $results = OliPoll_Util::get_results( $post_id, $data );
                $votes_per_answer = wp_list_pluck( $results['items'], 'votes' );
                $total = absint( $results['total'] );
                echo esc_html( ! empty( $votes_per_answer ) ? implode( ' / ', array_map( 'absint', $votes_per_answer ) ) . ' : ' . $total : (string) $total );
                break;
            case 'olipoll_shortcode':
                $shortcode = '[olipoll id="' . $data['shortcode_id'] . '"]';
                printf( '<code>%s</code> <button type="button" class="button button-small olipoll-copy-btn" title="%s" data-olipoll-copy-shortcode="%s" style="border:none;background:none;box-shadow:none;padding:0 4px;position:relative;top:-5px;"><img src="%s" alt="%s" width="16" height="16" style="vertical-align:middle;pointer-events:none;" /></button>', esc_html( $shortcode ), esc_attr__( 'Copy shortcode', 'olipoll' ), esc_attr( $shortcode ), esc_url( OLIPOLL_URL . 'src/icon-copy.png' ), esc_attr__( 'Copy', 'olipoll' ) );
                break;
            case 'olipoll_start_date':
                echo esc_html( ! empty( $data['start_date'] ) ? $data['start_date'] : '—' );
                break;
            case 'olipoll_end_date':
                echo esc_html( ! empty( $data['end_date'] ) ? $data['end_date'] : '—' );
                break;
        }
    }
}

<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class OliPoll_Admin {
    public static function init() {
        add_action( 'add_meta_boxes', array( __CLASS__, 'register_meta_box' ) );
        add_action( 'save_post_' . OliPoll_CPT::POST_TYPE, array( __CLASS__, 'save_meta' ), 10, 2 );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
        add_action( 'admin_menu', array( __CLASS__, 'register_settings_page' ) );
        add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
        add_action( 'admin_post_olipoll_reset_votes', array( __CLASS__, 'handle_reset_votes' ) );
        add_action( 'admin_post_olipoll_recount_votes', array( __CLASS__, 'handle_recount_votes' ) );
        add_action( 'admin_post_olipoll_export_votes', array( __CLASS__, 'handle_export_votes' ) );
    }


    public static function register_settings_page() {
        add_submenu_page(
            'edit.php?post_type=' . OliPoll_CPT::POST_TYPE,
            __( 'OliPoll Settings', 'olipoll' ),
            __( 'Settings', 'olipoll' ),
            'manage_options',
            'olipoll-settings',
            array( __CLASS__, 'render_settings_page' )
        );
    }

    public static function register_settings() {
        register_setting(
            'olipoll_settings',
            'olipoll_delete_data_on_uninstall',
            array(
                'type'              => 'string',
                'sanitize_callback' => array( __CLASS__, 'sanitize_yes_no' ),
                'default'           => 'no',
            )
        );

        add_settings_section(
            'olipoll_data_section',
            __( 'Data retention', 'olipoll' ),
            function() {
                echo '<p>' . esc_html__( 'Control what happens to OliPoll data when the plugin is deleted from WordPress.', 'olipoll' ) . '</p>';
            },
            'olipoll-settings'
        );

        add_settings_field(
            'olipoll_delete_data_on_uninstall',
            __( 'Delete data on uninstall', 'olipoll' ),
            array( __CLASS__, 'render_delete_data_field' ),
            'olipoll-settings',
            'olipoll_data_section'
        );
    }

    public static function sanitize_yes_no( $value ) {
        return 'yes' === $value ? 'yes' : 'no';
    }

    public static function render_delete_data_field() {
        $value = get_option( 'olipoll_delete_data_on_uninstall', 'no' );
        ?>
        <label>
            <input type="checkbox" name="olipoll_delete_data_on_uninstall" value="yes" <?php checked( $value, 'yes' ); ?> />
            <?php esc_html_e( 'Delete all OliPoll polls, vote tables, counters and plugin options when uninstalling the plugin.', 'olipoll' ); ?>
        </label>
        <p class="description">
            <?php esc_html_e( 'Disabled by default. Keep this unchecked if you want to preserve poll data when deleting/reinstalling the plugin.', 'olipoll' ); ?>
        </p>
        <?php
    }

    public static function render_settings_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You are not allowed to manage OliPoll settings.', 'olipoll' ) );
        }
        ?>
        <div class="wrap">
            <div style="display: flex; align-items: center; margin-bottom: 20px;">
                <img src="<?php echo esc_url( OLIPOLL_URL . 'src/OliForge_logo.png' ); ?>" alt="<?php esc_attr_e( 'OliPoll', 'olipoll' ); ?>" width="64" height="64" style="vertical-align:middle;margin-right:8px;" />
                <h1 style="color:black; font-weight: bolder"><?php esc_html_e( 'OliForge Plugins', 'olipoll' ); ?></h1>
            </div>
            <h1><?php esc_html_e( 'OliPoll Settings', 'olipoll' ); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields( 'olipoll_settings' );
                do_settings_sections( 'olipoll-settings' );
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }

    public static function register_meta_box() {
        add_meta_box(
            'olipoll_builder',
            __( 'Voter Builder', 'olipoll' ),
            array( __CLASS__, 'render_builder_meta_box' ),
            OliPoll_CPT::POST_TYPE,
            'normal',
            'high'
        );

        add_meta_box(
            'olipoll_live_preview',
            __( 'Live Preview', 'olipoll' ),
            array( __CLASS__, 'render_preview_meta_box' ),
            OliPoll_CPT::POST_TYPE,
            'normal',
            'default'
        );

        add_meta_box(
            'olipoll_shortcode',
            __( 'Shortcode', 'olipoll' ),
            array( __CLASS__, 'render_shortcode_meta_box' ),
            OliPoll_CPT::POST_TYPE,
            'normal',
            'low'
        );
    }

    public static function render_builder_meta_box( $post ) {
        wp_nonce_field( 'olipoll_save_meta', 'olipoll_nonce' );
        $data = OliPoll_Util::get_poll_data( $post->ID );
        echo '<div id="olipoll-admin-root"></div>';
        echo '<textarea name="olipoll_data" id="olipoll-data-field" style="display:none;">' . esc_textarea( wp_json_encode( $data ) ) . '</textarea>';
    }

    public static function render_preview_meta_box() {
        echo '<div id="olipoll-preview-root"></div>';
    }

    public static function render_shortcode_meta_box( $post ) {
        self::render_tools( $post );
    }


    private static function render_tools( $post ) {
        if ( ! $post || empty( $post->ID ) ) {
            return;
        }

        $post_id = absint( $post->ID );
        $data    = OliPoll_Util::get_poll_data( $post_id );

        if ( ! empty( $data['shortcode_id'] ) ) {
            $shortcode = '[olipoll id="' . esc_attr( $data['shortcode_id'] ) . '"]';
            echo '<div class="olipoll-shortcode-box">';
            printf(
                '<code>%s</code> <button type="button" class="button button-small olipoll-copy-btn" title="%s" data-olipoll-copy-shortcode="%s" style="border:none;background:none;box-shadow:none;padding:0 4px;position:relative;top:-5px;"><img src="%s" alt="%s" width="16" height="16" style="vertical-align:middle;pointer-events:none;" /></button>',
                esc_html( $shortcode ),
                esc_attr__( 'Copy shortcode', 'olipoll' ),
                esc_attr( $shortcode ),
                esc_url( OLIPOLL_URL . 'src/icon-copy.png' ),
                esc_attr__( 'Copy', 'olipoll' )
            );
            echo '</div>';
        }

        $reset_url = wp_nonce_url( admin_url( 'admin-post.php?action=olipoll_reset_votes&poll_id=' . $post_id ), 'olipoll_reset_votes_' . $post_id );
        $recount_url = wp_nonce_url( admin_url( 'admin-post.php?action=olipoll_recount_votes&poll_id=' . $post_id ), 'olipoll_recount_votes_' . $post_id );
        $export_url = wp_nonce_url( admin_url( 'admin-post.php?action=olipoll_export_votes&poll_id=' . $post_id ), 'olipoll_export_votes_' . $post_id );

        echo '<div class="olipoll-admin-tools">';
        echo '<h3>' . esc_html__( 'Vote tools', 'olipoll' ) . '</h3>';
        echo '<p>' . esc_html__( 'Use these tools after saving the poll. Reset removes all vote rows and counters. Recount rebuilds counters from vote rows. Export downloads a CSV file.', 'olipoll' ) . '</p>';
        echo '<a class="button" href="' . esc_url( $export_url ) . '">' . esc_html__( 'Export CSV', 'olipoll' ) . '</a> ';
        echo '<a class="button" href="' . esc_url( $recount_url ) . '">' . esc_html__( 'Recount results', 'olipoll' ) . '</a> ';
        echo '<a class="button button-link-delete" onclick="return confirm(\'' . esc_js( __( 'Reset all votes for this poll?', 'olipoll' ) ) . '\');" href="' . esc_url( $reset_url ) . '">' . esc_html__( 'Reset votes', 'olipoll' ) . '</a>';
        echo '</div>';
    }

    private static function get_admin_poll_id() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce is verified by check_admin_referer() in every caller before this value is used.
        $poll_id = isset( $_GET['poll_id'] ) ? absint( $_GET['poll_id'] ) : 0;
        if ( ! $poll_id || OliPoll_CPT::POST_TYPE !== get_post_type( $poll_id ) || ! current_user_can( 'edit_post', $poll_id ) ) {
            wp_die( esc_html__( 'You are not allowed to manage this poll.', 'olipoll' ) );
        }
        return $poll_id;
    }

    public static function handle_reset_votes() {
        $poll_id = self::get_admin_poll_id();
        check_admin_referer( 'olipoll_reset_votes_' . $poll_id );
        OliPoll_DB::reset_poll( $poll_id );
        wp_safe_redirect( add_query_arg( 'olipoll_notice', 'reset', get_edit_post_link( $poll_id, 'raw' ) ) );
        exit;
    }

    public static function handle_recount_votes() {
        $poll_id = self::get_admin_poll_id();
        check_admin_referer( 'olipoll_recount_votes_' . $poll_id );
        OliPoll_DB::recount_poll( $poll_id );
        wp_safe_redirect( add_query_arg( 'olipoll_notice', 'recount', get_edit_post_link( $poll_id, 'raw' ) ) );
        exit;
    }

    public static function handle_export_votes() {
        $poll_id = self::get_admin_poll_id();
        check_admin_referer( 'olipoll_export_votes_' . $poll_id );

        $data = OliPoll_Util::get_poll_data( $poll_id );
        $answer_labels = array();
        foreach ( $data['answers'] as $answer ) {
            $answer_labels[ sanitize_key( $answer['id'] ) ] = sanitize_text_field( $answer['text'] );
        }

        nocache_headers();
        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="olipoll-' . $poll_id . '-votes.csv"' );

        $out = fopen( 'php://output', 'w' );
        fputcsv( $out, array( 'id', 'poll_id', 'answer_id', 'answer_text', 'user_id', 'voter_key', 'ip_hash', 'user_agent_hash', 'created_at' ) );

        foreach ( OliPoll_DB::get_vote_rows( $poll_id ) as $row ) {
            fputcsv(
                $out,
                array(
                    $row['id'],
                    $row['poll_id'],
                    self::csv_cell( $row['answer_id'] ),
                    self::csv_cell( $answer_labels[ $row['answer_id'] ] ?? '' ),
                    $row['user_id'],
                    self::csv_cell( $row['voter_key'] ),
                    self::csv_cell( $row['ip_hash'] ),
                    self::csv_cell( $row['user_agent_hash'] ),
                    self::csv_cell( $row['created_at'] ),
                )
            );
        }

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- fclose() on php://output is not supported by WP_Filesystem; direct stream close is required here.
        fclose( $out );
        exit;
    }


    private static function csv_cell( $value ) {
        $value = (string) $value;
        if ( preg_match( '/^[=+@\-]/', $value ) ) {
            return "	" . $value;
        }
        return $value;
    }

    public static function save_meta( $post_id, $post ) {
        if ( ! isset( $_POST['olipoll_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['olipoll_nonce'] ) ), 'olipoll_save_meta' ) ) {
            return;
        }

        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }

        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        if ( OliPoll_CPT::POST_TYPE !== $post->post_type ) {
            return;
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- value is JSON; sanitizing before decode would corrupt it. OliPoll_Util::sanitize_poll_data() sanitizes all fields after json_decode().
        $raw = isset( $_POST['olipoll_data'] ) ? wp_unslash( $_POST['olipoll_data'] ) : '';
        $decoded = json_decode( $raw, true );
        $data = OliPoll_Util::sanitize_poll_data( $decoded );
        update_post_meta( $post_id, '_olipoll_data', $data );
        OliPoll_DB::ensure_answer_rows( $post_id, $data['answers'] );
    }

    public static function enqueue_assets( $hook ) {
        global $post_type;
        if ( 'edit.php' === $hook && OliPoll_CPT::POST_TYPE === $post_type ) {
            $asset = OliPoll_Util::get_build_asset( 'admin-list' );
            wp_enqueue_script( 'olipoll-admin-list', OliPoll_Util::get_build_url( 'admin-list.js' ), $asset['dependencies'], $asset['version'], true );
            return;
        }

        if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || OliPoll_CPT::POST_TYPE !== $post_type ) {
            return;
        }

        $list_asset = OliPoll_Util::get_build_asset( 'admin-list' );
        wp_enqueue_script( 'olipoll-admin-list', OliPoll_Util::get_build_url( 'admin-list.js' ), $list_asset['dependencies'], $list_asset['version'], true );

        wp_enqueue_style(
            'olipoll-admin',
            OliPoll_Util::get_build_url( 'style-admin-editor.css' ),
            array(),
            OLIPOLL_VERSION
        );

        $asset = OliPoll_Util::get_build_asset( 'admin-editor' );
        $deps  = array_unique( array_merge( $asset['dependencies'], array( 'wp-element', 'wp-components' ) ) );
        wp_enqueue_script(
            'olipoll-admin',
            OliPoll_Util::get_build_url( 'admin-editor.js' ),
            $deps,
            $asset['version'],
            true
        );

        $post_id = get_the_ID();
        wp_localize_script(
            'olipoll-admin',
            'OliPollAdmin',
            array(
                'data'     => OliPoll_Util::get_poll_data( $post_id ),
                'defaults' => OliPoll_Util::default_settings(),
                'labels'   => array(
                    'addAnswer' => __( 'Add answer', 'olipoll' ),
                    'remove'    => __( 'Remove', 'olipoll' ),
                    'setDefaults' => __( 'Set default labels', 'olipoll' ),
                    'confirmReset' => __( 'Are you sure you want to reset labels to defaults?', 'olipoll' ),
                    'livePreview'  => __( 'Live preview', 'olipoll' ),
                    'yourQuestion' => __( 'Your question', 'olipoll' ),
                    'content'      => __( 'Content', 'olipoll' ),
                    'answers'      => __( 'Answers', 'olipoll' ),
                    'labels'       => __( 'Labels', 'olipoll' ),
                    'container'    => __( 'Container', 'olipoll' ),
                    'qAndD'        => __( 'Question & description', 'olipoll' ),
                    'answersStyle' => __( 'Answers style', 'olipoll' ),
                    'buttonAndRes' => __( 'Button & results', 'olipoll' ),
                ),
            )
        );
    }
}

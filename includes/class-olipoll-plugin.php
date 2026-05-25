<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class OliPoll_Plugin {
    private static $instance = null;

    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    private function __construct() {
        $this->includes();
        $this->hooks();
        $this->load_textdomain();
    }

    private function includes() {
        require_once OLIPOLL_PATH . 'includes/class-olipoll-db.php';
        require_once OLIPOLL_PATH . 'includes/class-olipoll-util.php';
        require_once OLIPOLL_PATH . 'includes/class-olipoll-cpt.php';
        require_once OLIPOLL_PATH . 'includes/class-olipoll-admin.php';
        require_once OLIPOLL_PATH . 'includes/class-olipoll-shortcode.php';
        require_once OLIPOLL_PATH . 'includes/class-olipoll-rest.php';
        require_once OLIPOLL_PATH . 'includes/class-olipoll-block.php';
        require_once OLIPOLL_PATH . 'includes/class-olipoll-widget.php';
    }

    private function hooks() {
        register_activation_hook( OLIPOLL_FILE, array( $this, 'activate' ) );
        register_deactivation_hook( OLIPOLL_FILE, array( $this, 'deactivate' ) );
        add_action( 'plugins_loaded', array( 'OliPoll_DB', 'maybe_create_tables' ) );

        OliPoll_CPT::init();
        OliPoll_Admin::init();
        OliPoll_Shortcode::init();
        OliPoll_REST::init();
        OliPoll_Block::init();
        OliPoll_Widget::init();

        add_action( 'elementor/loaded', function() {
            add_action( 'elementor/widgets/register', function( $widgets_manager ) {
                require_once OLIPOLL_PATH . 'includes/class-olipoll-elementor-widget.php';
                $widgets_manager->register( new OliPoll_Elementor_Widget() );
            } );
        } );
    }

    private function load_textdomain() {
}

    public function activate() {
        OliPoll_CPT::register_post_type();
        OliPoll_DB::create_tables();
        OliPoll_DB::migrate_meta_votes_to_counts();
        flush_rewrite_rules();
    }

    public function deactivate() {
        flush_rewrite_rules();
    }
}

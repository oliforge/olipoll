<?php
/**
 * Plugin Name: OliPoll
 * Plugin URI:  https://github.com/oliforge/olipoll
 * Description: Lightweight polls plugin with Vote CPT, shortcode rendering, REST API voting, DB-backed results, hardened result visibility, CSV export, reset/recount tools, vote start/end dates, React admin editor, and Gutenberg dynamic block built with @wordpress/scripts, Elementor widget.
 * Version:           0.8.13
 * Author:Oleksandr Lilik
 * Text Domain: olipoll
 * Domain Path: /languages
 * Requires at least: 6.5
 * Tested up to: 7.0
 * Requires PHP: 7.4
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

const OLIPOLL_VERSION = '0.8.13';
const OLIPOLL_FILE = __FILE__;
define( 'OLIPOLL_PATH', plugin_dir_path( __FILE__ ) );
define( 'OLIPOLL_URL', plugin_dir_url( __FILE__ ) );

require_once OLIPOLL_PATH . 'includes/class-olipoll-plugin.php';

function olipoll() {
    return OliPoll_Plugin::instance();
}

olipoll();

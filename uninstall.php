<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

$olipoll_delete_data = get_option( 'olipoll_delete_data_on_uninstall', 'no' );

if ( 'yes' !== $olipoll_delete_data ) {
    return;
}

$olipoll_post_ids = get_posts(
    array(
        'post_type'      => 'olipoll',
        'posts_per_page' => -1,
        'post_status'    => 'any',
        'fields'         => 'ids',
    )
);

foreach ( $olipoll_post_ids as $olipoll_post_id ) {
    wp_delete_post( $olipoll_post_id, true );
}

delete_option( 'widget_olipoll_widget' );
delete_option( 'olipoll_delete_data_on_uninstall' );

global $wpdb;

$olipoll_tables = array(
    $wpdb->prefix . 'olipoll_votes',
    $wpdb->prefix . 'olipoll_vote_counts',
);

foreach ( $olipoll_tables as $olipoll_table ) {
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Required during uninstall to remove plugin-owned custom tables when the admin enabled data deletion.
    $wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $olipoll_table ) );
}

delete_option( 'olipoll_db_version' );

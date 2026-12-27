<?php

declare(strict_types=1);

defined('WP_UNINSTALL_PLUGIN') || exit;

// Remove all team member posts and their meta
$posts = get_posts([
    'post_type'      => 'team_member',
    'posts_per_page' => -1,
    'post_status'    => 'any',
    'fields'         => 'ids',
]);

foreach ($posts as $post_id) {
    wp_delete_post($post_id, true);
}

// Remove taxonomy terms
$terms = get_terms([
    'taxonomy'   => 'team_department',
    'hide_empty' => false,
    'fields'     => 'ids',
]);

if (!is_wp_error($terms)) {
    foreach ($terms as $term_id) {
        wp_delete_term($term_id, 'team_department');
    }
}

// Remove options
delete_option('team_members_per_row');
delete_option('team_member_gap');

// Remove the cached output
global $wpdb;
$wpdb->query(
    $wpdb->prepare(
        "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
        $wpdb->esc_like('_transient_team_members_cache') . '%',
        $wpdb->esc_like('_transient_timeout_team_members_cache') . '%'
    )
);
delete_option('team_members_cache_version');
delete_option('team_manager_version');

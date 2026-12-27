<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

final class TeamCache
{
    public static function init(): void
    {
        add_action('save_post_team_member', [self::class, 'clearAll']);
        add_action('deleted_post', [self::class, 'clearOnDelete']);
        add_action('edit_term', [self::class, 'clearAll']);
        add_action('delete_term', [self::class, 'clearAll']);
        add_action('update_option_team_members_per_row', [self::class, 'clearAll']);
        add_action('update_option_team_member_gap', [self::class, 'clearAll']);
    }

    /**
     * Cached output is keyed by a version number, and clearing bumps it.
     * Deleting the rows from wp_options alone did nothing on sites with a
     * persistent object cache (Redis, Memcached), where transients do not
     * live in that table, so the team list stayed stale for a day.
     */
    private static function version(): int
    {
        return (int) get_option('team_members_cache_version', 1);
    }

    public static function clearAll(): void
    {
        global $wpdb;

        update_option('team_members_cache_version', self::version() + 1, true);

        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
                $wpdb->esc_like('_transient_' . TEAM_CACHE_KEY) . '%'
            )
        );
    }

    public static function clearOnDelete(int $post_id): void
    {
        if (get_post_type($post_id) === 'team_member') {
            self::clearAll();
        }
    }

    public static function get(string $key = ''): mixed
    {
        return get_transient(TEAM_CACHE_KEY . '_v' . self::version() . $key);
    }

    public static function set(string $content, string $key = ''): void
    {
        set_transient(TEAM_CACHE_KEY . '_v' . self::version() . $key, $content, DAY_IN_SECONDS);
    }
}

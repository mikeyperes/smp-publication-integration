<?php
/** SMP Publication's release identity shared by legacy and namespaced consumers. */
namespace smp_publication_integration\Support;

/** Keep the existing configuration properties available to every integration. */
final class PluginMetadata {
    public const VERSION = '2.14.0';
    public static string $plugin_name = 'SMP Publication Integration';
    public static string $plugin_slug = 'smp-publication-integration';
    public static string $plugin_folder_name = 'smp-publication-integration';
    public static string $plugin_file = 'smp-publication-integration.php';
    public static string $settings_page_name = 'SMP Publication Integration';
    public static string $settings_page_capability = 'manage_options';
    public static string $settings_page_slug = 'smp-publication-integration';
    public static string $settings_page_display_title = 'SMP Publication Integration';
    public static string $github_repo = 'mikeyperes/smp-publication-integration';
    public static string $github_branch = 'main';

    /** Return the canonical entry point even though metadata lives under src. */
    public static function plugin_basename(): string {
        return plugin_basename( dirname( __DIR__, 2 ) . '/' . self::$plugin_file );
    }
}

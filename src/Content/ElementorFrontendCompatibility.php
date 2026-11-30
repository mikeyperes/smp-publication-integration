<?php

namespace smp_publication_integration\Content;

use smp_publication_integration\Support\RuntimeContext;
use smp_publication_integration\Support\Settings;

if ( ! defined( "ABSPATH" ) ) {
    exit;
}

/** Applies publication compatibility policies to Elementor article widgets. */
final class ElementorFrontendCompatibility {
    /** Registers compatibility styles and the article contents render policy. */
    public function register(): void {
        add_action( "wp_head", [ $this, "print_styles" ], 33 );
        add_filter( "elementor/frontend/widget/should_render", [ $this, "should_render_table_of_contents" ], 10, 2 );
        add_filter( "elementor/element/is_dynamic_content", [ $this, "keep_native_contents_dynamic" ], 10, 2 );
    }

    /** Keeps native Contents widgets responsive to the current article's policy. */
    public function keep_native_contents_dynamic( bool $is_dynamic, array $element ): bool {
        // Summary: Resolve native Contents visibility per article request.
        // Issue: Elementor can cache a static widget across changes to the article switch.
        // Solution: Use Elementor's dynamic-content filter so its document cache stores a render placeholder.
        return $is_dynamic || 'table-of-contents' === ( $element['widgetType'] ?? '' );
    }

    /** Suppresses a disabled article contents widget before Elementor prints its wrapper. */
    public function should_render_table_of_contents( bool $should_render, \Elementor\Widget_Base $widget ): bool {
        if ( ! $should_render || ! RuntimeContext::is_public_dom_context() ) {
            return $should_render;
        }

        // Summary: Apply the article contents policy to Elementor's widget output.
        // Issue: Elementor emits a wrapper even when the Contents shortcode returns an empty string.
        // Solution: Use Elementor's render filter for feature-only widgets and respect an explicit shortcode post ID.
        if ( 'table-of-contents' === $widget->get_name() ) {
            $post_id = get_queried_object_id();
            if ( is_singular() && in_array( get_post_type( $post_id ), ArticleFeatures::article_types(), true ) ) {
                return ArticleFeatures::enabled( 'table_of_contents', $post_id );
            }
        }

        if ( 'shortcode' !== $widget->get_name() ) {
            return true;
        }

        $shortcode = trim( (string) $widget->get_settings_for_display( 'shortcode' ) );
        $pattern = get_shortcode_regex( [ TableOfContents::SHORTCODE ] );
        if ( ! preg_match( '/\A' . $pattern . '\z/s', $shortcode, $matches ) || '' !== $matches[1] || '' !== $matches[6] ) {
            return true;
        }

        $atts = shortcode_parse_atts( $matches[3] );
        return ArticleFeatures::enabled( 'table_of_contents', absint( $atts['post_id'] ?? 0 ) );
    }

    public function print_styles(): void {
        if ( ! RuntimeContext::is_public_dom_context() ) {
            return;
        }

        $css = self::navigation_css();
        if ( Settings::bool( "table_of_contents_enabled" ) && is_singular() && ! is_front_page() ) {
            $css .= self::table_of_contents_loading_css();
        }

        echo '<style id="smpi-elementor-frontend-compatibility-css">' . $css . '</style>';
    }

    public static function navigation_css(): string {
        return ".elementor-sticky__spacer{pointer-events:none!important;visibility:hidden!important}"
            . ".elementor-widget-nav-menu a>.sub-arrow~.sub-arrow{display:none!important}";
    }

    public static function table_of_contents_loading_css(): string {
        return ".elementor-widget-table-of-contents .elementor-toc__body{max-height:none!important;overflow:visible!important}"
            . ".elementor-widget-table-of-contents .elementor-toc__spinner-container{box-sizing:border-box;height:50px;min-height:50px;overflow:hidden;padding:8px 0;text-align:left}"
            . ".elementor-widget-table-of-contents .elementor-toc__spinner{display:none!important}"
            . ".elementor-widget-table-of-contents .elementor-toc__spinner-container:before{background:currentColor;border-radius:2px;box-shadow:0 14px 0 currentColor,0 28px 0 currentColor;content:\"\";display:block;height:5px;margin:2px 0;opacity:.12;width:78%}";
    }
}

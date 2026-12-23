<?php

namespace smp_publication_integration\Content;

use Hexa\PluginCore\ContentTypes\ContentTypeRegistry;
use Hexa\PluginCore\FieldStructures\AcfFieldGroupRegistry;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PublicationContentTypes {
    private static ?ContentTypeRegistry $content_types = null;
    private static ?AcfFieldGroupRegistry $acf_groups = null;

    public static function content_types(): ContentTypeRegistry {
        if ( self::$content_types instanceof ContentTypeRegistry ) {
            return self::$content_types;
        }

        self::$content_types = new ContentTypeRegistry(
            [
                'option_name'   => 'smpi_content_type_settings',
                'capability'    => 'manage_options',
                'ajax_action'   => 'smpi_save_content_type',
                'nonce_action'  => 'smpi_content_types',
                'nonce_field'   => 'nonce',
                'hook_priority' => 6,
            ]
        );

        // Summary: Retain a fallback only during a staggered Base Tools update.
        // Issue: Dropping the legacy registration first would break existing public article URLs.
        // Solution: Check Core's owner after plugin setup and before this registry runs at priority 6.
        // Test: knowledge-ownership.php
        add_action( 'init', [ self::class, 'legacy_knowledge_base' ], 5 );
        self::$content_types
            ->add( self::blog_type( 'resources', 'Resource', 'Resources', 'resources', 'Guides, downloads, research, and other reusable publication resources.', 'dashicons-media-document', 25 ) );

        return self::$content_types;
    }

    /** Preserve saved legacy settings until an active owner claims this type. */
    public static function legacy_knowledge_base(): void {
        if ( ! ContentTypeRegistry::claimed( 'knowledge-base' ) && ! post_type_exists( 'knowledge-base' ) ) {
            self::content_types()->add( self::blog_type( 'knowledge-base', 'Knowledge Base Article', 'Knowledge Base', 'knowledge-base', 'Legacy article support until HWS Base Tools takes ownership.', 'dashicons-welcome-learn-more', 24 ) );
        }
    }

    public static function acf_groups(): AcfFieldGroupRegistry {
        if ( self::$acf_groups instanceof AcfFieldGroupRegistry ) {
            return self::$acf_groups;
        }

        self::$acf_groups = new AcfFieldGroupRegistry(
            [
                'option_name'   => 'smpi_acf_structure_settings',
                'capability'    => 'manage_options',
                'ajax_action'   => 'smpi_save_acf_structure',
                'nonce_action'  => 'smpi_acf_structures',
                'nonce_field'   => 'nonce',
                'hook_priority' => 7,
            ]
        );

        self::$acf_groups
            ->add(
                [
                    'id'              => 'publication-profile',
                    'label'           => 'Publication Profile Fields',
                    'description'     => 'Publication identity, policies, contact details, brand assets, and generated schema fields.',
                    'group_key'       => 'group_smpi_publication_profile',
                    'enabled_default' => true,
                    'definition'      => [ PublicationFields::class, 'publication_profile_group' ],
                    'location'        => 'SMP Publication settings',
                    'fields'          => [ 'Publication identity', 'Publication author', 'Brand assets', 'Editorial policies', 'Contact information', 'Schema metadata' ],

                ]
            )
            ->add(
                [
                    'id'              => 'post-summary',
                    'label'           => 'What to Know Fields',
                    'description'     => 'The "What to know" article summary field. Registered only while the What to know feature is on.',
                    'group_key'       => PublicationFields::POST_SUMMARY_GROUP_KEY,
                    'enabled_default' => true,
                    'definition'      => [ PublicationFields::class, 'post_summary_group' ],
                    'location'        => implode( ', ', self::article_post_types() ) . ' editors',
                    'fields'          => [ 'Post Summary' ],
                    'dependencies'    => [ 'What to know feature switch' ],
                ]
            )
            ->add(
                [
                    'id'              => 'post-faqs',
                    'label'           => 'FAQ Fields',
                    'description'     => 'Structured FAQ rows and the FAQ schema switch. Registered only while the FAQs feature is on.',
                    'group_key'       => PublicationFields::POST_FAQS_GROUP_KEY,
                    'enabled_default' => true,
                    'definition'      => [ PublicationFields::class, 'post_faqs_group' ],
                    'location'        => implode( ', ', self::article_post_types() ) . ' editors',
                    'fields'          => [ 'FAQ Schema', 'Structured FAQs' ],
                    'dependencies'    => [ 'FAQs feature switch' ],
                ]
            );

        return self::$acf_groups;
    }

    /** Both APIs intentionally return identical selected, registered public types. */
    public static function article_post_types(): array { return ArticleFeatures::article_types(); }
    public static function active_article_post_types(): array { return self::article_post_types(); }

    /** @return array<string,mixed> */
    private static function blog_type( string $key, string $singular, string $plural, string $slug, string $description, string $icon, int $position ): array {
        return [
            'id'              => $key,
            'owner'           => 'SMP Publication Integration',
            'description'     => $description,
            'enabled_default' => false,
            'post_type'       => [
                'key'          => $key,
                'singular'     => $singular,
                'plural'       => $plural,
                'rewrite_slug' => $slug,
                'args'         => [
                    'public'             => true,
                    'publicly_queryable' => true,
                    'show_ui'            => true,
                    'show_in_menu'       => true,
                    'show_in_nav_menus'  => true,
                    'show_in_admin_bar'  => true,
                    'show_in_rest'       => true,
                    'menu_position'      => $position,
                    'menu_icon'          => $icon,
                    'capability_type'    => 'post',
                    'hierarchical'       => false,
                    'supports'           => [ 'title', 'author', 'editor', 'excerpt', 'thumbnail', 'revisions', 'custom-fields' ],
                    'taxonomies'         => [ 'category', 'post_tag' ],
                    'has_archive'        => true,
                    'rewrite'            => [ 'with_front' => false ],
                    'query_var'          => true,
                    'delete_with_user'   => false,
                ],
            ],
        ];
    }
}

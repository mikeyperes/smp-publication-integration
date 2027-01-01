# What this plugin owns

A publication's website: its profile, authors, staff, article layout and standard pages.

- `namespace smp_publication_integration`: its own code.
- `namespace SMP\PublicationIntegration`: its own newer code.
- `smpi/v1`: its own REST address.
- `smpi_article_configuration`: its own article settings.

## How to call it

- Call `smp_publication_integration\Content\PublicationContentTypes`: the publication's content types.
- Call `smp_publication_integration\Support\PluginInventory`: which of our plugins the site runs.
- Call `smpi_article_feature_post_types`: the hook that gives another content type the article features.

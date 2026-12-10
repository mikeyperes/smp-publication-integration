<?php
// Run: wp eval-file tests/post-hygiene-slashed-links.php (on a site with the plugin active).
$in   = '<p>See <a href="https://example.com/a?b=1" target="_blank" rel="noopener" title="T">link</a></p>';
$data = ( new smp_publication_integration\Content\PostHygiene() )->sanitize_post_data(
    [ 'post_content' => wp_slash( $in ), 'post_type' => 'post' ],
    [ 'ID' => 0 ]
);
$out = wp_unslash( $data['post_content'] );
if ( false === strpos( $out, 'href="https://example.com/a?b=1"' ) || false !== strpos( $out, '&quot;' ) ) {
    echo "FAIL: $out\n"; exit( 1 );
}
echo "PASS: $out\n";

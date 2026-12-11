// JavaScript for featured column in main comic list
(function( $ ) {
    $(function() {
        if ( typeof ccFeatured === 'undefined' ) {
            return;
        }

        $( document ).on( 'click', '.cc-featured-toggle', function( event ) {
            event.preventDefault();

            var $button = $( this );
            var postId  = $button.data( 'post' );

            if ( ! postId ) {
                return;
            }

            $button.prop( 'disabled', true );

            $.post( ajaxurl, {
                action: 'cc_toggle_featured',
                nonce: ccFeatured.nonce,
                postId: postId,
                featured: $button.attr( 'aria-pressed' ) === 'true' ? '0' : '1'
            } ).done( function( response ) {
                if ( response && response.success ) {
                    var isFeatured = response.data && response.data.featured === 1;

                    $button.attr( 'aria-pressed', isFeatured ? 'true' : 'false' );
                    $button.data( 'featured', isFeatured ? 1 : 0 );
                    $button.find( '.dashicons' )
                        .removeClass( 'dashicons-star-filled dashicons-star-empty' )
                        .addClass( isFeatured ? 'dashicons-star-filled' : 'dashicons-star-empty' );
                } else {
                    window.alert( response && response.data && response.data.message ? response.data.message : ccFeatured.error );
                }
            } ).fail( function() {
                window.alert( ccFeatured.error );
            } ).always( function() {
                $button.prop( 'disabled', false );
            } );
        } );
    } );
})( jQuery );

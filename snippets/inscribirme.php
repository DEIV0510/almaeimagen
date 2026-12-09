<?php
/*
 * Snippet "Inscribirme: registro y carrito con el curso" (Code Snippets, global).
 * almaeimagen.com/inscribirme/ es el enlace de los botones «Inscribirme a la academia» de la portada
 * y el que se comparte por WhatsApp:
 * - Sin sesión: va al registro (usuario, correo y contraseña) y, al terminar, vuelve aquí ya con la sesión iniciada.
 * - Con sesión y sin el curso: agrega The Academy (producto 143) al carrito y abre el carrito, donde se escribe el código VIP.
 * - Si ya tiene el curso: la lleva al curso.
 */
add_action( 'template_redirect', function () {
	$ruta = trim( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
	if ( 'inscribirme' !== $ruta ) {
		return;
	}
	nocache_headers();
	do_action( 'litespeed_control_set_nocache', 'inscribirme' );
	$curso = get_permalink( 58 );

	if ( ! is_user_logged_in() ) {
		wp_safe_redirect( add_query_arg( 'redirect_to', rawurlencode( home_url( '/inscribirme/' ) ), wp_registration_url() ) );
		exit;
	}

	$uid = get_current_user_id();
	if ( function_exists( 'tutor_utils' ) && tutor_utils()->is_enrolled( 58, $uid ) ) {
		wp_safe_redirect( $curso );
		exit;
	}

	if ( function_exists( 'WC' ) && WC()->cart ) {
		if ( ! WC()->cart->find_product_in_cart( WC()->cart->generate_cart_id( 143 ) ) ) {
			WC()->cart->add_to_cart( 143 );
		}
		wp_safe_redirect( wc_get_cart_url() );
		exit;
	}

	wp_safe_redirect( $curso );
	exit;
}, 1 );

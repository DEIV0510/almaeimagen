<?php
/*
 * Snippet "Inscribirme: registro y carrito con el curso" (Code Snippets, global).
 * almaeimagen.com/inscribirme/ es el enlace de los botones «Inscribirme a la academia» de la portada
 * y el que se comparte por WhatsApp:
 * - Sin sesión: va al registro (usuario, correo y contraseña) y, al terminar, vuelve aquí ya con la sesión iniciada.
 * - Con sesión y sin el curso: agrega The Academy (producto 143) al carrito y abre el carrito, donde se escribe el código VIP.
 * - Si ya tiene el curso: la lleva al curso.
 * - ?plan=mentoria / ?plan=academia: deja en el carrito la mentoría con Leidy (producto 328, incluye la academia)
 *   o solo la academia. Lo usan las dos opciones del carrito (snippet "Mentoría con Leidy").
 */
add_action( 'template_redirect', function () {
	$ruta = trim( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
	if ( 'inscribirme' !== $ruta ) {
		return;
	}
	nocache_headers();
	do_action( 'litespeed_control_set_nocache', 'inscribirme' );
	$curso    = get_permalink( 58 );
	$mentoria = 328;
	$plan     = isset( $_GET['plan'] ) ? sanitize_key( wp_unslash( $_GET['plan'] ) ) : '';
	if ( 'mentoria' === $plan && ! ( function_exists( 'aei_mentoria_visible' ) && aei_mentoria_visible() ) ) {
		$plan = '';
	}
	if ( ! in_array( $plan, array( 'mentoria', 'academia' ), true ) ) {
		$plan = '';
	}
	$aqui = $plan ? add_query_arg( 'plan', $plan, home_url( '/inscribirme/' ) ) : home_url( '/inscribirme/' );

	if ( ! is_user_logged_in() ) {
		wp_safe_redirect( add_query_arg( 'redirect_to', rawurlencode( $aqui ), wp_registration_url() ) );
		exit;
	}

	$uid = get_current_user_id();
	if ( 'mentoria' !== $plan && function_exists( 'tutor_utils' ) && tutor_utils()->is_enrolled( 58, $uid ) ) {
		// Ya tiene la academia: si eligió «academia» en el carrito, quitar la mentoría y llevarla al curso
		if ( 'academia' === $plan && function_exists( 'WC' ) && WC()->cart ) {
			$k = WC()->cart->find_product_in_cart( WC()->cart->generate_cart_id( $mentoria ) );
			if ( $k ) {
				WC()->cart->remove_cart_item( $k );
			}
		}
		wp_safe_redirect( $curso );
		exit;
	}

	if ( function_exists( 'WC' ) && WC()->cart ) {
		$cart       = WC()->cart;
		$k_academia = $cart->find_product_in_cart( $cart->generate_cart_id( 143 ) );
		$k_mentoria = $cart->find_product_in_cart( $cart->generate_cart_id( $mentoria ) );
		if ( '' === $plan ) {
			$plan = $k_mentoria ? 'mentoria' : 'academia';
		}
		if ( 'mentoria' === $plan ) {
			if ( $k_academia ) {
				$cart->remove_cart_item( $k_academia );
			}
			if ( ! $k_mentoria ) {
				$cart->add_to_cart( $mentoria );
			}
		} else {
			if ( $k_mentoria ) {
				$cart->remove_cart_item( $k_mentoria );
			}
			if ( ! $k_academia ) {
				$cart->add_to_cart( 143 );
			}
		}
		wp_safe_redirect( wc_get_cart_url() );
		exit;
	}

	wp_safe_redirect( $curso );
	exit;
}, 1 );

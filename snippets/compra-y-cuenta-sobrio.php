<?php
/*
 * Snippet "Compra y cuenta: diseño sobrio" (Code Snippets, global). Reemplaza a "Mi cuenta Premium" (#22).
 * Carrito, finalizar compra, pedido recibido y Mi cuenta con el mismo lenguaje: fondo neutro, Cormorant en títulos,
 * Montserrat en texto, magenta solo de acento, esquinas rectas y líneas finas. Sin emojis ni frases de relleno.
 * - Mi cuenta: panel del curso (avance real de Tutor y botón para entrar) en lugar del bloque degradado.
 * - Pedido recibido: si el pedido trae The Academy y está pagado, aviso de acceso con botón al curso.
 */

if ( ! function_exists( 'aei_sobrio_pagina' ) ) {
	function aei_sobrio_pagina() {
		return function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() );
	}
}

add_filter( 'body_class', function ( $c ) {
	if ( aei_sobrio_pagina() ) {
		$c[] = 'aei-sobrio';
	}
	return $c;
} );

// Título del encabezado en "pedido recibido"
add_filter( 'the_title', function ( $title, $id = 0 ) {
	if ( ! is_admin() && function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-received' ) && (int) $id === (int) wc_get_page_id( 'checkout' ) ) {
		return 'Pedido recibido';
	}
	return $title;
}, 20, 2 );

add_filter( 'woocommerce_thankyou_order_received_text', function () {
	return 'Gracias. Tu pedido quedó registrado.';
} );

// Pedido recibido: acceso al curso
add_action( 'woocommerce_before_thankyou', function ( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! $order || ! $order->is_paid() ) {
		return;
	}
	$tiene = false;
	foreach ( $order->get_items() as $item ) {
		if ( 143 === (int) $item->get_product_id() ) {
			$tiene = true;
			break;
		}
	}
	if ( ! $tiene ) {
		return;
	}
	$nombre = trim( (string) $order->get_billing_first_name() );
	$curso  = get_permalink( 58 );
	?>
	<div class="aei-ty">
		<p class="aei-k">Pedido n.º <?php echo esc_html( $order->get_order_number() ); ?></p>
		<h2><?php echo $nombre ? esc_html( 'Gracias, ' . $nombre . '.' ) : 'Gracias.'; ?> Ya tienes acceso a The Academy.</h2>
		<p>Entra cuando quieras con tu correo y tu contraseña. Tu avance se guarda solo.</p>
		<a class="aei-btn" href="<?php echo esc_url( $curso ); ?>">Entrar al curso</a>
	</div>
	<?php
}, 5 );

// Mi cuenta: panel del curso en el escritorio
add_action( 'woocommerce_account_dashboard', function () {
	$user = wp_get_current_user();
	if ( ! $user || ! $user->ID ) {
		return;
	}
	$nombre = $user->first_name ? $user->first_name : $user->display_name;
	if ( false !== strpos( (string) $nombre, '@' ) ) {
		$nombre = ''; // sin nombre real: no saludar con el correo
	}
	$curso  = get_permalink( 58 );
	$foto   = get_the_post_thumbnail_url( 58, 'medium' );
	if ( ! $foto ) {
		$foto = get_the_post_thumbnail_url( 143, 'medium' ); // foto del producto del curso
	}
	$inscrita = false;
	$avance   = 0;
	if ( function_exists( 'tutor_utils' ) ) {
		try {
			$inscrita = (bool) tutor_utils()->is_enrolled( 58, $user->ID );
			if ( $inscrita ) {
				$avance = max( 0, min( 100, (int) tutor_utils()->get_course_completed_percent( 58, $user->ID ) ) );
			}
		} catch ( \Throwable $e ) {
			$inscrita = false;
		}
	}
	?>
	<div class="aei-dash">
		<h2><?php echo $nombre ? esc_html( 'Hola, ' . $nombre ) : 'Hola'; ?></h2>
		<p class="aei-dash-sub"><?php echo $nombre ? esc_html( '¿No eres ' . $nombre . '?' ) : '¿No es tu cuenta?'; ?> <a href="<?php echo esc_url( wc_logout_url() ); ?>">Cerrar sesión</a></p>
		<div class="aei-curso<?php echo $foto ? '' : ' sin-foto'; ?>">
			<?php if ( $foto ) : ?><img src="<?php echo esc_url( $foto ); ?>" alt="" width="96" height="96" loading="lazy"><?php endif; ?>
			<div class="aei-curso-txt">
				<p class="aei-k"><?php echo $inscrita ? 'Tu curso' : 'Curso'; ?></p>
				<h3>Alma e Imagen · The Academy</h3>
				<?php if ( $inscrita ) : ?>
					<div class="aei-avance"><span>Avance</span><span><?php echo (int) $avance; ?> %</span></div>
					<div class="aei-barra"><i style="width:<?php echo (int) $avance; ?>%"></i></div>
				<?php else : ?>
					<p class="aei-curso-nota">Todavía no tienes el curso en esta cuenta.</p>
				<?php endif; ?>
			</div>
			<a class="aei-btn" href="<?php echo esc_url( $curso ); ?>"><?php echo $inscrita ? ( $avance > 0 ? 'Continuar' : 'Entrar al curso' ) : 'Ver el curso'; ?></a>
		</div>
	</div>
	<?php
} );

// Mi cuenta sin sesión: el formulario de WooCommerce no traía cómo registrarse
add_action( 'woocommerce_login_form_end', function () {
	if ( get_option( 'users_can_register' ) ) {
		echo '<p class="aei-login-reg">¿Todavía no tienes cuenta? <a href="' . esc_url( wp_registration_url() ) . '">Regístrate</a></p>';
	}
} );

add_action( 'wp_head', function () {
	if ( ! aei_sobrio_pagina() ) {
		return;
	}
	echo '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600&family=Montserrat:wght@400;500;600&display=swap">';
}, 5 );

add_action( 'wp_head', function () { // en el head: sin parpadeo del diseño anterior
	if ( ! aei_sobrio_pagina() ) {
		return;
	}
	?>
<style id="aei-sobrio">
body.aei-sobrio{--i:#2A1622;--s:#5C4150;--m:#8A7280;--l:#E8DCE2;--l2:#F1E8EC;--p:#FAF7F8;--a:#AE1565;--a2:#8E0F52;background:var(--p) !important;background-image:none !important;}
body.aei-sobrio .site,body.aei-sobrio #wrapper,body.aei-sobrio .wrap,body.aei-sobrio .content-area,body.aei-sobrio .site-main{background:transparent !important;background-image:none !important;}
body.aei-sobrio .content-area::before,body.aei-sobrio .content-area::after,body.aei-sobrio .site-main::before,body.aei-sobrio .woocommerce::before,body.aei-sobrio .woocommerce::after,body.aei-sobrio .entry-content-wrap::before{background:none !important;box-shadow:none !important;}

/* Encabezado de página */
body.aei-sobrio .entry-hero .entry-hero-container-inner{background:transparent !important;background-image:none !important;border:0 !important;border-radius:0 !important;box-shadow:none !important;min-height:0 !important;padding:0 !important;}
body.aei-sobrio .entry-hero .entry-hero-container-inner::before,body.aei-sobrio .entry-hero .entry-hero-container-inner::after,body.aei-sobrio .entry-hero .hero-section-overlay{display:none !important;}
body.aei-sobrio .entry-hero .hero-container{min-height:0 !important;padding:44px 24px 8px !important;}
body.aei-sobrio .entry-hero .entry-header{max-width:1080px;min-height:0 !important;margin:0 auto;display:block !important;text-align:left !important;}
body.aei-sobrio .entry-hero .entry-title{font-family:'Cormorant Garamond',Georgia,serif !important;font-weight:500 !important;font-size:2.6rem !important;line-height:1.05 !important;letter-spacing:0 !important;color:var(--i) !important;text-shadow:none !important;margin:0 !important;}
body.aei-sobrio #aei-acc-kick,body.aei-sobrio #aei-acc-sub,body.aei-sobrio .entry-hero .kadence-breadcrumbs{display:none !important;}

/* Contenedor */
body.aei-sobrio.woocommerce-account .woocommerce::before,body.aei-sobrio.woocommerce-account .woocommerce::after{content:none !important;display:none !important;}
body.aei-sobrio .content-container.site-container{max-width:1128px;}
body.aei-sobrio .entry.content-bg{background:transparent !important;box-shadow:none !important;border:0 !important;border-radius:0 !important;}
body.aei-sobrio .entry-content-wrap{padding:24px 0 64px !important;}
body.aei-sobrio .content-area,body.aei-sobrio #primary{margin-top:0 !important;}
body.aei-sobrio .woocommerce{background:none !important;background-image:none !important;border:0 !important;box-shadow:none !important;padding:0 !important;font-family:'Montserrat',sans-serif;color:var(--i);}
body.aei-sobrio .woocommerce a{color:var(--a);}

/* Botón principal */
body.aei-sobrio .aei-btn,
body.aei-sobrio .wc-block-cart__submit-button,
body.aei-sobrio .wc-block-components-checkout-place-order-button,
body.aei-sobrio .woocommerce a.button,body.aei-sobrio .woocommerce button.button,body.aei-sobrio .woocommerce input.button,body.aei-sobrio .woocommerce .button.alt{display:inline-flex !important;align-items:center;justify-content:center;gap:10px;min-height:52px;padding:0 28px !important;border:1px solid var(--a) !important;border-radius:0 !important;background:var(--a) !important;background-image:none !important;color:#fff !important;font-family:'Montserrat',sans-serif !important;font-size:12.5px !important;font-weight:600 !important;letter-spacing:.16em !important;text-transform:uppercase !important;text-decoration:none !important;box-shadow:none !important;transform:none !important;transition:background .2s,border-color .2s !important;}
body.aei-sobrio .aei-btn:hover,body.aei-sobrio .wc-block-cart__submit-button:hover,body.aei-sobrio .wc-block-components-checkout-place-order-button:hover,body.aei-sobrio .woocommerce a.button:hover,body.aei-sobrio .woocommerce button.button:hover{background:var(--a2) !important;border-color:var(--a2) !important;color:#fff !important;}
body.aei-sobrio .aei-btn:focus-visible,body.aei-sobrio .wc-block-components-button:focus-visible{outline:2px solid var(--i) !important;outline-offset:3px;}
body.aei-sobrio .wc-block-components-button__text{font:inherit !important;letter-spacing:inherit !important;}
body.aei-sobrio .woocommerce .woocommerce-orders-table a.button,body.aei-sobrio .woocommerce-MyAccount-content a.button:not(.alt){min-height:38px;padding:0 16px !important;background:#fff !important;color:var(--a) !important;}
body.aei-sobrio .woocommerce .woocommerce-orders-table a.button:hover,body.aei-sobrio .woocommerce-MyAccount-content a.button:not(.alt):hover{background:var(--a) !important;color:#fff !important;}

/* Avisos */
body.aei-sobrio .wc-block-components-notice-banner,body.aei-sobrio .woocommerce-message,body.aei-sobrio .woocommerce-info,body.aei-sobrio .woocommerce-error,body.aei-sobrio .woocommerce-notice:not(.woocommerce-thankyou-order-received){background:#fff !important;border:1px solid var(--l) !important;border-left:2px solid var(--a) !important;border-radius:0 !important;box-shadow:none !important;color:var(--i) !important;font-family:'Montserrat',sans-serif !important;font-size:14px !important;line-height:1.5 !important;padding:14px 16px !important;}
body.aei-sobrio .wc-block-components-notice-banner>svg{background:transparent !important;fill:var(--a) !important;border-radius:0 !important;}
body.aei-sobrio .wc-block-components-notice-banner.is-error{border-left-color:#B3261E !important;}
body.aei-sobrio .wc-block-components-notice-banner.is-error>svg{fill:#B3261E !important;}
body.aei-sobrio .woocommerce-message::before,body.aei-sobrio .woocommerce-info::before{color:var(--a) !important;}

/* Paneles: carrito y pago */
body.aei-sobrio .wc-block-cart__main,body.aei-sobrio .wc-block-cart__sidebar,body.aei-sobrio .wc-block-checkout__main,body.aei-sobrio .wc-block-checkout__sidebar .wc-block-components-checkout-order-summary__content,body.aei-sobrio .wc-block-checkout__sidebar>.wp-block-woocommerce-checkout-order-summary-block{background:#fff !important;background-image:none !important;border:1px solid var(--l) !important;border-radius:0 !important;box-shadow:none !important;}
body.aei-sobrio .wc-block-cart__main{padding:8px 28px 12px !important;}
body.aei-sobrio .wc-block-cart__sidebar{padding:24px 24px 26px !important;}
body.aei-sobrio .wc-block-checkout__main{padding:28px !important;}
body.aei-sobrio .wc-block-checkout__sidebar .wc-block-components-checkout-order-summary__content{border-top:0 !important;}
body.aei-sobrio .wc-block-checkout__sidebar>.wp-block-woocommerce-checkout-order-summary-block{padding:0 !important;}
body.aei-sobrio .wc-block-cart__totals-title,body.aei-sobrio .wc-block-cart-items__header,body.aei-sobrio .wc-block-cart-items__header span,body.aei-sobrio .wc-block-components-checkout-order-summary__title-text{font-family:'Montserrat',sans-serif !important;font-size:11px !important;font-weight:600 !important;letter-spacing:.18em !important;text-transform:uppercase !important;color:var(--m) !important;}
body.aei-sobrio .wc-block-cart-items__header{border-bottom:1px solid var(--l) !important;}
body.aei-sobrio .wc-block-cart-items__row{border-bottom:1px solid var(--l2) !important;}
body.aei-sobrio .wc-block-cart-items td,body.aei-sobrio .wc-block-cart-items th{border-top:0 !important;}
body.aei-sobrio .wc-block-cart-item__image img,body.aei-sobrio .wc-block-components-order-summary-item__image img{border-radius:0 !important;}
body.aei-sobrio .wc-block-components-product-name{font-family:'Cormorant Garamond',Georgia,serif !important;font-weight:600 !important;font-size:1.3rem !important;line-height:1.2 !important;color:var(--i) !important;text-decoration:none !important;}
body.aei-sobrio .wc-block-components-product-price,body.aei-sobrio .wc-block-components-product-price__value,body.aei-sobrio .wc-block-components-formatted-money-amount{color:var(--i) !important;font-family:'Montserrat',sans-serif !important;}
body.aei-sobrio .wc-block-cart-item__total .wc-block-components-product-price__value,body.aei-sobrio .wc-block-cart-item__total .wc-block-components-formatted-money-amount{font-weight:600 !important;}
body.aei-sobrio .wc-block-cart-item__remove-link{color:var(--m) !important;}
body.aei-sobrio .wc-block-cart-item__remove-link:hover{color:var(--a) !important;}
body.aei-sobrio .wc-block-components-quantity-selector{border-radius:0 !important;border-color:var(--l) !important;}
body.aei-sobrio .wc-block-components-quantity-selector input.wc-block-components-quantity-selector__input{border:0 !important;border-radius:0 !important;box-shadow:none !important;background:transparent !important;color:var(--i) !important;}
body.aei-sobrio .wc-block-components-quantity-selector::after{border-radius:0 !important;border-color:var(--l) !important;}
body.aei-sobrio .wc-block-components-totals-wrapper{border-top:1px solid var(--l2) !important;}
body.aei-sobrio .wc-block-components-panel__button{font-family:'Montserrat',sans-serif !important;font-size:14px !important;font-weight:500 !important;color:var(--i) !important;}
body.aei-sobrio .wc-block-components-panel__button-icon{fill:var(--m) !important;}
body.aei-sobrio .wc-block-components-totals-item__label,body.aei-sobrio .wc-block-components-totals-item__value{font-family:'Montserrat',sans-serif !important;font-size:14px !important;color:var(--s) !important;}
body.aei-sobrio .wc-block-components-totals-discount .wc-block-components-totals-item__value,body.aei-sobrio .wc-block-components-totals-discount .wc-block-components-formatted-money-amount{color:var(--a) !important;}
body.aei-sobrio .wc-block-components-totals-footer-item .wc-block-components-totals-item__label{font-size:15px !important;font-weight:600 !important;color:var(--i) !important;}
body.aei-sobrio .wc-block-components-totals-footer-item .wc-block-components-totals-item__value,body.aei-sobrio .wc-block-components-totals-footer-item .wc-block-components-formatted-money-amount{font-size:20px !important;font-weight:600 !important;color:var(--i) !important;}
body.aei-sobrio .wc-block-components-chip{border:1px solid var(--l) !important;border-radius:0 !important;background:var(--p) !important;color:var(--i) !important;padding:3px 6px 3px 10px !important;margin:6px 0 0 !important;}
body.aei-sobrio .wc-block-components-chip__text{font-size:11px !important;font-weight:600 !important;letter-spacing:.14em !important;text-transform:uppercase !important;}
body.aei-sobrio .wc-block-components-chip__remove{background:transparent !important;border-radius:0 !important;}
body.aei-sobrio .wc-block-components-chip__remove-icon{fill:var(--m) !important;}
body.aei-sobrio .wc-block-cart__submit-container{padding:0 !important;}
body.aei-sobrio .wc-block-cart__submit-button{width:100% !important;}
body.aei-sobrio .wc-block-cart__submit-container--sticky{background:#fff !important;border-top:1px solid var(--l) !important;border-radius:0 !important;box-shadow:none !important;padding:12px 16px !important;}
body.aei-sobrio .wc-block-cart__submit-container--sticky::before{display:none !important;}

/* Formulario de pago */
body.aei-sobrio .wc-block-components-checkout-step__title,body.aei-sobrio .wc-block-components-title{font-family:'Cormorant Garamond',Georgia,serif !important;font-weight:600 !important;font-size:1.5rem !important;line-height:1.2 !important;color:var(--i) !important;text-transform:none !important;letter-spacing:0 !important;}
body.aei-sobrio .wc-block-components-checkout-step__description{color:var(--m) !important;font-size:13.5px !important;}
body.aei-sobrio .wc-block-components-text-input input,body.aei-sobrio .wc-block-components-text-input textarea,body.aei-sobrio .wc-blocks-components-select .wc-blocks-components-select__select,body.aei-sobrio .wc-block-components-combobox .wc-block-components-combobox-control input,body.aei-sobrio .wc-block-components-textarea{border:1px solid #DCCBD3 !important;border-radius:0 !important;background:#fff !important;box-shadow:none !important;color:var(--i) !important;font-family:'Montserrat',sans-serif !important;}
body.aei-sobrio .wc-block-components-text-input input:focus,body.aei-sobrio .wc-blocks-components-select .wc-blocks-components-select__select:focus,body.aei-sobrio .wc-block-components-combobox .wc-block-components-combobox-control input:focus{border-color:var(--i) !important;box-shadow:0 0 0 1px var(--i) !important;outline:0 !important;}
body.aei-sobrio .wc-blocks-components-select .wc-blocks-components-select__container{border-radius:0 !important;background:#fff !important;}
body.aei-sobrio .wc-block-components-text-input label,body.aei-sobrio .wc-blocks-components-select .wc-blocks-components-select__label,body.aei-sobrio .wc-block-components-combobox .wc-block-components-combobox-control label{font-family:'Montserrat',sans-serif !important;text-transform:none !important;letter-spacing:0 !important;font-weight:400 !important;color:var(--m) !important;}
body.aei-sobrio .wc-block-components-address-form__address_2-toggle,body.aei-sobrio .wc-block-components-checkout-return-to-cart-button{color:var(--s) !important;font-size:13.5px !important;}
body.aei-sobrio .wc-block-components-radio-control-accordion-option,body.aei-sobrio .wc-block-components-radio-control__option,body.aei-sobrio .wc-block-components-express-payment,body.aei-sobrio .wc-block-components-express-payment__content,body.aei-sobrio .wc-block-components-radio-control--highlight-checked{border-radius:0 !important;box-shadow:none !important;}
body.aei-sobrio .wc-block-components-radio-control--highlight-checked{border:1px solid var(--l) !important;}
body.aei-sobrio .wc-block-components-radio-control--highlight-checked::after{border-radius:0 !important;}
body.aei-sobrio .wc-block-components-radio-control-accordion-option--checked-option-highlighted,body.aei-sobrio .wc-block-components-radio-control__option--checked-option-highlighted{border-radius:0 !important;}
body.aei-sobrio .wc-block-components-radio-control__input:checked{border-color:var(--a) !important;}
body.aei-sobrio .wc-block-components-radio-control__input:checked::before{background:var(--a) !important;}
body.aei-sobrio .wc-block-components-radio-control__label,body.aei-sobrio .wc-block-components-payment-method-label{font-family:'Montserrat',sans-serif !important;text-transform:none !important;letter-spacing:0 !important;font-size:14px !important;font-weight:500 !important;color:var(--i) !important;}
body.aei-sobrio .wc-block-components-checkbox .wc-block-components-checkbox__input[type=checkbox]{border-radius:0 !important;border-color:#CDB8C3 !important;}
body.aei-sobrio .wc-block-components-checkbox .wc-block-components-checkbox__input[type=checkbox]:checked{background:var(--a) !important;border-color:var(--a) !important;}
body.aei-sobrio .wc-block-components-checkbox .wc-block-components-checkbox__mark{fill:#fff !important;}
body.aei-sobrio .wc-block-components-express-payment-continue-rule{color:var(--m) !important;font-size:12px !important;letter-spacing:.08em;text-transform:uppercase;}
body.aei-sobrio .wc-block-checkout__terms{color:var(--m) !important;font-size:13px !important;}
body.aei-sobrio .wc-block-components-checkout-place-order-button{width:100% !important;}
body.aei-sobrio .wc-block-components-order-summary-item__quantity{border-radius:0 !important;background:var(--i) !important;color:#fff !important;border:0 !important;box-shadow:none !important;}


body.aei-sobrio .wc-block-components-text-input input,body.aei-sobrio .wc-blocks-components-select .wc-blocks-components-select__select{height:56px !important;min-height:56px !important;padding:22px 15px 6px !important;font-size:15px !important;line-height:1.3 !important;}
body.aei-sobrio .wc-blocks-components-select .wc-blocks-components-select__container{height:56px !important;}
body.aei-sobrio .wc-block-components-text-input.is-active label,body.aei-sobrio .wc-blocks-components-select .wc-blocks-components-select__label{top:8px !important;left:15px !important;transform:none !important;font-size:11px !important;line-height:1.2 !important;max-width:calc(100% - 30px);}
body.aei-sobrio .wc-block-components-text-input:not(.is-active) label{top:50% !important;left:15px !important;transform:translateY(-50%) !important;font-size:14px !important;line-height:1.2 !important;}
body.aei-sobrio .wc-block-components-radio-control-accordion-option--checked-option-highlighted,body.aei-sobrio .wc-block-components-radio-control__option--checked-option-highlighted{box-shadow:inset 0 0 0 1px var(--s) !important;}

/* Pedido recibido */
body.aei-sobrio .woocommerce-order{max-width:760px;margin:0 auto;}
body.aei-sobrio .aei-ty{background:#fff;border:1px solid var(--l);border-top:2px solid var(--a);padding:30px 30px 32px;margin:0 0 28px;}
body.aei-sobrio .aei-k{margin:0 0 10px !important;font-size:11px !important;font-weight:600;letter-spacing:.18em;text-transform:uppercase;color:var(--m) !important;}
body.aei-sobrio .aei-ty h2{font-family:'Cormorant Garamond',Georgia,serif;font-weight:600;font-size:2rem;line-height:1.12;color:var(--i);margin:0 0 10px;}
body.aei-sobrio .aei-ty p:not(.aei-k){font-size:15px;line-height:1.6;color:var(--s);margin:0 0 22px;}
body.aei-sobrio .aei-ty~.woocommerce-thankyou-order-received{display:none !important;}
body.aei-sobrio .woocommerce-thankyou-order-received{font-family:'Cormorant Garamond',Georgia,serif !important;font-weight:600 !important;font-size:1.9rem !important;line-height:1.15 !important;color:var(--i) !important;background:none !important;border:0 !important;padding:0 !important;margin:0 0 22px !important;}
body.aei-sobrio ul.woocommerce-order-overview{display:grid !important;grid-template-columns:repeat(4,minmax(0,1fr));gap:0;margin:0 0 34px !important;padding:0 !important;list-style:none;background:#fff;border:1px solid var(--l);}
body.aei-sobrio ul.woocommerce-order-overview::before,body.aei-sobrio ul.woocommerce-order-overview::after{display:none !important;}
body.aei-sobrio ul.woocommerce-order-overview li{float:none !important;margin:0 !important;padding:16px 18px !important;border:0 !important;border-right:1px solid var(--l2) !important;font-size:10.5px !important;font-weight:600;letter-spacing:.16em;text-transform:uppercase;color:var(--m);line-height:1.4;min-width:0;}
body.aei-sobrio ul.woocommerce-order-overview li:last-child{border-right:0 !important;}
body.aei-sobrio ul.woocommerce-order-overview li strong{display:block;margin-top:6px;font-size:14.5px !important;font-weight:600;letter-spacing:0;text-transform:none;color:var(--i);overflow-wrap:anywhere;}
body.aei-sobrio .woocommerce-order-details__title,body.aei-sobrio .woocommerce-column__title,body.aei-sobrio .woocommerce-order-downloads__title,body.aei-sobrio .woocommerce-MyAccount-content h2,body.aei-sobrio .woocommerce-MyAccount-content h3,body.aei-sobrio .woocommerce-Address-title h2,body.aei-sobrio .woocommerce-Address-title h3{font-family:'Cormorant Garamond',Georgia,serif !important;font-weight:600 !important;font-size:1.6rem !important;line-height:1.2 !important;color:var(--i) !important;margin:0 0 14px !important;letter-spacing:0 !important;text-transform:none !important;}
body.aei-sobrio .woocommerce table.shop_table{border:1px solid var(--l) !important;border-radius:0 !important;border-collapse:collapse !important;background:#fff !important;margin:0 0 34px !important;font-size:14px;}
body.aei-sobrio .woocommerce table.shop_table th,body.aei-sobrio .woocommerce table.shop_table td{border:0 !important;border-top:1px solid var(--l2) !important;padding:14px 18px !important;background:transparent !important;color:var(--i);font-family:'Montserrat',sans-serif;vertical-align:top;}
body.aei-sobrio .woocommerce table.shop_table thead th{border-top:0 !important;font-size:11px !important;font-weight:600 !important;letter-spacing:.16em;text-transform:uppercase;color:var(--m) !important;}
body.aei-sobrio .woocommerce table.shop_table tfoot th,body.aei-sobrio .woocommerce table.shop_table tfoot td{font-weight:500 !important;color:var(--s) !important;}
body.aei-sobrio .woocommerce table.shop_table tfoot tr:last-child th,body.aei-sobrio .woocommerce table.shop_table tfoot tr:last-child td{font-weight:600 !important;color:var(--i) !important;font-size:15px;}
body.aei-sobrio .woocommerce table.shop_table td a{color:var(--i) !important;text-decoration:none !important;font-weight:500;}
body.aei-sobrio .woocommerce table.shop_table .product-quantity{font-weight:500;color:var(--m);}
body.aei-sobrio .woocommerce-customer-details address{border:1px solid var(--l) !important;border-radius:0 !important;background:#fff;padding:18px 20px !important;font-style:normal;line-height:1.7;color:var(--s);}

/* Mi cuenta */
body.aei-sobrio.woocommerce-account.logged-in .woocommerce:has(.woocommerce-MyAccount-navigation){display:grid !important;grid-template-columns:230px minmax(0,1fr);gap:40px;align-items:start;align-content:start;min-height:0 !important;max-width:1080px;margin:0 auto;}
body.aei-sobrio.woocommerce-account .account-navigation-wrap{width:auto !important;float:none !important;margin:0 !important;padding:0 !important;background:none !important;border:0 !important;box-shadow:none !important;}
body.aei-sobrio .kadence-account-avatar,body.aei-sobrio #aei-acc-me,body.aei-sobrio #aei-acc-greet,body.aei-sobrio #aei-acc-hero,body.aei-sobrio #aei-acc-tiles{display:none !important;}
body.aei-sobrio .woocommerce-MyAccount-navigation{width:auto !important;max-width:none !important;float:none !important;flex:none !important;background:none !important;border:0 !important;border-radius:0 !important;box-shadow:none !important;padding:0 !important;margin:0 !important;}
body.aei-sobrio .woocommerce-MyAccount-navigation ul{list-style:none !important;margin:0 !important;padding:0 !important;display:block !important;border-top:1px solid var(--l) !important;}
body.aei-sobrio .woocommerce-MyAccount-navigation li{margin:0 !important;padding:0 !important;border:0 !important;border-bottom:1px solid var(--l) !important;background:none !important;}
body.aei-sobrio .woocommerce-MyAccount-navigation li a{display:block !important;padding:13px 0 13px 14px !important;border:0 !important;border-left:2px solid transparent !important;border-radius:0 !important;background:none !important;box-shadow:none !important;transform:none !important;color:var(--s) !important;font-family:'Montserrat',sans-serif !important;font-size:14px !important;font-weight:500 !important;text-decoration:none !important;}
body.aei-sobrio .woocommerce-MyAccount-navigation li a::before,body.aei-sobrio .woocommerce-MyAccount-navigation li a::after,body.aei-sobrio .woocommerce-MyAccount-navigation li::before{content:none !important;display:none !important;}
body.aei-sobrio .woocommerce-MyAccount-navigation li a:hover{color:var(--i) !important;background:none !important;}
body.aei-sobrio .woocommerce-MyAccount-navigation li.is-active a{color:var(--i) !important;font-weight:600 !important;border-left-color:var(--a) !important;background:none !important;}
body.aei-sobrio .woocommerce-MyAccount-navigation li.woocommerce-MyAccount-navigation-link--customer-logout a{color:var(--m) !important;}
body.aei-sobrio .woocommerce-MyAccount-content{float:none !important;width:auto !important;max-width:none !important;flex:none !important;order:0 !important;background:#fff !important;border:1px solid var(--l) !important;border-radius:0 !important;box-shadow:none !important;padding:32px !important;margin:0 !important;font-size:14.5px;color:var(--s);}
body.aei-sobrio.woocommerce-account .woocommerce-MyAccount-content>p:has(~.aei-dash){display:none !important;}
body.aei-sobrio .aei-dash h2{font-family:'Cormorant Garamond',Georgia,serif !important;font-weight:600 !important;font-size:2.1rem !important;line-height:1.1 !important;color:var(--i) !important;margin:0 !important;}
body.aei-sobrio .aei-dash-sub{margin:8px 0 26px !important;font-size:13.5px;color:var(--m);}
body.aei-sobrio .aei-dash-sub a{color:var(--a) !important;font-weight:600;text-decoration:none;}
body.aei-sobrio .aei-curso{display:grid;grid-template-columns:96px minmax(0,1fr) auto;align-items:center;gap:22px;padding:22px 0 0;border-top:1px solid var(--l);}
body.aei-sobrio .aei-curso.sin-foto{grid-template-columns:minmax(0,1fr) auto;}
body.aei-sobrio .aei-curso img{display:block;width:96px;height:96px;object-fit:cover;border-radius:0;}
body.aei-sobrio .aei-curso h3{font-family:'Cormorant Garamond',Georgia,serif !important;font-weight:600 !important;font-size:1.45rem !important;line-height:1.15 !important;color:var(--i) !important;margin:0 0 12px !important;}
body.aei-sobrio .aei-curso .aei-k{margin-bottom:6px !important;}
body.aei-sobrio .aei-avance{display:flex;justify-content:space-between;font-size:12px;color:var(--m);margin-bottom:7px;max-width:320px;}
body.aei-sobrio .aei-avance span:last-child{color:var(--i);font-weight:600;}
body.aei-sobrio .aei-barra{height:2px;background:var(--l);max-width:320px;}
body.aei-sobrio .aei-barra i{display:block;height:100%;background:var(--a);min-width:2px;}
body.aei-sobrio .aei-curso-nota{margin:0;font-size:13.5px;color:var(--m);}
body.aei-sobrio .woocommerce-MyAccount-content .woocommerce-Input,body.aei-sobrio .woocommerce-MyAccount-content .input-text,body.aei-sobrio .woocommerce-MyAccount-content select{border:1px solid #DCCBD3 !important;border-radius:0 !important;background:#fff !important;box-shadow:none !important;min-height:48px;padding:0 14px !important;font-family:'Montserrat',sans-serif;color:var(--i);}
body.aei-sobrio .woocommerce-MyAccount-content label{font-size:13px;font-weight:600;color:var(--i);text-transform:none;letter-spacing:0;}
body.aei-sobrio .woocommerce-MyAccount-content fieldset{border:1px solid var(--l);border-radius:0;padding:18px 20px;margin:24px 0;}
body.aei-sobrio .woocommerce-MyAccount-content legend{font-family:'Cormorant Garamond',Georgia,serif;font-weight:600;font-size:1.3rem;color:var(--i);padding:0 8px;}


/* Acceso (Mi cuenta sin sesión) */
body.aei-sobrio.woocommerce-account:not(.logged-in) .woocommerce{display:block !important;min-height:0 !important;max-width:460px;margin:0 auto;}
body.aei-sobrio.woocommerce-account:not(.logged-in) .woocommerce>h2{font-family:'Cormorant Garamond',Georgia,serif !important;font-weight:600 !important;font-size:1.7rem !important;color:var(--i) !important;margin:0 0 14px !important;text-transform:none !important;letter-spacing:0 !important;}
body.aei-sobrio .woocommerce-form-login,body.aei-sobrio .woocommerce-ResetPassword{background:#fff !important;border:1px solid var(--l) !important;border-radius:0 !important;box-shadow:none !important;padding:26px 24px !important;margin:0 !important;}
body.aei-sobrio .woocommerce-form-login label,body.aei-sobrio .woocommerce-ResetPassword label{font-size:13px !important;font-weight:600 !important;color:var(--i) !important;text-transform:none !important;letter-spacing:0 !important;}
html body.aei-sobrio .woocommerce form.woocommerce-form-login .form-row input.input-text,html body.aei-sobrio .woocommerce form.woocommerce-ResetPassword .form-row input.input-text,html body.aei-sobrio .woocommerce-MyAccount-content form .form-row input.input-text,html body.aei-sobrio .woocommerce-MyAccount-content form .form-row select{border:1px solid #DCCBD3 !important;border-radius:0 !important;background:#fff !important;box-shadow:none !important;min-height:50px;padding:0 14px !important;font-family:'Montserrat',sans-serif;color:var(--i);}
body.aei-sobrio .woocommerce-form-login .show-password-input{top:50% !important;transform:translateY(-50%);}
body.aei-sobrio .woocommerce-form-login__rememberme{display:flex !important;align-items:center;gap:8px;font-weight:500 !important;margin:4px 0 16px !important;}
body.aei-sobrio .woocommerce-form-login .woocommerce-form-login__submit{width:100%;margin:0 !important;float:none !important;}
body.aei-sobrio .woocommerce-LostPassword,body.aei-sobrio .aei-login-reg{margin:14px 0 0 !important;font-size:13.5px;color:var(--m);}
body.aei-sobrio .woocommerce-LostPassword a,body.aei-sobrio .aei-login-reg a{color:var(--a) !important;font-weight:600;text-decoration:none;}

@media (max-width:880px){
  body.aei-sobrio .content-container.site-container,body.aei-sobrio .entry-hero .hero-container{padding-left:16px !important;padding-right:16px !important;}
  body.aei-sobrio .entry-hero .hero-container{padding:30px 16px 4px !important;}
  body.aei-sobrio .entry-hero .entry-title{font-size:2.15rem !important;}
  body.aei-sobrio .entry-content-wrap{padding:16px 0 48px !important;}
  body.aei-sobrio .wc-block-cart__main{padding:4px 18px 8px !important;}
  body.aei-sobrio .wc-block-cart__sidebar{padding:20px 18px 22px !important;margin-top:16px !important;}
  body.aei-sobrio .wc-block-checkout__main{padding:20px 18px !important;}
  body.aei-sobrio.woocommerce-account.logged-in .woocommerce:has(.woocommerce-MyAccount-navigation){grid-template-columns:minmax(0,1fr);gap:20px;}
  body.aei-sobrio .woocommerce-MyAccount-navigation ul{display:flex !important;overflow-x:auto;scrollbar-width:none;border-top:0 !important;border-bottom:1px solid var(--l) !important;gap:22px;-webkit-overflow-scrolling:touch;}
  body.aei-sobrio .woocommerce-MyAccount-navigation ul::-webkit-scrollbar{display:none;}
  body.aei-sobrio .woocommerce-MyAccount-navigation li{border:0 !important;flex:0 0 auto;}
  body.aei-sobrio .woocommerce-MyAccount-navigation li a{padding:12px 0 11px !important;border-left:0 !important;border-bottom:2px solid transparent !important;white-space:nowrap;font-size:13.5px !important;}
  body.aei-sobrio .woocommerce-MyAccount-navigation li.is-active a{border-bottom-color:var(--a) !important;}
  body.aei-sobrio .woocommerce-MyAccount-content{padding:22px 18px !important;}
  body.aei-sobrio .aei-curso{grid-template-columns:72px minmax(0,1fr);gap:16px;}
  body.aei-sobrio .aei-curso img{width:72px;height:72px;}
  body.aei-sobrio .aei-curso .aei-btn{grid-column:1 / -1;width:100%;}
  body.aei-sobrio ul.woocommerce-order-overview{grid-template-columns:repeat(2,minmax(0,1fr));}
  body.aei-sobrio ul.woocommerce-order-overview li{border-right:0 !important;border-bottom:1px solid var(--l2) !important;}
  body.aei-sobrio ul.woocommerce-order-overview li:nth-child(odd){border-right:1px solid var(--l2) !important;}
  body.aei-sobrio .aei-ty{padding:24px 20px 26px;}
  body.aei-sobrio .aei-ty h2{font-size:1.7rem;}
  body.aei-sobrio .aei-ty .aei-btn{width:100%;}
}
</style>
	<?php
}, 999 );

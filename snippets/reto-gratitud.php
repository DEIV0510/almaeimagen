<?php
/*
 * Snippet "Reto de 21 días de gratitud" (Code Snippets, global).
 * Página 353 almaeimagen.com/reto-gratitud/ con dos vistas:
 * - Venta: el reto como producto aparte (producto 352, USD 9.97, virtual y descargable con el diario).
 * - Reto: para quien lo compró (o alumna de The Academy, o administradora) los 22 audios de la clase 295
 *   (bienvenida + 21 días) que se abren uno tras otro: al escuchar el 85 % de un audio se abre el siguiente.
 * Los audios se leen de la clase 295, así una corrección en la clase vale también aquí.
 * Videos de Leidy: la bienvenida va fija arriba (en la venta y en el reto); la despedida es el último punto de la
 * lista y se abre al terminar el día 21, con el enlace a The Academy y el descuento del cupón AEI_RETO_CUPON.
 * /reto-gratitud/?academia=1 (solo con el reto terminado): deja The Academy en el pago con ese cupón aplicado.
 * El reto siempre se compra con cuenta: la página suelta del producto lleva aquí y sin sesión no se llega al pago.
 * Comprar: /reto-gratitud/?comprar=1 → registro (si no hay sesión) → finalizar compra con SOLO el reto en el carrito.
 * Iniciar sesión desde aquí vuelve a esta misma página, ya con la sesión abierta, para comprar.
 * Administradora: ?vista=venta muestra la venta y ?vista=alumna el reto con candado.
 */

if ( ! defined( 'AEI_RETO_PAGINA' ) ) {
	define( 'AEI_RETO_PAGINA', 353 );
	define( 'AEI_RETO_PRODUCTO', 352 );
	define( 'AEI_RETO_CLASE', 295 );
	define( 'AEI_RETO_DIARIO', 320 );
	define( 'AEI_RETO_PORTADA', 351 );
	define( 'AEI_RETO_V_HOLA', 357 );
	define( 'AEI_RETO_V_HOLA_IMG', 355 );
	define( 'AEI_RETO_V_ADIOS', 358 );
	define( 'AEI_RETO_V_ADIOS_IMG', 356 );
	define( 'AEI_RETO_CUPON', 'ALMA20' ); // cupón de The Academy para quien termina el reto; vacío = solo el enlace
}

if ( ! function_exists( 'aei_reto_audios' ) ) {
	// Audios de la clase 295: [titulo, nombre, etiqueta, dur, src, semana]
	function aei_reto_audios() {
		static $lista = null;
		if ( null !== $lista ) {
			return $lista;
		}
		$lista = array();
		$c     = (string) get_post_field( 'post_content', AEI_RETO_CLASE );
		if ( ! preg_match_all( '#<p class="aei-semana">(.*?)</p>|<div class="aei-mp3"([^>]*)>\s*<audio[^>]*\ssrc="([^"]+)"#s', $c, $m, PREG_SET_ORDER ) ) {
			return $lista;
		}
		$semana = '';
		foreach ( $m as $x ) {
			if ( isset( $x[1] ) && '' !== $x[1] ) {
				$semana = trim( html_entity_decode( wp_strip_all_tags( $x[1] ), ENT_QUOTES, 'UTF-8' ) );
				continue;
			}
			if ( empty( $x[3] ) ) {
				continue;
			}
			$titulo = preg_match( '/data-titulo="([^"]*)"/', $x[2], $t ) ? trim( html_entity_decode( $t[1], ENT_QUOTES, 'UTF-8' ) ) : '';
			$partes = array_map( 'trim', explode( '·', $titulo, 2 ) );
			$lista[] = array(
				'titulo'   => $titulo,
				'etiqueta' => count( $partes ) > 1 ? $partes[0] : '',
				'nombre'   => count( $partes ) > 1 ? $partes[1] : $titulo,
				'dur'      => preg_match( '/data-dur="(\d+)"/', $x[2], $d ) ? (int) $d[1] : 0,
				'src'      => html_entity_decode( $x[3], ENT_QUOTES, 'UTF-8' ),
				'semana'   => $semana,
			);
		}
		return $lista;
	}

	function aei_reto_comprado( $uid ) {
		$u = $uid ? get_userdata( $uid ) : false;
		return $u && function_exists( 'wc_customer_bought_product' ) && wc_customer_bought_product( $u->user_email, $uid, AEI_RETO_PRODUCTO );
	}

	function aei_reto_acceso( $uid = 0 ) {
		$uid = $uid ? (int) $uid : get_current_user_id();
		if ( ! $uid ) {
			return false;
		}
		if ( user_can( $uid, 'manage_options' ) ) {
			return true;
		}
		if ( function_exists( 'tutor_utils' ) ) {
			try {
				if ( tutor_utils()->is_enrolled( 58, $uid ) ) {
					return true; // en The Academy el reto es parte del Módulo 2
				}
			} catch ( \Throwable $e ) {
				// sigue con la compra
			}
		}
		return aei_reto_comprado( $uid );
	}

	function aei_reto_hechos( $uid ) {
		$h = get_user_meta( $uid, 'aei_reto_hechos', true );
		return is_array( $h ) ? array_values( array_unique( array_map( 'intval', $h ) ) ) : array();
	}

	// Cuántos audios seguidos lleva terminados desde la bienvenida (= índice del audio abierto que sigue)
	function aei_reto_seguidos( $uid, $total ) {
		$h = aei_reto_hechos( $uid );
		$n = 0;
		while ( $n < $total && in_array( $n, $h, true ) ) {
			$n++;
		}
		return $n;
	}

	function aei_reto_en_academia( $uid ) {
		try {
			return $uid && function_exists( 'tutor_utils' ) && (bool) tutor_utils()->is_enrolled( 58, $uid );
		} catch ( \Throwable $e ) {
			return false;
		}
	}

	function aei_reto_video( $video, $img, $etiqueta, $dur ) {
		$src = wp_get_attachment_url( $video );
		if ( ! $src ) {
			return '';
		}
		return '<div class="vid" data-dur="' . esc_attr( $dur ) . '"><video controls playsinline preload="none" width="1920" height="1080" poster="' . esc_url( (string) wp_get_attachment_url( $img ) ) . '" src="' . esc_url( $src ) . '" aria-label="' . esc_attr( $etiqueta ) . '"></video></div>';
	}

	// Descuento de la academia según el cupón y el precio reales; null si el cupón no está activo
	function aei_reto_descuento() {
		if ( ! AEI_RETO_CUPON || ! function_exists( 'wc_get_product' ) ) {
			return null;
		}
		$c = new WC_Coupon( AEI_RETO_CUPON );
		$p = wc_get_product( 143 );
		$v = $c->get_date_expires();
		if ( ! $p || ! $c->get_id() || 'publish' !== $c->get_status() || 'percent' !== $c->get_discount_type() || ( $v && $v->getTimestamp() < time() ) ) {
			return null;
		}
		$antes = (float) $p->get_price();
		$pct   = (float) $c->get_amount();
		$ver   = function ( $n ) {
			return '$' . number_format( $n, floor( $n ) === (float) $n ? 0 : 2, '.', ',' );
		};
		return $pct > 0 && $pct < 100 ? array( 'pct' => (float) $pct, 'antes' => $ver( $antes ), 'ahora' => $ver( round( $antes * ( 1 - $pct / 100 ), 2 ) ) ) : null;
	}

	// Despedida abierta: el video y, debajo, el enlace a la academia
	function aei_reto_adios_html( $uid ) {
		$h = '<div class="fila"><span class="num"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5.5v13l10.5-6.5z"/></svg></span><span class="nom"><small>Video</small>Despedida de Leidy</span><span class="est">1:46</span></div>';
		$h .= aei_reto_video( AEI_RETO_V_ADIOS, AEI_RETO_V_ADIOS_IMG, 'Despedida del reto, con Leidy Sepúlveda', '1:46' );
		if ( aei_reto_en_academia( $uid ) && ! user_can( $uid, 'manage_options' ) ) {
			$h .= '<div class="aca"><p>Ya eres parte de Alma e Imagen · The Academy.</p><a class="btn" href="' . esc_url( get_permalink( 58 ) ) . '">Ir a mi curso</a></div>';
		} else {
			$d  = aei_reto_descuento();
			$h .= '<div class="aca"><h3>Alma e Imagen · The Academy</h3><p>Un programa de crecimiento personal para mujeres que quieren sanar de adentro hacia afuera.</p>';
			if ( $d ) {
				$h .= '<p class="cup">Por terminar el reto tienes <b>' . esc_html( $d['pct'] ) . ' % de descuento</b>: ' . esc_html( $d['ahora'] ) . ' USD en vez de ' . esc_html( $d['antes'] ) . '.</p>';
				$h .= '<div class="bot"><a class="btn" href="' . esc_url( add_query_arg( 'academia', '1', get_permalink( AEI_RETO_PAGINA ) ) ) . '">Inscribirme con el descuento</a><a class="btn borde" href="' . esc_url( home_url( '/' ) ) . '">Conocer la academia</a></div>';
				$h .= '<p class="cod">Si prefieres inscribirte después, escribe el código <b>' . esc_html( AEI_RETO_CUPON ) . '</b> al pagar.</p></div>';
			} else {
				$h .= '<div class="bot"><a class="btn" href="' . esc_url( home_url( '/' ) ) . '">Conocer la academia</a></div></div>';
			}
		}
		return $h;
	}

	function aei_reto_hora( $s ) {
		$s = max( 0, (int) $s );
		return $s ? floor( $s / 60 ) . ':' . str_pad( (string) ( $s % 60 ), 2, '0', STR_PAD_LEFT ) : '';
	}
}

// Marcar un audio como escuchado
add_action( 'rest_api_init', function () {
	register_rest_route( 'aei/v1', '/reto/hecho', array(
		'methods'             => 'POST',
		'permission_callback' => function () {
			return is_user_logged_in() && aei_reto_acceso();
		},
		'callback'            => function ( $req ) {
			$uid   = get_current_user_id();
			$lista = aei_reto_audios();
			$total = count( $lista );
			$i     = (int) $req->get_param( 'i' );
			$n     = aei_reto_seguidos( $uid, $total );
			if ( $i < 0 || $i >= $total || ( $i > $n && ! current_user_can( 'manage_options' ) ) ) {
				return new WP_Error( 'aei_reto_cerrado', 'Ese audio todavía no está abierto.', array( 'status' => 403 ) );
			}
			$h = aei_reto_hechos( $uid );
			if ( ! in_array( $i, $h, true ) ) {
				$h[] = $i;
				sort( $h );
				update_user_meta( $uid, 'aei_reto_hechos', $h );
			}
			$n = aei_reto_seguidos( $uid, $total );
			return array(
				'ok'        => true,
				'seguidos'  => $n,
				'total'     => $total,
				'siguiente' => $n < $total ? array( 'i' => $n, 'src' => $lista[ $n ]['src'] ) : null,
				'adios'     => $total && $n >= $total ? aei_reto_adios_html( $uid ) : null,
			);
		},
	) );
} );

// Quien entra con una cuenta que ya tenía vuelve a la página del reto, no directo al pago
add_filter( 'aei_volver', function ( $url ) {
	return 0 === strpos( $url, (string) get_permalink( AEI_RETO_PAGINA ) ) ? remove_query_arg( 'comprar', $url ) : $url;
} );

// Sin cuenta no se puede abrir el reto: nadie llega a pagarlo como invitada
add_action( 'template_redirect', function () {
	if ( ! function_exists( 'WC' ) ) {
		return;
	}
	if ( is_singular( 'product' ) && AEI_RETO_PRODUCTO === (int) get_queried_object_id() ) {
		wp_safe_redirect( get_permalink( AEI_RETO_PAGINA ) );
		exit;
	}
	if ( ! is_user_logged_in() && ( is_cart() || is_checkout() ) && ! is_wc_endpoint_url() && WC()->cart && WC()->cart->find_product_in_cart( WC()->cart->generate_cart_id( AEI_RETO_PRODUCTO ) ) ) {
		wp_safe_redirect( add_query_arg( 'comprar', '1', get_permalink( AEI_RETO_PAGINA ) ) );
		exit;
	}
}, 4 );

// Página del reto: comprar o mostrar
add_action( 'template_redirect', function () {
	if ( ! is_page( AEI_RETO_PAGINA ) ) {
		return;
	}
	$aqui = get_permalink( AEI_RETO_PAGINA );
	if ( isset( $_GET['academia'] ) ) {
		$uid   = get_current_user_id();
		$total = count( aei_reto_audios() );
		if ( ! $uid || ! aei_reto_acceso( $uid ) || ( ! current_user_can( 'manage_options' ) && ( ! $total || aei_reto_seguidos( $uid, $total ) < $total ) ) ) {
			wp_safe_redirect( $aqui );
			exit;
		}
		if ( aei_reto_en_academia( $uid ) && ! current_user_can( 'manage_options' ) ) {
			wp_safe_redirect( get_permalink( 58 ) );
			exit;
		}
		if ( function_exists( 'WC' ) && null === WC()->cart && function_exists( 'wc_load_cart' ) ) {
			wc_load_cart();
		}
		if ( function_exists( 'WC' ) && WC()->cart ) {
			$cart     = WC()->cart;
			$mentoria = $cart->find_product_in_cart( $cart->generate_cart_id( 328 ) ); // incluye la academia
			if ( $mentoria ) {
				$cart->remove_cart_item( $mentoria );
			}
			if ( ! $cart->find_product_in_cart( $cart->generate_cart_id( 143 ) ) ) {
				$cart->add_to_cart( 143 );
			}
			if ( aei_reto_descuento() && ! $cart->has_discount( AEI_RETO_CUPON ) ) {
				$cart->apply_coupon( AEI_RETO_CUPON );
			}
			wp_safe_redirect( wc_get_checkout_url() );
			exit;
		}
		wp_safe_redirect( home_url( '/' ) );
		exit;
	}
	if ( isset( $_GET['comprar'] ) ) {
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( add_query_arg( 'redirect_to', rawurlencode( add_query_arg( 'comprar', '1', $aqui ) ), wp_registration_url() ) );
			exit;
		}
		if ( aei_reto_acceso() && ! current_user_can( 'manage_options' ) ) {
			wp_safe_redirect( $aqui );
			exit;
		}
		if ( function_exists( 'WC' ) ) {
			if ( null === WC()->cart && function_exists( 'wc_load_cart' ) ) {
				wc_load_cart();
			}
			$cart = WC()->cart;
			if ( $cart ) {
				// Compra directa: en el pago va solo el reto
				if ( 1 !== count( $cart->get_cart() ) || ! $cart->find_product_in_cart( $cart->generate_cart_id( AEI_RETO_PRODUCTO ) ) ) {
					$cart->empty_cart();
					$cart->add_to_cart( AEI_RETO_PRODUCTO );
				}
				wp_safe_redirect( wc_get_checkout_url() );
				exit;
			}
		}
	}
	nocache_headers(); // con y sin sesión es la misma dirección
	status_header( 200 );
	aei_reto_pintar( $aqui );
	exit;
}, 5 );

if ( ! function_exists( 'aei_reto_pintar' ) ) {
	function aei_reto_pintar( $aqui ) {
		$uid    = get_current_user_id();
		$admin  = current_user_can( 'manage_options' );
		$vista  = isset( $_GET['vista'] ) ? sanitize_key( wp_unslash( $_GET['vista'] ) ) : '';
		$acceso = $uid && aei_reto_acceso( $uid ) && ! ( $admin && 'venta' === $vista );
		$lista  = aei_reto_audios();
		$total  = count( $lista );
		$portada = wp_get_attachment_image_url( AEI_RETO_PORTADA, 'large' );
		if ( ! $portada ) {
			$portada = wp_get_attachment_url( AEI_RETO_PORTADA );
		}
		$diario  = wp_get_attachment_url( AEI_RETO_DIARIO );
		$comprar = add_query_arg( 'comprar', '1', $aqui );
		$entrar  = wp_login_url( $aqui );
		$logo    = 'https://cdn.jsdelivr.net/gh/DEIV0510/almaeimagen@d55d79a6f9ce98e7b9734b579bb9d344963c9d4b/assets/marca/logo-rosa.webp';
		$ico     = 'https://cdn.jsdelivr.net/gh/DEIV0510/almaeimagen@8dd8f4811ab86fa2f8caff6ab665fb6a87429fc6/assets/marca/icono/';
		$precio  = '$9.97';
		$titulo  = 'Reto de 21 días de gratitud';
		$desc    = 'Un audio de menos de 4 minutos para cada día y el Diario de gratitud en PDF. Cada día se abre cuando terminas el anterior. Con Leidy Sepúlveda, Alma e Imagen.';
		?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo esc_html( $titulo ); ?> · Alma e Imagen</title>
<meta name="description" content="<?php echo esc_attr( $desc ); ?>">
<link rel="canonical" href="<?php echo esc_url( $aqui ); ?>">
<meta property="og:type" content="website">
<meta property="og:title" content="<?php echo esc_attr( $titulo ); ?>">
<meta property="og:description" content="<?php echo esc_attr( $desc ); ?>">
<meta property="og:url" content="<?php echo esc_url( $aqui ); ?>">
<?php if ( $portada ) : ?><meta property="og:image" content="<?php echo esc_url( wp_get_attachment_url( AEI_RETO_PORTADA ) ); ?>"><?php endif; ?>
<?php if ( $acceso ) : ?><meta name="robots" content="noindex"><?php else : ?><link rel="preload" as="image" href="<?php echo esc_url( (string) wp_get_attachment_url( AEI_RETO_V_HOLA_IMG ) ); ?>" fetchpriority="high"><?php endif; ?>
<link rel="icon" href="<?php echo esc_url( $ico . 'favicon.ico' ); ?>" sizes="any">
<link rel="icon" type="image/png" sizes="32x32" href="<?php echo esc_url( $ico . 'favicon-32.png' ); ?>">
<link rel="apple-touch-icon" href="<?php echo esc_url( $ico . 'apple-touch-icon.png' ); ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Montserrat:wght@400;500;600&display=swap">
<style>
:root{--i:#2A1622;--s:#5C4150;--m:#7E6674;--l:#E8DCE2;--p:#FAF7F8;--r:#F9E6EC;--a:#AE1565;--o:#C8A16A}
*{box-sizing:border-box}
html{-webkit-text-size-adjust:100%}
body{margin:0;background:var(--p);color:var(--i);font:400 16px/1.65 Montserrat,system-ui,sans-serif}
img{max-width:100%;height:auto;display:block}
a{color:var(--a)}
h1,h2,h3{font-family:'Cormorant Garamond',Georgia,serif;font-weight:500;line-height:1.1;margin:0;color:var(--i);text-wrap:balance}
p{margin:0}
.w{width:100%;max-width:1080px;margin:0 auto;padding:0 22px}
.k{font-size:11px;font-weight:600;letter-spacing:.2em;text-transform:uppercase;color:var(--a)}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:10px;min-height:52px;padding:0 30px;background:var(--a);color:#fff;font:600 14px/1 Montserrat,sans-serif;letter-spacing:.06em;text-decoration:none;border:0;border-radius:0;cursor:pointer;transition:background .2s}
.btn:hover{background:#8E1053}
.btn:focus-visible,.r-play:focus-visible,a:focus-visible,summary:focus-visible{outline:2px solid var(--a);outline-offset:3px}
.top{border-bottom:1px solid var(--l);background:#fff}
.top .w{display:flex;align-items:center;justify-content:space-between;gap:16px;height:72px}
.top img{width:118px}
.top a.ent{font-size:13px;font-weight:500;color:var(--s);text-decoration:none;border-bottom:1px solid var(--l);padding-bottom:2px}
.top a.ent:hover{color:var(--a);border-color:var(--a)}
/* venta */
.hero{background:#fff;border-bottom:1px solid var(--l)}
.hero .w{display:grid;gap:24px;padding-top:36px;padding-bottom:52px}
.hero h1{font-size:clamp(2.6rem,5.4vw,3.7rem);margin-top:12px}
.lema{font-family:'Cormorant Garamond',Georgia,serif;font-style:italic;font-size:1.5rem;color:var(--a);margin-top:10px}
.intro{color:var(--s);max-width:34em}
.compra{display:flex;flex-wrap:wrap;align-items:center;gap:18px 22px;margin-top:26px}
.vid{position:relative;background:#1A0F16;aspect-ratio:16/9;overflow:hidden}
.vid video{display:block;width:100%;height:100%;object-fit:cover}
.vid.quieto{cursor:pointer}
.v-play{position:absolute;left:0;bottom:0;height:48px;border:0;border-radius:0;background:#fff;color:var(--i);display:flex;align-items:center;gap:8px;cursor:pointer;padding:0 16px 0 12px;font:600 13px/1 Montserrat,sans-serif;font-variant-numeric:tabular-nums;transition:background .2s,color .2s}
.v-play svg{width:22px;height:22px;color:var(--a)}
.vid.quieto:hover .v-play{background:var(--a);color:#fff}
.vid.quieto:hover .v-play svg{color:#fff}
.v-play:focus-visible{outline:2px solid var(--a);outline-offset:-4px}
@media (min-width:760px){.v-play{height:56px;padding:0 22px 0 16px;font-size:14px}}
.precio{font-family:'Cormorant Garamond',Georgia,serif;font-size:2.4rem;font-weight:500;line-height:1}
.precio small{font:500 12px Montserrat,sans-serif;letter-spacing:.12em;color:var(--m);margin-left:6px}
.nota{margin-top:14px;font-size:13px;color:var(--m)}
.nota a{color:var(--s)}
.recibe{display:grid;gap:34px}
.portada{background:var(--r);padding:22px;justify-self:center;width:100%;max-width:300px}
.portada img{width:100%;box-shadow:0 24px 48px -24px rgba(42,22,34,.45)}
.sec{padding:64px 0;border-bottom:1px solid var(--l)}
.sec.blanca{background:#fff}
.sec h2{font-size:clamp(2rem,5vw,2.8rem);margin-top:10px}
.sub{margin-top:14px;color:var(--s);max-width:40em}
.incluye{list-style:none;margin:34px 0 0;padding:0;display:grid;gap:0;border-top:1px solid var(--l)}
.incluye li{display:grid;grid-template-columns:52px 1fr;gap:6px 14px;padding:22px 0;border-bottom:1px solid var(--l)}
.incluye b{grid-row:span 2;font-family:'Cormorant Garamond',Georgia,serif;font-weight:500;font-size:1.9rem;line-height:1;color:var(--a)}
.incluye h3{font-size:1.45rem}
.incluye p{color:var(--s);font-size:15px}
.cita{margin:30px 0 0;padding:0 0 0 22px;border-left:2px solid var(--a);font-family:'Cormorant Garamond',Georgia,serif;font-style:italic;font-size:1.7rem;line-height:1.3;color:var(--i)}
.cita span{display:block;margin-top:10px;font:500 12px Montserrat,sans-serif;font-style:normal;letter-spacing:.16em;text-transform:uppercase;color:var(--m)}
.txt p+p{margin-top:14px}
.txt p{color:var(--s);max-width:40em}
.pasos{list-style:none;margin:34px 0 0;padding:0;display:grid;gap:26px;counter-reset:p}
.pasos li{counter-increment:p;padding-top:16px;border-top:1px solid var(--i)}
.pasos li::before{content:"0" counter(p);display:block;font:600 11px Montserrat,sans-serif;letter-spacing:.2em;color:var(--a);margin-bottom:10px}
.pasos h3{font-size:1.4rem}
.pasos p{margin-top:6px;color:var(--s);font-size:15px}
.aviso{margin-top:28px;padding:18px 20px;background:var(--r);font-size:15px;color:var(--s)}
.semanas{display:grid;gap:30px;margin-top:34px}
.semana h3{font-size:1.35rem}
.semana .k{display:block;margin-bottom:6px}
.dias{list-style:none;margin:14px 0 0;padding:0;border-top:1px solid var(--l)}
.dias li{display:flex;gap:16px;align-items:baseline;padding:11px 0;border-bottom:1px solid var(--l);font-size:15px}
.dias li b{font:600 12px Montserrat,sans-serif;letter-spacing:.1em;color:var(--a);min-width:22px}
.leidy .w{display:grid;gap:34px;align-items:center}
.leidy figure{margin:0;max-width:340px}
.leidy figure img{width:100%;aspect-ratio:4/5;object-fit:cover;object-position:top}
.leidy figcaption{margin-top:10px;font-size:12px;letter-spacing:.14em;text-transform:uppercase;color:var(--m)}
.faq{margin-top:30px;border-top:1px solid var(--l)}
.faq details{border-bottom:1px solid var(--l)}
.faq summary{list-style:none;cursor:pointer;padding:18px 34px 18px 0;position:relative;font-weight:500}
.faq summary::-webkit-details-marker{display:none}
.faq summary::after{content:"+";position:absolute;right:4px;top:14px;font-size:22px;font-weight:400;color:var(--a)}
.faq details[open] summary::after{content:"−"}
.faq details p{padding:0 0 20px;color:var(--s);font-size:15px;max-width:44em}
.final{text-align:center;background:#fff}
.final .compra{justify-content:center}
.final .sub{margin-left:auto;margin-right:auto}
.pie{padding:34px 0 40px;text-align:center;font-size:12px;color:var(--m)}
.pie img{width:110px;margin:0 auto 12px}
.pie a{color:var(--m)}
/* reto */
main.reto{max-width:780px}
.panel{padding:40px 0 26px}
.panel h1{font-size:clamp(2.3rem,6vw,3.3rem);margin-top:10px}
.avance{margin-top:22px;max-width:420px}
.avance div{display:flex;justify-content:space-between;font-size:13px;color:var(--m);margin-bottom:8px}
.avance div span:last-child{color:var(--i);font-weight:600}
.barra{height:3px;background:var(--l)}
.barra i{display:block;height:100%;width:0;background:var(--a);transition:width .5s}
.diario{display:grid;grid-template-columns:64px 1fr auto;align-items:center;gap:16px;margin-top:26px;padding:14px 16px 14px 14px;background:#fff;border:1px solid var(--l);text-decoration:none;color:var(--i)}
.diario img{width:64px;height:auto}
.diario b{display:block;font-family:'Cormorant Garamond',Georgia,serif;font-weight:500;font-size:1.3rem;line-height:1.15}
.diario small{display:block;font-size:12px;color:var(--m);margin-top:3px}
.diario span.d{font-size:13px;font-weight:600;color:var(--a)}
.diario:hover{border-color:var(--a)}
.panel .vid{margin-top:26px}
.it .vid{margin-top:16px}
.num svg{width:20px;height:20px;display:block}
.aca{margin-top:22px;padding-top:20px;border-top:1px solid var(--l)}
.aca h3{font-size:1.5rem}
.aca p{margin-top:8px;color:var(--s);font-size:15px;max-width:36em}
.aca .cup{color:var(--i)}
.aca .cup b{font-weight:600;color:var(--a)}
.aca .btn{margin-top:18px}
.bot{display:flex;flex-wrap:wrap;gap:0 12px}
.btn.borde{background:none;color:var(--i);box-shadow:inset 0 0 0 1px var(--i)}
.btn.borde:hover{background:var(--i);color:#fff}
.aca .cod{margin-top:16px;font-size:13px;color:var(--m)}
@media (max-width:520px){.bot .btn{width:100%;padding:0 16px}.bot .btn+.btn{margin-top:10px}}
.tip{margin-top:18px;font-size:14px;color:var(--s);max-width:40em}
.lista{list-style:none;margin:10px 0 0;padding:0}
.lista .sem{padding:30px 0 10px;font-family:'Cormorant Garamond',Georgia,serif;font-size:1.45rem;line-height:1.2;border-bottom:1px solid var(--i)}
.lista .sem small{display:block;font:600 11px Montserrat,sans-serif;letter-spacing:.2em;text-transform:uppercase;color:var(--a);margin-bottom:6px}
.it{border-bottom:1px solid var(--l);padding:16px 0}
.fila{display:grid;grid-template-columns:40px 1fr auto;gap:12px;align-items:center}
.num{font-family:'Cormorant Garamond',Georgia,serif;font-size:1.6rem;line-height:1;color:var(--a)}
.nom{font-weight:500;line-height:1.35}
.nom small{display:block;font-size:11px;font-weight:600;letter-spacing:.16em;text-transform:uppercase;color:var(--m);margin-bottom:2px}
.est{font-size:12px;color:var(--m);white-space:nowrap}
.it.is-hecho .est{color:var(--a);font-weight:600}
.it.is-cerrado .num,.it.is-cerrado .nom{color:#B9A9B2}
.it.is-actual{background:#fff;margin:0 -22px;padding:18px 22px;border-left:2px solid var(--a)}
.player{display:grid;grid-template-columns:44px 1fr auto;align-items:center;gap:12px 14px;margin:14px 0 0 52px}
.r-play{width:44px;height:44px;border:0;border-radius:50%;background:var(--a);color:#fff;display:grid;place-items:center;cursor:pointer;padding:0}
.r-play svg{width:16px;height:16px}
.it.is-hecho .r-play{background:var(--i)}
.pista{height:28px;display:flex;align-items:center;cursor:pointer;touch-action:none}
.pista span{display:block;height:3px;width:100%;background:var(--l);position:relative}
.pista i{position:absolute;left:0;top:0;bottom:0;width:0;background:var(--a)}
.tiempo{font-size:12px;color:var(--m);font-variant-numeric:tabular-nums}
.desc{grid-column:2 / -1;justify-self:start;font-size:12px;font-weight:600;color:var(--s);text-decoration:none;border-bottom:1px solid var(--l)}
.desc:hover{color:var(--a);border-color:var(--a)}
.cerr{margin:8px 0 0 52px;font-size:13px;color:var(--m)}
.fin{margin:40px 0 0;padding:30px 24px;background:#fff;border-top:2px solid var(--a);text-align:center}
.fin h2{font-size:2.1rem}
.fin p{margin-top:12px;color:var(--s)}
.fin .op{display:grid;gap:12px;margin-top:22px}
.fin .op a{display:block;padding:16px;border:1px solid var(--l);text-decoration:none;color:var(--i);font-weight:500}
.fin .op a:hover{border-color:var(--a);color:var(--a)}
.toast{position:fixed;left:50%;bottom:22px;transform:translate(-50%,20px);opacity:0;background:var(--i);color:#fff;padding:13px 20px;font-size:14px;transition:.3s;z-index:9;max-width:calc(100% - 32px);text-align:center;pointer-events:none}
.toast.on{opacity:1;transform:translate(-50%,0)}
@media (min-width:760px){
 .hero .w{grid-template-columns:.8fr 1.2fr;grid-template-rows:auto auto;gap:22px 52px;padding-top:64px;padding-bottom:72px}
 .hero .cab{align-self:end}
 .hero .vid{grid-column:2;grid-row:1 / 3;align-self:center}
 .hero .cue{align-self:start}
 .recibe{grid-template-columns:1fr 340px;gap:64px;align-items:center}
 .sec{padding:88px 0}
 .pasos{grid-template-columns:repeat(3,1fr);gap:30px}
 .semanas{grid-template-columns:repeat(3,1fr);gap:28px}
 .leidy .w{grid-template-columns:340px 1fr;gap:56px}
 .fin .op{grid-template-columns:1fr 1fr}
 .portada{max-width:340px;padding:28px}
 .panel{padding-top:56px}
 .it.is-actual{margin:0 -26px;padding:20px 26px}
}
@media (prefers-reduced-motion:reduce){*{transition:none !important}}
</style>
</head>
<body>
<script>
function aeiVideos(en){
	[].forEach.call((en||document).querySelectorAll('.vid'),function(c){
		var v=c.querySelector('video'); if(!v||c.querySelector('.v-play')){ return; }
		var b=document.createElement('button'); b.type='button'; b.className='v-play'; b.setAttribute('aria-label','Reproducir: '+(v.getAttribute('aria-label')||'video'));
		b.innerHTML='<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5.5v13l10.5-6.5z"/></svg><span>'+(c.getAttribute('data-dur')||'Ver')+'</span>';
		v.controls=false; c.appendChild(b); c.classList.add('quieto');
		c.addEventListener('click',function(e){ if(!c.classList.contains('quieto')){ return; } e.preventDefault(); var p=v.play(); if(p&&p.catch){ p.catch(function(){ v.controls=true; }); } });
		v.addEventListener('play',function(){ v.controls=true; c.classList.remove('quieto'); if(b.parentNode){ b.parentNode.removeChild(b); } });
	});
}
document.addEventListener('DOMContentLoaded',function(){ aeiVideos(); });
</script>
<header class="top"><div class="w">
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><img src="<?php echo esc_url( $logo ); ?>" width="395" height="180" alt="Alma e Imagen · The Academy · by Leidy Sepúlveda"></a>
	<?php if ( $acceso || $uid ) : ?>
		<a class="ent" href="<?php echo esc_url( function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_page_permalink( 'myaccount' ) : admin_url( 'profile.php' ) ); ?>">Mi cuenta</a>
	<?php else : ?>
		<a class="ent" href="<?php echo esc_url( $entrar ); ?>">Ya lo compré · Entrar</a>
	<?php endif; ?>
</div></header>
<?php
		if ( $acceso ) {
			aei_reto_pintar_reto( $uid, $admin && 'alumna' !== $vista, $lista, $diario, $portada );
		} else {
			aei_reto_pintar_venta( $lista, $portada, $comprar, $entrar, $precio, (bool) $uid );
		}
		?>
<footer class="pie"><div class="w">
	<img src="<?php echo esc_url( $logo ); ?>" width="395" height="180" alt="" loading="lazy">
	<p>Alma e Imagen · Leidy Sepúlveda · <a href="<?php echo esc_url( home_url( '/' ) ); ?>">almaeimagen.com</a></p>
</div></footer>
</body>
</html>
<?php
	}

	function aei_reto_pintar_venta( $lista, $portada, $comprar, $entrar_comprar, $precio, $con_sesion ) {
		$semanas = array();
		foreach ( $lista as $a ) {
			if ( '' !== $a['semana'] ) {
				$semanas[ $a['semana'] ][] = $a;
			}
		}
		$boton = '<div class="compra"><span class="precio">' . esc_html( $precio ) . '<small>USD</small></span><a class="btn" href="' . esc_url( $comprar ) . '">Comprar el reto</a></div>';
		?>
<main>
<section class="hero"><div class="w">
	<div class="cab">
		<p class="k">Alma e Imagen · Leidy Sepúlveda</p>
		<h1>Reto de 21 días de gratitud</h1>
		<p class="lema">Mira distinto, vive agradecida.</p>
	</div>
	<?php echo aei_reto_video( AEI_RETO_V_HOLA, AEI_RETO_V_HOLA_IMG, 'Bienvenida al reto, con Leidy Sepúlveda', '2:08' ); // phpcs:ignore ?>
	<div class="cue">
		<p class="intro">Una práctica diseñada para transformar no solo lo que dices, sino el lente desde el cual miras tu vida y te miras a ti misma. Cada día, un audio breve y unas líneas en tu diario.</p>
		<?php echo $boton; // phpcs:ignore ?>
		<p class="nota">Pago único. Entras al reto apenas termines de pagar.</p>
		<?php if ( ! $con_sesion ) : ?><p class="nota">¿Ya tienes cuenta en Alma e Imagen? <a href="<?php echo esc_url( $entrar_comprar ); ?>">Inicia sesión para comprar</a></p><?php else : ?><p class="nota">Ya iniciaste sesión: al comprar pasas directo al pago.</p><?php endif; ?>
	</div>
</div></section>

<section class="sec"><div class="w">
	<p class="k">Qué recibes</p>
	<h2>Todo para vivir los 21 días</h2>
	<div class="recibe">
	<ul class="incluye">
		<li><b>22</b><h3>Audios guiados por Leidy</h3><p>Una bienvenida y un audio para cada día, de menos de 4 minutos.</p></li>
		<li><b>35</b><h3>Páginas del Diario de gratitud</h3><p>En PDF: tu punto de partida, una hoja de trabajo para cada día y páginas de diario libre.</p></li>
		<li><b>1</b><h3>Día a la vez</h3><p>Cuando terminas un audio se abre el siguiente. Así el reto se vive en orden y sin prisa.</p></li>
		<li><b>2</b><h3>Formas de escuchar</h3><p>Aquí mismo desde tu celular, o descargando cada audio que ya se abrió.</p></li>
	</ul>
	<?php if ( $portada ) : ?><figure class="portada" style="margin:0"><img src="<?php echo esc_url( $portada ); ?>" width="791" height="1024" alt="Portada del Diario de gratitud, Reto de 21 días" loading="lazy"></figure><?php endif; ?>
	</div>
</div></section>

<section class="sec blanca"><div class="w txt">
	<p class="k">Por qué la gratitud</p>
	<h2>Entrenar la mirada</h2>
	<p class="sub">Nuestro cerebro, por naturaleza, presta más atención a lo que está mal que a lo que está bien. Es un mecanismo de supervivencia, pero hace que pasemos el día contando lo que falta, lo que duele y lo que no salió.</p>
	<p class="sub">Agradecer no es ignorar tus problemas ni forzar una sonrisa cuando algo duele. Es un entrenamiento consciente para reeducar tu atención, regular tu sistema nervioso y recordarle a tu mente todo lo que sí está vivo, presente y disponible para ti.</p>
	<blockquote class="cita">El perdón limpia el espejo y la gratitud ilumina tu reflejo.<span>Leidy Sepúlveda</span></blockquote>
</div></section>

<section class="sec"><div class="w">
	<p class="k">Cómo se vive</p>
	<h2>Cinco a diez minutos al día</h2>
	<ol class="pasos">
		<li><h3>Elige tu momento</h3><p>Al despertar, antes de mirar el teléfono, o en la noche antes de dormir. De preferencia siempre a la misma hora.</p></li>
		<li><h3>Escucha el audio del día</h3><p>Busca un lugar tranquilo, ponte tus audífonos, respira profundo y escucha con el corazón abierto.</p></li>
		<li><h3>Escribe en tu diario</h3><p>Tus tres gratitudes, la pregunta del día y algo que agradeces por adelantado.</p></li>
	</ol>
	<p class="aviso">Si un día no puedes, no pasa nada. Retoma al día siguiente sin culpa: tu avance se guarda solo.</p>
</div></section>

<?php if ( $semanas ) : ?>
<section class="sec blanca"><div class="w">
	<p class="k">Tu camino</p>
	<h2>Tres semanas, de lo más cercano a lo más profundo</h2>
	<div class="semanas">
		<?php
		$s = 0;
		foreach ( $semanas as $nombre => $dias ) :
			$s++;
			$partes = array_map( 'trim', explode( '·', $nombre, 2 ) );
			?>
			<div class="semana">
				<span class="k"><?php echo esc_html( $partes[0] ); ?></span>
				<h3><?php echo esc_html( isset( $partes[1] ) ? $partes[1] : $nombre ); ?></h3>
				<ul class="dias">
					<?php foreach ( $dias as $d ) : ?>
						<li><b><?php echo esc_html( str_pad( preg_replace( '/\D/', '', $d['etiqueta'] ), 2, '0', STR_PAD_LEFT ) ); ?></b><span><?php echo esc_html( $d['nombre'] ); ?></span></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endforeach; ?>
	</div>
</div></section>
<?php endif; ?>

<section class="sec"><div class="w txt">
	<p class="k">Qué puedes esperar</p>
	<h2>Una relación más amable contigo misma</h2>
	<blockquote class="cita">No te prometo que vayan a desaparecer los retos de la vida, pero sí vas a notar una mente más serena, mayor claridad emocional y una capacidad real para reconocer la abundancia en los detalles más sencillos de tu día.<span>Leidy Sepúlveda</span></blockquote>
</div></section>

<section class="sec blanca leidy"><div class="w">
	<figure><img src="https://almaeimagen.com/wp-content/uploads/2026/06/leidy2-600x900.png" width="600" height="900" alt="Leidy Sepúlveda" loading="lazy"><figcaption>Leidy Sepúlveda · Fundadora de Alma e Imagen</figcaption></figure>
	<div class="txt">
		<p class="k">Quién te acompaña</p>
		<h2>Leidy Sepúlveda</h2>
		<p class="sub">Terapeuta y coach de Imagen Integral y de Bienestar, con formación en Inteligencia Emocional y Psicología Positiva, y certificación como coach en Neurociencia.</p>
		<p class="sub">Es la creadora del Método Alma e Imagen, una propuesta que integra la sanidad interior y la proyección física para acompañar a mujeres y adolescentes en procesos de autoconocimiento, amor propio y bienestar emocional.</p>
	</div>
</div></section>

<section class="sec"><div class="w">
	<p class="k">Preguntas</p>
	<h2>Antes de empezar</h2>
	<div class="faq">
		<details><summary>¿Cómo entro después de pagar?</summary><p>Con el correo y la contraseña que creas al comprar. El reto queda siempre en almaeimagen.com/reto-gratitud/ y el diario también te llega al correo con la confirmación de tu compra.</p></details>
		<details><summary>¿Cuánto dura cada audio?</summary><p>Menos de 4 minutos. Con el diario, la práctica completa toma de cinco a diez minutos al día.</p></details>
		<details><summary>¿Qué pasa si un día no puedo?</summary><p>No pasa nada. Retoma al día siguiente sin culpa. El reto sigue donde lo dejaste.</p></details>
		<details><summary>¿Puedo descargar los audios?</summary><p>Sí. Cada audio que ya se abrió tiene su botón para descargarlo, y el diario lo puedes imprimir o llenar en el celular.</p></details>
		<details><summary>¿Es parte de The Academy?</summary><p>En The Academy este reto es parte del Módulo 2. Aquí lo puedes hacer por separado: es completo por sí solo.</p></details>
	</div>
</div></section>

<section class="sec final"><div class="w">
	<p class="k">Empieza hoy</p>
	<h2>21 días para mirar distinto</h2>
	<p class="sub">Un audio, unas líneas y una mirada nueva cada día.</p>
	<?php echo $boton; // phpcs:ignore ?>
</div></section>
</main>
		<?php
	}

	function aei_reto_pintar_reto( $uid, $todo_abierto, $lista, $diario, $portada ) {
		$total  = count( $lista );
		$n      = $todo_abierto ? $total : aei_reto_seguidos( $uid, $total );
		$hechos = aei_reto_hechos( $uid );
		$listos = min( $total, aei_reto_seguidos( $uid, $total ) );
		$u      = wp_get_current_user();
		$nombre = $u && $u->first_name ? $u->first_name : '';
		?>
<main class="w reto">
	<section class="panel">
		<p class="k"><?php echo $nombre ? esc_html( 'Hola, ' . $nombre ) : 'Tu reto'; ?></p>
		<h1>Reto de 21 días de gratitud</h1>
		<div class="avance"><div><span>Tu avance</span><span id="r-cuenta"><?php echo (int) $listos . ' de ' . (int) $total; ?></span></div><div class="barra"><i id="r-barra" style="width:<?php echo $total ? round( $listos / $total * 100 ) : 0; ?>%"></i></div></div>
		<?php echo aei_reto_video( AEI_RETO_V_HOLA, AEI_RETO_V_HOLA_IMG, 'Bienvenida al reto, con Leidy Sepúlveda', '2:08' ); // phpcs:ignore ?>
		<?php if ( $diario ) : ?>
		<a class="diario" href="<?php echo esc_url( $diario ); ?>" download target="_blank" rel="noopener">
			<?php if ( $portada ) : ?><img src="<?php echo esc_url( $portada ); ?>" width="64" height="83" alt=""><?php endif; ?>
			<span><b>Diario de gratitud</b><small>PDF · 35 páginas · una hoja para cada día</small></span>
			<span class="d">Descargar</span>
		</a>
		<?php endif; ?>
		<p class="tip">Escucha con audífonos, en un momento tranquilo, y luego escribe en tu diario. Cuando terminas un audio se abre el siguiente.</p>
	</section>
	<ol class="lista" id="r-lista">
		<?php
		$semana = null;
		foreach ( $lista as $i => $a ) :
			if ( $a['semana'] !== $semana ) {
				$semana = $a['semana'];
				if ( '' !== $semana ) {
					$p = array_map( 'trim', explode( '·', $semana, 2 ) );
					echo '<li class="sem"><small>' . esc_html( $p[0] ) . '</small>' . esc_html( isset( $p[1] ) ? $p[1] : $semana ) . '</li>';
				}
			}
			$hecho   = in_array( $i, $hechos, true );
			$abierto = $todo_abierto || $i <= $n;
			$estado  = $hecho ? 'is-hecho' : ( $abierto ? 'is-actual' : 'is-cerrado' );
			if ( $todo_abierto && ! $hecho ) {
				$estado = 'is-abierto';
			}
			$num = preg_replace( '/\D/', '', $a['etiqueta'] );
			?>
			<li class="it <?php echo esc_attr( $estado ); ?>" data-i="<?php echo (int) $i; ?>" data-dur="<?php echo (int) $a['dur']; ?>"<?php echo $abierto ? ' data-src="' . esc_url( $a['src'] ) . '"' : ''; ?>>
				<div class="fila">
					<span class="num"><?php echo esc_html( str_pad( '' !== $num ? $num : '0', 2, '0', STR_PAD_LEFT ) ); ?></span>
					<span class="nom"><small><?php echo esc_html( $a['etiqueta'] ? $a['etiqueta'] : 'Audio' ); ?></small><?php echo esc_html( $a['nombre'] ); ?></span>
					<span class="est"><?php echo $hecho ? 'Escuchado' : ( $abierto ? esc_html( aei_reto_hora( $a['dur'] ) ) : 'Cerrado' ); ?></span>
				</div>
				<?php if ( ! $abierto ) : ?><p class="cerr">Se abre cuando termines el audio anterior.</p><?php endif; ?>
			</li>
		<?php endforeach; ?>
		<?php if ( $todo_abierto || ( $total && $listos >= $total ) ) : ?>
			<li class="it is-actual" id="r-adios"><?php echo aei_reto_adios_html( $uid ); // phpcs:ignore ?></li>
		<?php else : ?>
			<li class="it is-cerrado" id="r-adios">
				<div class="fila"><span class="num"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5.5v13l10.5-6.5z"/></svg></span><span class="nom"><small>Video</small>Despedida de Leidy</span><span class="est">Cerrado</span></div>
				<p class="cerr">Se abre cuando termines el día 21.</p>
			</li>
		<?php endif; ?>
	</ol>
	<section class="fin" id="r-fin"<?php echo $listos >= $total && $total ? '' : ' hidden'; ?>>
		<p class="k">Completaste el reto</p>
		<h2>Esto es solo el comienzo</h2>
		<p>Ya diste el primer paso: aprendiste a mirar distinto. Si quieres seguir profundizando en tu sanación, aquí estoy para acompañarte.</p>
		<div class="op">
			<a href="https://terapiagratitudleidysepulveda.vercel.app" target="_blank" rel="noopener">Terapia de gratitud</a>
			<a href="https://mentoria1a1almaeimagen.vercel.app" target="_blank" rel="noopener">Mentoría 1 a 1 con Leidy</a>
		</div>
	</section>
</main>
<div class="toast" id="r-toast" role="status" aria-live="polite"></div>
<script>
(function(){
	var REST=<?php echo wp_json_encode( esc_url_raw( rest_url( 'aei/v1/reto/hecho' ) ) ); ?>, NONCE=<?php echo wp_json_encode( wp_create_nonce( 'wp_rest' ) ); ?>;
	var lista=document.getElementById('r-lista'); if(!lista){return;}
	var A=new Audio(); A.preload='metadata';
	var actual=null, oido=0, ultimo=0;
	var PLAY='<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5.5v13l10.5-6.5z"/></svg>', PAUSA='<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z"/></svg>';
	function hora(s){ s=Math.max(0,Math.floor(s||0)); var m=Math.floor(s/60), r=s%60; return m+':'+(r<10?'0':'')+r; }
	function q(el,s){ return el.querySelector(s); }
	function toast(t){ var e=document.getElementById('r-toast'); e.textContent=t; e.classList.add('on'); clearTimeout(e._t); e._t=setTimeout(function(){ e.classList.remove('on'); },3800); }
	function montar(li){
		if(!li.getAttribute('data-src')||q(li,'.player')){ return; }
		var d=document.createElement('div'); d.className='player';
		var dur=+li.getAttribute('data-dur');
		d.innerHTML='<button type="button" class="r-play" aria-label="Reproducir">'+PLAY+'</button><div class="pista" role="slider" aria-label="Avance del audio" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><span><i></i></span></div><span class="tiempo">0:00'+(dur?' / '+hora(dur):'')+'</span><a class="desc" download>Descargar audio</a>';
		q(d,'.desc').href=li.getAttribute('data-src');
		li.appendChild(d);
		var c=q(li,'.cerr'); if(c){ c.parentNode.removeChild(c); }
	}
	function botones(){ var b=lista.querySelectorAll('.r-play'); for(var i=0;i<b.length;i++){ var on=actual&&b[i].closest('.it')===actual&&!A.paused; b[i].innerHTML=on?PAUSA:PLAY; b[i].setAttribute('aria-label',on?'Pausar':'Reproducir'); } }
	function progreso(n,t){ document.getElementById('r-cuenta').textContent=n+' de '+t; document.getElementById('r-barra').style.width=(t?Math.round(n/t*100):0)+'%'; }
	function terminar(li){
		if(!li||li.classList.contains('is-hecho')||li.getAttribute('data-enviando')){ return; }
		li.setAttribute('data-enviando','1');
		fetch(REST,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-WP-Nonce':NONCE},body:JSON.stringify({i:+li.getAttribute('data-i')})})
		.then(function(r){ return r.json(); }).then(function(j){
			li.removeAttribute('data-enviando');
			if(!j||!j.ok){ return; }
			li.classList.remove('is-actual','is-abierto'); li.classList.add('is-hecho'); q(li,'.est').textContent='Escuchado';
			progreso(j.seguidos,j.total);
			if(j.siguiente){
				var n=lista.querySelector('.it[data-i="'+j.siguiente.i+'"]');
				if(n&&!n.getAttribute('data-src')){
					n.setAttribute('data-src',j.siguiente.src); n.classList.remove('is-cerrado'); n.classList.add('is-actual');
					q(n,'.est').textContent=hora(+n.getAttribute('data-dur'));
					montar(n);
					var t=q(n,'.nom').cloneNode(true); var s=q(t,'small'); var et=s?s.textContent:''; if(s){ s.parentNode.removeChild(s); }
					toast('Se abrió '+(et?et.toLowerCase()+': ':'')+t.textContent);
				}
			}else{
				var ad=document.getElementById('r-adios');
				if(ad&&j.adios&&!q(ad,'video')){ ad.innerHTML=j.adios; ad.classList.remove('is-cerrado'); ad.classList.add('is-actual'); aeiVideos(ad); }
				var f=document.getElementById('r-fin'); if(f){ f.hidden=false; }
				toast('Completaste el reto');
			}
		}).catch(function(){ li.removeAttribute('data-enviando'); });
	}
	lista.addEventListener('click',function(e){
		var b=e.target.closest('.r-play');
		if(b){
			var li=b.closest('.it');
			if(actual!==li){ actual=li; oido=0; ultimo=0; A.src=li.getAttribute('data-src'); }
			if(A.paused){ var p=A.play(); if(p&&p.catch){ p.catch(function(){}); } } else { A.pause(); }
			return;
		}
		var pi=e.target.closest('.pista');
		if(pi&&actual&&pi.closest('.it')===actual&&A.duration){
			var r=pi.getBoundingClientRect(); A.currentTime=Math.max(0,Math.min(1,(e.clientX-r.left)/r.width))*A.duration; ultimo=A.currentTime;
		}
	});
	A.addEventListener('play',function(){ var v=document.querySelectorAll('video'); for(var i=0;i<v.length;i++){ v[i].pause(); } });
	document.addEventListener('play',function(e){ if(e.target.tagName==='VIDEO'){ A.pause(); } },true);
	A.addEventListener('play',botones); A.addEventListener('pause',botones);
	A.addEventListener('timeupdate',function(){
		if(!actual){ return; }
		var t=A.currentTime, d=A.duration||+actual.getAttribute('data-dur')||0, paso=t-ultimo;
		if(paso>0&&paso<1.5){ oido+=paso; } ultimo=t;
		var pct=d?Math.min(100,t/d*100):0; q(actual,'.pista i').style.width=pct+'%'; q(actual,'.pista').setAttribute('aria-valuenow',Math.round(pct));
		q(actual,'.tiempo').textContent=hora(t)+(d?' / '+hora(d):'');
		if(d&&oido>=d*0.85){ terminar(actual); }
	});
	A.addEventListener('ended',function(){ terminar(actual); botones(); });
	var items=lista.querySelectorAll('.it[data-src]'); for(var i=0;i<items.length;i++){ montar(items[i]); }
	[].forEach.call(lista.querySelectorAll('.it[data-src][data-dur="0"]'),function(li){ var m=new Audio(); m.preload='metadata'; m.addEventListener('loadedmetadata',function(){ if(!isFinite(m.duration)){ return; } li.setAttribute('data-dur',Math.round(m.duration)); var e=q(li,'.est'); if(e&&!li.classList.contains('is-hecho')){ e.textContent=hora(m.duration); } var ti=q(li,'.tiempo'); if(ti&&li!==actual){ ti.textContent='0:00 / '+hora(m.duration); } }); m.src=li.getAttribute('data-src'); });
	var sig=lista.querySelector('.it.is-actual[data-i]')||(lista.querySelector('.it.is-abierto')?null:lista.querySelector('.it.is-actual')); if(sig&&sig.getAttribute('data-i')!=='0'&&location.hash===''){ setTimeout(function(){ sig.scrollIntoView({block:'center'}); },200); }
})();
</script>
		<?php
	}
}

// Pedido recibido: acceso al reto
add_action( 'woocommerce_before_thankyou', function ( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! $order || ! $order->is_paid() ) {
		return;
	}
	$tiene = false;
	foreach ( $order->get_items() as $item ) {
		if ( AEI_RETO_PRODUCTO === (int) $item->get_product_id() ) {
			$tiene = true;
			break;
		}
	}
	if ( ! $tiene ) {
		return;
	}
	$nombre = trim( (string) $order->get_billing_first_name() );
	?>
	<div class="aei-ty">
		<p class="aei-k">Reto de 21 días de gratitud</p>
		<h2><?php echo $nombre ? esc_html( 'Gracias, ' . $nombre . '.' ) : 'Gracias.'; ?> Tu reto ya está abierto.</h2>
		<p>Empieza por la bienvenida. Cada audio que terminas abre el siguiente, y el diario ya lo puedes descargar.</p>
		<a class="aei-btn" href="<?php echo esc_url( get_permalink( AEI_RETO_PAGINA ) ); ?>">Empezar el reto</a>
	</div>
	<?php
}, 6 );

// Correo de compra: si el pedido es solo el reto, no dice «está en camino»
foreach ( array( 'subject', 'heading' ) as $aei_parte ) {
	add_filter( 'woocommerce_email_' . $aei_parte . '_customer_completed_order', function ( $texto, $order ) {
		if ( ! $order instanceof WC_Order || 1 !== count( $order->get_items() ) ) {
			return $texto;
		}
		$item = current( $order->get_items() );
		return AEI_RETO_PRODUCTO === (int) $item->get_product_id() ? 'Tu Reto de 21 días de gratitud ya está abierto' : $texto;
	}, 20, 2 );
}

// Mi cuenta: acceso al reto para quien lo compró
add_action( 'woocommerce_account_dashboard', function () {
	$uid = get_current_user_id();
	if ( ! $uid || ! ( aei_reto_comprado( $uid ) || current_user_can( 'manage_options' ) ) ) {
		return;
	}
	$total  = count( aei_reto_audios() );
	$listos = $total ? aei_reto_seguidos( $uid, $total ) : 0;
	$pct    = $total ? (int) round( $listos / $total * 100 ) : 0;
	$foto   = wp_get_attachment_image_url( AEI_RETO_PORTADA, 'thumbnail' );
	?>
	<div class="aei-curso">
		<?php if ( $foto ) : ?><img src="<?php echo esc_url( $foto ); ?>" alt="" width="96" height="96" loading="lazy"><?php endif; ?>
		<div class="aei-curso-txt">
			<p class="aei-k">Tu reto</p>
			<h3>Reto de 21 días de gratitud</h3>
			<div class="aei-avance"><span>Avance</span><span><?php echo (int) $listos . ' de ' . (int) $total; ?></span></div>
			<div class="aei-barra"><i style="width:<?php echo (int) $pct; ?>%"></i></div>
		</div>
		<a class="aei-btn" href="<?php echo esc_url( get_permalink( AEI_RETO_PAGINA ) ); ?>"><?php echo $listos > 0 ? 'Continuar' : 'Empezar el reto'; ?></a>
	</div>
	<?php
}, 15 );

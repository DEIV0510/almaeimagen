<?php
/*
 * Snippet "Mentoría con Leidy" (Code Snippets, global).
 * Producto 328 «Mentoría con Leidy», USD 997, oculto en la tienda. Incluye el acceso a The Academy (curso 58).
 * - Carrito: debajo del curso, dos opciones para elegir: «Ingreso a la academia» (143) o «Quiero hacer la mentoría
 *   con Leidy» (328). Cada opción lleva a /inscribirme/?plan=… (snippet "Inscribirme"), que cambia el producto.
 * - Nunca quedan los dos en el carrito.
 * - Al pagarse (pedido en procesando o completado) inscribe a la compradora en el curso 58.
 * - Pedido recibido: aviso de acceso al curso también para la mentoría.
 * El cupón VIP solo aplica al producto 143, así que no rebaja la mentoría.
 */
if ( ! defined( 'AEI_MENTORIA' ) ) {
	define( 'AEI_MENTORIA', 328 );
}

if ( ! function_exists( 'aei_mentoria_visible' ) ) {
	// true = la ve todo el mundo (publicada el 10-dic). false = solo la administradora.
	function aei_mentoria_visible() {
		$publica = true;
		return $publica || current_user_can( 'manage_options' );
	}
}

if ( ! function_exists( 'aei_mentoria_en_pedido' ) ) {
	function aei_mentoria_en_pedido( $order ) {
		foreach ( $order->get_items() as $item ) {
			if ( AEI_MENTORIA === (int) $item->get_product_id() ) {
				return true;
			}
		}
		return false;
	}
}

// Nunca los dos productos a la vez
add_action( 'woocommerce_add_to_cart', function ( $key, $product_id ) {
	$product_id = (int) $product_id;
	$otro       = AEI_MENTORIA === $product_id ? 143 : ( 143 === $product_id ? AEI_MENTORIA : 0 );
	if ( ! $otro || ! WC()->cart ) {
		return;
	}
	$k = WC()->cart->find_product_in_cart( WC()->cart->generate_cart_id( $otro ) );
	if ( $k ) {
		WC()->cart->remove_cart_item( $k );
	}
}, 10, 2 );

// Inscripción al curso cuando se paga la mentoría
if ( ! function_exists( 'aei_mentoria_inscribir' ) ) {
	function aei_mentoria_inscribir( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order || ! aei_mentoria_en_pedido( $order ) || $order->get_meta( '_aei_mentoria_inscrita' ) ) {
			return;
		}
		$uid = (int) $order->get_customer_id();
		if ( ! $uid || ! function_exists( 'tutor_utils' ) || ! class_exists( '\Tutor\Models\EnrollmentModel' ) ) {
			$order->add_order_note( 'Mentoría pagada sin cuenta de usuaria: inscríbela a mano en The Academy.' );
			$order->update_meta_data( '_aei_mentoria_inscrita', 'sin-cuenta' );
			$order->save();
			return;
		}
		try {
			if ( ! tutor_utils()->is_enrolled( 58, $uid ) ) {
				// Sin número de pedido a propósito: así Tutor no cambia la inscripción cuando cambie el estado del pedido.
				$enrol_id = \Tutor\Models\EnrollmentModel::do_enroll( 58, 0, $uid );
				if ( $enrol_id ) {
					tutor_utils()->course_enrol_status_change( $enrol_id, 'completed' );
				}
			}
			if ( tutor_utils()->is_enrolled( 58, $uid ) ) {
				$order->add_order_note( 'Inscrita en The Academy por la mentoría.' );
				$order->update_meta_data( '_aei_mentoria_inscrita', current_time( 'mysql' ) );
			} else {
				$order->add_order_note( 'No se pudo inscribir sola en The Academy: inscríbela a mano.' );
			}
			$order->save();
		} catch ( \Throwable $e ) {
			$order->add_order_note( 'Error al inscribir en The Academy: ' . $e->getMessage() );
		}
	}
}
add_action( 'woocommerce_order_status_processing', 'aei_mentoria_inscribir', 20 );
add_action( 'woocommerce_order_status_completed', 'aei_mentoria_inscribir', 20 );

// Pedido recibido
add_action( 'woocommerce_before_thankyou', function ( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! $order || ! $order->is_paid() || ! aei_mentoria_en_pedido( $order ) ) {
		return;
	}
	$nombre = trim( (string) $order->get_billing_first_name() );
	?>
	<div class="aei-ty">
		<p class="aei-k">Pedido n.º <?php echo esc_html( $order->get_order_number() ); ?></p>
		<h2><?php echo $nombre ? esc_html( 'Gracias, ' . $nombre . '.' ) : 'Gracias.'; ?> Tu mentoría con Leidy quedó registrada.</h2>
		<p>Ya tienes acceso a The Academy. Entra cuando quieras con tu correo y tu contraseña.</p>
		<a class="aei-btn" href="<?php echo esc_url( get_permalink( 58 ) ); ?>">Entrar al curso</a>
	</div>
	<?php
}, 5 );

// Carrito: elegir academia o mentoría
add_action( 'wp_footer', function () {
	if ( ! function_exists( 'is_cart' ) || ! is_cart() || ! WC()->cart || ! aei_mentoria_visible() ) {
		return;
	}
	$cart  = WC()->cart;
	$k_aca = $cart->find_product_in_cart( $cart->generate_cart_id( 143 ) );
	$k_men = $cart->find_product_in_cart( $cart->generate_cart_id( AEI_MENTORIA ) );
	if ( ! $k_aca && ! $k_men ) {
		return;
	}
	$p_aca = wc_get_product( 143 );
	$p_men = wc_get_product( AEI_MENTORIA );
	if ( ! $p_aca || ! $p_men ) {
		return;
	}
	$precio = function ( $p ) {
		return 'USD ' . number_format_i18n( (float) $p->get_price(), 0 );
	};
	$opciones = array(
		array(
			'on'     => (bool) $k_aca,
			'url'    => add_query_arg( 'plan', 'academia', home_url( '/inscribirme/' ) ),
			'titulo' => 'Ingreso a la academia',
			'nota'   => 'Acceso completo a The Academy.',
			'precio' => $precio( $p_aca ),
		),
		array(
			'on'     => (bool) $k_men,
			'url'    => add_query_arg( 'plan', 'mentoria', home_url( '/inscribirme/' ) ),
			'titulo' => 'Quiero hacer la mentoría con Leidy',
			'nota'   => 'Mentoría con Leidy y acceso completo a The Academy.',
			'precio' => $precio( $p_men ),
		),
	);
	?>
<template id="aei-plan-tpl">
	<div id="aei-plan">
		<p class="aei-plan-k" id="aei-plan-k">Elige cómo quieres entrar</p>
		<div class="aei-plan-ops" role="radiogroup" aria-labelledby="aei-plan-k">
		<?php foreach ( $opciones as $o ) : ?>
			<a class="aei-op<?php echo $o['on'] ? ' is-on' : ''; ?>" href="<?php echo esc_url( $o['url'] ); ?>" role="radio" aria-checked="<?php echo $o['on'] ? 'true' : 'false'; ?>" aria-label="<?php echo esc_attr( $o['titulo'] . ', ' . $o['precio'] ); ?>">
				<span class="aei-op-dot" aria-hidden="true"></span>
				<span class="aei-op-txt"><b><?php echo esc_html( $o['titulo'] ); ?></b><small><?php echo esc_html( $o['nota'] ); ?></small></span>
				<span class="aei-op-precio"><?php echo esc_html( $o['precio'] ); ?></span>
			</a>
		<?php endforeach; ?>
		</div>
		<p class="aei-plan-nota">Las dos opciones te dan acceso a la academia.</p>
	</div>
</template>
<style id="aei-plan-css">
#aei-plan{margin:22px 0 14px;font-family:'Montserrat',sans-serif;}
#aei-plan .aei-plan-k{margin:0 0 10px;font-size:11px;font-weight:600;letter-spacing:.18em;text-transform:uppercase;color:#8A7280;}
#aei-plan .aei-plan-ops{display:grid;gap:10px;}
#aei-plan .aei-op{display:flex;align-items:center;gap:14px;padding:16px 18px;border:1px solid #E8DCE2;background:#fff;color:#2A1622 !important;text-decoration:none !important;border-radius:0;transition:border-color .15s,background-color .15s;}
#aei-plan .aei-op:hover{border-color:#C9A9BA;}
#aei-plan .aei-op.is-on{border-color:#AE1565;background:#FDF8FA;cursor:default;}
#aei-plan .aei-op:focus-visible{outline:2px solid #2A1622;outline-offset:2px;}
#aei-plan .aei-op-dot{flex:none;width:18px;height:18px;border:1px solid #8A7280;border-radius:50%;box-sizing:border-box;position:relative;background:#fff;}
#aei-plan .aei-op.is-on .aei-op-dot{border-color:#AE1565;}
#aei-plan .aei-op.is-on .aei-op-dot::after{content:"";position:absolute;inset:4px;border-radius:50%;background:#AE1565;}
#aei-plan .aei-op-txt{flex:1;min-width:0;display:flex;flex-direction:column;gap:3px;}
#aei-plan .aei-op-txt b{font-size:14px;font-weight:600;line-height:1.35;}
#aei-plan .aei-op-txt small{font-size:13px;line-height:1.45;color:#8A7280;}
#aei-plan .aei-op-precio{flex:none;font-size:15px;font-weight:600;white-space:nowrap;}
#aei-plan .aei-plan-nota{margin:10px 0 0;font-size:13px;color:#5C4150;}
#aei-plan.is-busy .aei-op{pointer-events:none;opacity:.6;}
@media (max-width:480px){#aei-plan .aei-op{padding:14px;gap:12px;align-items:flex-start;}#aei-plan .aei-op-dot{margin-top:2px;}}
</style>
<script>
(function(){
	var tpl=document.getElementById('aei-plan-tpl');
	if(!tpl) return;
	function poner(){
		if(document.getElementById('aei-plan')) return true;
		var items=document.querySelector('.wc-block-cart .wc-block-cart-items');
		if(!items||!items.querySelector('.wc-block-cart-items__row')) return false;
		var nodo=tpl.content.firstElementChild.cloneNode(true);
		items.parentNode.insertBefore(nodo,items.nextSibling);
		nodo.addEventListener('click',function(e){
			var a=e.target.closest('a.aei-op');
			if(!a) return;
			if(a.classList.contains('is-on')){ e.preventDefault(); return; }
			nodo.classList.add('is-busy');
			nodo.setAttribute('aria-busy','true');
		});
		return true;
	}
	poner();
	var mo=new MutationObserver(function(){
		var items=document.querySelector('.wc-block-cart .wc-block-cart-items');
		var plan=document.getElementById('aei-plan');
		if(plan&&!items){ plan.parentNode.removeChild(plan); return; }
		poner();
	});
	mo.observe(document.body,{childList:true,subtree:true});
})();
</script>
	<?php
}, 60 );

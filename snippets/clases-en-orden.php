<?php
/*
 * Snippet "Clases en orden: llevar a la clase abierta" (Code Snippets, front-end).
 * El curso 58 tiene el desbloqueo de Tutor «una clase tras otra» (enable_content_drip + unlock_sequentially):
 * cada clase se abre cuando la alumna marca la anterior como completada.
 * Si una alumna abre una clase bloqueada (desde la tarjeta de un módulo, un enlace guardado, etc.), en vez de la
 * página de bloqueo de Tutor la lleva a la última clase que tiene abierta y le muestra un aviso corto.
 * Administradoras y profesoras ven todo abierto (regla de Tutor).
 */
add_action( 'template_redirect', function () {
	if ( ! is_user_logged_in() || ! is_singular( 'lesson' ) || ! function_exists( 'tutor_utils' ) ) {
		return;
	}
	if ( ! class_exists( 'TUTOR_CONTENT_DRIP\ContentDrip' ) ) {
		return;
	}
	$id    = (int) get_queried_object_id();
	$curso = (int) tutor_utils()->get_course_id_by_content( $id );
	if ( ! $curso || tutor_utils()->has_user_course_content_access( get_current_user_id(), $curso ) ) {
		return;
	}
	if ( ! tutor_utils()->is_enrolled( $curso ) ) {
		return;
	}
	try {
		$rc   = new ReflectionClass( 'TUTOR_CONTENT_DRIP\ContentDrip' );
		$drip = $rc->newInstanceWithoutConstructor();
		if ( ! $drip->is_lock_lesson( $id ) ) {
			return;
		}
		$destino = $id;
		$vueltas = 0;
		while ( $vueltas++ < 200 && $drip->is_lock_lesson( $destino ) ) {
			$prev = (int) tutor_utils()->get_course_previous_content_id( $destino );
			if ( ! $prev ) {
				break;
			}
			$destino = $prev;
		}
	} catch ( \Throwable $e ) {
		return;
	}
	if ( $destino === $id ) {
		return;
	}
	nocache_headers();
	wp_safe_redirect( add_query_arg( 'bloqueada', '1', get_permalink( $destino ) ) );
	exit;
}, 5 );

// Aviso al llegar desde una clase bloqueada
add_action( 'wp_footer', function () {
	if ( ! is_singular( 'lesson' ) || empty( $_GET['bloqueada'] ) ) {
		return;
	}
	?>
<div id="aei-orden" role="status">
	<p>La clase que abriste se desbloquea cuando completes esta. Al terminarla, márcala como completada y se abre la siguiente.</p>
	<button type="button" aria-label="Cerrar aviso">&times;</button>
</div>
<style>
#aei-orden{position:fixed;left:50%;bottom:24px;transform:translateX(-50%);z-index:99999;display:flex;align-items:flex-start;gap:14px;width:min(560px,calc(100% - 32px));box-sizing:border-box;padding:16px 16px 16px 20px;background:#fff;border:1px solid #E8DCE2;border-left:2px solid #AE1565;box-shadow:0 18px 40px -24px rgba(42,22,34,.45);font-family:'Montserrat',sans-serif;}
#aei-orden p{margin:0;font-size:14px;line-height:1.55;color:#2A1622;}
#aei-orden button{flex:none;width:28px;height:28px;margin:-4px -4px 0 0;padding:0;border:0;background:transparent;color:#8A7280;font-size:22px;line-height:1;cursor:pointer;}
#aei-orden button:hover{color:#AE1565;}
</style>
<script>
(function(){
	var box=document.getElementById('aei-orden');
	if(!box) return;
	try{ var u=new URL(location.href); u.searchParams.delete('bloqueada'); history.replaceState(null,'',u.pathname+u.search+u.hash); }catch(e){}
	function cerrar(){ if(box&&box.parentNode){ box.parentNode.removeChild(box); } }
	box.querySelector('button').addEventListener('click',cerrar);
	setTimeout(cerrar,12000);
})();
</script>
	<?php
}, 50 );

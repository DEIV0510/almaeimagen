<?php
/*
 * Snippet "Registro con contraseña" (Code Snippets, global).
 * El registro de WordPress (wp-login.php?action=register) solo pedía usuario y correo y mandaba la contraseña
 * por correo; al iniciar sesión pedía contraseña y las alumnas se perdían.
 * Ahora: la alumna elige su contraseña al registrarse, queda con la sesión iniciada y llega al curso para comprarlo.
 * No se le envía el correo de "crea tu contraseña" (sí el aviso al administrador).
 */

// Campos de contraseña en el formulario de registro
add_action( 'register_form', function () { ?>
	<p class="aei-reg-pass">
		<label for="aei_pass1">Contraseña</label>
		<input type="password" name="aei_pass1" id="aei_pass1" class="input" size="25" autocomplete="new-password" minlength="8" required>
	</p>
	<p class="aei-reg-pass">
		<label for="aei_pass2">Confirma tu contraseña</label>
		<input type="password" name="aei_pass2" id="aei_pass2" class="input" size="25" autocomplete="new-password" minlength="8" required>
	</p>
	<p class="aei-reg-nota">Mínimo 8 caracteres. Con tu correo y esta contraseña entras siempre.</p>
<?php } );

// Validación
add_filter( 'registration_errors', function ( $errors ) {
	$p1 = isset( $_POST['aei_pass1'] ) ? (string) wp_unslash( $_POST['aei_pass1'] ) : '';
	$p2 = isset( $_POST['aei_pass2'] ) ? (string) wp_unslash( $_POST['aei_pass2'] ) : '';
	if ( '' === $p1 ) {
		$errors->add( 'aei_pass_vacia', '<strong>Error:</strong> escribe una contraseña.' );
	} elseif ( strlen( $p1 ) < 8 ) {
		$errors->add( 'aei_pass_corta', '<strong>Error:</strong> la contraseña debe tener al menos 8 caracteres.' );
	} elseif ( $p1 !== $p2 ) {
		$errors->add( 'aei_pass_distinta', '<strong>Error:</strong> las dos contraseñas no coinciden.' );
	}
	return $errors;
} );

// Al crear la cuenta: guardar su contraseña, avisar solo al administrador e iniciar sesión
add_action( 'login_form_register', function () {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['aei_pass1'] ) ) {
		return;
	}
	remove_action( 'register_new_user', 'wp_send_new_user_notifications' );
	add_action( 'register_new_user', function ( $user_id ) {
		$pass = (string) wp_unslash( $_POST['aei_pass1'] );
		wp_set_password( $pass, $user_id );
		delete_user_meta( $user_id, 'default_password_nag' ); // la eligió ella, no es automática
		wp_send_new_user_notifications( $user_id, 'admin' );
		wp_set_current_user( $user_id );
		wp_set_auth_cookie( $user_id, true, is_ssl() );
	} );
} );

// Después del registro: a donde pidió el enlace (p. ej. /inscribirme/ → carrito) o, si no, al curso
add_filter( 'registration_redirect', function ( $to ) {
	if ( $to && wp_validate_redirect( $to, '' ) ) {
		return $to;
	}
	$curso = get_permalink( 58 );
	return $curso ? $curso : home_url( '/courses/alma-e-imagen-the-academy/' );
} );

// En el registro ya no aplica "recibirás confirmación por correo"
add_action( 'login_head', function () {
	if ( ( $_REQUEST['action'] ?? '' ) !== 'register' ) {
		return;
	} ?>
<style id="aei-reg-pass">
#reg_passmail{display:none !important;}
.login .aei-reg-nota{margin:-6px 0 20px !important;font-size:13px;line-height:1.5;color:#6B5060;}
</style>
<?php }, 1000 );

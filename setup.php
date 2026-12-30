<?php
/** One-time setup on the computer that runs XAMPP. It locks itself once the site is set up. */
require __DIR__ . '/app/boot.php';
$ip   = $_SERVER['REMOTE_ADDR'] ?? '';
$host = strtolower( preg_replace( '/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '' ) );
if ( ! in_array( $ip, array( '127.0.0.1', '::1' ), true ) || ! in_array( $host, array( 'localhost', '127.0.0.1', '[::1]' ), true ) ) {
	http_response_code( 403 );
	exit( 'This page only works on the computer the site is installed on, at http://localhost.' );
}
if ( config() ) {
	go( '' );
}
$need = array();
if ( PHP_VERSION_ID < 70400 ) {
	$need[] = 'PHP 7.4 or newer. This computer has ' . PHP_VERSION . '.';
}
foreach ( array( 'pdo_mysql', 'mbstring', 'fileinfo', 'json', 'openssl', 'zlib' ) as $x ) {
	if ( ! extension_loaded( $x ) ) {
		$need[] = 'The PHP extension “' . $x . '”. Switch it on in php.ini.';
	}
}
foreach ( array( STORE, ROOT . '/uploads' ) as $d ) {
	if ( ! is_writable( $d ) ) {
		$need[] = 'Permission to save files in ' . basename( $d ) . '.';
	}
}
$err = '';
$c   = array( 'host' => '127.0.0.1', 'name' => 'nilotes_connection', 'user' => 'root', 'pass' => '' );
if ( ! $need && is_post() ) {
	foreach ( $c as $k => $v ) {
		$c[ $k ] = isset( $_POST[ 'db_' . $k ] ) && is_string( $_POST[ 'db_' . $k ] ) ? trim( $_POST[ 'db_' . $k ] ) : $v;
	}
	$pw = is_string( $_POST['password'] ?? null ) ? $_POST['password'] : '';
	if ( ! csrf_ok() ) {
		$err = 'The page had been open too long. Please try again.';
	} elseif ( ! post( 'name' ) || ! filter_var( post( 'email' ), FILTER_VALIDATE_EMAIL ) ) {
		$err = 'Enter your name and a working email address.';
	} elseif ( strlen( $pw ) < 10 ) {
		$err = 'Choose a password of at least 10 characters.';
	} elseif ( ! preg_match( '/^[A-Za-z0-9_]{1,60}$/', $c['name'] ) ) {
		$err = 'Use only letters, numbers and underscores in the database name.';
	} else {
		$step = 'connect';
		try {
			connect( $c, false )->exec( "CREATE DATABASE IF NOT EXISTS `{$c['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci" );
			$pdo  = connect( $c );
			$step = 'build';
			foreach ( explode( ";\n", file_get_contents( ROOT . '/app/schema.sql' ) ) as $sql ) {
				if ( trim( $sql ) ) {
					$pdo->exec( $sql );
				}
			}
			$used = (int) $pdo->query( 'SELECT COUNT(*) FROM users' )->fetchColumn();
			file_put_contents( STORE . '/config.php', "<?php\n// Settings for this computer. Never share this file or add it to GitHub.\nreturn " . var_export( $c + array( 'mode' => 'local' ), true ) . ";\n", LOCK_EX );
			if ( function_exists( 'opcache_invalidate' ) ) {
				opcache_invalidate( STORE . '/config.php', true );
			}
			$GLOBALS['fresh'] = $c + array( 'mode' => 'local' );
			if ( ! $used ) {
				require ROOT . '/app/seed.php';
				db()->beginTransaction();
				$id = insert( 'users', array( 'name' => mb_substr( post( 'name' ), 0, 110 ), 'email' => mb_strtolower( post( 'email' ) ), 'password' => password_hash( $pw, PASSWORD_DEFAULT ), 'role' => 'admin', 'created' => now() ) );
				seed();
				db()->commit();
				sign_in( row( 'SELECT * FROM users WHERE id=?', array( $id ) ) );
				go( 'admin/' );
			}
			go( 'admin/login' );
		} catch ( Throwable $x ) {
			error_log( (string) $x );
			if ( is_file( STORE . '/config.php' ) ) {
				unlink( STORE . '/config.php' );
			}
			$err = 'connect' === $step ? 'MySQL did not answer. Check that MySQL is started in the XAMPP Control Panel and that the database user name and password are right.' : 'Setup stopped part-way. The reason is in storage/errors.log.';
		}
	}
}
?><!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Set up Nilotes Connection</title>
<style>@font-face{font-family:O;src:url(assets/fonts/montserrat.woff2);font-weight:400 900}body{background:#fff;color:#24130C;font:17px/1.6 O,sans-serif;max-width:560px;margin:8vh auto;padding:0 24px}h1{font:600 38px/1.12 O,sans-serif;letter-spacing:-.03em;margin:0 0 20px}label{font-weight:600;display:block;margin:16px 0 0}input{font:inherit;width:100%;box-sizing:border-box;padding:10px;border:1px solid #9a8f80;border-radius:7px}button{font:600 17px O,sans-serif;background:#FF9528;color:#24130C;border:0;border-radius:7px;padding:16px 26px;margin:24px 0;cursor:pointer}.e{border-left:6px solid #a3271a;background:#fff;padding:14px 18px}.t{border-left:6px solid #FF9528;background:#fff;padding:14px 18px}summary{cursor:pointer;margin-top:16px}</style>
<img src="assets/logo.png" alt="Nilotes Connection" width="190"><h1>Set up the website on this computer</h1>
<?php if ( $need ) : ?><p>This computer still needs:</p><?php foreach ( $need as $n ) : ?><p class="e"><?= e( $n ) ?></p><?php endforeach; else : ?>
<p>This creates the database, fills it with the starting content and makes your own sign-in. Apache and MySQL must both be running in the XAMPP Control Panel.</p>
<?php if ( $err ) : ?><p class="e" role="alert"><?= e( $err ) ?></p><?php endif; if ( ! extension_loaded( 'gd' ) ) : ?><p class="t">Photographs will upload but will not be made smaller until you switch on image support: in the XAMPP Control Panel choose Apache, Config, php.ini, remove the semicolon before “extension=gd”, save, and restart Apache.</p><?php endif; ?>
<?= form_open( url( 'setup.php' ) ) ?><label for="n">Your name</label><input id="n" name="name" required autocomplete="name" value="<?= e( post( 'name' ) ) ?>"><label for="m">Your email, used to sign in</label><input id="m" name="email" type="email" required autocomplete="username" value="<?= e( post( 'email' ) ) ?>"><label for="p">Choose a password, at least 10 characters</label><input id="p" name="password" type="password" required minlength="10" autocomplete="new-password">
<details<?= $err ? ' open' : '' ?>><summary>Database details (the usual XAMPP ones are filled in)</summary><label for="d1">Database name</label><input id="d1" name="db_name" value="<?= e( $c['name'] ) ?>"><label for="d2">Database user</label><input id="d2" name="db_user" value="<?= e( $c['user'] ) ?>"><label for="d3">Database password (blank on a new XAMPP)</label><input id="d3" name="db_pass" type="password" autocomplete="off"><label for="d4">Server</label><input id="d4" name="db_host" value="<?= e( $c['host'] ) ?>"></details>
<button>Create the website</button></form><?php endif; ?></html>

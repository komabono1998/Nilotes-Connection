<?php
function db() {
	static $pdo = null;
	if ( ! $pdo ) {
		$pdo = connect( config() );
	}
	return $pdo;
}
function connect( $c, $with_name = true ) {
	$p = explode( ':', $c['host'] );
	return new PDO( 'mysql:host=' . $p[0] . ';port=' . (int) ( $p[1] ?? 3306 ) . ( $with_name ? ';dbname=' . $c['name'] : '' ) . ';charset=utf8mb4', $c['user'], $c['pass'], array(
		PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_TIMEOUT => 5,
	) );
}
function q( $sql, $args = array() ) {
	$s = db()->prepare( $sql );
	$s->execute( array_values( $args ) );
	return $s;
}
function rows( $sql, $args = array() ) {
	return q( $sql, $args )->fetchAll();
}
function row( $sql, $args = array() ) {
	$r = q( $sql, $args )->fetch();
	return $r ? $r : null;
}
function val( $sql, $args = array() ) {
	return q( $sql, $args )->fetchColumn();
}
/** Table and column names come from code only, never from a visitor. */
function insert( $table, $data ) {
	q( "INSERT INTO `$table` (`" . implode( '`,`', array_keys( $data ) ) . '`) VALUES (' . rtrim( str_repeat( '?,', count( $data ) ), ',' ) . ')', $data );
	return (int) db()->lastInsertId();
}
function update( $table, $data, $id ) {
	$set = implode( ',', array_map( function ( $k ) {
		return "`$k`=?";
	}, array_keys( $data ) ) );
	return q( "UPDATE `$table` SET $set WHERE id=?", array_merge( array_values( $data ), array( $id ) ) )->rowCount();
}
function now() {
	return date( 'Y-m-d H:i:s' );
}

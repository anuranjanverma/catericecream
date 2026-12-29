<?php
// Stand-in for the SiteGround Site Tools socket: answers one request, records it, exits (max 20 s).
if ( 'cli' !== PHP_SAPI ) { exit; }
[ , $port, $file, $reply ] = $argv;
$server = stream_socket_server( "tcp://127.0.0.1:$port", $n, $e ) ?: exit( 1 );
file_put_contents( "$file.ready", '1' );
if ( $c = @stream_socket_accept( $server, 20 ) ) {
	file_put_contents( $file, fgets( $c ) );
	fwrite( $c, 'ok' === $reply ? "{\"id\":1}\n" : ( 'error' === $reply ? "{\"err_code\":5,\"message\":\"x\"}\n" : "\n" ) );
	fclose( $c );
}

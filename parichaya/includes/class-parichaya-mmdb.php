<?php
/**
 * Minimal reader for MaxMind DB files (GeoLite2 City), so locations are looked up on your own
 * server without sending visitors' IP addresses anywhere. Format: https://maxmind.github.io/MaxMind-DB/
 *
 * @package Parichaya
 */

defined( 'ABSPATH' ) || exit;

/**
 * MaxMind DB reader.
 */
class Parichaya_Mmdb {

	const MARKER = "\xAB\xCD\xEFMaxMind.com";

	/**
	 * File handle.
	 *
	 * @var resource|null
	 */
	private $fh = null;

	/**
	 * Metadata.
	 *
	 * @var array
	 */
	public $meta = array();

	/**
	 * Search tree size in bytes.
	 *
	 * @var int
	 */
	private $tree_size = 0;

	/**
	 * Start of the data section.
	 *
	 * @var int
	 */
	private $data_start = 0;

	/**
	 * Node where IPv4 addresses start in an IPv6 tree.
	 *
	 * @var int|null
	 */
	private $ipv4_start = null;

	/**
	 * Open a database.
	 *
	 * @param string $file Path.
	 * @throws Exception When the file is not a MaxMind DB.
	 */
	public function __construct( $file ) {
		$this->fh = @fopen( $file, 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen, WordPress.PHP.NoSilencedErrors.Discouraged -- Binary random access to a local database file.
		if ( ! $this->fh ) {
			throw new Exception( 'Cannot open database.' );
		}
		$size = (int) filesize( $file );
		$tail = min( $size, 128 * 1024 );
		fseek( $this->fh, $size - $tail );
		$buf = fread( $this->fh, $tail ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread -- Binary read.
		$pos = strrpos( $buf, self::MARKER );
		if ( false === $pos ) {
			throw new Exception( 'Not a MaxMind DB file.' );
		}
		$meta_start = $size - $tail + $pos + strlen( self::MARKER );
		$off        = $meta_start;
		$this->meta = $this->decode( $off, $meta_start );
		if ( ! is_array( $this->meta ) || empty( $this->meta['node_count'] ) || empty( $this->meta['record_size'] ) ) {
			throw new Exception( 'Bad metadata.' );
		}
		$this->tree_size  = (int) ( $this->meta['record_size'] * 2 / 8 * $this->meta['node_count'] );
		$this->data_start = $this->tree_size + 16;
	}

	/**
	 * Close.
	 */
	public function __destruct() {
		if ( $this->fh ) {
			fclose( $this->fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Binary file.
		}
	}

	/**
	 * Read bytes.
	 *
	 * @param int $off Offset.
	 * @param int $len Length.
	 * @return string
	 */
	private function read( $off, $len ) {
		if ( $len <= 0 ) {
			return '';
		}
		fseek( $this->fh, $off );
		$s = fread( $this->fh, $len ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread -- Binary read.
		return false === $s ? '' : $s;
	}

	/**
	 * Unsigned big-endian integer from bytes.
	 *
	 * @param string $b Bytes.
	 * @return int|string Integer (string when too large for PHP).
	 */
	private static function uint( $b ) {
		$n = 0;
		$l = strlen( $b );
		if ( $l > PHP_INT_SIZE || ( PHP_INT_SIZE === $l && ord( $b[0] ) > 0x7f ) ) {
			return bin2hex( $b );
		}
		for ( $i = 0; $i < $l; $i++ ) {
			$n = ( $n << 8 ) | ord( $b[ $i ] );
		}
		return $n;
	}

	/**
	 * Decode one value.
	 *
	 * @param int $off  Offset (moves past the value).
	 * @param int $base Base for pointers.
	 * @param int $depth Nesting guard.
	 * @return mixed
	 * @throws Exception On corrupt data.
	 */
	private function decode( &$off, $base, $depth = 0 ) {
		if ( $depth > 64 ) {
			throw new Exception( 'Too deep.' );
		}
		$ctrl = ord( $this->read( $off++, 1 ) );
		$type = $ctrl >> 5;
		if ( 1 === $type ) {
			$ss   = ( $ctrl >> 3 ) & 3;
			$v    = $ctrl & 7;
			$len  = $ss + 1;
			$b    = $this->read( $off, $len );
			$off += $len;
			if ( 0 === $ss ) {
				$p = ( $v << 8 ) | ord( $b[0] );
			} elseif ( 1 === $ss ) {
				$p = ( ( $v << 16 ) | self::uint( $b ) ) + 2048;
			} elseif ( 2 === $ss ) {
				$p = ( ( $v << 24 ) | self::uint( $b ) ) + 526336;
			} else {
				$p = self::uint( $b );
			}
			$at = $base + (int) $p;
			return $this->decode( $at, $base, $depth + 1 );
		}
		if ( 0 === $type ) {
			$type = 7 + ord( $this->read( $off++, 1 ) );
		}
		$size = $ctrl & 0x1f;
		if ( $size >= 29 ) {
			$extra = $size - 28;
			$n     = self::uint( $this->read( $off, $extra ) );
			$off  += $extra;
			$size  = 29 === $size ? 29 + $n : ( 30 === $size ? 285 + $n : 65821 + $n );
		}
		switch ( $type ) {
			case 2: // UTF-8 string.
			case 4: // Bytes.
				$s    = $this->read( $off, $size );
				$off += $size;
				return $s;
			case 3: // Double.
				$s    = $this->read( $off, 8 );
				$off += 8;
				$u    = unpack( 'E', $s );
				return $u ? $u[1] : 0.0;
			case 15: // Float.
				$s    = $this->read( $off, 4 );
				$off += 4;
				$u    = unpack( 'G', $s );
				return $u ? $u[1] : 0.0;
			case 5: // Uint16.
			case 6: // Uint32.
			case 9: // Uint64.
			case 10: // Uint128.
				$s    = $this->read( $off, $size );
				$off += $size;
				return '' === $s ? 0 : self::uint( $s );
			case 8: // Int32.
				$s    = str_pad( $this->read( $off, $size ), 4, "\x00", STR_PAD_LEFT );
				$off += $size;
				$u    = unpack( 'N', $s );
				$n    = $u ? $u[1] : 0;
				return $n >= 0x80000000 ? $n - 0x100000000 : $n;
			case 7: // Map.
				$out = array();
				for ( $i = 0; $i < $size; $i++ ) {
					$k         = $this->decode( $off, $base, $depth + 1 );
					$out[ $k ] = $this->decode( $off, $base, $depth + 1 );
				}
				return $out;
			case 11: // Array.
				$out = array();
				for ( $i = 0; $i < $size; $i++ ) {
					$out[] = $this->decode( $off, $base, $depth + 1 );
				}
				return $out;
			case 14: // Boolean.
				return (bool) $size;
			default:
				return null;
		}
	}

	/**
	 * One record of a node.
	 *
	 * @param int $node  Node.
	 * @param int $right 0 left, 1 right.
	 * @return int
	 */
	private function record( $node, $right ) {
		$rs = (int) $this->meta['record_size'];
		if ( 24 === $rs ) {
			$b = $this->read( $node * 6 + $right * 3, 3 );
			return self::uint( $b );
		}
		if ( 28 === $rs ) {
			$b = $this->read( $node * 7, 7 );
			if ( $right ) {
				return ( ( ord( $b[3] ) & 0x0f ) << 24 ) | self::uint( substr( $b, 4, 3 ) );
			}
			return ( ( ord( $b[3] ) & 0xf0 ) << 20 ) | self::uint( substr( $b, 0, 3 ) );
		}
		$b = $this->read( $node * 8 + $right * 4, 4 );
		return self::uint( $b );
	}

	/**
	 * Look up an IP address.
	 *
	 * @param string $ip IPv4 or IPv6.
	 * @return array|null Record.
	 */
	public function get( $ip ) {
		$packed = @inet_pton( $ip ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Invalid input returns false.
		if ( false === $packed ) {
			return null;
		}
		$count = (int) $this->meta['node_count'];
		$bits  = strlen( $packed ) * 8;
		$node  = 0;
		if ( 4 === strlen( $packed ) && 6 === (int) $this->meta['ip_version'] ) {
			if ( null === $this->ipv4_start ) {
				$n = 0;
				for ( $i = 0; $i < 96 && $n < $count; $i++ ) {
					$n = $this->record( $n, 0 );
				}
				$this->ipv4_start = $n;
			}
			$node = $this->ipv4_start;
		}
		for ( $i = 0; $i < $bits && $node < $count; $i++ ) {
			$bit  = ( ord( $packed[ $i >> 3 ] ) >> ( 7 - ( $i & 7 ) ) ) & 1;
			$node = $this->record( $node, $bit );
		}
		if ( $node <= $count ) {
			return null;
		}
		$off = $node - $count + $this->tree_size;
		try {
			$rec = $this->decode( $off, $this->data_start );
		} catch ( Exception $e ) {
			return null;
		}
		return is_array( $rec ) ? $rec : null;
	}
}

<?php

namespace WP_CLI;

use Mustangostang\Spyc;
use WP_CLI;

/**
 * @extends \ArrayObject<string, mixed>
 */
class Config extends \ArrayObject {

	/**
	 * @var Config[]
	 */
	public static array $instances = [];

	public string $file;

	public function __construct( ?string $type = null ) {
		$type ??= 'global';

		$runner = WP_CLI::get_runner();

		if ( $type === 'global' ) {
			$file = $runner->global_config_path;

			if ( ! $file ) {
				throw new Exception( $runner->global_config_path_debug );
			}

		} elseif ( $type === 'project' ) {
			$file = $runner->project_config_path;

			if ( ! $file ) {
				throw new Exception( $runner->project_config_path_debug );
			}

		} elseif ( ! \is_file( $type ) ) {
			throw new Exception( "Config '$type' not found." );

		} else {
			$file = $type;
		}

		$config = \is_file( $file ) ? Spyc::YAMLLoad( $file ) : [];

		parent::__construct( $config );

		$this->file = $file;
	}

	public static function from( ?string $type = null ) : self {
		$type ??= 'global';

		return self::$instances[ $type ] ??= new self( $type );
	}

	public static function find( string $key ) : mixed {
		$runner = WP_CLI::get_runner();

		$types = [ 'global' ];

		if ( $runner->project_config_path ) {
			\array_unshift( $types, 'project' );
		}

		foreach ( $types as $type ) {
			$config = self::from( $type );
			if ( isset( $config[ $key ] ) ) {
				return $config[ $key ];
			}
		}

		return null;
	}

	public function save() : void {
		$yaml = Spyc::YAMLDump( $this->getArrayCopy() );

		if ( ! \file_put_contents( $this->file, $yaml ) ) {
			throw new Exception( "Failed to save config to '$this->file'." );
		}
	}
}

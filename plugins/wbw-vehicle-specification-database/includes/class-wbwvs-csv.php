<?php
/**
 * CSV import and export.
 *
 * The first line names the columns. A measurement can carry its unit in the name:
 * length_mm, "Length (in)", power_kw. Without a unit, the unit of the website is used.
 *
 * @package WBWVehicleSpecs
 */

defined( 'ABSPATH' ) || exit;

class WBWVS_CSV {

	const PAGE = 'wbwvs-csv';
	const ROWS = 1000;

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_wbwvs_import', array( __CLASS__, 'import' ) );
		add_action( 'admin_post_wbwvs_export', array( __CLASS__, 'export' ) );
	}

	public static function url() {
		return WBWVS_Admin::list_url( array( 'page' => self::PAGE ) );
	}

	public static function menu() {
		add_submenu_page( 'edit.php?post_type=' . WBWVS_Data::TYPE, __( 'Import and export vehicles', 'wbw-vehicle-specification-database' ), __( 'Import / Export', 'wbw-vehicle-specification-database' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
	}

	/** Columns that are not specifications: name => other names. */
	private static function special() {
		return array(
			'featured'    => array( 'is_featured', 'featured_vehicle' ),
			'description' => array( 'content' ),
			'images'      => array( 'image', 'pictures', 'image_ids', 'gallery' ),
		);
	}

	/** The column names of a file: name => [field, unit]. */
	private static function names() {
		$units = WBWVS_Data::units();
		$out   = array();
		foreach ( self::special() as $key => $more ) {
			foreach ( array_merge( array( $key ), $more ) as $name ) {
				$out[ $name ] = array( $key, '' );
			}
		}
		$short = array(
			'brand'         => 'make',
			'manufacturer'  => 'make',
			'model_year'    => 'year',
			'variant'       => 'trim',
			'version'       => 'trim',
			'body_type'     => 'body',
			'engine_size'   => 'displacement',
			'hp'            => 'power',
			'gearbox'       => 'transmission',
			'drive'         => 'drivetrain',
			'drive_type'    => 'drivetrain',
			'fuel_type'     => 'fuel',
			'city_economy'  => 'city',
			'highway_economy' => 'highway',
			'combined_economy' => 'combined',
			'fuel_economy'  => 'combined',
			'kerb_weight'   => 'weight',
			'safety'        => 'safety',
			'additional'    => 'extra',
			'specs'         => 'extra',
		);
		foreach ( WBWVS_Data::fields() as $key => $f ) {
			$names = array_merge( array( WBWVS_Data::plain( $key ), WBWVS_Data::plain( $f['label'] ) ), array_keys( $short, $key, true ) );
			foreach ( $names as $name ) {
				if ( '' === $name ) {
					continue;
				}
				$out[ $name ] = array( $key, 'hp' === $name ? 'hp' : '' );
				if ( 'number' === $f['type'] ) {
					foreach ( $units[ $f['kind'] ] as $unit => $u ) {
						$out[ $name . '_' . $unit ]                         = array( $key, $unit );
						$out[ $name . '_' . WBWVS_Data::plain( $u[0] ) ] = array( $key, $unit );
					}
				}
			}
		}
		return $out;
	}

	/** The column names of the template and of the export. */
	private static function header() {
		$out = array();
		foreach ( WBWVS_Data::fields() as $key => $f ) {
			$unit  = WBWVS_Data::field_unit( $f );
			$out[] = $key . ( $unit ? '_' . $unit[0] : '' );
		}
		return array_merge( $out, array_keys( self::special() ) );
	}

	/* ------------------------------------------------------------ export */

	public static function export() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-vehicle-specification-database' ), 403 );
		}
		check_admin_referer( 'wbwvs_export' );
		$empty = ! empty( $_GET['template'] );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . ( $empty ? 'vehicles-template.csv' : 'vehicles-' . gmdate( 'Y-m-d' ) . '.csv' ) . '"' );
		$file = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fwrite( $file, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fputcsv( $file, self::header(), ',', '"', '' );
		$page = 1;
		while ( ! $empty ) {
			$ids = get_posts(
				array(
					'post_type'   => WBWVS_Data::TYPE,
					'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ),
					'numberposts' => 200,
					'paged'       => $page++,
					'orderby'     => 'ID',
					'order'       => 'ASC',
					'fields'      => 'ids',
				)
			);
			if ( ! $ids ) {
				break;
			}
			update_meta_cache( 'post', $ids );
			foreach ( $ids as $id ) {
				$row = array();
				foreach ( WBWVS_Data::fields() as $key => $f ) {
					$v     = WBWVS_Data::editable( $id, $key );
					$row[] = 'lines' === $f['type'] || 'pairs' === $f['type'] ? str_replace( "\n", ' | ', $v ) : $v;
				}
				$row[] = get_post_meta( $id, '_wbwvs_featured', true ) ? 'yes' : 'no';
				$row[] = get_post_field( 'post_content', $id, 'raw' );
				$row[] = implode( ' | ', array_filter( array_map( 'wp_get_attachment_url', WBWVS_Data::images( $id ) ) ) );
				fputcsv( $file, array_map( array( __CLASS__, 'safe' ), $row ), ',', '"', '' );
			}
		}
		fclose( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}

	/** Spreadsheet programs run cells that start with these signs as a formula. */
	public static function safe( $text ) {
		return preg_match( '/^\s*[=+\-@]/', $text ) ? "'" . $text : $text;
	}

	/* ------------------------------------------------------------ import */

	public static function import() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-vehicle-specification-database' ), 403 );
		}
		check_admin_referer( 'wbwvs_import' );
		$options = array();
		foreach ( array( 'check', 'update', 'publish', 'extra' ) as $key ) {
			$options[ $key ] = ! empty( $_POST[ $key ] );
		}
		$file   = isset( $_FILES['file']['tmp_name'], $_FILES['file']['error'] ) && UPLOAD_ERR_OK === $_FILES['file']['error'] ? $_FILES['file']['tmp_name'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$report = is_string( $file ) && $file && is_uploaded_file( $file ) ? self::read( $file, $options ) : array( 'error' => __( 'The file was not received. Choose a CSV file that is smaller than the upload limit of your website.', 'wbw-vehicle-specification-database' ) );
		set_transient( 'wbwvs_import_' . get_current_user_id(), $report + $options, HOUR_IN_SECONDS );
		wp_safe_redirect( add_query_arg( 'report', 1, self::url() ) );
		exit;
	}

	/** Reads a file and adds its vehicles, or only checks it. */
	public static function read( $path, $options ) {
		$text = (string) file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$text = preg_replace( '/^\xEF\xBB\xBF/', '', $text );
		if ( false !== strpos( substr( $text, 0, 2000 ), "\0" ) ) {
			return array( 'error' => __( 'This is not a CSV file. In your spreadsheet program choose “Save as” or “Download” and then CSV (UTF-8).', 'wbw-vehicle-specification-database' ) );
		}
		if ( ! preg_match( '//u', $text ) && function_exists( 'mb_convert_encoding' ) ) {
			$text = mb_convert_encoding( $text, 'UTF-8', 'Windows-1252' );
		}
		$text = str_replace( array( "\r\n", "\r" ), "\n", $text );
		$line = (string) strtok( $text, "\n" );
		$mark = ',';
		foreach ( array( ';', "\t" ) as $m ) {
			$mark = substr_count( $line, $m ) > substr_count( $line, $mark ) ? $m : $mark;
		}
		$file = fopen( 'php://temp', 'r+' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fwrite( $file, $text ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		rewind( $file );

		$names  = self::names();
		$head   = fgetcsv( $file, 0, $mark, '"', '' );
		$head   = is_array( $head ) ? $head : array();
		$map    = array();
		$seen   = array();
		$extra  = array();
		$report = array( 'added' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => array(), 'notes' => array(), 'ignored' => array(), 'more' => 0 );
		foreach ( $head as $i => $label ) {
			$label = trim( sanitize_text_field( (string) $label ) );
			$plain = WBWVS_Data::plain( $label );
			if ( isset( $names[ $plain ] ) && ! isset( $seen[ $names[ $plain ][0] ] ) ) {
				$map[ $i ]                     = $names[ $plain ];
				$seen[ $names[ $plain ][0] ] = 1;
			} elseif ( '' !== $label ) {
				if ( $options['extra'] && ! isset( $names[ $plain ] ) ) {
					$extra[ $i ] = str_replace( ':', ' ', $label );
				} else {
					$report['ignored'][] = $label;
				}
			}
		}
		$missing = array_diff( array( 'make', 'model', 'year' ), array_keys( $seen ) );
		if ( $missing ) {
			/* translators: %s: names of columns */
			return array( 'error' => sprintf( __( 'The first line of the file must name the columns. Missing: %s.', 'wbw-vehicle-specification-database' ), implode( ', ', $missing ) ) );
		}
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, Squiz.PHP.DiscouragedFunctions
		}
		$n    = 1;
		$rows = 0;
		$keys = array();
		while ( false !== ( $cells = fgetcsv( $file, 0, $mark, '"', '' ) ) ) { // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition
			++$n;
			if ( '' === trim( implode( '', array_map( 'strval', $cells ) ) ) ) {
				continue;
			}
			if ( ++$rows > self::ROWS ) {
				++$report['more'];
				continue;
			}
			self::row( $n, $cells, $map, $extra, $options, $report, $keys );
		}
		fclose( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! $rows ) {
			return array( 'error' => __( 'The file has column names but no vehicles.', 'wbw-vehicle-specification-database' ) );
		}
		return $report;
	}

	private static function row( $n, $cells, $map, $extra, $options, &$report, &$keys ) {
		$fields = WBWVS_Data::fields();
		$values = array();
		$units  = array();
		$bad    = array();
		$cell   = static function ( $i ) use ( $cells ) {
			$v = isset( $cells[ $i ] ) ? trim( (string) $cells[ $i ] ) : '';
			// The sign that the export puts before a formula.
			return preg_match( "/^'\s*[=+\-@]/", $v ) ? substr( $v, 1 ) : $v;
		};
		foreach ( $map as $i => $m ) {
			$v = $cell( $i );
			if ( '' === $v ) {
				continue;
			}
			if ( isset( $fields[ $m[0] ] ) ) {
				if ( in_array( $fields[ $m[0] ]['type'], array( 'lines', 'pairs' ), true ) ) {
					$v = preg_replace( '/\s*\|\s*/', "\n", $v );
				}
				$clean = WBWVS_Data::clean( $m[0], $v, $m[1] );
				if ( null === $clean || '' === $clean ) {
					$bad[] = $fields[ $m[0] ]['label'] . ' “' . wp_html_excerpt( $v, 40, '…' ) . '”';
					continue;
				}
				$units[ $m[0] ] = $m[1] ? $m[1] : ( 'number' === $fields[ $m[0] ]['type'] ? WBWVS_Data::unit( $fields[ $m[0] ]['kind'] ) : '' );
			}
			$values[ $m[0] ] = $v;
		}
		if ( ! isset( $values['make'], $values['model'], $values['year'] ) ) {
			/* translators: %s: names of fields or values */
			$report['errors'][] = array( $n, $bad ? sprintf( __( 'Not added. Could not be used: %s', 'wbw-vehicle-specification-database' ), implode( ', ', $bad ) ) : __( 'Not added. Make, model or year is missing.', 'wbw-vehicle-specification-database' ) );
			return;
		}
		$lines = array();
		foreach ( $extra as $i => $label ) {
			if ( '' !== $cell( $i ) ) {
				$lines[] = $label . ': ' . $cell( $i );
			}
		}
		if ( $lines ) {
			$values['extra'] = trim( ( isset( $values['extra'] ) ? $values['extra'] . "\n" : '' ) . implode( "\n", $lines ) );
		}
		$name = array();
		foreach ( array( 'year', 'make', 'model', 'trim' ) as $key ) {
			$name[ $key ] = isset( $values[ $key ] ) ? WBWVS_Data::clean( $key, $values[ $key ] ) : '';
		}
		$same = strtolower( implode( '|', $name ) );
		if ( isset( $keys[ $same ] ) ) {
			/* translators: %d: number of a line */
			$report['errors'][] = array( $n, sprintf( __( 'Not added. The same vehicle is on line %d.', 'wbw-vehicle-specification-database' ), $keys[ $same ] ) );
			return;
		}
		$keys[ $same ] = $n;
		$id            = WBWVS_Data::find( $name['year'], $name['make'], $name['model'], $name['trim'] );
		if ( $id && ! $options['update'] ) {
			++$report['skipped'];
			return;
		}
		$images = isset( $values['images'] ) ? self::images( $values['images'], $bad ) : array();
		if ( $bad ) {
			/* translators: %s: names of fields or values */
			$report['notes'][] = array( $n, sprintf( __( 'Left out: %s', 'wbw-vehicle-specification-database' ), implode( ', ', $bad ) ) );
		}
		++$report[ $id ? 'updated' : 'added' ];
		if ( $options['check'] ) {
			return;
		}
		$new = ! $id;
		if ( $new ) {
			$id = wp_insert_post(
				array(
					'post_type'   => WBWVS_Data::TYPE,
					'post_status' => 'draft',
					'post_title'  => wp_slash( trim( implode( ' ', $name ) ) ),
				)
			);
			if ( ! $id ) {
				--$report['added'];
				$report['errors'][] = array( $n, __( 'WordPress could not save this vehicle.', 'wbw-vehicle-specification-database' ) );
				return;
			}
		}
		if ( isset( $values['featured'] ) ) {
			WBWVS_Data::set_featured( $id, in_array( strtolower( $values['featured'] ), array( 'yes', '1', 'true', 'y' ), true ) );
		}
		if ( $images ) {
			set_post_thumbnail( $id, array_shift( $images ) );
			update_post_meta( $id, '_wbwvs_gallery', implode( ',', $images ) );
		}
		WBWVS_Data::store( $id, array_intersect_key( $values, $fields ), array_filter( $units ) );
		$post = array();
		if ( isset( $values['description'] ) ) {
			$post['post_content'] = wp_kses_post( $values['description'] );
		}
		if ( $new && $options['publish'] ) {
			$post['post_status'] = 'publish';
		}
		if ( $post ) {
			wp_update_post( wp_slash( array( 'ID' => $id ) + $post ) );
		}
	}

	/** Media Library numbers or addresses. Nothing is downloaded from other websites. */
	private static function images( $text, &$bad ) {
		$ids = array();
		foreach ( array_filter( array_map( 'trim', preg_split( '/[|\n]+/', $text ) ), 'strlen' ) as $item ) {
			$id = ctype_digit( $item ) ? (int) $item : attachment_url_to_postid( esc_url_raw( $item ) );
			if ( $id && wp_attachment_is_image( $id ) ) {
				$ids[] = $id;
			} else {
				/* translators: %s: address or number of a picture */
				$bad[] = sprintf( __( 'picture “%s”, which is not in your Media Library', 'wbw-vehicle-specification-database' ), wp_html_excerpt( $item, 80, '…' ) );
			}
		}
		return array_values( array_unique( $ids ) );
	}

	/* ------------------------------------------------------------ page */

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$link = static function ( $args ) {
			return wp_nonce_url( add_query_arg( array( 'action' => 'wbwvs_export' ) + $args, admin_url( 'admin-post.php' ) ), 'wbwvs_export' );
		};
		echo '<div class="wrap wbwvs-csv"><h1>' . esc_html__( 'Import and export vehicles', 'wbw-vehicle-specification-database' ) . '</h1>';
		$key    = 'wbwvs_import_' . get_current_user_id();
		$report = isset( $_GET['report'] ) ? get_transient( $key ) : false; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( is_array( $report ) ) {
			delete_transient( $key );
			self::report( $report );
		}
		?>
		<div class="wbwvs-two">
			<div class="wbwvs-panel">
				<h2><?php esc_html_e( 'Import a CSV file', 'wbw-vehicle-specification-database' ); ?></h2>
				<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="wbwvs_import">
					<?php wp_nonce_field( 'wbwvs_import' ); ?>
					<p><label for="wbwvs-file"><strong><?php esc_html_e( 'CSV file', 'wbw-vehicle-specification-database' ); ?></strong></label><br><input type="file" id="wbwvs-file" name="file" accept=".csv,text/csv" required></p>
					<p>
						<label><input type="checkbox" name="check" value="1" checked> <?php esc_html_e( 'Only check the file, add nothing yet', 'wbw-vehicle-specification-database' ); ?></label><br>
						<label><input type="checkbox" name="publish" value="1" checked> <?php esc_html_e( 'Publish new vehicles (off: save them as drafts)', 'wbw-vehicle-specification-database' ); ?></label><br>
						<label><input type="checkbox" name="update" value="1"> <?php esc_html_e( 'Update vehicles that already exist (off: skip them)', 'wbw-vehicle-specification-database' ); ?></label><br>
						<label><input type="checkbox" name="extra" value="1"> <?php esc_html_e( 'Add columns with other names as additional specifications', 'wbw-vehicle-specification-database' ); ?></label>
					</p>
					<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Upload file', 'wbw-vehicle-specification-database' ); ?></button></p>
				</form>
				<p class="description">
				<?php
				/* translators: %s: number of vehicles */
				echo esc_html( sprintf( __( 'Up to %s vehicles in one file. A vehicle exists already when year, make, model and trim are the same. When it is updated, empty cells change nothing.', 'wbw-vehicle-specification-database' ), number_format_i18n( self::ROWS ) ) );
				?>
				</p>
			</div>
			<div class="wbwvs-panel">
				<h2><?php esc_html_e( 'Start with the template', 'wbw-vehicle-specification-database' ); ?></h2>
				<p><?php esc_html_e( 'It has the column names and no vehicles. Fill it in with your spreadsheet program, one vehicle on each line.', 'wbw-vehicle-specification-database' ); ?></p>
				<p><a class="button" href="<?php echo esc_url( $link( array( 'template' => 1 ) ) ); ?>"><?php esc_html_e( 'Download template', 'wbw-vehicle-specification-database' ); ?></a></p>
				<h2><?php esc_html_e( 'Export', 'wbw-vehicle-specification-database' ); ?></h2>
				<p><?php esc_html_e( 'Every vehicle, drafts too, in a file that you can edit and import again.', 'wbw-vehicle-specification-database' ); ?></p>
				<p><a class="button" href="<?php echo esc_url( $link( array() ) ); ?>"><?php esc_html_e( 'Export vehicles', 'wbw-vehicle-specification-database' ); ?></a></p>
			</div>
		</div>
		<h2><?php esc_html_e( 'Columns', 'wbw-vehicle-specification-database' ); ?></h2>
		<p><?php esc_html_e( 'Make, model and year are needed. All other columns can be left out. A measurement can have its unit in the column name, for example length_mm or length_in. Without a unit, the unit of your website is used.', 'wbw-vehicle-specification-database' ); ?></p>
		<table class="widefat striped"><thead><tr><th scope="col"><?php esc_html_e( 'Column', 'wbw-vehicle-specification-database' ); ?></th><th scope="col"><?php esc_html_e( 'What it holds', 'wbw-vehicle-specification-database' ); ?></th><th scope="col"><?php esc_html_e( 'Units or values', 'wbw-vehicle-specification-database' ); ?></th></tr></thead><tbody>
		<?php
		$units = WBWVS_Data::units();
		foreach ( WBWVS_Data::fields() as $k => $f ) {
			$info = '';
			if ( 'number' === $f['type'] ) {
				$info = implode( ', ', array_map( static function ( $u ) use ( $k ) { return $k . '_' . $u; }, array_keys( $units[ $f['kind'] ] ) ) );
			} elseif ( 'choice' === $f['type'] ) {
				$info = implode( ', ', array_keys( $f['options'] ) );
			} elseif ( 'lines' === $f['type'] ) {
				$info = __( 'Separate features with |', 'wbw-vehicle-specification-database' );
			} elseif ( 'pairs' === $f['type'] ) {
				$info = __( 'Name: value, separated with |', 'wbw-vehicle-specification-database' );
			}
			echo '<tr><td><code>' . esc_html( $k ) . '</code></td><td>' . esc_html( $f['label'] ) . '</td><td>' . esc_html( $info ) . '</td></tr>';
		}
		echo '<tr><td><code>featured</code></td><td>' . esc_html__( 'Featured vehicle', 'wbw-vehicle-specification-database' ) . '</td><td>yes, no</td></tr>';
		echo '<tr><td><code>description</code></td><td>' . esc_html__( 'Text on the vehicle page', 'wbw-vehicle-specification-database' ) . '</td><td></td></tr>';
		echo '<tr><td><code>images</code></td><td>' . esc_html__( 'Pictures that are already in your Media Library', 'wbw-vehicle-specification-database' ) . '</td><td>' . esc_html__( 'File addresses or numbers, separated with |. The first is the main picture.', 'wbw-vehicle-specification-database' ) . '</td></tr>';
		echo '</tbody></table></div>';
	}

	private static function report( $r ) {
		if ( isset( $r['error'] ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html( $r['error'] ) . '</p></div>';
			return;
		}
		$check = ! empty( $r['check'] );
		echo '<div class="notice notice-' . ( $r['errors'] || $r['more'] ? 'warning' : 'success' ) . ' wbwvs-report"><p><strong>' . esc_html( $check ? __( 'File checked. Nothing was changed.', 'wbw-vehicle-specification-database' ) : __( 'Import finished.', 'wbw-vehicle-specification-database' ) ) . '</strong></p><ul>';
		$list = array(
			/* translators: %s: number of vehicles */
			'added'   => $check ? __( 'Can be added: %s', 'wbw-vehicle-specification-database' ) : __( 'Added: %s', 'wbw-vehicle-specification-database' ),
			/* translators: %s: number of vehicles */
			'updated' => $check ? __( 'Can be updated: %s', 'wbw-vehicle-specification-database' ) : __( 'Updated: %s', 'wbw-vehicle-specification-database' ),
			/* translators: %s: number of vehicles */
			'skipped' => __( 'Skipped because they exist already: %s', 'wbw-vehicle-specification-database' ),
		);
		foreach ( $list as $key => $text ) {
			if ( $r[ $key ] || 'added' === $key ) {
				echo '<li>' . esc_html( sprintf( $text, number_format_i18n( $r[ $key ] ) ) ) . '</li>';
			}
		}
		if ( $r['more'] ) {
			/* translators: %s: number of vehicles */
			echo '<li>' . esc_html( sprintf( __( 'Not read because the file is too long: %s. Import them in a second file.', 'wbw-vehicle-specification-database' ), number_format_i18n( $r['more'] ) ) ) . '</li>';
		}
		if ( $r['ignored'] ) {
			/* translators: %s: names of columns */
			echo '<li>' . esc_html( sprintf( __( 'Columns that were not used: %s', 'wbw-vehicle-specification-database' ), implode( ', ', $r['ignored'] ) ) ) . '</li>';
		}
		echo '</ul>';
		$lines = array_merge( $r['errors'], $r['notes'] );
		if ( $lines ) {
			echo '<ul class="wbwvs-lines">';
			foreach ( array_slice( $lines, 0, 100 ) as $l ) {
				/* translators: 1: number of the line, 2: what happened */
				echo '<li>' . esc_html( sprintf( __( 'Line %1$d: %2$s', 'wbw-vehicle-specification-database' ), $l[0], $l[1] ) ) . '</li>';
			}
			if ( count( $lines ) > 100 ) {
				/* translators: %s: number of messages */
				echo '<li>' . esc_html( sprintf( __( 'and %s more', 'wbw-vehicle-specification-database' ), number_format_i18n( count( $lines ) - 100 ) ) ) . '</li>';
			}
			echo '</ul>';
		}
		echo $check ? '<p>' . esc_html__( 'To add them, upload the file again with “Only check the file” switched off.', 'wbw-vehicle-specification-database' ) . '</p>' : '<p><a href="' . esc_url( WBWVS_Admin::list_url() ) . '">' . esc_html__( 'See all vehicles', 'wbw-vehicle-specification-database' ) . '</a></p>';
		echo '</div>';
	}
}

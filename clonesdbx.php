<?php
/*
Plugin Name: CloneSDBX
Plugin URI:  https://www.onedesigns.com/themes/we
Description: Clone a Sandbox
Version:     1.0
Author:      One Designs
Author URI:  https://www.onedesigns.com/
*/

/**
 * Enqueue scripts and styles.
 */
function clonesdbx_scripts() {
	if( get_current_site()->id != get_current_blog_id() || is_user_logged_in() ) {
		return;
	}
	
	wp_dequeue_style( 'twentysixteen-style' );
	wp_dequeue_style( 'twentysixteen-ie' );
	wp_dequeue_style( 'twentysixteen-ie8' );
	wp_dequeue_style( 'twentysixteen-ie7' );
	wp_dequeue_style( 'dashicons' );
	wp_dequeue_style( 'admin-bar' );
	wp_dequeue_style( 'bp-legacy-css' );
	wp_dequeue_style( 'bp-twentysixteen' );
	wp_dequeue_style( 'twentysixteen-fonts' );
	wp_dequeue_style( 'genericons' );
	
	wp_enqueue_style( 'fontawesome', 'https://maxcdn.bootstrapcdn.com/font-awesome/4.6.3/css/font-awesome.min.css', array(), false, null );
	wp_enqueue_style( 'clonesdbx-style', plugins_url( 'css/style.css', __FILE__ ), array(), null );
	
	wp_enqueue_script( 'clonesdbx-main', plugins_url( 'js/main.js', __FILE__ ), array( 'jquery' ), null, true );
	
	wp_localize_script( 'clonesdbx-main', 'clonesdbx', array(
		'ajaxurl' => admin_url( 'admin-ajax.php' ),
	) );
}
add_action( 'wp_enqueue_scripts', 'clonesdbx_scripts', 12 );

function clonesdbx_create_sandbox() {
	$endpoint = '';
	$chars    = 'abcdefghijklmnopqrstuvwxyz0123456789';
	
	for( $i = 0; $i < 8; $i++ ) {
		$endpoint .= substr( $chars, wp_rand( 0, strlen( $chars ) - 1 ), 1 );
	}
	
	$username = 'guest' . $endpoint;
	$password = wp_generate_password();
	$email    = 'guest' . $endpoint . '@example.com';
	
	$user_id = wpmu_create_user( $username, $password, $email );
	
	$blog_id = wpmu_create_blog( 'srv.local', '/sandbox/' . $endpoint . '/', 'Sandbox', $user_id );
	
	$userdata = get_userdata( 2 );
	
	wp_update_user( array(
		'ID'           => $user_id,
		'first_name'   => $userdata->first_name,
		'last_name'    => $userdata->last_name,
		'nickname'     => $userdata->nickname,
		'display_name' => $userdata->display_name,
	) );
	
	$user_meta = get_user_meta( 2 );
	foreach( $user_meta as $key => $values ) {
		if( 0 === strpos( $key, 'wp_2_') || 0 === strpos( $key, 'network_2_') ) {
			if( 0 === strpos( $key, 'wp_2_capabilities') ) {
				continue;
			} elseif( 0 === strpos( $key, 'wp_2_user_level') ) {
				continue;
			}
			
			$newkey = str_replace( 'wp_2_',      sprintf( 'wp_%s_',      $blog_id ), $key );
			$newkey = str_replace( 'network_2_', sprintf( 'network_%s_', $blog_id ), $key );
			
			$value = $values[0];
			
			if( is_serialized( $value ) ) {
				$value = unserialize( $value );
			}
			
			add_user_meta( $user_id, $newkey, $value, true );
		}
		
		if( class_exists( 'RTMedia' ) ) {
			update_user_meta( $user_id, 'rtmedia_counts_' . $blog_id, get_user_meta( 2, 'rtmedia_counts_2', true ) );
		}
	}
	
	$blog_users = array( 14 );
	
	foreach( $blog_users as $blog_user_id ) {
		add_user_to_blog( $blog_id, $blog_user_id, 'author' );
		
		if( function_exists( 'mnetwork_add_user' ) ) {
			mnetwork_add_user( $blog_user_id, $blog_id );
		}
		
		$user_meta = get_user_meta( $blog_user_id );
		foreach( $user_meta as $key => $values ) {
			if( 0 === strpos( $key, 'wp_2_') || 0 === strpos( $key, 'network_2_') ) {
				if( 0 === strpos( $key, 'wp_2_capabilities') ) {
					continue;
				} elseif( 0 === strpos( $key, 'wp_2_user_level') ) {
					continue;
				}
				
				$newkey = str_replace( 'wp_2_',      sprintf( 'wp_%s_',      $blog_id ), $key );
				$newkey = str_replace( 'network_2_', sprintf( 'network_%s_', $blog_id ), $key );
				
				$value = $values[0];
				
				if( is_serialized( $value ) ) {
					$value = unserialize( $value );
				}
				
				add_user_meta( $blog_user_id, $newkey, $value, true );
			}
		}
		
		if( class_exists( 'RTMedia' ) ) {
			add_user_meta( $blog_user_id, 'rtmedia_counts_' . $blog_id, get_user_meta( $blog_user_id, 'rtmedia_counts_2', true ) );
		}
	}
	
	
	$tables = array( 'commentmeta', 'comments', 'links', 'options', 'postmeta', 'posts', 'termmeta', 'terms', 'term_relationships', 'term_taxonomy' );
	
	if( class_exists( 'BuddyPress' ) ) {
		$tables = array_merge( $tables, array( 'bp_activity', 'bp_activity_meta', 'bp_friends', 'bp_groups', 'bp_groups_groupmeta', 'bp_groups_members', 'bp_messages_messages', 'bp_messages_meta', 'bp_messages_notices', 'bp_messages_recipients', 'bp_notifications', 'bp_notifications_meta', 'bp_user_blogs', 'bp_user_blogs_blogmeta', 'bp_xprofile_data', 'bp_xprofile_fields', 'bp_xprofile_groups', 'bp_xprofile_meta' ) );
	}
	
	if( class_exists( 'BP_Follow_Component' ) ) {
		$tables[] = 'bp_follow';
	}
	
	global $wpdb;
	
	$prefix = $wpdb->base_prefix . $blog_id . '_';
	
	foreach( $tables as $table ) {
		$wpdb->query( 'DROP TABLE IF EXISTS ' . $prefix . $table );
	}
	
	chdir( plugin_dir_path( __FILE__ ) . 'bkp' );
	
	$sql = file_get_contents( 'db.sql' );
	$sql = str_replace( '`wp_2_', sprintf( '`wp_%s_', $blog_id ), $sql );
	$sql = str_replace( '\'wp_2_', sprintf( '\'wp_%s_', $blog_id ), $sql );
	$sql = str_replace( 'http://srv.local/sandbox/demosite', sprintf( 'http://srv.local/sandbox/%s', $endpoint ), $sql );
	$sql = str_replace( '/uploads/sites/2/', sprintf( '/uploads/sites/%s/', $blog_id ), $sql );
	
	if( class_exists( 'WooCommerce' ) ) {
		$sql = str_replace( 's:17:"guest@example.com";',  sprintf( 's:25:"guest%s@example.com";', $endpoint ), $sql );
	}
	
	if( class_exists( 'BuddyPress' ) ) {
		$sql = str_replace( '/guest/', sprintf( '/guest%s/', $endpoint ), $sql );
		$sql = str_replace( 'guest@',  sprintf( 'guest%s@"', $endpoint ), $sql );
		$sql = str_replace( '@guest',  sprintf( '@guest%s"', $endpoint ), $sql );
	}
	
	if( class_exists( 'RTMedia' ) ) {
		$sql = str_replace( '>guest<', sprintf( '>%s<', $userdata->display_name ), $sql );
		
		preg_match_all( '/s:\d+:"rtMedia\/users\/2\//', $sql, $matches );
		
		foreach( $matches as $match ) {
			preg_match( '/(?<=:)\d+(?=:)/', $match[0], $length );
			
			$newlength = $length[0] + strlen( strval( $user_id ) ) - 1;
			
			$to_replace = str_replace( $length[0], $newlength, $match[0] );
			
			$to_replace = str_replace( '/2/', sprintf( '/%s/', $user_id ), $to_replace );
			
			$sql = str_replace( $match[0], $to_replace, $sql );
		}
		
		$sql = str_replace( 'rtMedia/users/2/', sprintf( 'rtMedia/users/%s/', $user_id ), $sql );
	}
	
	file_put_contents( sprintf( 'db-%s.sql', $blog_id ), $sql );
	
	system( sprintf( '/Applications/MAMP/Library/bin/mysql -u root -proot sandbox < db-%s.sql', $blog_id ) );
	
	unlink( sprintf( 'db-%s.sql', $blog_id ) );
	
	$wpdb->query( 'UPDATE `' . $prefix . 'comments` SET user_id     =' . $user_id . ' WHERE user_id     = 2' );
	$wpdb->query( 'UPDATE `' . $prefix . 'links`    SET link_owner  =' . $user_id . ' WHERE link_owner  = 2' );
	$wpdb->query( 'UPDATE `' . $prefix . 'posts`    SET post_author =' . $user_id . ' WHERE post_author = 2' );
	
	if( class_exists( 'BuddyPress' ) ) {
		$wpdb->query( 'UPDATE `' . $prefix . 'bp_activity`            SET user_id           =' . $user_id . ' WHERE user_id           = 2' );
		$wpdb->query( 'UPDATE `' . $prefix . 'bp_friends`             SET initiator_user_id =' . $user_id . ' WHERE initiator_user_id = 2' );
		$wpdb->query( 'UPDATE `' . $prefix . 'bp_friends`             SET friend_user_id    =' . $user_id . ' WHERE friend_user_id    = 2' );
		$wpdb->query( 'UPDATE `' . $prefix . 'bp_groups`              SET creator_id        =' . $user_id . ' WHERE creator_id        = 2' );
		$wpdb->query( 'UPDATE `' . $prefix . 'bp_groups_members`      SET user_id           =' . $user_id . ' WHERE user_id           = 2' );
		$wpdb->query( 'UPDATE `' . $prefix . 'bp_groups_members`      SET inviter_id        =' . $user_id . ' WHERE inviter_id        = 2' );
		$wpdb->query( 'UPDATE `' . $prefix . 'bp_messages_messages`   SET sender_id         =' . $user_id . ' WHERE sender_id         = 2' );
		$wpdb->query( 'UPDATE `' . $prefix . 'bp_messages_recipients` SET user_id           =' . $user_id . ' WHERE user_id           = 2' );
		$wpdb->query( 'UPDATE `' . $prefix . 'bp_notifications`       SET user_id           =' . $user_id . ' WHERE user_id           = 2' );
		$wpdb->query( 'UPDATE `' . $prefix . 'bp_user_blogs`          SET user_id           =' . $user_id . ' WHERE user_id           = 2' );
		$wpdb->query( 'UPDATE `' . $prefix . 'bp_xprofile_data`       SET user_id           =' . $user_id . ' WHERE user_id           = 2' );
		
		$wpdb->query( 'UPDATE `' . $prefix . 'bp_activity`            SET secondary_item_id =' . $user_id . ' WHERE secondary_item_id = 2 AND type = \'friendship_created\'' );
	}
	
	if( class_exists( 'BP_Follow_Component' ) ) {
		$wpdb->query( 'UPDATE `' . $prefix . 'bp_follow` SET leader_id   =' . $user_id . ' WHERE leader_id   = 2' );
		$wpdb->query( 'UPDATE `' . $prefix . 'bp_follow` SET follower_id =' . $user_id . ' WHERE follower_id = 2' );
	}
	
	if( class_exists( 'RTMedia' ) ) {
		$rows = $wpdb->get_results( 'SELECT * FROM `' . $wpdb->base_prefix . 'rt_rtm_activity` WHERE blog_id = 2', ARRAY_A );
		
		foreach( $rows as $row ) {
			$row['blog_id'] = $blog_id;
			
			if( 2 == $row['user_id'] ) {
				$row['user_id'] = $user_id;
			}
			
			$wpdb->insert( $wpdb->base_prefix . 'rt_rtm_activity', $row );
		}
		
		$rows = $wpdb->get_results( 'SELECT * FROM `' . $wpdb->base_prefix . 'rt_rtm_media` WHERE blog_id = 2', ARRAY_A );
		
		$media_cache = array();
		$album_cache = array();
		
		foreach( $rows as $row ) {
			$media_id = $row['id'];
			
			unset( $row['id'] );
			
			$row['blog_id'] = $blog_id;
			
			if( ! empty( $row['album_id'] ) ) {
				$row['album_id'] = $album_cache[ $row['album_id'] ];
			}
			
			if( 2 == $row['media_author'] ) {
				$row['media_author'] = $user_id;
			}
			
			if( 2 == $row['context_id'] ) {
				$row['context_id'] = $user_id;
			}
			
			$wpdb->insert( $wpdb->base_prefix . 'rt_rtm_media', $row );
			
			$insert_id = $wpdb->insert_id;
			
			$media_cache[ $media_id ] = $insert_id;
			
			if( 'album' == $row['media_type'] ) {
				$album_cache[ $media_id ] = $insert_id;
			}
			
			if( ! empty( $row['activity_id'] ) ) {
				$content = $wpdb->get_results( 'SELECT content FROM `' . $prefix . 'bp_activity` WHERE id = ' . $row['activity_id'] )[0]->content;
				
				$content = str_replace( sprintf( '/media/%s/', $media_id ), sprintf( '/media/%s/', $insert_id ), $content );
				
				$wpdb->query( 'UPDATE `' . $prefix . 'bp_activity` SET content = \'' . $content . '\' WHERE id = ' . $row['activity_id'] );
			}
		}
		
		$rows = $wpdb->get_results( 'SELECT * FROM `' . $wpdb->base_prefix . 'rt_rtm_media_interaction` WHERE media_id = ' . join( ' OR media_id = ' , array_keys( $media_cache ) ), ARRAY_A );
		
		foreach( $rows as $row ) {
			unset( $row['id'] );
			
			$row['media_id'] = $media_cache[ $row['media_id'] ];
			
			if( 2 == $row['user_id'] ) {
				$row['user_id'] = $user_id;
			}
			
			$wpdb->insert( $wpdb->base_prefix . 'rt_rtm_media_interaction', $row );
		}
	}
	
	if( class_exists( 'WooCommerce' ) ) {
		$wpdb->query( 'UPDATE `' . $prefix . 'woocommerce_api_keys`                         SET user_id =' . $user_id . ' WHERE user_id = 2' );
		$wpdb->query( 'UPDATE `' . $prefix . 'woocommerce_downloadable_product_permissions` SET user_id =' . $user_id . ' WHERE user_id = 2' );
		$wpdb->query( 'UPDATE `' . $prefix . 'woocommerce_payment_tokens`                   SET user_id =' . $user_id . ' WHERE user_id = 2' );
	}
	
	if( file_exists( 'uploads.zip' ) ) {
		$zip = new ZipArchive;
		$res = $zip->open( 'uploads.zip' );
		
		if( true === $res ) {
			while( ! file_exists( 'wp-blog-header.php' ) ) {
				chdir( '..' );
			}
			chdir( 'wp-content/uploads/sites' );
			
			if( ! file_exists( $blog_id ) || ! is_dir( $blog_id ) ) {
				mkdir( $blog_id, 0777, true );
			}
			
			$zip->extractTo( $blog_id );
			$zip->close();
			
			if( file_exists( "$blog_id/avatars/2" ) && is_dir( "$blog_id/avatars/2" ) ) {
				rename( "$blog_id/avatars/2", "$blog_id/avatars/$user_id" );
			}
			
			if( file_exists( "$blog_id/buddypress/members/2" ) && is_dir( "$blog_id/buddypress/members/2" ) ) {
				rename( "$blog_id/buddypress/members/2", "$blog_id/buddypress/members/$user_id" );
			}
			
			if( class_exists( 'RTMedia' ) && file_exists( "$blog_id/rtMedia/users/2" ) && is_dir( "$blog_id/rtMedia/users/2" ) ) {
				rename( "$blog_id/rtMedia/users/2", "$blog_id/rtMedia/users/$user_id" );
			}
		}
	}
	
	wp_schedule_single_event( time() + 60/*10800*/, 'clonesdbx_cron', array(
		'user_id' => $user_id,
		'blog_id' => $blog_id,
	) );
	
	wp_set_current_user( $user_id, $username );
	wp_set_auth_cookie( $user_id );
	do_action( 'wp_login', $username );
	
	echo get_blogaddress_by_id( $blog_id );
	die();
}
add_action( 'wp_ajax_nopriv_clonesdbx_create_sandbox', 'clonesdbx_create_sandbox' );

function clonesdbx_delete_sandbox( $user_id, $blog_id ) {
	if( ! function_exists( 'wpmu_delete_blog' ) ) {
		require_once( ABSPATH . 'wp-admin/includes/ms.php' );
	}
	
	wpmu_delete_blog( $blog_id, 1 );
	wpmu_delete_user( $user_id );
	
	$blog_users = array( 14 );
	
	foreach( $blog_users as $blog_user_id ) {
		remove_user_from_blog( $blog_user_id, $blog_id );
		
		mnetwork_remove_user( $blog_user_id, $blog_id );
		
		$user_meta = get_user_meta( $blog_user_id );
		foreach( $user_meta as $key => $values ) {
			if( 0 === strpos( $key, sprintf( 'wp_%s_', $blog_id ) ) || 0 === strpos( $key, sprintf( 'network_%s_', $blog_id ) ) ) {
				if( 0 === strpos( $key, sprintf( 'wp_%s_capabilities', $blog_id ) ) ) {
					continue;
				} elseif( 0 === strpos( $key, sprintf( 'wp_%s_user_level', $blog_id ) ) ) {
					continue;
				}
				
				delete_user_meta( $blog_user_id, $key );
			}
			
			if( class_exists( 'RTMedia' ) ) {
				delete_user_meta( $blog_user_id, 'rtmedia_counts_' . $blog_id );
			}
		}
	}
	
	$tables = array();
	
	if( class_exists( 'BuddyPress' ) ) {
		$tables = array_merge( $tables, array( 'bp_activity', 'bp_activity_meta', 'bp_friends', 'bp_groups', 'bp_groups_groupmeta', 'bp_groups_members', 'bp_messages_messages', 'bp_messages_meta', 'bp_messages_notices', 'bp_messages_recipients', 'bp_notifications', 'bp_notifications_meta', 'bp_user_blogs', 'bp_user_blogs_blogmeta', 'bp_xprofile_data', 'bp_xprofile_fields', 'bp_xprofile_groups', 'bp_xprofile_meta' ) );
		
		if( class_exists( 'BP_Follow_Component' ) ) {
			$tables[] = 'bp_follow';
		}
		
		if( function_exists( 'mnetwork_remove_network' ) ) {
			mnetwork_remove_network( $blog_id );
		}
	}
	
	if( class_exists( 'WooCommerce' ) ) {
		$tables = array_merge( $tables, array( 'woocommerce_payment_tokens', 'woocommerce_shipping_zones', 'woocommerce_shipping_zone_locations', 'woocommerce_shipping_zone_methods' ) );
	}
	
	if( ! empty( $tables ) ) {
		global $wpdb;
		
		$prefix = $wpdb->base_prefix . $blog_id . '_';
		
		$wpdb->query( 'DROP TABLE IF EXISTS `' . $prefix . join( '`, `' . $prefix, $tables ) . '`' );
	}
	
	if( class_exists( 'RTMedia' ) ) {
		$rows = $wpdb->get_results( 'SELECT id FROM `' . $wpdb->base_prefix . 'rt_rtm_media` WHERE blog_id = ' . $blog_id );
		
		$media_ids = array();
		foreach( $rows as $row ) {
			$media_ids[] = $row->id;
		}
		
		$wpdb->query( 'DELETE FROM `' . $wpdb->base_prefix . 'rt_rtm_media_interaction` WHERE media_id = ' . join( ' OR media_id = ', $media_ids ) );
		
		$wpdb->query( 'DELETE FROM `' . $wpdb->base_prefix . 'rt_rtm_activity`          WHERE blog_id = ' . $blog_id );
		$wpdb->query( 'DELETE FROM `' . $wpdb->base_prefix . 'rt_rtm_api`               WHERE user_id = ' . $user_id );
		$wpdb->query( 'DELETE FROM `' . $wpdb->base_prefix . 'rt_rtm_media`             WHERE blog_id = ' . $blog_id );
	}
	
	while( ! file_exists( 'wp-blog-header.php' ) ) {
		chdir( '..' );
	}
	chdir( 'wp-content/uploads/sites' );
	
	clonesdbx_deltree( $blog_id );
	
	wp_redirect( network_site_url( '/' ) );
	die();
}
add_action( 'clonesdbx_cron', 'clonesdbx_delete_sandbox', 10, 2 );

function clonesdbx_deltree( $dir ) {
	if( ! file_exists( $dir ) || ! is_dir( $dir ) ) {
		return;
	}
	
	$files = array_diff( scandir( $dir ), array( '.', '..' ) );
	
	foreach( $files as $file ) {
		if( is_dir( "$dir/$file" ) ) {
			clonesdbx_deltree( "$dir/$file" );
		} else {
			unlink( "$dir/$file" );
		}
	}
	
	return rmdir( $dir ); 
}

function clonesdbx_redirect_user() {
	if( is_404() ) {
		if( is_user_logged_in() ) {
			if( get_current_site()->id == get_current_blog_id() ) {
				wp_redirect( get_home_url( get_active_blog_for_user( get_current_user_id() ), '/' ) );
				die();
			}
		} else {
			wp_redirect( network_site_url( '/' ) );
			die();
		}
	} elseif( is_user_logged_in() ) {
		if( ! current_user_can( 'manage_network' ) ) {
			if( ! is_user_member_of_blog( get_current_user_id(), get_current_blog_id() ) ) {
				wp_redirect( get_home_url( get_active_blog_for_user( get_current_user_id() ), '/' ) );
				die();
			}
		}
	} elseif( get_current_site()->id != get_current_blog_id() ) {
		wp_redirect( network_site_url( '/' ) );
		die();
	} elseif( get_current_site()->id == get_current_blog_id() ) {
		if( ! is_front_page() ) {
			wp_redirect( home_url( '/' ) );
			die();
		}
		
		add_filter('show_admin_bar', '__return_false');
		
		require_once( plugin_dir_path( __FILE__ ) . 'template.php' );
		die();
	}
}
add_action( 'template_redirect', 'clonesdbx_redirect_user' );

function clonesdbx_remove_my_sites_menu() {
	if( ! current_user_can( 'manage_network' ) ) {
		remove_action( 'admin_bar_menu', 'wp_admin_bar_my_sites_menu', 20 );
	}
}
add_action( 'admin_bar_menu', 'clonesdbx_remove_my_sites_menu' );

function clonesdbx_remove_stop_emails_warning() {
	foreach( $GLOBALS['wp_filter']['admin_notices'][10] as $key => $func ) {
		if( is_array( $func['function'] ) && is_object( $func['function'][0] ) && 'Fe_Stop_Emails' == get_class( $func['function'][0] ) && 'warning' == $func['function'][1] ) {
			unset( $GLOBALS['wp_filter']['admin_notices'][10][$key] );
			
			if( empty( $GLOBALS['wp_filter']['admin_notices'][10] ) ) {
				unset( $GLOBALS['wp_filter']['admin_notices'][10] );
			}
			
			if( empty( $GLOBALS['wp_filter']['admin_notices'] ) ) {
				$GLOBALS['wp_filter']['admin_notices'] = array();
			}
			
			unset( $GLOBALS['merged_filters']['admin_notices'] );
		}
	}
	
	remove_action( 'admin_menu', 'fe_stop_emails_add_page' );
}
add_action( 'plugins_loaded', 'clonesdbx_remove_stop_emails_warning' );

function clonesdbx_remove_my_sites_submenu() {
	if( ! current_user_can( 'manage_network' ) ) {
		global $submenu;
		unset( $submenu[ 'index.php' ][0] );
		unset( $submenu[ 'index.php' ][5] );
	}
}
add_action( 'admin_init', 'clonesdbx_remove_my_sites_submenu' );
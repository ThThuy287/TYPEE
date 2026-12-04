<?php
// XĂ³a bĂ­ máº­t SMTP khá»i DB trÆ°á»›c khi xuáº¥t database_init.sql (SMTP láº¥y tá»« .env qua WPMS_* trong wp-config).
require '/var/www/html/wp-load.php';
delete_option( 'wp_mail_smtp_mail_key' );
delete_option( 'wp_mail_smtp_domain_check_state' );
$o = get_option( 'wp_mail_smtp' );
if ( is_array( $o ) ) {
	if ( isset( $o['smtp'] ) && is_array( $o['smtp'] ) ) {
		$o['smtp']['pass'] = '';
		$o['smtp']['user'] = '';
	}
	update_option( 'wp_mail_smtp', $o );
}
echo "Scrubbed SMTP secrets\n";

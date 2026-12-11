<?php
/**
 * Email Header – TYPEE Kinetic Precision
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package typee-child/woocommerce/emails
 * @version 10.7.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$store_name    = $store_name ?? get_bloginfo( 'name', 'display' );
$brand_url     = apply_filters( 'woocommerce_email_header_image_url', home_url( '/' ) );
$logo_url      = defined( 'TYPEE_CHILD_URI' ) ? TYPEE_CHILD_URI . '/assets/images/logo-horizontal-light.png' : '';
$email_heading = $email_heading ?? '';
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=<?php bloginfo( 'charset' ); ?>" />
		<meta content="width=device-width, initial-scale=1.0" name="viewport" />
		<title><?php echo esc_html( $store_name ); ?></title>
	</head>
	<body <?php echo is_rtl() ? 'rightmargin' : 'leftmargin'; ?>="0" marginwidth="0" topmargin="0" marginheight="0" offset="0">
		<table width="100%" id="outer_wrapper" role="presentation" cellpadding="0" cellspacing="0" border="0">
			<tr>
				<td><!-- Spacer --></td>
				<td width="600">
					<div id="wrapper" dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>">
						<table border="0" cellpadding="0" cellspacing="0" width="100%" id="inner_wrapper" role="presentation">
							<tr>
								<td align="center" valign="top">
									<table border="0" cellpadding="0" cellspacing="0" width="100%" id="template_container" role="presentation">
										<tr>
											<td align="center" valign="top">
												<!-- Header -->
												<table border="0" cellpadding="0" cellspacing="0" width="100%" id="template_header" role="presentation">
													<tr>
														<td id="header_wrapper">
															<table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation" class="ty-email-brand-row">
																<tr>
																	<td align="left" valign="middle" style="padding:0;">
																		<?php if ( $logo_url ) : ?>
																			<a href="<?php echo esc_url( $brand_url ?: home_url( '/' ) ); ?>" target="_blank" style="display:inline-block;text-decoration:none;">
																				<img src="<?php echo esc_url( $logo_url ); ?>" alt="TYPEE Studio" width="132" height="45" style="display:block;border:0;height:auto;max-width:132px;" />
																			</a>
																		<?php else : ?>
																			<span class="ty-email-wordmark">TYPEE<span class="ty-email-dot">.</span></span>
																		<?php endif; ?>
																	</td>
																</tr>
															</table>
															<?php if ( '' !== $email_heading ) : ?>
																<h1><?php echo esc_html( $email_heading ); ?></h1>
															<?php endif; ?>
														</td>
													</tr>
												</table>
												<!-- End Header -->
											</td>
										</tr>
										<tr>
											<td align="center" valign="top">
												<!-- Body -->
												<table border="0" cellpadding="0" cellspacing="0" width="100%" id="template_body" role="presentation">
													<tr>
														<td valign="top" id="body_content">
															<!-- Content -->
															<table border="0" cellpadding="20" cellspacing="0" width="100%" role="presentation">
																<tr>
																	<td valign="top" id="body_content_inner_cell">
																		<div id="body_content_inner">

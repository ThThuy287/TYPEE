<?php
/**
 * Email Styles – TYPEE Kinetic Precision
 *
 * Dùng bảng màu & typography của TYPEE (tokens.css):
 * Carbon #0f1117, Accent #ff5722, Canvas #fbf8ff, Surface #f8fafc, Border #e2e4e9, Ink #1e1e24.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package typee-child/woocommerce/emails
 * @version 11.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$bg          = '#fbf8ff';
$body        = '#ffffff';
$carbon      = '#0f1117';
$accent      = '#ff5722';
$accent_text = '#b02f00';
$accent_soft = '#fff3e0';
$surface     = '#f8fafc';
$border      = '#e2e4e9';
$ink         = '#1e1e24';
$muted       = '#4a4a55';
$on_dark     = '#f2eff8';
$peach       = '#ffdbd1';

$font_sans = "'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif";
$font_mono = "'JetBrains Mono', 'Fira Code', ui-monospace, SFMono-Regular, Menlo, Consolas, monospace";
?>
body {
	background-color: <?php echo esc_attr( $bg ); ?>;
	margin: 0;
	padding: 0;
	text-align: center;
	-webkit-text-size-adjust: 100%;
	-ms-text-size-adjust: 100%;
}

#outer_wrapper {
	background-color: <?php echo esc_attr( $bg ); ?>;
	width: 100%;
}

#wrapper {
	margin: 0 auto;
	padding: 32px 12px;
	-webkit-text-size-adjust: none !important;
	width: 100%;
	max-width: 600px;
}

#template_container {
	background-color: <?php echo esc_attr( $body ); ?>;
	border: 1px solid <?php echo esc_attr( $border ); ?>;
	border-radius: 16px !important;
	overflow: hidden;
	box-shadow: 0 10px 15px -3px rgba(15, 17, 23, 0.08), 0 4px 6px -4px rgba(15, 17, 23, 0.05) !important;
}

#template_header {
	background-color: <?php echo esc_attr( $carbon ); ?>;
	border-bottom: 3px solid <?php echo esc_attr( $accent ); ?>;
	color: <?php echo esc_attr( $on_dark ); ?>;
	font-family: <?php echo $font_sans; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>;
	line-height: 120%;
	vertical-align: middle;
}

#header_wrapper {
	padding: 28px 32px 24px;
	display: block;
}

.ty-email-brand-row {
	margin-bottom: 18px;
}

.ty-email-wordmark {
	color: <?php echo esc_attr( $on_dark ); ?> !important;
	font-family: <?php echo $font_sans; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>;
	font-size: 20px;
	font-weight: 800;
	letter-spacing: 0.14em;
	text-decoration: none;
	text-transform: uppercase;
}

.ty-email-dot {
	color: <?php echo esc_attr( $accent ); ?>;
}

.ty-email-badge {
	display: inline-block;
	background-color: #1a202c;
	border: 1px solid rgba(255, 87, 34, 0.45);
	border-radius: 6px;
	color: <?php echo esc_attr( $peach ); ?>;
	font-family: <?php echo $font_mono; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>;
	font-size: 10px;
	font-weight: 700;
	letter-spacing: 0.08em;
	padding: 4px 10px;
	text-transform: uppercase;
}

#template_header h1,
#template_header h1 a {
	color: <?php echo esc_attr( $on_dark ); ?>;
	background-color: inherit;
	font-family: <?php echo $font_sans; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>;
	font-size: 22px;
	font-weight: 700;
	line-height: 135%;
	margin: 0;
	text-align: <?php echo is_rtl() ? 'right' : 'left'; ?>;
}

#body_content {
	background-color: <?php echo esc_attr( $body ); ?>;
}

#body_content table td {
	padding: 28px 32px 32px;
}

#body_content table td td {
	padding: 10px 12px;
}

#body_content table td th {
	padding: 10px 12px;
}

#body_content_inner {
	color: <?php echo esc_attr( $ink ); ?>;
	font-family: <?php echo $font_sans; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>;
	font-size: 14px;
	line-height: 165%;
	text-align: <?php echo is_rtl() ? 'right' : 'left'; ?>;
}

#body_content_inner p {
	margin: 0 0 14px;
	color: <?php echo esc_attr( $ink ); ?>;
}

h2 {
	color: <?php echo esc_attr( $ink ); ?>;
	display: block;
	font-family: <?php echo $font_sans; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>;
	font-size: 16px;
	font-weight: 700;
	line-height: 135%;
	margin: 24px 0 12px;
	text-align: <?php echo is_rtl() ? 'right' : 'left'; ?>;
}

h3 {
	color: <?php echo esc_attr( $ink ); ?>;
	display: block;
	font-family: <?php echo $font_sans; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>;
	font-size: 14px;
	font-weight: 700;
	line-height: 135%;
	margin: 16px 0 8px;
	text-align: <?php echo is_rtl() ? 'right' : 'left'; ?>;
}

a {
	color: <?php echo esc_attr( $accent_text ); ?>;
	font-weight: 600;
	text-decoration: underline;
}

.ty-order-heading {
	border-left: 3px solid <?php echo esc_attr( $accent ); ?>;
	padding-left: 10px;
	margin: 24px 0 14px;
}

.ty-order-badge {
	display: inline-block;
	background-color: <?php echo esc_attr( $accent_soft ); ?>;
	border-radius: 6px;
	color: <?php echo esc_attr( $accent_text ); ?>;
	font-family: <?php echo $font_mono; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>;
	font-size: 13px;
	font-weight: 700;
	padding: 2px 8px;
	margin-right: 6px;
}

.ty-order-date {
	color: <?php echo esc_attr( $muted ); ?>;
	font-size: 13px;
	font-weight: 500;
}

.ty-order-table {
	width: 100%;
	border-collapse: collapse;
	border: 1px solid <?php echo esc_attr( $border ); ?>;
	border-radius: 12px;
	overflow: hidden;
}

.ty-order-table thead th {
	background-color: <?php echo esc_attr( $surface ); ?>;
	border-bottom: 1px solid <?php echo esc_attr( $border ); ?>;
	color: <?php echo esc_attr( $muted ); ?>;
	font-size: 11px;
	font-weight: 700;
	letter-spacing: 0.06em;
	text-transform: uppercase;
}

.ty-order-table td,
.ty-order-table th {
	border: 0;
	border-bottom: 1px solid <?php echo esc_attr( $border ); ?>;
	color: <?php echo esc_attr( $ink ); ?>;
	font-family: <?php echo $font_sans; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>;
	font-size: 14px;
	vertical-align: middle;
}

.ty-item-name {
	color: <?php echo esc_attr( $ink ); ?>;
	font-weight: 600;
	font-size: 14px;
	line-height: 140%;
}

.ty-item-sku {
	color: <?php echo esc_attr( $muted ); ?>;
	font-family: <?php echo $font_mono; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>;
	font-size: 12px;
}

.ty-item-meta {
	color: <?php echo esc_attr( $muted ); ?>;
	font-size: 12px;
	line-height: 150%;
	margin-top: 4px;
}

.ty-totals-table {
	width: 100%;
	border-collapse: collapse;
	margin-top: 12px;
	background-color: <?php echo esc_attr( $surface ); ?>;
	border: 1px solid <?php echo esc_attr( $border ); ?>;
	border-radius: 12px;
}

.ty-totals-table th,
.ty-totals-table td {
	border: 0;
	border-bottom: 1px solid <?php echo esc_attr( $border ); ?>;
	color: <?php echo esc_attr( $ink ); ?>;
	font-family: <?php echo $font_sans; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>;
	font-size: 13px;
}

.ty-totals-table tr.order-totals-last th,
.ty-totals-table tr.order-totals-last td {
	border-bottom: 0;
	background-color: <?php echo esc_attr( $accent_soft ); ?>;
	color: <?php echo esc_attr( $accent_text ); ?>;
	font-size: 15px;
	font-weight: 700;
}

.ty-note-box {
	background-color: <?php echo esc_attr( $surface ); ?>;
	border-left: 3px solid <?php echo esc_attr( $accent ); ?>;
	border-radius: 8px;
	color: <?php echo esc_attr( $ink ); ?>;
	font-size: 13px;
	line-height: 155%;
	margin-top: 16px;
	padding: 12px 14px;
}

.ty-address-card {
	background-color: <?php echo esc_attr( $surface ); ?>;
	border: 1px solid <?php echo esc_attr( $border ); ?>;
	border-radius: 12px;
	padding: 14px 16px;
}

.address-title {
	color: <?php echo esc_attr( $muted ); ?>;
	display: block;
	font-size: 11px;
	font-weight: 700;
	letter-spacing: 0.06em;
	margin-bottom: 8px;
	text-transform: uppercase;
}

.address {
	color: <?php echo esc_attr( $ink ); ?>;
	font-style: normal;
	font-size: 13px;
	line-height: 160%;
	margin: 0;
}

.email-button,
a.button,
a.email-button {
	background-color: <?php echo esc_attr( $accent ); ?> !important;
	border-radius: 10px !important;
	color: #ffffff !important;
	display: inline-block;
	font-family: <?php echo $font_sans; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>;
	font-size: 14px;
	font-weight: 700;
	padding: 12px 22px;
	text-decoration: none !important;
}

.text-align-left {
	text-align: <?php echo is_rtl() ? 'right' : 'left'; ?>;
}

.text-align-right {
	text-align: <?php echo is_rtl() ? 'left' : 'right'; ?>;
}

.text-align-center {
	text-align: center;
}

#template_footer #credit {
	color: <?php echo esc_attr( $muted ); ?>;
	font-family: <?php echo $font_sans; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>;
	font-size: 12px;
	line-height: 160%;
	padding: 20px 16px 8px;
	text-align: center;
}

#template_footer #credit p {
	margin: 0 0 6px;
}

.ty-footer-links a {
	color: <?php echo esc_attr( $ink ); ?>;
	font-weight: 600;
	text-decoration: none;
}

.ty-footer-sep {
	color: <?php echo esc_attr( $muted ); ?>;
	margin: 0 6px;
}

.ty-footer-address {
	color: <?php echo esc_attr( $muted ); ?>;
	font-size: 11px;
}

@media only screen and (max-width: 600px) {
	#wrapper {
		padding: 16px 8px !important;
	}
	#header_wrapper {
		padding: 22px 20px 18px !important;
	}
	#body_content table td {
		padding: 20px 18px 24px !important;
	}
}

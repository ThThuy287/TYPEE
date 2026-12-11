<?php
/**
 * Email Footer – TYPEE Kinetic Precision
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package typee-child/woocommerce/emails
 * @version 10.4.0
 */

defined( 'ABSPATH' ) || exit;

$email        = $email ?? null;
$hotline      = function_exists( 'typee_copy' ) ? typee_copy( 'hotline' ) : '1900 8899';
$addr_hn      = function_exists( 'typee_copy' ) ? typee_copy( 'address_hn' ) : '113 Nguyễn Huệ, Khu phố Phú Trung, Bình Long, Đồng Nai';
$addr_hcm     = function_exists( 'typee_copy' ) ? typee_copy( 'address_hcm' ) : '188 Nam Kỳ Khởi Nghĩa, Quận 3, TP.HCM';
$tracking_url = function_exists( 'typee_url' ) ? typee_url( 'tracking' ) : home_url( '/tra-cuu-don-hang/' );
$warranty_url = function_exists( 'typee_url' ) ? typee_url( 'warranty' ) : home_url( '/bao-hanh/' );
?>
																		</div>
																	</td>
																</tr>
															</table>
															<!-- End Content -->
														</td>
													</tr>
												</table>
												<!-- End Body -->
											</td>
										</tr>
									</table>
								</td>
							</tr>
							<tr>
								<td align="center" valign="top">
									<!-- Footer -->
									<table border="0" cellpadding="0" cellspacing="0" width="100%" id="template_footer" role="presentation">
										<tr>
											<td valign="top" id="credit">
												<p class="ty-footer-links">
													<a href="<?php echo esc_url( $tracking_url ); ?>" target="_blank">Tra cứu đơn hàng</a>
													<span class="ty-footer-sep">&bull;</span>
													<a href="<?php echo esc_url( $warranty_url ); ?>" target="_blank">Bảo hành &amp; e-RMA</a>
													<span class="ty-footer-sep">&bull;</span>
													<a class="ty-footer-hotline" href="tel:<?php echo esc_attr( preg_replace( '/\s+/', '', $hotline ) ); ?>">Hotline: <?php echo esc_html( $hotline ); ?></a>
												</p>
												<p class="ty-footer-address">
													ĐN: <?php echo esc_html( $addr_hn ); ?> &nbsp;|&nbsp; HCM: <?php echo esc_html( $addr_hcm ); ?>
												</p>
												<p class="ty-footer-copy">&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> TYPEE Studio. Kinetic Precision Custom Mechanical Keyboards.</p>
												<?php
												$email_footer_text = get_option( 'woocommerce_email_footer_text' );
												if ( apply_filters( 'woocommerce_is_email_preview', false ) ) {
													$text_transient    = get_transient( 'woocommerce_email_footer_text' );
													$email_footer_text = false !== $text_transient ? $text_transient : $email_footer_text;
												}
												$filtered_footer = apply_filters( 'woocommerce_email_footer_text', $email_footer_text, $email );
												if ( $filtered_footer ) {
													echo wp_kses_post( wpautop( wptexturize( $filtered_footer ) ) );
												}
												?>
											</td>
										</tr>
									</table>
									<!-- End Footer -->
								</td>
							</tr>
						</table>
					</div>
				</td>
				<td><!-- Spacer --></td>
			</tr>
		</table>
	</body>
</html>

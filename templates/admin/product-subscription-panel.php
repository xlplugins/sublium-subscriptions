<?php
/**
 * Admin template for Sublium Subscription product data panel
 *
 * @package Sublium_WCS\Templates\Admin
 * @var array $directly_assigned_plans Plans directly assigned to the product
 * @var array $taxonomy_plans Plans inherited from taxonomies
 * @var bool $allow_one_time Whether one-time purchase is allowed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Sublium_WCS\Includes\Main\Product_Admin;
?>

<div id="sublium_subscription_product_data" class="panel woocommerce_options_panel hidden">

	<div class="options_group sublium-product-plans-section">

		<!-- Section 1: Directly Assigned Plans -->
		<h3 class="sublium-section-heading"><?php esc_html_e( 'Directly Assigned Plans', 'sublium-subscriptions-for-woocommerce' ); ?></h3>

		<?php if ( ! empty( $directly_assigned_plans ) ) : ?>

			<?php if ( $is_variable ) : ?>
			<!-- Variable Product: Show plans grouped by plan group, then by variation -->
				<?php
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template loop variable
				foreach ( $directly_assigned_plans as $plan_group ) :
					?>

					<div class="sublium-plan-group-container">
						<div class="sublium-plan-group-header">
							<h4 class="sublium-plan-group-title">
								<?php echo esc_html( $plan_group['group_name'] ); ?>
								<span class="sublium-plan-type-badge">
									<?php echo esc_html( Product_Admin::get_plan_type_string( $plan_group['group_type'] ) ); ?>
								</span>
							</h4>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=sublium&path=/plans/' . absint( $plan_group['group_id'] ) ) ); ?>" class="button button-primary button-small">
								<?php esc_html_e( 'Edit', 'sublium-subscriptions-for-woocommerce' ); ?>
							</a>
						</div>

						<?php
						// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template loop variable
						foreach ( $plan_group['variations'] as $variation ) :
							?>

							<?php if ( count( $plan_group['variations'] ) > 1 || 0 !== $variation['variation_id'] ) : ?>
								<h5 class="sublium-variation-subheading">
									<?php echo esc_html( $variation['variation_name'] ); ?>
								</h5>
							<?php endif; ?>

							<table class="widefat sublium-plans-table">
								<thead>
									<tr>
										<th><?php esc_html_e( 'Plan', 'sublium-subscriptions-for-woocommerce' ); ?></th>
										<th><?php esc_html_e( 'Selling Plan', 'sublium-subscriptions-for-woocommerce' ); ?></th>
										<th><?php esc_html_e( 'Price', 'sublium-subscriptions-for-woocommerce' ); ?></th>
									</tr>
								</thead>
								<tbody>
									<?php
									// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template loop variable
									foreach ( $variation['plans'] as $plan ) :
										?>

										<tr>
											<td><strong><?php echo esc_html( $plan_group['group_name'] ); ?></strong></td>
											<td>
												<div class="sublium-selling-plan-cell">
													<span class="sublium-plan-title"><?php echo esc_html( $plan['title'] ); ?></span>
													<span class="sublium-plan-frequency">
														<?php
														echo esc_html(
															Product_Admin::get_selling_plan_string(
																absint( $plan['plan_type'] ),
																absint( $plan['billing_frequency'] ),
																absint( $plan['billing_interval'] )
															)
														);
														?>
													</span>
											<?php
											// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables
											$plan_status = absint( $plan['plan_status'] );
											// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables
											$relation_status = absint( $plan['relation_status'] );

											if ( 1 !== $plan_status ) :
												?>
														<span class="sublium-badge sublium-badge-draft"><?php esc_html_e( 'Draft', 'sublium-subscriptions-for-woocommerce' ); ?></span>
													<?php elseif ( 0 === $relation_status ) : ?>
														<span class="sublium-badge sublium-badge-disabled"><?php esc_html_e( 'Disabled', 'sublium-subscriptions-for-woocommerce' ); ?></span>
													<?php endif; ?>
												</div>
											</td>
											<td><?php echo wp_kses_post( Product_Admin::get_plan_price_display( $plan ) ); ?></td>
										</tr>
										<?php endforeach; ?>
								</tbody>
							</table>
							<?php endforeach; ?>
					</div>
					<?php endforeach; ?>

		<?php else : ?>
			<!-- Simple Product: Show plans grouped by plan group -->
			<?php
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template loop variable
			foreach ( $directly_assigned_plans as $plan_group ) :
				?>

					<div class="sublium-plan-group-container">
						<div class="sublium-plan-group-header">
							<h4 class="sublium-plan-group-title">
								<?php echo esc_html( $plan_group['group_name'] ); ?>
								<span class="sublium-plan-type-badge">
									<?php echo esc_html( Product_Admin::get_plan_type_string( $plan_group['group_type'] ) ); ?>
								</span>
							</h4>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=sublium#/plans/my-plans/' . absint( $plan_group['group_id'] ) ) ); ?>" class="button button-primary button-small">
								<?php esc_html_e( 'Edit', 'sublium-subscriptions-for-woocommerce' ); ?>
							</a>
						</div>

					<table class="widefat sublium-plans-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Plan', 'sublium-subscriptions-for-woocommerce' ); ?></th>
								<th><?php esc_html_e( 'Selling Plan', 'sublium-subscriptions-for-woocommerce' ); ?></th>
								<th><?php esc_html_e( 'Price', 'sublium-subscriptions-for-woocommerce' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php
							// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template loop variable
							foreach ( $plan_group['plans'] as $plan ) :
								?>

								<tr>
									<td><strong><?php echo esc_html( $plan_group['group_name'] ); ?></strong></td>
									<td>
										<div class="sublium-selling-plan-cell">
											<span class="sublium-plan-title"><?php echo esc_html( $plan['title'] ); ?></span>
											<span class="sublium-plan-frequency">
												<?php
												echo esc_html(
													Product_Admin::get_selling_plan_string(
														absint( $plan['plan_type'] ),
														absint( $plan['billing_frequency'] ),
														absint( $plan['billing_interval'] )
													)
												);
												?>
											</span>
										<?php
										// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables
										$plan_status = absint( $plan['plan_status'] );
										// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables
										$relation_status = absint( $plan['relation_status'] );

										if ( 1 !== $plan_status ) :
											?>
												<span class="sublium-badge sublium-badge-draft"><?php esc_html_e( 'Draft', 'sublium-subscriptions-for-woocommerce' ); ?></span>
											<?php elseif ( 0 === $relation_status ) : ?>
												<span class="sublium-badge sublium-badge-disabled"><?php esc_html_e( 'Disabled', 'sublium-subscriptions-for-woocommerce' ); ?></span>
											<?php endif; ?>
										</div>
									</td>
									<td><?php echo wp_kses_post( Product_Admin::get_plan_price_display( $plan ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
					</div>
				<?php endforeach; ?>
			<?php endif; ?>

		<?php else : ?>
			<p class="sublium-no-plans-message">
				<?php esc_html_e( 'No plans are directly assigned to this product.', 'sublium-subscriptions-for-woocommerce' ); ?>
			</p>
		<?php endif; ?>

	</div>

	<div class="options_group sublium-product-plans-section">

		<!-- Section 2: Plans from Categories, Tags & Brands -->
		<h3 class="sublium-section-heading"><?php esc_html_e( 'Plans from Categories, Tags & Brands', 'sublium-subscriptions-for-woocommerce' ); ?></h3>

		<?php if ( ! empty( $taxonomy_plans ) ) : ?>

			<?php
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template loop variable
			foreach ( $taxonomy_plans as $plan_group ) :
				?>

				<div class="sublium-plan-group-container">
					<div class="sublium-plan-group-header">
						<h4 class="sublium-plan-group-title">
							<?php echo esc_html( $plan_group['group_name'] ); ?>
							<span class="sublium-plan-type-badge">
								<?php echo esc_html( Product_Admin::get_plan_type_string( $plan_group['group_type'] ) ); ?>
							</span>
						</h4>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=sublium#/plans/my-plans/' . absint( $plan_group['group_id'] ) ) ); ?>" class="button button-primary button-small">
							<?php esc_html_e( 'Edit', 'sublium-subscriptions-for-woocommerce' ); ?>
						</a>
					</div>

					<table class="widefat sublium-plans-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Plan', 'sublium-subscriptions-for-woocommerce' ); ?></th>
								<th><?php esc_html_e( 'Selling Plan', 'sublium-subscriptions-for-woocommerce' ); ?></th>
								<th><?php esc_html_e( 'Source', 'sublium-subscriptions-for-woocommerce' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php
							// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template loop variable
							foreach ( $plan_group['plans'] as $plan ) :
								?>

								<tr>
									<td><strong><?php echo esc_html( $plan_group['group_name'] ); ?></strong></td>
									<td>
										<div class="sublium-selling-plan-cell">
											<span class="sublium-plan-title"><?php echo esc_html( $plan['title'] ); ?></span>
											<span class="sublium-plan-frequency">
												<?php
												echo esc_html(
													Product_Admin::get_selling_plan_string(
														absint( $plan['plan_type'] ),
														absint( $plan['billing_frequency'] ),
														absint( $plan['billing_interval'] )
													)
												);
												?>
											</span>
											<?php
											// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables
											$plan_status = absint( $plan['plan_status'] );
											// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables
											$is_excluded = ! empty( $plan['is_excluded'] );

											if ( 1 !== $plan_status ) :
												?>
												<span class="sublium-badge sublium-badge-draft"><?php esc_html_e( 'Draft', 'sublium-subscriptions-for-woocommerce' ); ?></span>
											<?php elseif ( $is_excluded ) : ?>
												<span class="sublium-badge sublium-badge-excluded"><?php esc_html_e( 'Excluded', 'sublium-subscriptions-for-woocommerce' ); ?></span>
											<?php endif; ?>
										</div>
									</td>
									<td><?php echo esc_html( $plan['taxonomy_source'] ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endforeach; ?>

		<?php else : ?>
			<p class="sublium-no-plans-message">
				<?php esc_html_e( 'No plans are inherited from categories, tags, or brands.', 'sublium-subscriptions-for-woocommerce' ); ?>
			</p>
		<?php endif; ?>

	</div>

	<div class="options_group sublium-product-plans-section">

		<!-- Section 3: One Time Purchase Settings -->
		<h3 class="sublium-section-heading"><?php esc_html_e( 'One Time Purchase Settings', 'sublium-subscriptions-for-woocommerce' ); ?></h3>

		<div class="sublium-checkbox-field">
			<?php
			woocommerce_wp_checkbox(
				array(
					'id'          => 'sublium_allow_one_time',
					'label'       => __( 'Allow One Time Purchase', 'sublium-subscriptions-for-woocommerce' ),
					'description' => __( 'Allow customers to purchase this product without a subscription plan.', 'sublium-subscriptions-for-woocommerce' ),
					'value'       => $allow_one_time ? 'yes' : 'no',
				)
			);
			?>
		</div>

	</div>

	<div class="clear"></div>

</div>


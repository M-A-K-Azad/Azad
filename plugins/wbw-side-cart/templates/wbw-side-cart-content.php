<?php
/**
 * The contents of the side cart.
 *
 * To change it, copy this file to yourtheme/wbw-side-cart/wbw-side-cart-content.php.
 * Keep the data- attributes: the script uses them.
 *
 * @package WBWSideCart
 * @version 1.0.0
 * @var array $cart Everything to show: items, empty, sums, goal, recs, coupon, offers, note, bad and o (the settings).
 */

defined( 'ABSPATH' ) || exit;

$o    = $cart['o'];
$text = array( 'WBWFLC_Options', 'text' );
$icon = array( 'WBWFLC_Front', 'svg' );

$goal = '';
if ( $cart['goal'] ) {
	$line = $cart['goal']['done'] ? esc_html( $text( 't_goal_ok' ) ) : str_replace( '{amount}', '<strong>' . $cart['goal']['left'] . '</strong>', esc_html( $text( 't_goal' ) ) );
	$goal = '<div class="wbwflc-goal' . ( $cart['goal']['done'] ? ' is-done' : '' ) . '"><p>' . $line . '</p><div class="wbwflc-bar" aria-hidden="true"><span style="width:' . (int) $cart['goal']['percent'] . '%"></span></div></div>';
}

$recs = '';
if ( $cart['recs'] ) {
	$recs = '<section class="wbwflc-recs is-' . esc_attr( $o['recs_look'] ) . '"><h3>' . esc_html( $text( 't_recs' ) ) . '</h3><ul>';
	foreach ( $cart['recs'] as $p ) {
		$recs .= '<li><a class="wbwflc-rpic" href="' . esc_url( $p['url'] ) . '" tabindex="-1" aria-hidden="true">' . $p['img'] . '</a><div><a class="wbwflc-rname" href="' . esc_url( $p['url'] ) . '">' . esc_html( $p['name'] ) . '</a><span class="wbwflc-rprice">' . $p['price'] . '</span>'
			/* translators: %s: product name. */
			. ( $p['add'] ? '<button type="button" data-do="add" data-id="' . (int) $p['id'] . '" aria-label="' . esc_attr( sprintf( __( 'Add %s to the cart', 'wbw-side-cart' ), $p['name'] ) ) . '">' . esc_html__( 'Add', 'wbw-side-cart' ) . '</button>'
			/* translators: %s: product name. */
			: '<a class="wbwflc-opt" href="' . esc_url( $p['url'] ) . '" aria-label="' . esc_attr( sprintf( __( 'Choose options for %s', 'wbw-side-cart' ), $p['name'] ) ) . '">' . esc_html__( 'Options', 'wbw-side-cart' ) . '</a>' ) . '</div></li>';
	}
	$recs .= '</ul></section>';
}

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above, by WooCommerce, or cleaned when it was saved.
if ( $cart['empty'] ) :
	?>
	<div class="wbwflc-scroll">
		<div class="wbwflc-none">
			<?php echo $icon( $o['icon'] ); ?>
			<p class="wbwflc-none-t"><?php echo esc_html( $text( 't_empty' ) ); ?></p>
			<p><?php echo esc_html( $text( 't_empty2' ) ); ?></p>
			<a class="wbwflc-btn is-main" href="<?php echo esc_url( WBWFLC_Front::shop_url() ); ?>"><?php echo esc_html( $text( 't_toshop' ) ); ?></a>
			<?php echo WBWFLC_Front::own( 'own_empty' ); ?>
		</div>
		<?php echo $recs; ?>
	</div>
	<?php
	return;
endif;
?>
<div class="wbwflc-scroll">
	<?php echo WBWFLC_Front::own( 'own_top' ) . ( 'top' === $o['goal_place'] ? $goal : '' ); ?>
	<ul class="wbwflc-items">
		<?php foreach ( $cart['items'] as $i ) : ?>
		<li class="wbwflc-item <?php echo esc_attr( $i['class'] ); ?><?php echo $i['bad'] ? ' is-bad' : ''; ?>" data-key="<?php echo esc_attr( $i['key'] ); ?>">
			<?php if ( $i['img'] ) : ?>
				<?php echo $i['url'] ? '<a class="wbwflc-pic" href="' . esc_url( $i['url'] ) . '" tabindex="-1" aria-hidden="true">' . $i['img'] . '</a>' : '<span class="wbwflc-pic">' . $i['img'] . '</span>'; ?>
			<?php endif; ?>
			<div class="wbwflc-info">
				<div class="wbwflc-name"><?php echo $i['name']; ?></div>
				<?php if ( $i['meta'] ) : ?>
				<div class="wbwflc-meta"><?php echo $i['meta']; ?></div>
				<?php endif; ?>
				<?php if ( $o['s_price'] ) : ?>
				<div class="wbwflc-price"><?php echo $i['price']; ?></div>
				<?php endif; ?>
				<?php if ( $i['save'] && $o['s_save'] ) : ?>
				<div class="wbwflc-save">
					<?php
					/* translators: %s: amount. */
					printf( esc_html__( 'You save %s', 'wbw-side-cart' ), $i['save'] );
					?>
				</div>
				<?php endif; ?>
				<?php if ( $i['bad'] ) : ?>
				<div class="wbwflc-stop"><?php echo esc_html( $i['bad'] ); ?></div>
				<?php elseif ( '' !== (string) $i['low'] && $o['s_low'] ) : ?>
				<div class="wbwflc-low">
					<?php
					/* translators: %s: number of pieces. */
					echo esc_html( sprintf( __( 'Only %s left', 'wbw-side-cart' ), $i['low'] ) );
					?>
				</div>
				<?php endif; ?>
			</div>
			<div class="wbwflc-do">
				<?php if ( $i['fixed'] || ! $o['s_qty'] ) : ?>
				<span class="wbwflc-fixed"><span aria-hidden="true">×</span> <span class="wbwflc-sr"><?php esc_html_e( 'Quantity:', 'wbw-side-cart' ); ?></span><?php echo esc_html( $i['shown'] ); ?></span>
				<?php else : ?>
				<div class="wbwflc-qty">
					<?php /* translators: %s: product name. */ ?>
					<button type="button" data-do="less" aria-label="<?php echo esc_attr( sprintf( __( 'One less: %s', 'wbw-side-cart' ), $i['plain'] ) ); ?>"><?php echo $icon( 'minus' ); ?></button>
					<?php /* translators: %s: product name. */ ?>
					<input type="number" inputmode="<?php echo $i['step'] == (int) $i['step'] ? 'numeric' : 'decimal'; // phpcs:ignore Universal.Operators.StrictComparisons ?>" value="<?php echo esc_attr( $i['qty'] ); ?>" min="0" data-min="<?php echo esc_attr( $i['min'] ); ?>" step="<?php echo esc_attr( $i['step'] ); ?>"<?php echo $i['max'] ? ' max="' . esc_attr( $i['max'] ) . '"' : ''; ?> aria-label="<?php echo esc_attr( sprintf( __( 'Quantity of %s', 'wbw-side-cart' ), $i['plain'] ) ); ?>">
					<?php /* translators: %s: product name. */ ?>
					<button type="button" data-do="more" aria-label="<?php echo esc_attr( sprintf( __( 'One more: %s', 'wbw-side-cart' ), $i['plain'] ) ); ?>"<?php echo $i['max'] && $i['qty'] >= $i['max'] ? ' disabled' : ''; ?>><?php echo $icon( 'plus' ); ?></button>
				</div>
				<?php endif; ?>
				<?php if ( $o['s_total'] ) : ?>
				<div class="wbwflc-total"><?php echo $i['total']; ?></div>
				<?php endif; ?>
				<?php if ( $i['remove'] && $o['s_remove'] ) : ?>
					<?php /* translators: %s: product name. */ ?>
				<button type="button" class="wbwflc-x" data-do="remove" aria-label="<?php echo esc_attr( sprintf( __( 'Remove %s', 'wbw-side-cart' ), $i['plain'] ) ); ?>"><?php echo $icon( 'trash' ); ?></button>
				<?php endif; ?>
			</div>
		</li>
		<?php endforeach; ?>
	</ul>
	<?php if ( $o['s_clear'] ) : ?>
	<p class="wbwflc-clear"><button type="button" data-do="clear"><?php esc_html_e( 'Empty the cart', 'wbw-side-cart' ); ?></button></p>
	<?php endif; ?>
	<?php if ( $cart['coupon'] || $o['note'] ) : ?>
	<div class="wbwflc-more">
		<?php if ( $cart['coupon'] ) : ?>
		<details data-open="coupon">
			<summary><?php echo $icon( 'tag' ); ?><?php esc_html_e( 'Coupon code', 'wbw-side-cart' ); ?></summary>
			<form data-form="coupon">
				<input type="text" name="code" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="<?php esc_attr_e( 'Your code', 'wbw-side-cart' ); ?>" aria-label="<?php esc_attr_e( 'Coupon code', 'wbw-side-cart' ); ?>">
				<button><?php esc_html_e( 'Apply', 'wbw-side-cart' ); ?></button>
			</form>
		</details>
			<?php if ( $cart['offers'] ) : ?>
		<ul class="wbwflc-offers">
				<?php foreach ( $cart['offers'] as $c ) : ?>
			<li><span><strong><?php echo esc_html( strtoupper( $c['code'] ) ); ?></strong><?php echo $c['text'] ? ' ' . esc_html( $c['text'] ) : ''; ?></span><button type="button" data-do="coupon" data-code="<?php echo esc_attr( $c['code'] ); ?>"><?php esc_html_e( 'Use', 'wbw-side-cart' ); ?><span class="wbwflc-sr"> <?php echo esc_html( $c['code'] ); ?></span></button></li>
				<?php endforeach; ?>
		</ul>
			<?php endif; ?>
		<?php endif; ?>
		<?php if ( $o['note'] ) : ?>
		<details data-open="note"<?php echo '' !== $cart['note'] ? ' open' : ''; ?>>
			<summary><?php echo $icon( 'pen' ); ?><?php esc_html_e( 'Note to your order', 'wbw-side-cart' ); ?></summary>
			<form data-form="note">
				<textarea name="note" rows="2" maxlength="1000" aria-label="<?php esc_attr_e( 'Note to your order', 'wbw-side-cart' ); ?>"><?php echo esc_textarea( $cart['note'] ); ?></textarea>
				<button><?php esc_html_e( 'Save', 'wbw-side-cart' ); ?></button>
			</form>
		</details>
		<?php endif; ?>
	</div>
	<?php endif; ?>
	<?php echo $recs; ?>
</div>
<div class="wbwflc-foot">
	<?php echo 'foot' === $o['goal_place'] ? $goal : ''; ?>
	<dl class="wbwflc-sums">
		<?php foreach ( $cart['sums'] as $s ) : ?>
		<div class="<?php echo esc_attr( $s['class'] ); ?>"><dt><?php echo esc_html( $s['label'] ); ?></dt><dd><?php echo $s['value']; ?><?php if ( isset( $s['coupon'] ) ) : ?>
			<?php /* translators: %s: coupon code. */ ?>
			<button type="button" data-do="uncoupon" data-code="<?php echo esc_attr( $s['coupon'] ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Remove coupon %s', 'wbw-side-cart' ), $s['coupon'] ) ); ?>"><?php echo $icon( 'close' ); ?></button><?php endif; ?></dd></div>
		<?php endforeach; ?>
	</dl>
	<?php if ( 'short' === $o['sums'] && '' !== $text( 't_foot' ) ) : ?>
	<p class="wbwflc-small"><?php echo esc_html( $text( 't_foot' ) ); ?></p>
	<?php endif; ?>
	<div class="wbwflc-btns is-<?php echo esc_attr( $o['btns'] ); ?>">
		<?php if ( $o['b_go'] ) : ?>
		<a class="wbwflc-btn is-main" href="<?php echo esc_url( wc_get_checkout_url() ); ?>"><?php echo esc_html( $text( 't_go' ) ); ?></a>
		<?php endif; ?>
		<?php if ( $o['b_cart'] ) : ?>
		<a class="wbwflc-btn" href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php echo esc_html( $text( 't_cart' ) ); ?></a>
		<?php endif; ?>
		<?php if ( $o['b_shop'] ) : ?>
			<?php if ( 'close' === $o['shop_to'] ) : ?>
		<button type="button" class="wbwflc-btn is-link" data-do="close"><?php echo esc_html( $text( 't_shop' ) ); ?></button>
			<?php else : ?>
		<a class="wbwflc-btn is-link" href="<?php echo esc_url( WBWFLC_Front::shop_url() ); ?>"><?php echo esc_html( $text( 't_shop' ) ); ?></a>
			<?php endif; ?>
		<?php endif; ?>
	</div>
	<?php echo WBWFLC_Front::own( 'own_foot' ); ?>
</div>

import { Button, ExternalLink, ToggleControl } from '@wordpress/components';
import { __, sprintf, _n } from '@wordpress/i18n';
import { createInterpolateElement, useState } from '@wordpress/element';
import { settingsPageUrl } from 'components/label-purchase/constants';
import { isHttpUrl } from 'utils';
import { usePaymentMethod } from './use-payment-method';
import type { BulkPaymentMethod } from './use-payment-method';
import { ShipFrom } from './ship-from';
import type { ShipFromProps } from './ship-from';

interface BatchSummaryProps {
	readyCount: number;
	needsFixCount: number;
	subtotal: number;
	discount: number;
	total: number;
	/** True while the origins request or a rate request is in flight. */
	isQuoting: boolean;
	onPurchase: () => void;
}

const formatCurrency = ( value: number ): string => `$${ value.toFixed( 2 ) }`;

/**
 * The prompt for a site with no selected payment method. It has the same
 * cases as the single label purchase flow: add a card, choose a card, or
 * ask the site administrator.
 */
const PaymentMethodPrompt = ( { payment }: { payment: BulkPaymentMethod } ) => {
	if ( payment.canManagePayments === undefined ) {
		return (
			<>
				{ __(
					'A payment method is required to purchase shipping labels.',
					'woocommerce-shipping'
				) }
			</>
		);
	}

	if ( ! payment.canManagePayments ) {
		return (
			<>
				{ payment.hasPaymentMethod
					? __(
							'Please contact your site administrator to set a default payment method.',
							'woocommerce-shipping'
					  )
					: __(
							'Please contact your site administrator to add a payment method.',
							'woocommerce-shipping'
					  ) }
			</>
		);
	}

	return payment.hasPaymentMethod
		? createInterpolateElement(
				__(
					'To purchase these shipping labels, <a>choose a credit card</a>.',
					'woocommerce-shipping'
				),
				{ a: <ExternalLink href={ settingsPageUrl }> </ExternalLink> }
		  )
		: createInterpolateElement(
				__(
					'To purchase these shipping labels, <a>add a credit card to your account</a>.',
					'woocommerce-shipping'
				),
				{
					a:
						payment.addPaymentMethodUrl &&
						isHttpUrl( payment.addPaymentMethodUrl ) ? (
							<ExternalLink href={ payment.addPaymentMethodUrl }>
								{ ' ' }
							</ExternalLink>
						) : (
							<span />
						),
				}
		  );
};

const BatchSummary = ( {
	readyCount,
	needsFixCount,
	subtotal,
	discount,
	total,
	isQuoting,
	onPurchase,
}: BatchSummaryProps ) => {
	// The counts and the totals are not known while rates are in flight.
	// An en dash replaces each value. It is hidden from assistive technology.
	const pending = <span aria-hidden="true">–</span>;
	const payment = usePaymentMethod();
	const { paymentMethod } = payment;

	return (
		<section className="bulk-purchase-modal__sidebar-card">
			<h3 className="bulk-purchase-modal__sidebar-heading">
				{ __( 'Batch summary', 'woocommerce-shipping' ) }
			</h3>
			<div className="bulk-purchase-modal__summary-counts">
				<div className="bulk-purchase-modal__count-pill bulk-purchase-modal__count-pill--ready">
					<div className="bulk-purchase-modal__count-pill-value">
						{ isQuoting ? pending : readyCount }
					</div>
					<div className="bulk-purchase-modal__count-pill-label">
						{ __( 'Ready to buy', 'woocommerce-shipping' ) }
					</div>
				</div>
				<div className="bulk-purchase-modal__count-pill bulk-purchase-modal__count-pill--needs-fix">
					<div className="bulk-purchase-modal__count-pill-value">
						{ isQuoting ? pending : needsFixCount }
					</div>
					<div className="bulk-purchase-modal__count-pill-label">
						{ __( 'Needs fix', 'woocommerce-shipping' ) }
					</div>
				</div>
			</div>
			<dl className="bulk-purchase-modal__summary-totals">
				<div className="bulk-purchase-modal__summary-row">
					<dt>{ __( 'Labels subtotal', 'woocommerce-shipping' ) }</dt>
					<dd>
						{ isQuoting ? pending : formatCurrency( subtotal ) }
					</dd>
				</div>
				{ discount > 0 && (
					<div className="bulk-purchase-modal__summary-row bulk-purchase-modal__summary-row--discount">
						<dt>
							{ __(
								'WooCommerce Shipping discount',
								'woocommerce-shipping'
							) }
						</dt>
						<dd>
							{ isQuoting
								? pending
								: `−${ formatCurrency( discount ) }` }
						</dd>
					</div>
				) }
				<div className="bulk-purchase-modal__summary-row bulk-purchase-modal__summary-row--total">
					<dt>{ __( 'Total', 'woocommerce-shipping' ) }</dt>
					<dd>{ isQuoting ? pending : formatCurrency( total ) }</dd>
				</div>
			</dl>
			{ payment.isLoading && (
				<div className="bulk-purchase-modal__charging">
					{ __( 'Fetching payment method…', 'woocommerce-shipping' ) }
				</div>
			) }
			{ ! payment.isLoading && ! payment.hasSelectedPaymentMethod && (
				<div className="bulk-purchase-modal__charging" role="alert">
					<span>
						<PaymentMethodPrompt payment={ payment } />
					</span>
				</div>
			) }
			{ ! payment.isLoading && paymentMethod && (
				<div className="bulk-purchase-modal__charging">
					💳{ ' ' }
					{ sprintf(
						/* translators: 1: card type (e.g. Visa), 2: last four digits of the card number */
						__( 'Charging %1$s ·· %2$s', 'woocommerce-shipping' ),
						paymentMethod.card_type.charAt( 0 ).toUpperCase() +
							paymentMethod.card_type.slice( 1 ),
						paymentMethod.card_digits
					) }
					{ payment.canManagePayments && (
						<ExternalLink
							href={ settingsPageUrl }
							className="bulk-purchase-modal__charging-link"
						>
							{ __(
								'Change in settings.',
								'woocommerce-shipping'
							) }
						</ExternalLink>
					) }
				</div>
			) }
			{ ! payment.isLoading && payment.hasSelectedPaymentMethod && (
				<Button
					variant="primary"
					className="bulk-purchase-modal__purchase-button"
					onClick={ onPurchase }
					disabled={ isQuoting || readyCount === 0 }
				>
					{ isQuoting
						? __( 'Fetching rates…', 'woocommerce-shipping' )
						: sprintf(
								/* translators: 1: number of ready labels, 2: total cost */
								_n(
									'Purchase %1$d label · %2$s',
									'Purchase %1$d labels · %2$s',
									readyCount,
									'woocommerce-shipping'
								),
								readyCount,
								formatCurrency( total )
						  ) }
				</Button>
			) }
			<p className="bulk-purchase-modal__purchase-footnote">
				{ __(
					"After purchase, we'll merge all labels into a single PDF for printing.",
					'woocommerce-shipping'
				) }
			</p>
		</section>
	);
};

const AfterPurchase = () => {
	const [ autoDownload, setAutoDownload ] = useState( true );
	const [ markCompleted, setMarkCompleted ] = useState( true );
	const [ emailTracking, setEmailTracking ] = useState( true );
	const [ scanForm, setScanForm ] = useState( false );

	return (
		<section className="bulk-purchase-modal__sidebar-card">
			<h3 className="bulk-purchase-modal__sidebar-heading">
				{ __( 'After purchase', 'woocommerce-shipping' ) }
			</h3>
			<ToggleControl
				__nextHasNoMarginBottom
				label={ __(
					'Auto-download combined PDF',
					'woocommerce-shipping'
				) }
				checked={ autoDownload }
				onChange={ setAutoDownload }
			/>
			<ToggleControl
				__nextHasNoMarginBottom
				label={ __(
					'Mark orders as completed',
					'woocommerce-shipping'
				) }
				checked={ markCompleted }
				onChange={ setMarkCompleted }
			/>
			<ToggleControl
				__nextHasNoMarginBottom
				label={ __(
					'Email tracking numbers to customers',
					'woocommerce-shipping'
				) }
				checked={ emailTracking }
				onChange={ setEmailTracking }
			/>
			<ToggleControl
				__nextHasNoMarginBottom
				label={ __(
					'Add USPS SCAN form to batch',
					'woocommerce-shipping'
				) }
				checked={ scanForm }
				onChange={ setScanForm }
			/>
		</section>
	);
};

export const Sidebar = ( {
	origins,
	selectedOriginId,
	onOriginChange,
	isOriginResolving,
	hasOriginError,
	...summaryProps
}: BatchSummaryProps & ShipFromProps ) => (
	<aside className="bulk-purchase-modal__sidebar">
		<ShipFrom
			origins={ origins }
			selectedOriginId={ selectedOriginId }
			onOriginChange={ onOriginChange }
			isOriginResolving={ isOriginResolving }
			hasOriginError={ hasOriginError }
		/>
		<BatchSummary { ...summaryProps } />
		<AfterPurchase />
	</aside>
);

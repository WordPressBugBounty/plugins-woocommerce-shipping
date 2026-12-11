import { useCallback, useEffect, useRef, useState } from '@wordpress/element';
import { useAccountState } from 'components/label-purchase/hooks/account';
import {
	canManagePayments,
	getAddPaymentMethodURL,
	hasPaymentMethod,
} from 'utils';
import type { PaymentMethod } from 'types';

export interface BulkPaymentMethod {
	/** True while an account settings request is in flight. */
	isLoading: boolean;
	/** The card that the purchase charges. Null when its details are not known. */
	paymentMethod: PaymentMethod | null;
	hasSelectedPaymentMethod: boolean;
	hasPaymentMethod: boolean;
	/** Undefined when the account settings request failed. */
	canManagePayments?: boolean;
	addPaymentMethodUrl?: string;
}

/**
 * Reads the payment method that a bulk purchase charges.
 *
 * The orders list page config does not have the list of cards. This hook
 * loads the full account settings on mount and on each return to the tab.
 */
export const usePaymentMethod = (): BulkPaymentMethod => {
	const { accountSettings, refreshSettings } = useAccountState();
	const [ status, setStatus ] = useState< 'loading' | 'loaded' | 'failed' >(
		'loading'
	);

	// `refreshSettings` gets a new identity each time the settings change.
	const refreshSettingsRef = useRef( refreshSettings );
	refreshSettingsRef.current = refreshSettings;

	// Two requests in flight can resolve out of order.
	const isRequestingRef = useRef( false );

	const refresh = useCallback( async () => {
		if ( isRequestingRef.current ) {
			return;
		}
		isRequestingRef.current = true;
		setStatus( 'loading' );
		try {
			await refreshSettingsRef.current();
			setStatus( 'loaded' );
		} catch {
			setStatus( 'failed' );
		}
		isRequestingRef.current = false;
	}, [] );

	useEffect( () => {
		void refresh();
	}, [ refresh ] );

	// Only the response of the last request is in use.
	const { purchaseSettings, purchaseMeta } =
		( status === 'loaded' ? accountSettings : undefined ) ?? {};
	const selectedId = purchaseSettings?.selected_payment_method_id ?? 0;
	const paymentMethod =
		purchaseMeta?.payment_methods?.find(
			( method ) => `${ method.payment_method_id }` === `${ selectedId }`
		) ?? null;

	// The merchant adds or chooses a card in another tab.
	useEffect( () => {
		const onVisibilityChange = () => {
			if ( ! document.hidden ) {
				void refresh();
			}
		};
		document.addEventListener( 'visibilitychange', onVisibilityChange );
		return () => {
			document.removeEventListener(
				'visibilitychange',
				onVisibilityChange
			);
		};
	}, [ refresh ] );

	return {
		isLoading: status === 'loading',
		paymentMethod,
		hasSelectedPaymentMethod: selectedId > 0,
		hasPaymentMethod:
			!! purchaseMeta?.payment_methods &&
			hasPaymentMethod( { accountSettings } ),
		canManagePayments: purchaseMeta
			? canManagePayments( { accountSettings } )
			: undefined,
		addPaymentMethodUrl: purchaseMeta
			? getAddPaymentMethodURL( { accountSettings } )
			: undefined,
	};
};

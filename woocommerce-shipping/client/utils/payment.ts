import { __, sprintf } from '@wordpress/i18n';
import { getConfig } from './config';
import { WCShippingConfig } from '../types';
import { camelCaseKeys } from './common';

export const hasSelectedPaymentMethod = (
	{
		accountSettings,
	}: Pick< WCShippingConfig, 'accountSettings' > = getConfig()
) => accountSettings.purchaseSettings.selected_payment_method_id > 0;

export const hasPaymentMethod = (
	{
		accountSettings,
	}: Pick< WCShippingConfig, 'accountSettings' > = getConfig()
) => accountSettings.purchaseMeta.payment_methods.length > 0;

export const getPaymentSettings = ( { accountSettings } = getConfig() ) =>
	camelCaseKeys( accountSettings.purchaseSettings );

export const getAddPaymentMethodURL = (
	{
		accountSettings,
	}: Pick< WCShippingConfig, 'accountSettings' > = getConfig()
) => accountSettings.purchaseMeta.add_payment_method_url;

export const canManagePayments = (
	{
		accountSettings,
	}: Pick< WCShippingConfig, 'accountSettings' > = getConfig()
) => accountSettings.purchaseMeta.can_manage_payments;

/**
 * Names the WordPress.com account whose cards pay for labels: the connection
 * owner, which may not be the account the merchant is logged into.
 */
export const getCardNotFoundMessage = (
	{
		accountSettings,
	}: Pick< WCShippingConfig, 'accountSettings' > = getConfig()
) => {
	const {
		warnings,
		master_user_wpcom_login: login,
		master_user_email: email,
	} = accountSettings.purchaseMeta;

	// The lookup failed, so a card may exist; don't send the merchant to add one.
	if ( warnings?.payment_methods ) {
		return warnings.payment_methods;
	}

	return login && email
		? sprintf(
				/* translators: %1$s is a WordPress.com username, %2$s is its email address. */
				__(
					"We couldn't find a card on %1$s (%2$s), the WordPress.com account connected to this store. Labels can only be paid with cards saved to that account. Log in to WordPress.com as %1$s and add a card there.",
					'woocommerce-shipping'
				),
				login,
				email
		  )
		: __(
				"We couldn't find a card on the WordPress.com account connected to this store. Labels can only be paid with cards saved to that account.",
				'woocommerce-shipping'
		  );
};

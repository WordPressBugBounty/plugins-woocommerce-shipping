import type { select as wpSelect } from '@wordpress/data';
import type { labelPurchaseStore } from '../data/label-purchase';
import type { addressStore } from '../data/address';
import type { settingsStore } from '../data/settings';
import type { WPCOMConnectionStore } from '../data/wpcom-connection';

// @woocommerce/data's `select()` overload resolves our stores to `ItemsSelector`.
// These overloads type each store with its own selectors instead.
declare module '@wordpress/data' {
	function select(
		store: typeof labelPurchaseStore
	): ReturnType< typeof wpSelect< typeof labelPurchaseStore > >;
	function select(
		store: typeof addressStore
	): ReturnType< typeof wpSelect< typeof addressStore > >;
	function select(
		store: typeof settingsStore
	): ReturnType< typeof wpSelect< typeof settingsStore > >;
	function select(
		store: typeof WPCOMConnectionStore
	): ReturnType< typeof wpSelect< typeof WPCOMConnectionStore > >;
}

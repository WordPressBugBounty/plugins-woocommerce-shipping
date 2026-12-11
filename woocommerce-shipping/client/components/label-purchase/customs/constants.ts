import { __ } from '@wordpress/i18n';

// USPS Labels v3 enforces a 30-character maximum on customsForm/contents/itemDescription.
export const MAX_ITEM_DESCRIPTION_LENGTH = 30;

export const contentTypes = [
	{
		label: __( 'Merchandise', 'woocommerce-shipping' ),
		value: 'merchandise',
	},
	{
		label: __( 'Gift', 'woocommerce-shipping' ),
		value: 'gift',
	},
	{
		label: __( 'Returned Goods', 'woocommerce-shipping' ),
		value: 'returned_goods',
	},
	{
		label: __( 'Sample', 'woocommerce-shipping' ),
		value: 'sample',
	},
	{
		label: __( 'Documents', 'woocommerce-shipping' ),
		value: 'documents',
	},
	{
		label: __( 'Other', 'woocommerce-shipping' ),
		value: 'other',
	},
];

export const restrictionTypes = [
	{
		label: __( 'None', 'woocommerce-shipping' ),
		value: 'none',
	},
	{
		label: __( 'Quarantine', 'woocommerce-shipping' ),
		value: 'quarantine',
	},
	{
		label: __(
			'Sanitary/Phytosanitary Inspection',
			'woocommerce-shipping'
		),
		value: 'sanitary_phytosanitary_inspection',
	},
	{
		label: __( 'Other…', 'woocommerce-shipping' ),
		value: 'other',
	},
];

// Validates AES/ITN (International Transaction Number) or NOEEI (No EEI) exemption codes
// Accepts formats like:
// - AES ITN: X12345678901234, AES 12345678901234 or AES ITN: 12345678901234
// - NOEEI exemptions: NOEEI 30.36 or NOEEI 30.36(a) or NOEEI 30.36(a)(1)
// AES/ITN numbers which are 14 digits long, optionally prefixed with 'X', 'AES', and/or 'ITN'
// NOEEI exemption codes in the format "NOEEI 30.XX" with optional subsection letters and numbers
export const itnMatchingRegex =
	/^(?:(?:AES\s*ITN:?\s*)?(?:AES\s*)?X?\d{14}|(?:NOEEI\s+30\.\d{1,2}(?:\([a-z]\)(?:\(\d\))?)?))$/i;

// TARIC exemption code sent as the EU S-PID when an item has no GTIN/EAN barcode.
export const NO_STANDARDIZED_PRODUCT_ID = 'Y081';

// Matches the strictest carrier: USPS caps the SKU (M-PID) and GTIN/EAN (S-PID)
// at 50, EasyPost the manufacturer part number (NS-PID) at 64.
export const MAX_PRODUCT_ID_LENGTHS = {
	code: 50,
	manufacturerProductId: 64,
	standardizedProductId: 50,
} as const;

// Matches the WooCommerce Shipping server, which rejects these in EU product IDs
// only at purchase, because USPS refuses them after the label is paid for.
export const EU_PRODUCT_ID_FORBIDDEN_CHARACTERS = /[[\];=\p{Cc}\p{Zl}\p{Zp}]/u;

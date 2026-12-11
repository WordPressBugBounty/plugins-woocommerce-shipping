/**
 * ScanForm utility functions for domestic/international grouping and label exclusion notices.
 *
 * The server is authoritative for domestic/international classification —
 * it populates `label.is_domestic` in the origins response. These helpers
 * just group by that flag; they do not re-apply USPS territory rules on
 * the client.
 */

import { getProtocol } from '@wordpress/url';
import { __, sprintf, _n } from '@wordpress/i18n';
import type { ScanFormLabel } from 'types';

const SAFE_URL_PROTOCOLS = [ 'http:', 'https:' ];

/**
 * Returns true when a URL uses http or https — safe to pass to window.open().
 * Rejects javascript:, data:, and any other protocol that could execute code.
 */
export const isSafePdfUrl = ( url: string ): boolean =>
	SAFE_URL_PROTOCOLS.includes( getProtocol( url ) ?? '' );

/**
 * Per-reason notice messages for labels excluded from SCAN Form eligibility.
 * Add a new entry here when a new exclusion reason is introduced server-side.
 * Unknown reasons fall back to the generic message in getExclusionNotice().
 */
const EXCLUSION_NOTICES: Record< string, ( count: number ) => string > = {
	missing_destination: ( count ) =>
		sprintf(
			/* translators: %d is number of labels excluded due to missing destination country */
			_n(
				'%d label was excluded because its destination country could not be determined and cannot be added to a SCAN Form.',
				'%d labels were excluded because their destination country could not be determined and cannot be added to a SCAN Form.',
				count,
				'woocommerce-shipping'
			),
			count
		),
	envelope_type: ( count ) =>
		sprintf(
			/* translators: %d is number of envelope labels excluded from SCAN Form */
			_n(
				'%d label is an envelope shipment and cannot be included in a SCAN Form.',
				'%d labels are envelope shipments and cannot be included in a SCAN Form.',
				count,
				'woocommerce-shipping'
			),
			count
		),
};

/**
 * Get a localized notice string for a given exclusion reason and label count.
 * Falls back to a generic message for unknown reasons.
 */
export const getExclusionNotice = ( reason: string, count: number ): string =>
	EXCLUSION_NOTICES[ reason ]?.( count ) ??
	sprintf(
		/* translators: %d is number of labels that could not be added */
		_n(
			'%d label could not be added to a SCAN Form.',
			'%d labels could not be added to a SCAN Form.',
			count,
			'woocommerce-shipping'
		),
		count
	);

/**
 * Get the text to show when no selected label can go on a SCAN Form.
 *
 * Shows the server's reason, so the merchant knows what to fix.
 *
 * @param message Error message from the SCAN Form create request.
 * @return Text to show in the all-labels-failed notice.
 */
export const getAllLabelsFailedMessage = ( message?: string ): string => {
	const reason = message?.trim();
	if ( reason ) {
		return reason;
	}
	return __(
		'None of the selected labels can be added to a SCAN Form. Labels must have a USPS tracking number, a shipment date of today or later, and must not already be on a SCAN Form.',
		'woocommerce-shipping'
	);
};

/**
 * Check whether a label has been classified as a domestic USPS shipment.
 */
export const isDomesticShipment = ( label: ScanFormLabel ): boolean =>
	!! label.is_domestic;

/**
 * Split an array of label IDs into domestic and international batches
 * using the server-provided classification.
 *
 * @param labelIds Array of label IDs to split.
 * @param labels   Array of label objects carrying is_domestic.
 * @return Object with domestic and international label ID arrays.
 */
export const splitLabelsByDestination = (
	labelIds: number[],
	labels: ScanFormLabel[]
): { domestic: number[]; international: number[] } => {
	const labelMap = new Map( labels.map( ( l ) => [ l.label_id, l ] ) );
	const domestic: number[] = [];
	const international: number[] = [];

	for ( const labelId of labelIds ) {
		const label = labelMap.get( labelId );
		if ( ! label ) {
			continue;
		}
		if ( label.is_domestic ) {
			domestic.push( labelId );
		} else {
			international.push( labelId );
		}
	}

	return { domestic, international };
};

/**
 * Get the eligible label groups to show when a SCAN Form batch is blocked.
 *
 * One USPS SCAN Form can hold labels from one provider only, and the modal
 * sends one create request — and so one SCAN Form — per destination bucket.
 * So only a bucket whose own labels span two or more providers has to be
 * blocked: a selection whose domestic labels all come from one provider and
 * whose international labels all come from another is valid.
 *
 * When a bucket does mix, the returned groups cover every label the batch
 * would send, not only that bucket's. The review step shows them in place of
 * the eligible list and asks the merchant to select one group at a time, so a
 * label left out of them is a label they never see and never scan-form.
 *
 * @param eligibleByProvider Eligible label IDs keyed by provider, from the review response.
 * @param labels             Label objects carrying is_domestic.
 * @return Every eligible provider group when a destination bucket mixes providers, otherwise an empty array.
 */
export const getMixedProviderGroups = (
	eligibleByProvider: Partial< Record< string, number[] > >,
	labels: ScanFormLabel[]
): number[][] => {
	const providerByLabelId = new Map< number, string >();
	for ( const [ providerId, labelIds ] of Object.entries(
		eligibleByProvider
	) ) {
		if ( ! Array.isArray( labelIds ) ) {
			continue;
		}
		for ( const labelId of labelIds ) {
			providerByLabelId.set( labelId, providerId );
		}
	}

	// Mirror the create path: a label with no known destination is never sent.
	const { domestic, international } = splitLabelsByDestination(
		[ ...providerByLabelId.keys() ],
		labels
	);

	const groupsIn = ( bucket: number[] ): Map< string, number[] > => {
		const groups = new Map< string, number[] >();
		for ( const labelId of bucket ) {
			const providerId = providerByLabelId.get( labelId );
			if ( undefined === providerId ) {
				continue;
			}
			const group = groups.get( providerId );
			if ( group ) {
				group.push( labelId );
			} else {
				groups.set( providerId, [ labelId ] );
			}
		}
		return groups;
	};

	const isBlocked = [ domestic, international ].some(
		( bucket ) => groupsIn( bucket ).size > 1
	);
	if ( ! isBlocked ) {
		return [];
	}

	return [ ...groupsIn( [ ...domestic, ...international ] ).values() ];
};

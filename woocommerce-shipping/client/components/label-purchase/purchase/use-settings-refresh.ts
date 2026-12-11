import { useCallback, useState } from '@wordpress/element';
import { useLabelPurchaseContext } from 'context/label-purchase';

/**
 * Refreshes the account settings and tracks whether a refresh has finished.
 *
 * When a refresh resolves what the caller prompts for, the parent unmounts the
 * caller in the same update, so `hasRefreshed` on a mounted caller means
 * nothing changed.
 */
export const useSettingsRefresh = () => {
	const {
		account: { refreshSettings },
	} = useLabelPurchaseContext();
	const [ isRefreshing, setIsRefreshing ] = useState( false );
	const [ hasRefreshed, setHasRefreshed ] = useState( false );

	const refresh = useCallback( async () => {
		setIsRefreshing( true );
		try {
			await refreshSettings();
			setHasRefreshed( true );
		} catch {
			// A failed refresh leaves the prompt as it was.
		} finally {
			setIsRefreshing( false );
		}
	}, [ refreshSettings ] );

	return { refresh, isRefreshing, hasRefreshed };
};

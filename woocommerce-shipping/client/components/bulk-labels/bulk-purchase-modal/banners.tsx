import { Flex, Icon, Notice } from '@wordpress/components';
import { __, sprintf, _n } from '@wordpress/i18n';
import { error as warningIcon } from '@wordpress/icons';

interface NeedsFixNoticeProps {
	needsFixCount: number;
	readyCount: number;
	onShowOnlyIssues: () => void;
}

/**
 * "X orders need a quick fix" warning + Show only issues button.
 */
export const NeedsFixNotice = ( {
	needsFixCount,
	readyCount,
	onShowOnlyIssues,
}: NeedsFixNoticeProps ) => {
	if ( needsFixCount === 0 ) {
		return null;
	}

	return (
		<Notice
			status="warning"
			isDismissible={ false }
			actions={ [
				{
					label: __( 'Show only issues', 'woocommerce-shipping' ),
					onClick: onShowOnlyIssues,
					variant: 'secondary',
				},
			] }
		>
			<Flex gap={ 2 } justify="flex-start">
				<Icon icon={ warningIcon } size={ 16 } />
				<strong>
					{ sprintf(
						/* translators: %d: number of orders needing attention */
						_n(
							'%d order needs a quick fix',
							'%d orders need a quick fix',
							needsFixCount,
							'woocommerce-shipping'
						),
						needsFixCount
					) }
				</strong>{ ' ' }
				{ readyCount > 0
					? sprintf(
							/* translators: %d: number of ready orders */
							_n(
								'before we can label them. You can still purchase the %d ready order and come back.',
								'before we can label them. You can still purchase the %d ready orders and come back.',
								readyCount,
								'woocommerce-shipping'
							),
							readyCount
					  )
					: __(
							'before we can label them.',
							'woocommerce-shipping'
					  ) }
			</Flex>
		</Notice>
	);
};

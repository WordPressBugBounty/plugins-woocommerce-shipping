import React from 'react';
import {
	Button,
	Flex,
	Notice,
	__experimentalText as Text,
	__experimentalSpacer as Spacer,
} from '@wordpress/components';
import {
	createPortal,
	useCallback,
	useEffect,
	useRef,
	useState,
} from '@wordpress/element';
import { STATUS_NOTICES_CONTAINER_ID } from './error-placement';
import { useSettingsRefresh } from './use-settings-refresh';

interface CreditCardButtonProps {
	url: string;
	disabled?: boolean;
	buttonLabel: string;
	buttonDescription: ( onChooseCard: () => void ) => React.JSX.Element;
	/** Shown if the button is still needed after returning from `url`. */
	notFoundMessage?: string;
	nextDesign?: boolean;
}

export const CreditCardButton = ( {
	url,
	disabled,
	buttonLabel,
	buttonDescription,
	notFoundMessage,
	nextDesign = false,
}: CreditCardButtonProps ) => {
	const creditCardWindow = useRef< Window | null >( null );
	const [ isAwaitingReturn, setIsAwaitingReturn ] = useState( false );
	const { refresh, isRefreshing, hasRefreshed } = useSettingsRefresh();

	// `refresh` changes with every settings update, so listening from here
	// swaps the old listener out instead of stacking another on each click.
	useEffect( () => {
		if ( ! isAwaitingReturn ) {
			return;
		}

		const onVisibilityChange = () => {
			if ( ! document.hidden ) {
				refresh();
			}

			if ( creditCardWindow.current?.closed ) {
				setIsAwaitingReturn( false );
			}
		};

		document.addEventListener( 'visibilitychange', onVisibilityChange );
		return () =>
			document.removeEventListener(
				'visibilitychange',
				onVisibilityChange
			);
	}, [ isAwaitingReturn, refresh ] );

	const onChooseCard = useCallback( () => {
		creditCardWindow.current = window.open( url );
		setIsAwaitingReturn( true );
	}, [ url ] );
	const portal = document.getElementById( STATUS_NOTICES_CONTAINER_ID );
	return nextDesign && portal ? (
		createPortal(
			<Spacer>
				<Notice status="error">
					<Flex
						direction={ 'column' }
						align={ 'flex-start' }
						gap={ 4 }
					>
						<Text>{ buttonDescription( onChooseCard ) }</Text>
						<Button
							onClick={ onChooseCard }
							disabled={ isRefreshing || disabled }
							aria-disabled={ isRefreshing || disabled }
							variant="primary"
							isBusy={ isRefreshing }
							__next40pxDefaultSize
						>
							{ buttonLabel }
						</Button>
					</Flex>
				</Notice>
			</Spacer>,
			portal
		)
	) : (
		<>
			<Button
				onClick={ onChooseCard }
				disabled={ isRefreshing || disabled }
				aria-disabled={ isRefreshing || disabled }
				variant="primary"
				icon="external"
				isBusy={ isRefreshing }
				__next40pxDefaultSize={ nextDesign }
			>
				{ buttonLabel }
			</Button>
			<div className="purchase-section__explanation">
				{ buttonDescription( onChooseCard ) }
			</div>
			{ hasRefreshed && ! isRefreshing && notFoundMessage && (
				<Notice status="error" isDismissible={ false }>
					{ notFoundMessage }
				</Notice>
			) }
		</>
	);
};

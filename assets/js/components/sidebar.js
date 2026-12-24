import { element, html } from '@satispress/utils';

const { createPortal } = element;

// @todo https://developer.wordpress.org/block-editor/components/scroll-lock/

function Sidebar( props ) {
	return createPortal(
		props.children,
		props.root
	);
}

export default Sidebar;

( function( wp ) {
	const { createElement: el, createPortal, Fragment, useEffect, useState } = wp.element;
	const { useSelect } = wp.data;
	const { __ } = wp.i18n;
	const { postId, previewUrl, editUrl } = window.corsivoThemeFooterPreview;

	function footerFrameUrl() {
		const frameUrl = new URL( previewUrl );
		if ( window.crossOriginIsolated ) frameUrl.searchParams.set( 'corsivo-footer-preview', 'isolated' );
		return frameUrl.href;
	}

	function useContentRoot() {
		const [ contentRoot, setContentRoot ] = useState( null );

		useEffect( () => {
			const observer = new MutationObserver( findContentRoot );
			let canvasDocument = null;

			function findContentRoot() {
				const canvas = document.querySelector( 'iframe[name="editor-canvas"]' );
				const currentDocument = canvas ? canvas.contentDocument : document;

				if ( currentDocument && currentDocument !== canvasDocument ) {
					canvasDocument = currentDocument;
					observer.observe( canvasDocument, { childList: true, subtree: true } );
				}
				setContentRoot( canvasDocument?.querySelector( '.is-root-container' ) ?? null );
			}

			observer.observe( document, { childList: true, subtree: true } );
			document.addEventListener( 'load', findContentRoot, true );
			findContentRoot();

			return () => {
				observer.disconnect();
				document.removeEventListener( 'load', findContentRoot, true );
			};
		}, [] );

		return contentRoot;
	}

	function useContainerAfter( contentRoot ) {
		const [ container, setContainer ] = useState( null );

		useEffect( () => {
			if ( ! contentRoot ) return;

			const previewContainer = contentRoot.ownerDocument.createElement( 'div' );
			previewContainer.className = 'corsivo-footer-preview';
			previewContainer.contentEditable = 'false';
			contentRoot.after( previewContainer );
			setContainer( previewContainer );

			return () => {
				previewContainer.remove();
				setContainer( null );
			};
		}, [ contentRoot ] );

		return container;
	}

	function fitToFooter( container, frame ) {
		const { body } = frame.contentDocument;
		const canvasWindow = container.ownerDocument.defaultView;
		const measureFooter = () => Math.ceil( body.getBoundingClientRect().height );
		let settledHeight = null;

		const fit = () => {
			if ( measureFooter() === settledHeight ) return;

			frame.style.height = `${ canvasWindow.innerHeight }px`;
			const footerHeight = measureFooter();
			frame.style.height = `${ footerHeight }px`;
			container.style.height = `${ footerHeight }px`;
			settledHeight = measureFooter();
		};

		const observer = new frame.contentWindow.ResizeObserver( () => canvasWindow.requestAnimationFrame( fit ) );
		observer.observe( body );
		fit();
	}

	function FooterPreview( { container } ) {
		const [ isReady, setIsReady ] = useState( false );

		const showFooter = ( { currentTarget: frame } ) => {
			const footerDocument = frame.contentDocument?.documentElement;
			if ( ! footerDocument?.classList.contains( 'corsivo-footer-preview-document' ) ) return;

			frame.contentDocument.body.inert = true;
			fitToFooter( container, frame );
			container.classList.add( 'is-ready' );
			setIsReady( true );
		};

		return createPortal(
			el( Fragment, null,
				el( 'iframe', {
					src: footerFrameUrl(),
					title: __( 'Footer preview', 'corsivo-core-editor' ),
					tabIndex: -1,
					onLoad: showFooter,
				} ),
				isReady && editUrl && el( 'a', {
					className: 'corsivo-footer-preview__edit',
					href: editUrl,
					target: '_top',
					tabIndex: -1,
					onClick: ( event ) => event.stopPropagation(),
				}, __( 'Edit footer', 'corsivo-core-editor' ) )
			),
			container
		);
	}

	function FooterBelowContent() {
		const contentRoot = useContentRoot();
		const isEditingContent = useSelect( ( select ) => {
			const { getCurrentPostId, getRenderingMode } = select( 'core/editor' );
			return getCurrentPostId() === postId && getRenderingMode() === 'post-only';
		}, [] );
		const container = useContainerAfter( isEditingContent ? contentRoot : null );

		return container && el( FooterPreview, { container } );
	}

	wp.plugins.registerPlugin( 'corsivo-theme-footer-preview', { render: FooterBelowContent } );
} )( window.wp );

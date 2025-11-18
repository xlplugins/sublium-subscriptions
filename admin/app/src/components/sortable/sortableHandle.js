const SortableHandle = ( WrappedComponent ) => ( props ) =>
	(
		<div { ...props.provided?.dragHandleProps }>
			<WrappedComponent { ...props } />
		</div>
	);

export default SortableHandle;

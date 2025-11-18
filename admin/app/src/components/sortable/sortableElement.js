import { Draggable } from '@hello-pangea/dnd';

const SortableElement = (WrappedComponent) => {
	return ({ id, index, ...rest }) => (
		<Draggable draggableId={id.toString()} index={index} key={id}>
			{(provided, snapshot) => (
				<WrappedComponent
					index={index}
					provided={provided}
					{...rest}
					isDragging={snapshot.isDragging}
				/>
			)}
		</Draggable>
	);
};

export default SortableElement;

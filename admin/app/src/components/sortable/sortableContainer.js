import { DragDropContext, Droppable } from '@hello-pangea/dnd';

const SortableContainer = (WrappedComponent) => {
	return (props) => {
		const onDragEnd = (result) => {
			const { destination, source } = result;

			if (!destination) {
				return;
			}

			const items = Array.from(props.items);
			const [removed] = items.splice(source.index, 1);
			items.splice(destination.index, 0, removed);

			if (props.onSortEnd) {
				props.onSortEnd({
					oldIndex: source.index,
					newIndex: destination.index,
					items,
				});
			}
		};

		return (
			<DragDropContext onDragEnd={onDragEnd}>
				<Droppable droppableId="droppable">
					{(provided) => (
						<>
							<WrappedComponent
								{...provided.droppableProps}
								{...props}
								provided={provided}
							/>
							{provided.placeholder}
						</>
					)}
				</Droppable>
			</DragDropContext>
		);
	};
};

export default SortableContainer;

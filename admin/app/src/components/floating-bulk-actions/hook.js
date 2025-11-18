import { useCallback, useEffect, useMemo, useState } from '@wordpress/element';
import { every, isEmpty } from 'lodash';

const useFloatingActionsBar = (items) => {
	const [selected, setSelected] = useState({});

	// Update selected state when items change
	useEffect(() => {
		if (!(isEmpty(items) && isEmpty(selected))) {
			setSelected((prevSelected) => {
				const newSelected = {};
				Object.keys(items || {}).forEach((key) => {
					newSelected[key] = prevSelected.hasOwnProperty(key)
						? prevSelected[key]
						: false;
				});
				return newSelected;
			});
		}
	}, [items]);

	const areAllSelected = useMemo(() => {
		return Object.keys(selected).length > 0 && every(selected);
	}, [selected]);

	const selectSingle = useCallback((identifier, isSelected) => {
		setSelected((prev) => ({
			...prev,
			[identifier]: isSelected,
		}));
	}, []);

	const singleSelectProps = useMemo(() => {
		return Object.keys(selected).reduce((acc, itemKey) => {
			acc[itemKey] = {
				selected: selected[itemKey],
				checked: selected[itemKey],
				onChange: (isSelected) => selectSingle(itemKey, isSelected),
			};
			return acc;
		}, {});
	}, [selected, selectSingle]);

	const selectAll = useCallback(() => {
		const newValue = !areAllSelected;
		setSelected((prev) =>
			Object.keys(prev).reduce((acc, key) => {
				acc[key] = newValue;
				return acc;
			}, {})
		);
	}, [areAllSelected]);

	const selectAllProps = useMemo(
		() => ({
			selected: areAllSelected,
			checked: areAllSelected,
			onChange: selectAll,
		}),
		[areAllSelected, selectAll]
	);

	const floatingBarProps = useMemo(
		() => ({ items, selected }),
		[items, selected]
	);

	const resetSelection = useCallback(() => {
		setSelected((prev) =>
			Object.keys(prev).reduce((acc, key) => {
				acc[key] = false;
				return acc;
			}, {})
		);
	}, []);

	return {
		singleSelectProps,
		selectAllProps,
		floatingBarProps,
		resetSelection,
		selected,
	};
};

export default useFloatingActionsBar;

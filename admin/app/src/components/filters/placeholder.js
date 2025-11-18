import Placeholder from '../placeholder';

const FilterPlaceholder = ({ count = 3 }) => {
	return (
		<div className="fk-display-flex fk-flex-start fk-filter-wrap">
			{[...Array(count)].map((_, index) => (
				<Placeholder key={index} h={24} w={100} br={19} />
			))}
		</div>
	);
};

export default FilterPlaceholder;

const TableSummary = ( { data } ) => {
	return (
		<ul className="fk-table-summary fk-display-flex fk-p-20">
			{ data.map( ( { label, value }, i ) => (
				<li className="fk-table-summary-item" key={ i }>
					<span className="fk-table-summary-value">{ value }</span>
					<span className="fk-table-summary-label">{ label }</span>
				</li>
			) ) }
		</ul>
	);
};

export default TableSummary;

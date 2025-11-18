/**
 * Internal dependencies
 */
import SVGIcon from '../svg-icon';
import './style.scss';

const Breadcrumb = ( { paths = [] } ) => {
	return (
		<div className={ 'fk-breadcrumb' }>
			{ paths.map( ( path, index ) => (
				<span
					key={ index }
					className={ `fk-item ${
						index === paths.length - 1 ? 'active' : ''
					}` }
				>
					{ index === paths.length - 1 ? (
						path.title
					) : (
						<>
							<a
								href={ path.url }
								type="fk"
								className="fk-a-no-underline fk-cursor-pointer"
							>
								{ path.title }
							</a>
							<SVGIcon icon="tailless-arrow-forward" size="14" />
						</>
					) }
				</span>
			) ) }
		</div>
	);
};

export default Breadcrumb;

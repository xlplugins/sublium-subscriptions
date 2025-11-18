export const registerTextColor = (Quill) => {
	const Color = Quill.import('attributors/style/color');

	// Register the color format
	Quill.register(Color, true);
};

export default registerTextColor;

/**
 * UI Control (React) co-located with format
 */
import FkColorPicker from '../../color-picker';

export const TextColorControl = ({ value = '', onChange = () => {} }) => {
	return (
		<FkColorPicker
			label={''}
			value={value || ''}
			onChange={onChange}
			className={'fk-w-100p'}
			indicator={
				<div className="fk-flex">
					<svg
						width="24"
						height="24"
						viewBox="0 0 24 24"
						fill="none"
						xmlns="http://www.w3.org/2000/svg"
					>
						<path
							d="M17.75 14.2503C18.9926 14.2503 20 15.1569 20 16.2752V18.975C20 20.0934 18.9926 21 17.75 21H5.25C4.00736 21 3 20.0934 3 18.975V16.2752C3 15.1569 4.00736 14.2503 5.25 14.2503H17.75ZM17.75 15.6002H5.25C4.83579 15.6002 4.5 15.9024 4.5 16.2752V18.975C4.5 19.3478 4.83579 19.65 5.25 19.65H17.75C18.1642 19.65 18.5 19.3478 18.5 18.975V16.2752C18.5 15.9024 18.1642 15.6002 17.75 15.6002ZM7.05252 11.9723L10.8061 3.42684C11.0415 2.89095 11.8486 2.85973 12.1508 3.33277L12.2013 3.42737L15.9477 11.9776C16.0997 12.3244 15.9105 12.7164 15.5251 12.8532C15.1719 12.9785 14.7765 12.8459 14.596 12.5558L14.5523 12.4729L13.556 10.1999H9.443L8.44748 12.4686C8.30789 12.7864 7.93013 12.9557 7.57143 12.8761L7.47427 12.8482C7.12117 12.7226 6.93308 12.3826 7.02147 12.0598L7.05252 11.9723L10.8061 3.42684L7.05252 11.9723ZM11.5027 5.51299L10.036 8.84989H12.964L11.5027 5.51299Z"
							fill="#82838e"
						/>
					</svg>
					<div
						className="fk-h-20 fk-w-20 fk-br-round fk-border-1"
						style={{ background: value || '#ffffff' }}
					></div>
				</div>
			}
		/>
	);
};

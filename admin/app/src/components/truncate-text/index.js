import { useEffect, useRef } from '@wordpress/element';
const TruncateText = ({ text, lines, className, style }) => {
	const textRef = useRef();

	useEffect(() => {
		if (textRef.current) {
			truncateText(textRef.current, lines);
		}
	}, [lines, text]);

	const truncateText = (element, maxLines) => {
		const lineHeight = parseFloat(
			window.getComputedStyle(element).lineHeight
		);
		const maxHeight = lineHeight * maxLines;

		// Check if the text overflows and truncate
		if (element.scrollHeight > maxHeight) {
			const content = text; // Store the original text
			let truncated = content;

			while (element.scrollHeight > maxHeight && truncated.length > 0) {
				truncated = truncated.slice(0, -1); // Remove the last character
				element.innerText = truncated + '...';
			}
		}
	};

	return (
		<div
			ref={textRef}
			className={className}
			style={{
				overflow: 'hidden',
				display: '-webkit-box',
				WebkitBoxOrient: 'vertical',
				WebkitLineClamp: lines,
				...style, // Allows additional inline styles to be passed
			}}
		>
			{text}
		</div>
	);
};

export default TruncateText;

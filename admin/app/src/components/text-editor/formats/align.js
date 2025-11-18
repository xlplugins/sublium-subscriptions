export const registerTextAlign = (Quill) => {
	const Align = Quill.import('attributors/style/align');
	Quill.register(Align, true);
};

export default registerTextAlign;

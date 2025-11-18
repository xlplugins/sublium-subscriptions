import FkStepswitcher from './step-switcher';
import Notice from './notice';
import { __ } from '@wordpress/i18n';
import Error from './error';
import Timeline from './timeline';
import ZeroState from './zero-state';
import { updateQueryString } from '../packages/navigation';
import FkStatus from './status';
import FkNotificationBanner from './notification-banner';
import LiveStatus from './live-status';
import Breadcrumb from './breadcrumb';
import './style.scss';
import FkChart from './useComponent/chart';
import FkForm from './useComponent/form';
import FkSlider from './useComponent/slider';
import FkTable from './useComponent/table';
import FkCardList from './useComponent/sales-card-list';
import FkDateTime from './useComponent/date-time';
import FkDateRange from './useComponent/date-range';
import FkModalConfirmation from './useComponent/modal-confirmation';
import FkErrorTooltip from './useComponent/error-tooltip';
import FkStepper from './useComponent/stepper';
import FkSearch from './useComponent/search';
import FkToggle from './useComponent/toggle';
import FkModal from './useComponent/modal';
import FkAccordion from './useComponent/accordion';
import FkFilters from './useComponent/filters';
import FkSelect from './useComponent/select';
import FkUseCheckbox from './useComponent/checkbox';
import FkUseButton from './useComponent/button';
import FkUseRadio from './useComponent/radio';
import FkText from './useComponent/text';
import FkUseTextArea from './useComponent/textarea';
import FkUseProButton from './useComponent/proButton';
import FkUseNotificationBanner from './useComponent/notification-banner';
import Gravatar from './gravatar';
import ExportInfo from './export-Info';

const GlobalCompPage = () => {
	return (
		<>
			<h2>Button - Pro 👇</h2>
			<FkUseProButton />
			<br />
			<br />
			<h2>Notification Banner 👇</h2>
			<FkUseNotificationBanner />
			<br />
			<br />
			<FkNotificationBanner options={ Noticelist } />
			<br />
			<br />
			<FkStatus status={ 'success' } />
			<br />
			<br />
			<h2>Notice 👇</h2>
			<Notice text="this is error state" options={ Noticelist } />
			<br />
			<br />
			<h2>Step Switcher 👇</h2>
			<FkStepswitcher list={ list } />
			<br />
			<br />
			<h2>Radio 👇</h2>
			<FkUseRadio />
			<br />
			<br />
			<h2>Text Control 👇</h2>
			<FkText />
			<br />
			<br />
			<h2>TextArea 👇</h2>
			<FkUseTextArea />
			<br />
			<br />
			<h2>Button 👇</h2>
			<FkUseButton />
			<br />
			<br />
			<h2>Checkbox 👇</h2>
			<FkUseCheckbox />
			<br />
			<br />
			<h2>SelectControl 👇</h2>
			<FkSelect />
			<br />
			<h2>Accordion 👇</h2>
			<FkAccordion />
			<br />
			<br />
			<h2>Filters 👇</h2>
			<FkFilters />
			<br />
			<br />
			<h2>Toggle 👇</h2>
			<FkToggle />
			<br />
			<br />
			<h2>Modal 👇</h2>
			<FkModal />
			<br />
			<br />
			<h2>Error 👇</h2>
			<Error type={ 'techError' } />
			<br />
			<br />
			<h2>Search 👇</h2>
			<FkSearch />
			<br />
			<br />
			<h2>Timeline 👇</h2>
			<Timeline steps={ steps } />
			<br />
			<br />
			<h2>ZeroState 👇</h2>
			<ZeroState data={ cartTractingDisable } />
			<br />
			<br />
			<h2>Stepper 👇</h2>
			<FkStepper />
			<br />
			<br />
			<h2>Live Status 👇</h2>
			<LiveStatus />
			<br />
			<br />
			<LiveStatus fill="red" />
			<br />
			<br />
			<h2>Breadcrumb 👇</h2>
			<Breadcrumb paths={ paths } />
			<br />
			<br />
			<h2>Error Tooltip 👇</h2>
			<FkErrorTooltip />
			<br />
			<br />
			<h2>Modal Confirmation 👇</h2>
			<FkModalConfirmation />
			<br />
			<br />
			<h2>Date Range 👇</h2>
			<FkDateRange />
			<br />
			<br />
			<h2>Date Time 👇</h2>
			<FkDateTime />
			<br />
			<br />
			<h2>DEals & Pipelines Timeline 👇</h2>
			<Timeline steps={ dealsTimeLine } />
			<br />
			<br />
			<h2>DEals & Pipelines Card List 👇</h2>
			<FkCardList />
			<br />
			<br />
			<h2>Gravatar 👇</h2>
			<Gravatar user={ true } size={ 40 } count={ 3 } />
			<br />
			<br />
			<h2>Export Info 👇</h2>
			<ExportInfo type={ 'automation' } />
			<br />
			<br />
			<h2>Table 👇</h2>
			<FkTable />
			<br />
			<br />
			<h2>Slider 👇</h2>
			<FkSlider />
			<br />
			<br />
			<h2>Form 👇</h2>
			<FkForm />
			<br />
			<br />
			<h2>Chart 👇</h2>
			<FkChart />
		</>
	);
};

export default GlobalCompPage;

const cartIcon = (
	<svg
		width={ 120 }
		height={ 120 }
		viewBox="0 0 90 90"
		fill="none"
		xmlns="http://www.w3.org/2000/svg"
	>
		<g>
			<rect width="90" height="90" fill="white" />
			<path
				d="M79.4997 83.2512H10.5C5.52942 83.2512 1.5 79.2218 1.5 74.2512V69.7512C1.5 68.9228 2.17157 68.2512 2.99999 68.2512H86.9997C87.8281 68.2512 88.4997 68.9228 88.4997 69.7512V74.2512C88.4997 79.2218 84.4703 83.2512 79.4997 83.2512Z"
				fill="#EBF2F6"
			/>
			<path
				d="M86.9985 68.2512H82.4985C83.3269 68.2512 83.9985 68.9228 83.9985 69.7512V74.2512C83.9985 79.2218 79.969 83.2512 74.9985 83.2512H79.4985C84.469 83.2512 88.4985 79.2218 88.4985 74.2512V69.7512C88.4985 68.9228 87.8269 68.2512 86.9985 68.2512Z"
				fill="#A8D3E6"
			/>
			<path
				d="M30.0004 68.2512H60.0004V71.2512C60.0004 73.7365 57.9857 75.7512 55.5004 75.7512H34.5004C32.0151 75.7512 30.0004 73.7365 30.0004 71.2512V68.2512Z"
				fill="#EBF2F6"
			/>
			<path
				d="M79.4988 6.75C82.8125 6.75 85.4987 9.43626 85.4987 12.7499V68.2493H4.49994V12.7499C4.49994 9.43626 7.18619 6.75 10.4998 6.75H79.4988Z"
				fill="#EBF2F6"
			/>
			<path
				d="M79.4985 6.75H74.9985C78.3122 6.75 80.9985 9.43626 80.9985 12.7499V68.2493H85.4985V12.7499C85.4985 9.43626 82.8122 6.75 79.4985 6.75Z"
				fill="#A8D3E6"
			/>
			<path
				d="M6.00006 74.2494V69.7494C6.00006 68.921 6.67164 68.2494 7.50008 68.2494H9.0001V12.7499C9.0001 9.43627 11.6864 6.75 15.0002 6.75H10.5001C7.18637 6.75 4.50004 9.43627 4.50004 12.7499V68.2494H3.00002C2.17158 68.2494 1.5 68.921 1.5 69.7494V74.2494C1.5 79.2199 5.52949 83.2493 10.5001 83.2493H15.0002C10.0295 83.2493 6.00006 79.2199 6.00006 74.2494Z"
				fill="white"
			/>
			<path
				d="M3.00006 56.2493H6.00006V68.2493H3.00006V56.2493Z"
				fill="white"
			/>
			<path
				d="M4.50006 63.7493C5.32848 63.7493 6.00006 63.0777 6.00006 62.2493C6.00006 61.4208 5.32848 60.7493 4.50006 60.7493C3.67163 60.7493 3.00006 61.4208 3.00006 62.2493C3.00006 63.0777 3.67163 63.7493 4.50006 63.7493Z"
				fill="#0073AA"
			/>
			<path
				d="M86.9985 66.7509V12.7501C86.9936 8.60997 83.6387 5.25496 79.4987 5.25H10.4998C6.35981 5.25496 3.0049 8.60997 2.99995 12.7501V56.2508C2.99995 57.0792 3.67151 57.7508 4.49992 57.7508C5.32833 57.7508 5.99989 57.0792 5.99989 56.2508V12.7501C5.99989 10.2648 8.01458 8.25005 10.4998 8.25005H79.4987C81.9839 8.25005 83.9986 10.2648 83.9986 12.7501V66.7509H2.99995C1.34312 66.7509 -3.8147e-06 68.0941 -3.8147e-06 69.751V74.2511C0.0074336 80.0471 4.70401 84.7438 10.4998 84.7512H79.4987C85.2945 84.7438 89.991 80.0471 89.9985 74.2511V69.751C89.9985 68.0941 88.6553 66.7509 86.9985 66.7509ZM58.499 69.751V71.251C58.499 72.9079 57.1559 74.2511 55.4991 74.2511H34.4994C32.8426 74.2511 31.4995 72.9079 31.4995 71.251V69.751H58.499ZM86.9985 74.2511C86.9936 78.3912 83.6387 81.7462 79.4987 81.7512H10.4998C6.35981 81.7462 3.0049 78.3912 2.99995 74.2511V69.751H28.4995V71.251C28.4995 74.5648 31.1858 77.2511 34.4994 77.2511H55.4991C58.8127 77.2511 61.499 74.5648 61.499 71.251V69.751H86.9985V74.2511Z"
				fill="#0073AA"
			/>
			<path
				d="M35.7916 48.5453C33.889 48.4481 33.9249 45.7722 35.7915 45.6793C41.079 45.6976 55.0252 45.6842 60.4809 45.688C61.9731 45.688 63.2497 44.6726 63.5853 43.2188L66.6832 29.8039C66.8606 29.0359 66.6816 28.2409 66.1921 27.623C65.7026 27.0051 64.9699 26.6457 64.1816 26.6457C61.9869 26.6457 43.357 26.5614 33.8147 26.5234L32.3021 20.9109C31.939 19.5697 30.7151 18.6331 29.3256 18.6331H24.48C23.7751 18.6331 23.2036 19.2046 23.2036 19.9095C23.2036 20.6145 23.7751 21.186 24.48 21.186H29.3256C29.5648 21.186 29.7754 21.3472 29.8376 21.5767L35.6468 43.1298C34.6254 43.1669 33.674 43.5824 32.9525 44.3144C32.1945 45.0837 31.7874 46.1019 31.8062 47.1817C31.8438 49.3412 33.6316 51.0982 35.7916 51.0982H37.6528C37.3762 51.6789 37.2208 52.3281 37.2208 53.0129C37.2208 55.4765 39.2251 57.4807 41.6886 57.4807C44.1522 57.4807 46.1564 55.4765 46.1564 53.0129C46.1564 52.328 46.001 51.6789 45.7244 51.0982H53.7844C53.508 51.6787 53.3527 52.3276 53.3527 53.0123C53.3527 55.4758 55.357 57.48 57.8205 57.48C60.2841 57.48 62.2884 55.4757 62.2884 53.0123C62.2884 52.3009 62.1204 51.6283 61.8234 51.0308C62.3285 50.8607 62.6927 50.3842 62.6927 49.8218C62.6927 49.1168 62.1212 48.5453 61.4163 48.5453H35.7916ZM43.6034 53.013C43.6034 54.0689 42.7444 54.9279 41.6885 54.9279C40.6327 54.9279 39.7737 54.0689 39.7737 53.013C39.7737 51.9577 40.6318 51.0991 41.6869 51.0982H41.6902C42.7453 51.0991 43.6034 51.9577 43.6034 53.013ZM57.8206 54.9272C56.7648 54.9272 55.9057 54.0681 55.9057 53.0123C55.9057 51.9669 56.748 51.115 57.7895 51.0982H57.8517C58.8933 51.115 59.7356 51.9669 59.7356 53.0123C59.7355 54.0681 58.8765 54.9272 57.8206 54.9272V54.9272ZM64.191 29.208C64.1985 29.2175 64.1974 29.222 64.1958 29.2294L62.8905 34.8819H58.4704L59.2231 29.1785L64.1714 29.1984C64.179 29.1986 64.1835 29.1986 64.191 29.208V29.208ZM51.0311 43.135V37.4349H55.5584L54.8062 43.135H51.0311ZM44.7014 43.135L43.943 37.4349H48.4782V43.135H44.7014ZM38.8252 43.135H38.8212C38.5101 43.1349 38.236 42.9251 38.155 42.6261L36.7559 37.4349H41.3676L42.1259 43.135H38.8252ZM43.6033 34.882L42.8356 29.1125L48.4781 29.1352V34.882H43.6033ZM51.0311 34.882V29.1455L56.6494 29.1682L55.8953 34.882H51.0311ZM40.2588 29.1021L41.0278 34.8819H36.0678L34.5037 29.0788L40.2588 29.1021ZM60.4809 43.135H57.3811L58.1334 37.4349H62.3009L61.0978 42.6443C61.0311 42.9333 60.7775 43.135 60.4809 43.135Z"
				fill="#0073AA"
			/>
			<path
				d="M22.5004 72.7512H18.0004C17.172 72.7512 16.5004 73.4228 16.5004 74.2512C16.5004 75.0797 17.172 75.7512 18.0004 75.7512H22.5004C23.3289 75.7512 24.0004 75.0797 24.0004 74.2512C24.0004 73.4228 23.3289 72.7512 22.5004 72.7512Z"
				fill="#0073AA"
			/>
			<path
				d="M8.99994 75.7512C9.82836 75.7512 10.4999 75.0797 10.4999 74.2512C10.4999 73.4228 9.82836 72.7512 8.99994 72.7512C8.17151 72.7512 7.49994 73.4228 7.49994 74.2512C7.49994 75.0797 8.17151 75.7512 8.99994 75.7512Z"
				fill="#0073AA"
			/>
			<path
				d="M13.4999 75.7512C14.3284 75.7512 14.9999 75.0797 14.9999 74.2512C14.9999 73.4228 14.3284 72.7512 13.4999 72.7512C12.6715 72.7512 11.9999 73.4228 11.9999 74.2512C11.9999 75.0797 12.6715 75.7512 13.4999 75.7512Z"
				fill="#0073AA"
			/>
		</g>
		<defs>
			<clipPath id="clip0">
				<rect width="90" height="90" fill="white" />
			</clipPath>
		</defs>
	</svg>
);

const cartTractingDisable = [
	{
		type: 'icon',
		data: {
			class: 'fk-pb-gap',
			content: cartIcon,
		},
	},
	{
		type: 'content',
		data: {
			class: 'fk-h2 fk-pb-10 fk-main-heading',
			content: __('Cart Tracking is disabled', 'sublium-subscriptions-for-woocommerce'),
		},
	},
	{
		type: 'content',
		data: {
			class: 'fk-h4-1 fk-pb-gap fk-content-desc',
			content: __(
				'Click on the button below to go to Settings > Carts to enable cart tracking. Once activated, you will be able to capture emails as soon buyer enters it.',
				'fks'
			),
		},
	},
	{
		type: 'buttons',
		data: {
			buttons: [
				{
					text: __('Enable Tracking', 'sublium-subscriptions-for-woocommerce'),
					onClick: () => {
						updateQueryString(
							{
								page: 'autonami',
								path: '/settings',
							},
							'/',
							{}
						);
					},
				},
			],
		},
	},
];

const steps = [
	{
		title: 'Step 1: Choose Caching Provider',
		body: (
			<div className="fk-display-flex fk-space-between">
				<div>
					Use wildcard characters as recommended by your caching
					provider to exclude all urls in one go
				</div>
			</div>
		),
	},
	{
		title: 'Step 2: Add URLs to Exclusion List',
		body: (
			<div className="fk-body">
				<div>
					Use wildcard characters as recommended by your caching
					provider to exclude all urls in one go
				</div>
			</div>
		),
	},
	{
		title: 'Step 3',
		body: (
			<div className="fk-body">
				<div>
					Use wildcard characters as recommended by your caching
					provider to exclude all urls in one go
				</div>
			</div>
		),
	},
];

const list = [
	{ id: 1, icon: 'f_name', heading: 'Contact Name', desc: 'Desc 1' },
	{
		id: 2,
		icon: 'creation_date',
		heading: 'Creation Date',
		desc: 'Desc 2',
	},
];

const Noticelist = [
	{ key: 'Contact Name', text: 'Desc 1' },
	{ key: 'Contact Name', text: 'Desc 2' },
];

const dealsTimeLine = [
	{
		title: 'Step 1: Choose Caching Provider',
		icon: 'import-file',
		body: (
			<div className="fk-display-flex fk-space-between">
				<div>
					Use wildcard characters as recommended by your caching
					provider to exclude all urls in one go
				</div>
			</div>
		),
	},
	{
		title: 'Step 2: Add URLs to Exclusion List',
		icon: 'import-file',
		body: (
			<div className="fk-body">
				<div>
					Use wildcard characters as recommended by your caching
					provider to exclude all urls in one go
				</div>
			</div>
		),
	},
	{
		title: 'Step 3',
		icon: 'import-file',
		body: (
			<div className="fk-body">
				<div>
					Use wildcard characters as recommended by your caching
					provider to exclude all urls in one go
				</div>
			</div>
		),
	},
];

const paths = [
	{ title: 'Home', url: '/' },
	{ title: 'Products', url: '/products' },
	{ title: 'Category', url: '/products/category' },
	{ title: 'Product Details', url: '/products/category' },
];

import { sitePath } from './site';

export const categories = ['Branding', 'Social media', 'Packaging & layout', 'UI / UX', 'Event design'] as const;
type Category = typeof categories[number];

type Project = {
  slug: string;
  title: string;
  category: Category;
  description: string;
  pages: number[];
  cover?: number;
  alt: string;
};

export const projects: Project[] = [
  { slug: 'ruman-al-madeena', title: 'Ruman Al Madeena', category: 'Branding', description: 'A gold-and-black identity for Ruman Al Madeena Group of Companies in Dubai, shown across stationery, apparel and vehicle branding.', pages: [5], cover: 5, alt: 'Gold and black identity applied to stationery, a van and a T-shirt' },
  { slug: 'snack-packaging', title: 'Snack packaging', category: 'Packaging & layout', description: 'A selection of snack and pantry packaging, from brightly colored popcorn bags to chocolate and chapati packs.', pages: [17,18,19], cover: 17, alt: 'Popcorn and snack packaging in orange, blue and yellow' },
  { slug: 'automotive-social', title: 'Automotive social campaigns', category: 'Social media', description: 'Automotive campaign graphics adapted for social feeds and mobile screens.', pages: [14], alt: 'Automotive campaign graphics and a mobile social feed mockup' },
  { slug: 'adio-global', title: 'ADIO Global microsite', category: 'UI / UX', description: 'Design layouts for an Abu Dhabi Investment Office virtual event, including registration, a countdown and event login.', pages: [26], cover: 26, alt: 'ADIO virtual event site displayed on a laptop' },
  { slug: 'eand-enterprise', title: 'e& enterprise event', category: 'Event design', description: 'Event graphics shown in context, including stage screens, branded displays and a photo backdrop.', pages: [28], cover: 28, alt: 'Event stage graphics, branded displays and a media wall' },
  { slug: 'tilex', title: 'Tilex Tile Shoppe', category: 'Branding', description: 'A red-and-white brand identity for Tilex Tile Shoppe in Kerala, applied to signage, stationery and merchandise.', pages: [7], cover: 7, alt: 'Tilex identity across red and white branded mockups' },
  { slug: 'kefco', title: 'Kefco International', category: 'Branding', description: 'A navy identity for a UAE fast-moving consumer goods company, presented across stationery and vehicle graphics.', pages: [6], alt: 'Kefco logo, stationery and delivery vehicle' },
  { slug: 'euro-travels', title: 'Euro Travels', category: 'Branding', description: 'A visual identity for an Ajman travel agency, shown through signage, stationery and a web mockup.', pages: [8], alt: 'Euro Travels logo with green and blue brand applications' },
  { slug: 'colors-wedding-castle', title: 'Colors Wedding Castle', category: 'Branding', description: 'A purple identity for a clothing shop in Edakkara, shown on packaging, stationery and retail signage.', pages: [9], alt: 'Colors Wedding Castle purple logo and retail brand mockups' },
  { slug: 'landmark-restaurant', title: 'Landmark Restaurant', category: 'Branding', description: 'Restaurant branding for Landmark in Dubai, applied to uniforms, takeaway cups and bags.', pages: [10], alt: 'Landmark Restaurant logo, uniform and takeaway packaging' },
  { slug: 'newyork-gents', title: 'Newyork Gents Shop', category: 'Branding', description: 'A yellow-and-black retail identity for a menswear shop in Kerala.', pages: [11], alt: 'Newyork Gents Shop logo and yellow retail mockups' },
  { slug: 'logo-collection', title: 'Logo collection', category: 'Branding', description: 'A collection of logos across retail, hospitality and other businesses.', pages: [12], alt: 'A grid of logos from Manzoor’s portfolio' },
  { slug: 'product-social', title: 'Product social campaigns', category: 'Social media', description: 'Product-led social graphics and digital mockups featuring colorful campaign compositions.', pages: [15], alt: 'Colorful product graphics alongside desktop and mobile mockups' },
  { slug: 'print-campaigns', title: 'Print & campaign layouts', category: 'Packaging & layout', description: 'Campaign layouts across outdoor advertising, posters and printed collateral.', pages: [20,21,22,23], alt: 'Campaign layouts applied across posters and outdoor displays' },
  { slug: 'mobile-interfaces', title: 'Mobile interface concepts', category: 'UI / UX', description: 'Two visual directions for mobile interfaces, including a red-and-black GITEX concept and a lighter editorial layout.', pages: [25], cover: 25, alt: 'Mobile interfaces displayed on red and blue backgrounds' },
  { slug: 'conference-graphics', title: 'Conference graphics', category: 'Event design', description: 'A selection of conference graphics across presentation screens, stage backdrops and branded displays.', pages: [29], cover: 29, alt: 'Blue conference graphics shown on stages and event displays' },
];

export const coverFor = (project: Project) => project.cover
  ? sitePath(`/art/cover-${project.cover}.webp`)
  : sitePath(`/art/sheet-${project.pages[0]}.webp`);

import seed from '../wordpress/manzoor-portfolio/seed.json';
import { sitePath } from './site';

export type Image = { src: string; alt: string };
type Project = Omit<typeof seed.projects[number], 'cover'> & { cover: Image | null };
type Portfolio = Omit<typeof seed, 'projects'> & { projects: Project[] };

export function imagePath(image: Image) {
  return image.src.startsWith('/art/') ? sitePath(image.src) : image.src;
}

function isImage(value: unknown): value is Image {
  if (!value || typeof value !== 'object' || !('src' in value) || !('alt' in value)) return false;
  return typeof value.src === 'string' && /^(https:\/\/|\/art\/[\w-]+\.webp$)/.test(value.src) && typeof value.alt === 'string';
}

function isPortfolio(value: unknown): value is Portfolio {
  if (!value || typeof value !== 'object' || !('profile' in value) || !('projects' in value) || !('categories' in value)) return false;
  const { profile, projects, categories } = value;
  if (!profile || typeof profile !== 'object' || !('portrait' in profile) || !isImage(profile.portrait)) return false;
  const fields = Object.keys(seed.profile).filter((key) => key !== 'portrait');
  if (!fields.every((key) => typeof (profile as Record<string, unknown>)[key] === 'string')) return false;
  const contact = profile as Record<string, string>;
  if (![contact.behance, contact.linkedin].every((url) => !url || url.startsWith('https://'))) return false;
  if (!Array.isArray(categories) || !categories.every((category) => typeof category === 'string')) return false;
  return Array.isArray(projects) && new Set(projects.map((project) => project?.slug)).size === projects.length
    && projects.every((project) => project && typeof project.slug === 'string' && /^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(project.slug)
      && typeof project.title === 'string' && typeof project.description === 'string' && categories.includes(project.category)
      && (project.cover === null || isImage(project.cover)) && Array.isArray(project.gallery) && project.gallery.every(isImage));
}

async function loadPortfolio(): Promise<Portfolio> {
  const origin = process.env.WORDPRESS_URL;
  if (!origin) return seed;
  const data: unknown = await fetchPortfolio(origin);
  if (!isPortfolio(data)) throw new Error('The WordPress portfolio response does not match the expected content format.');
  return data;
}

async function fetchPortfolio(origin: string) {
  const endpoint = new URL(origin);
  if (endpoint.protocol !== 'https:') throw new Error('WORDPRESS_URL must use HTTPS.');
  endpoint.pathname = endpoint.pathname.replace(/\/$/, '') + '/';
  endpoint.search = new URLSearchParams({ rest_route: '/manzoor/v1/portfolio' }).toString();
  const response = await fetch(endpoint, { signal: AbortSignal.timeout(20_000), cache: 'no-store' });
  if (!response.ok) throw new Error(`WordPress portfolio request failed with HTTP ${response.status}.`);
  return response.json();
}

export const portfolio = await loadPortfolio();

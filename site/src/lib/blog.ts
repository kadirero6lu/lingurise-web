export type Post = { slug: string; title: string; description: string; date: Date; category: string; image: string; minutes: number; Content: any };
const files = import.meta.glob<{ frontmatter: any; Content: any; rawContent: () => string }>('../content/blog/*.md', { eager: true });
export const posts: Post[] = Object.entries(files)
  .map(([path, m]) => ({
    slug: path.split('/').pop()!.replace('.md', ''),
    title: m.frontmatter.title,
    description: m.frontmatter.description,
    date: new Date(m.frontmatter.date),
    category: m.frontmatter.category,
    image: m.frontmatter.image,
    minutes: Math.max(3, Math.round(m.rawContent().split(/\s+/).length / 200)),
    Content: m.Content,
  }))
  .sort((a, b) => +b.date - +a.date);
export const fmtDate = (d: Date) => d.toLocaleDateString('tr-TR', { day: 'numeric', month: 'long', year: 'numeric' });

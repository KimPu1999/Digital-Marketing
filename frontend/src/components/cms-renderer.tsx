/* eslint-disable @next/next/no-img-element */
import Link from "next/link";

type Section = { type: string; configuration: Record<string, unknown> };
type CmsPage = { title: string; description?: string | null; slug: string; sections: Section[] };
const API_URL = (process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000/api").replace(/\/$/, "");
const backgrounds: Record<string, string> = { surface: "bg-white", muted: "bg-slate-50", midnight: "bg-slate-950 text-white", emerald: "bg-emerald-50" };

function safeHref(value: unknown): string | null { const href = typeof value === "string" ? value : ""; if (href.startsWith("/") && !href.startsWith("//")) return href; if (/^https?:\/\//i.test(href)) return href; return null; }
function safeImage(value: unknown): string | null { const image = typeof value === "string" ? value : ""; return image.startsWith("/") || /^https?:\/\//i.test(image) ? image : null; }
async function collection(path: string): Promise<Record<string, unknown>[]> { try { const response = await fetch(`${API_URL}${path}`, { cache: "no-store" }); if (!response.ok) return []; const payload = await response.json() as { data?: Record<string, unknown>[] }; return payload.data ?? []; } catch { return []; } }

export async function CmsPageRenderer({ page }: { page: CmsPage }) {
  return <main><header className="bg-slate-950 px-6 py-20 text-white"><div className="mx-auto max-w-5xl"><p className="text-sm font-bold uppercase tracking-[0.18em] text-emerald-300">Northstar Digital</p><h1 className="mt-4 text-5xl font-extrabold tracking-[-0.05em]">{page.title}</h1>{page.description && <p className="mt-5 max-w-2xl text-lg leading-8 text-slate-300">{page.description}</p>}</div></header><div className="mx-auto max-w-7xl">{page.sections.map((section, index) => <CmsSection key={`${section.type}-${index}`} section={section} />)}</div></main>;
}

async function CmsSection({ section }: { section: Section }) {
  const config = section.configuration; const background = backgrounds[String(config.background)] ?? "bg-white";
  if (section.type === "divider") return <div className="mx-auto my-4 max-w-5xl border-t border-slate-200" />;
  if (section.type === "spacer") { const heights: Record<string, string> = { small: "h-8", medium: "h-16", large: "h-32" }; return <div className={heights[String(config.height)] ?? heights.medium} />; }
  if (section.type === "image") { const src = safeImage(config.image_url); return src ? <section className="px-6 py-12"><img src={src} alt={String(config.alt ?? "")} className="mx-auto max-h-[560px] rounded-2xl object-cover" /></section> : null; }
  if (["service-grid", "portfolio-grid", "blog-grid"].includes(section.type)) {
    const path = section.type === "service-grid" ? "/content/services?per_page=6" : section.type === "portfolio-grid" ? "/content/portfolio?per_page=6" : "/content/blog?per_page=6"; const items = await collection(path); return <section className={`px-6 py-16 ${background}`}><div className="mx-auto max-w-6xl"><SectionIntro config={config} /><div className="mt-8 grid gap-5 md:grid-cols-3">{items.slice(0, Number(config.limit ?? 6)).map((item) => <article key={String(item.id ?? item.slug)} className="rounded-2xl border border-slate-200 bg-white p-5"><h3 className="text-lg font-extrabold text-slate-950">{String(item.title ?? item.name ?? "")}</h3><p className="mt-2 text-sm leading-6 text-slate-600">{String(item.excerpt ?? item.description ?? item.summary ?? "")}</p></article>)}</div></div></section>;
  }
  if (section.type === "hero") return <section className={`px-6 py-20 ${background}`}><div className="mx-auto max-w-5xl"><SectionIntro config={config} large /><Cta config={config} /></div></section>;
  if (section.type === "heading") return <section className={`px-6 py-16 ${background}`}><div className="mx-auto max-w-5xl"><SectionIntro config={config} /></div></section>;
  if (section.type === "text") return <section className={`px-6 py-16 ${background}`}><div className="mx-auto max-w-3xl whitespace-pre-wrap text-lg leading-8 text-slate-700">{String(config.body ?? "")}</div></section>;
  if (section.type === "faq") return <section className={`px-6 py-16 ${background}`}><div className="mx-auto max-w-4xl"><SectionIntro config={config} />{Array.isArray(config.items) && <div className="mt-8 divide-y divide-slate-200 border-y border-slate-200">{(config.items as Record<string, unknown>[]).map((item, index) => <details key={index} className="py-5"><summary className="cursor-pointer font-bold text-slate-900">{String(item.question ?? "")}</summary><p className="mt-3 leading-7 text-slate-600">{String(item.answer ?? "")}</p></details>)}</div>}</div></section>;
  if (section.type === "cta") return <section className={`px-6 py-16 ${background}`}><div className="mx-auto max-w-5xl rounded-2xl bg-emerald-600 p-8 text-white"><SectionIntro config={config} light /><Cta config={config} /></div></section>;
  return null;
}

function SectionIntro({ config, large = false, light = false }: { config: Record<string, unknown>; large?: boolean; light?: boolean }) { return <div><p className={`text-sm font-bold uppercase tracking-[0.18em] ${light ? "text-emerald-200" : "text-emerald-700"}`}>{String(config.eyebrow ?? "")}</p><h2 className={`${large ? "text-5xl" : "text-3xl"} mt-3 font-extrabold tracking-[-0.04em] ${light ? "text-white" : "text-slate-950"}`}>{String(config.title ?? "")}</h2>{Boolean(config.description) && <p className={`mt-4 max-w-2xl text-lg leading-8 ${light ? "text-emerald-50" : "text-slate-600"}`}>{String(config.description)}</p>}</div>; }
function Cta({ config }: { config: Record<string, unknown> }) { const href = safeHref(config.href); return href && Boolean(config.cta_label) ? <Link href={href} className="mt-7 inline-flex h-11 items-center rounded-lg bg-white px-5 text-sm font-bold text-emerald-700 shadow-sm">{String(config.cta_label)}</Link> : null; }

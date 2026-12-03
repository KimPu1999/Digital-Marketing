"use client";

import Link from "next/link";
import { ArrowRight, Search } from "lucide-react";
import { useMemo, useState } from "react";
import { Container, EmptyState, ErrorState, FAQAccordion, Footer, Header, LoadingState, PrimaryButton, SectionHeading } from "@/components/site";
import { usePublishedService, usePublishedServices, useServiceCategories } from "@/lib/api";
import type { Service } from "@/lib/content";

function Breadcrumb({ current, children }: { current?: string; children?: React.ReactNode }) {
  return <div className="flex items-center gap-1 text-sm text-slate-500">{children ?? <><Link href="/" className="hover:text-emerald-700">Home</Link><span className="px-2">/</span><span className="text-slate-900">{current}</span></>}</div>;
}

function PublicBreadcrumb({ current }: { current: string }) {
  return <div className="mx-auto max-w-7xl px-6 pt-6 lg:px-8"><Breadcrumb><Link href="/" className="hover:text-emerald-700">Home</Link><span className="px-2">/</span><span className="text-slate-900">{current}</span></Breadcrumb></div>;
}

function ServiceCard({ service }: { service: Service }) {
  const Icon = service.icon;
  return <article className="group rounded-2xl border border-slate-200 bg-white p-6 transition hover:-translate-y-1 hover:border-emerald-300 hover:shadow-[0_20px_40px_-26px_rgba(5,150,105,0.35)]">
    <div className="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700"><Icon size={21} /></div>
    <p className="mt-6 text-xs font-bold uppercase tracking-[0.14em] text-emerald-700">{service.shortTitle}</p>
    <h2 className="mt-2 text-xl font-extrabold tracking-tight text-slate-950">{service.title}</h2>
    <p className="mt-3 text-sm leading-7 text-slate-600">{service.description || "Explore this published service offering."}</p>
    <div className="mt-6 flex flex-wrap gap-2">{service.benefits.slice(0, 3).map((benefit) => <span key={benefit} className="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">{benefit}</span>)}</div>
    <Link href={"/services/" + service.slug} className="mt-7 inline-flex items-center gap-2 text-sm font-bold text-emerald-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-emerald-100">View service <ArrowRight size={16} /></Link>
  </article>;
}

function CatalogState({ error }: { error: string | null }) {
  return error ? <ErrorState /> : <EmptyState />;
}

export function PublicServicesPage() {
  const state = usePublishedServices();
  const categories = useServiceCategories();
  const [query, setQuery] = useState("");
  const [category, setCategory] = useState("all");
  const selectedCategory = categories.data.find((item) => item.slug === category);
  const filtered = useMemo(() => state.data.filter((service) => {
    const haystack = (service.title + " " + service.description + " " + service.shortTitle).toLowerCase();
    return haystack.includes(query.toLowerCase()) && (category === "all" || Boolean(selectedCategory?.services?.some((item) => item.slug === service.slug)));
  }), [category, query, selectedCategory, state.data]);
  return <><Header /><main><Breadcrumb current="Services" /><section className="border-b border-slate-200 bg-slate-50"><Container className="py-16 lg:py-24"><p className="text-sm font-bold uppercase tracking-[0.18em] text-emerald-700">Services</p><h1 className="mt-4 max-w-3xl text-5xl font-extrabold leading-tight tracking-[-0.055em] text-slate-950 sm:text-6xl">A connected system for the work that matters.</h1><p className="mt-6 max-w-2xl text-lg leading-8 text-slate-600">Explore the services currently published by the agency. Search and filters use the live public catalog.</p></Container></section><section className="mx-auto max-w-7xl px-6 py-12 lg:px-8 lg:py-20"><div className="flex flex-col gap-4 border-b border-slate-200 pb-8 lg:flex-row lg:items-center lg:justify-between"><label className="flex h-11 items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-500 focus-within:border-emerald-500 focus-within:ring-4 focus-within:ring-emerald-100"><Search size={17} /><span className="sr-only">Search services</span><input value={query} onChange={(event) => setQuery(event.target.value)} placeholder="Search services" className="w-full min-w-0 outline-none placeholder:text-slate-400" /></label><div className="flex flex-wrap gap-2" role="group" aria-label="Service categories"><button type="button" onClick={() => setCategory("all")} aria-pressed={category === "all"} className={category === "all" ? "rounded-full border border-emerald-700 bg-emerald-700 px-4 py-2 text-sm font-bold text-white" : "rounded-full border border-slate-300 px-4 py-2 text-sm font-bold text-slate-600"}>All services</button>{categories.data.map((item) => <button key={item.slug} type="button" onClick={() => setCategory(item.slug)} aria-pressed={category === item.slug} className={category === item.slug ? "rounded-full border border-emerald-700 bg-emerald-700 px-4 py-2 text-sm font-bold text-white" : "rounded-full border border-slate-300 px-4 py-2 text-sm font-bold text-slate-600"}>{item.name}</button>)}</div></div>{state.loading ? <div className="mt-10"><LoadingState /></div> : state.error ? <div className="mt-10"><CatalogState error={state.error} /></div> : filtered.length ? <div className="mt-10 grid gap-5 md:grid-cols-2 lg:grid-cols-3">{filtered.map((service) => <ServiceCard key={service.slug} service={service} />)}</div> : <div className="mt-10"><CatalogState error={query || category !== "all" ? null : state.error} /></div>}</section><section className="border-y border-slate-200 bg-slate-50"><Container className="py-20 text-center lg:py-24"><SectionHeading eyebrow="Need a starting point?" title="Start with the problem, not the package." description="Tell us what feels stuck and we will help you shape the right first step." /><div className="mt-8"><PrimaryButton href="/get-a-quote">Talk through the brief <ArrowRight size={17} /></PrimaryButton></div></Container></section></main><Footer /></>;
}

export function PublicServiceCategoryPage({ slug }: { slug: string }) {
  const state = useServiceCategories();
  const category = state.data.find((item) => item.slug === slug);
  return <><Header /><main><Breadcrumb current={category?.name ?? "Service category"} />{state.loading ? <Container className="py-20"><LoadingState /></Container> : !category ? <Container className="py-20"><ErrorState /></Container> : <><section className="border-b border-slate-200 bg-slate-50"><Container className="py-16 lg:py-24"><p className="text-sm font-bold uppercase tracking-[0.18em] text-emerald-700">Service category</p><h1 className="mt-4 max-w-3xl text-5xl font-extrabold tracking-[-0.055em] text-slate-950 sm:text-6xl">{category.name}</h1><p className="mt-6 max-w-2xl text-lg leading-8 text-slate-600">{category.description || "Explore the published services in this category."}</p></Container></section><section className="mx-auto max-w-7xl px-6 py-16 lg:px-8 lg:py-24"><div className="grid gap-5 md:grid-cols-2 lg:grid-cols-3">{(category.services ?? []).map((service) => <ServiceCard key={service.slug} service={service} />)}</div>{!(category.services ?? []).length && <EmptyState />}</section></>}</main><Footer /></>;
}

export function PublicServiceDetailPage({ slug }: { slug: string }) {
  const state = usePublishedService(slug);
  const service = state.data;
  if (state.loading) return <><Header /><Container className="py-20"><LoadingState /></Container><Footer /></>;
  if (!service) return <><Header /><Container className="py-20"><ErrorState /></Container><Footer /></>;
  const Icon = service.icon;
  return <><Header /><main><Breadcrumb current={service.title} /><section className="border-b border-slate-200 bg-slate-50"><Container className="py-16 lg:py-24"><p className="text-sm font-bold uppercase tracking-[0.18em] text-emerald-700">{service.shortTitle}</p><h1 className="mt-4 max-w-3xl text-5xl font-extrabold tracking-[-0.055em] text-slate-950 sm:text-6xl">{service.title}</h1><p className="mt-6 max-w-2xl text-lg leading-8 text-slate-600">{service.longDescription}</p><div className="mt-8"><PrimaryButton href={"/get-a-quote?service=" + encodeURIComponent(service.slug)}>Request a quote <ArrowRight size={17} /></PrimaryButton></div></Container></section><section className="mx-auto grid max-w-7xl gap-14 px-6 py-20 lg:grid-cols-[0.7fr_1.3fr] lg:px-8 lg:py-28"><div><div className="flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700"><Icon size={30} /></div>{service.benefits.length > 0 && <><p className="mt-8 text-sm font-bold uppercase tracking-[0.15em] text-emerald-700">Benefits</p><ul className="mt-5 grid gap-4">{service.benefits.map((benefit) => <li key={benefit} className="flex gap-3 text-base font-semibold text-slate-800">✓ {benefit}</li>)}</ul></>}</div><div><SectionHeading eyebrow="Deliverables" title="A useful set of things to move forward with." align="left" />{service.deliverables.length > 0 ? <div className="mt-8 grid gap-3 sm:grid-cols-2">{service.deliverables.map((item) => <div key={item} className="rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm font-semibold text-slate-700">{item}</div>)}</div> : <p className="mt-8 text-sm text-slate-500">Deliverables will be confirmed during discovery.</p>}</div></section>{service.process.length > 0 && <section className="border-y border-slate-200 bg-slate-50"><Container className="py-20 lg:py-28"><SectionHeading eyebrow="Working process" title="A clear path from question to useful work." /><div className="mt-12 grid gap-5 md:grid-cols-3">{service.process.map((step, index) => <article key={step.title} className="rounded-2xl border border-slate-200 bg-white p-6"><span className="text-sm font-bold text-emerald-700">0{index + 1}</span><h2 className="mt-10 text-xl font-extrabold text-slate-950">{step.title}</h2><p className="mt-3 text-sm leading-7 text-slate-600">{step.description}</p></article>)}</div></Container></section>}{service.faqs.length > 0 && <section className="mx-auto max-w-4xl px-6 py-20 lg:py-28"><SectionHeading eyebrow="FAQ" title="Questions about this service." /><div className="mt-10"><FAQAccordion items={service.faqs} /></div></section>}<section className="bg-emerald-700"><Container className="py-20 text-center lg:py-24"><h2 className="text-4xl font-extrabold tracking-tight text-white">Ready to make this useful?</h2><p className="mx-auto mt-4 max-w-xl leading-7 text-emerald-100">Bring us the challenge and we will help shape the right engagement.</p><div className="mt-8"><PrimaryButton href={"/get-a-quote?service=" + encodeURIComponent(service.slug)}>Request a quote <ArrowRight size={17} /></PrimaryButton></div></Container></section></main><Footer /></>;
}

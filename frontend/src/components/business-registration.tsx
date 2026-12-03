"use client";

import Link from "next/link";
import { ArrowLeft, ArrowRight, CheckCircle2, LoaderCircle, MailCheck } from "lucide-react";
import { useRouter } from "next/navigation";
import { useEffect, useMemo, useState } from "react";
import { AuthNotice } from "@/components/auth-ui";
import { authMe, createBusinessRegistration, getRegistrationPlans, getRegistrationStatus, resendVerification, selectBusinessRegistrationPlan, submitBusinessRegistration, updateBusinessRegistration, type AuthUser, type BusinessRegistration, type RegistrationPlan } from "@/lib/auth-api";

const input = "h-11 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 outline-none transition focus:border-emerald-500 focus:ring-4 focus:ring-emerald-100";
const button = "inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-emerald-600 px-5 text-sm font-bold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50";
const steps = ["Business", "Owner", "Verify", "Subscription", "Review", "Complete"];

export function BusinessRegistrationPage() {
  const router = useRouter();
  const [user, setUser] = useState<AuthUser | null>(null);
  const [registration, setRegistration] = useState<BusinessRegistration | null>(null);
  const [plans, setPlans] = useState<RegistrationPlan[]>([]);
  const [step, setStep] = useState(0);
  const [form, setForm] = useState({ business_name: "", legal_name: "", business_type: "agency", industry: "", website: "", country: "", address: "", business_phone: "" });
  const [selectedPlan, setSelectedPlan] = useState<number | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [notice, setNotice] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);

  useEffect(() => {
    let active = true;
    Promise.all([authMe(), getRegistrationPlans(), getRegistrationStatus()]).then(([account, availablePlans, current]) => {
      if (!active) return;
      if (!account.data.roles?.includes("customer")) { router.replace("/login"); return; }
      setUser(account.data);
      setPlans(availablePlans.data);
      setRegistration(current.data);
      if (current.data) {
        setForm((value) => ({ ...value, business_name: current.data!.business.business_name, legal_name: current.data!.business.legal_name ?? "", business_type: current.data!.business.business_type ?? "agency", industry: current.data!.business.industry ?? "", website: current.data!.business.website ?? "", country: current.data!.business.country ?? "", address: current.data!.business.address ?? "", business_phone: current.data!.business.business_phone ?? "" }));
        setSelectedPlan(current.data.plan?.id ?? null);
        setStep(current.data.status === "submitted" || current.data.status === "under_review" ? 4 : current.data.status === "approved" ? 5 : 0);
      }
    }).catch(() => router.replace("/login")).finally(() => { if (active) setLoading(false); });
    return () => { active = false; };
  }, [router]);

  const selected = useMemo(() => plans.find((plan) => plan.id === selectedPlan) ?? null, [plans, selectedPlan]);

  async function saveBusiness() {
    setSaving(true); setError(null);
    try {
      const response = registration ? await updateBusinessRegistration(registration.id, form) : await createBusinessRegistration(form);
      setRegistration(response.data); setStep(1);
    } catch (reason) { setError(reason instanceof Error ? reason.message : "Unable to save the business profile."); }
    finally { setSaving(false); }
  }

  async function choosePlan(id: number) {
    if (!registration) { setError("Save the business profile before choosing a plan."); return; }
    setSaving(true); setError(null);
    try {
      const plan = plans.find((item) => item.id === id);
      const price = plan ? planFinancePrice(plan) : undefined;
      const response = await selectBusinessRegistrationPlan(registration.id, {
        package_id: id,
        currency: price?.currency ?? plan?.currency ?? "USD",
        billing_frequency: price?.billing_frequency ?? plan?.billing_frequency ?? "monthly",
      });
      setRegistration(response.data); setSelectedPlan(id); setStep(4);
    } catch (reason) { setError(reason instanceof Error ? reason.message : "Unable to select this plan."); }
    finally { setSaving(false); }
  }

  async function submit() {
    if (!registration) return;
    setSaving(true); setError(null);
    try { const response = await submitBusinessRegistration(registration.id); setRegistration(response.data); setStep(5); }
    catch (reason) { setError(reason instanceof Error ? reason.message : "Unable to submit the registration."); }
    finally { setSaving(false); }
  }

  async function sendVerification() {
    setSaving(true); setError(null); setNotice(null);
    try { await resendVerification(); setNotice("Verification email sent. Open the link, then return here."); }
    catch (reason) { setError(reason instanceof Error ? reason.message : "Unable to send the verification email."); }
    finally { setSaving(false); }
  }

  if (loading) return <div className="flex min-h-screen items-center justify-center bg-slate-50 text-sm text-slate-500">Loading registration…</div>;
  if (!user) return null;

  return <main className="min-h-screen bg-slate-50 px-5 py-10 text-slate-950">
    <div className="mx-auto max-w-5xl">
      <div className="flex flex-wrap items-center justify-between gap-4">
        <div><Link href="/dashboard" className="text-sm font-bold text-emerald-700">← Dashboard</Link><p className="mt-6 text-xs font-extrabold uppercase tracking-[0.2em] text-emerald-700">Business onboarding</p><h1 className="mt-2 text-3xl font-extrabold tracking-tight">Set up your workspace</h1><p className="mt-2 max-w-2xl text-sm leading-6 text-slate-500">Complete the registration once. Your progress is saved to your account and can be resumed securely.</p></div>
        <div className="rounded-full border border-slate-200 bg-white px-4 py-2 text-sm font-bold text-slate-600">{registration?.reference ?? "New registration"}</div>
      </div>
      <div className="mt-8 grid gap-2 sm:grid-cols-6">{steps.map((label, index) => <div key={label} className="flex items-center gap-2"><div className={"flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-extrabold " + (index <= step ? "bg-emerald-600 text-white" : "bg-white text-slate-400 ring-1 ring-slate-200")}>{index < step ? <CheckCircle2 size={16} /> : index + 1}</div><span className={"hidden text-xs font-bold sm:block " + (index <= step ? "text-slate-800" : "text-slate-400")}>{label}</span></div>)}</div>
      {error && <div className="mt-6"><AuthNotice message={error} error /></div>}
      {notice && <div className="mt-6"><AuthNotice message={notice} /></div>}
      <section className="mt-8 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        {step === 0 && <><SectionTitle title="Tell us about the business" description="This information creates the business registration record. You can revise it before submitting." /><div className="mt-7 grid gap-5 sm:grid-cols-2"><Field label="Business name" value={form.business_name} onChange={(value) => setForm({ ...form, business_name: value })} required /><Field label="Legal name" value={form.legal_name} onChange={(value) => setForm({ ...form, legal_name: value })} /><Field label="Business type" value={form.business_type} onChange={(value) => setForm({ ...form, business_type: value })} select options={["agency", "business", "sole_proprietor", "nonprofit"]} /><Field label="Industry" value={form.industry} onChange={(value) => setForm({ ...form, industry: value })} /><Field label="Website" value={form.website} onChange={(value) => setForm({ ...form, website: value })} type="url" /><Field label="Country code" value={form.country} onChange={(value) => setForm({ ...form, country: value.toUpperCase().slice(0, 2) })} /><Field label="Business phone" value={form.business_phone} onChange={(value) => setForm({ ...form, business_phone: value })} /><Field label="Address" value={form.address} onChange={(value) => setForm({ ...form, address: value })} /></div><Actions onNext={saveBusiness} loading={saving} /></>}
        {step === 1 && <><SectionTitle title="Confirm the owner" description="The signed-in account becomes the initial business owner. Team invitations are handled after approval." /><div className="mt-7 rounded-2xl bg-slate-50 p-5"><p className="text-xs font-extrabold uppercase tracking-[0.16em] text-slate-400">Owner account</p><p className="mt-2 text-lg font-extrabold">{user.name}</p><p className="mt-1 text-sm text-slate-500">{user.email}</p></div><Actions onBack={() => setStep(0)} onNext={() => setStep(2)} loading={false} /></>}
        {step === 2 && <><SectionTitle title="Verify your email" description="Email verification proves control of the account address. It does not approve the business or activate billing." /><div className="mt-7 flex items-start gap-4 rounded-2xl border border-emerald-100 bg-emerald-50 p-5"><MailCheck className="mt-1 text-emerald-700" /><div><p className="font-extrabold">{user.email_verified ? "Email verified" : "Verification required"}</p><p className="mt-2 text-sm leading-6 text-emerald-800">{user.email_verified ? "You can continue to subscription selection." : "Open the verification link sent to your inbox, then refresh this step."}</p></div></div><div className="mt-6 flex flex-wrap gap-3">{!user.email_verified && <button className={button} onClick={sendVerification} disabled={saving}>{saving && <LoaderCircle size={16} className="animate-spin" />}Resend verification</button>}<button className="inline-flex h-11 items-center gap-2 rounded-lg border border-slate-200 px-5 text-sm font-bold text-slate-700" onClick={() => authMe().then((response) => setUser(response.data)).catch(() => undefined)}>Refresh status</button></div><Actions onBack={() => setStep(1)} onNext={() => setStep(3)} loading={false} disabled={!user.email_verified} /></>}
        {step === 3 && <><SectionTitle title="Choose a subscription" description="Prices are loaded from the published finance package registry. A paid selection remains pending review and payment prerequisites." /><div className="mt-7 grid gap-4 md:grid-cols-2">{plans.map((plan) => <button type="button" key={plan.id} onClick={() => choosePlan(plan.id)} disabled={saving} className={"rounded-2xl border p-5 text-left transition hover:border-emerald-400 " + (selectedPlan === plan.id ? "border-emerald-500 bg-emerald-50" : "border-slate-200 bg-white")}><div className="flex items-start justify-between gap-3"><div><p className="text-lg font-extrabold">{plan.name}</p><p className="mt-1 text-sm text-slate-500">{plan.description}</p></div>{selectedPlan === plan.id && <CheckCircle2 className="text-emerald-600" size={20} />}</div><p className="mt-5 text-2xl font-extrabold">{planDisplayPrice(plan)}</p><p className="mt-1 text-xs font-bold uppercase tracking-[0.14em] text-slate-400">{planFinancePrice(plan)?.billing_frequency ?? plan.billing_frequency ?? "monthly"}</p><ul className="mt-4 grid gap-2 text-sm text-slate-600">{(plan.features ?? []).slice(0, 4).map((feature) => <li key={feature}>✓ {feature}</li>)}</ul></button>)}</div><Actions onBack={() => setStep(2)} onNext={() => setStep(4)} loading={false} disabled={!registration?.plan} /></>}
        {step === 4 && <><SectionTitle title="Review and submit" description="Review the authoritative registration snapshot before sending it for platform review." /><div className="mt-7 grid gap-4 sm:grid-cols-2"><Summary label="Business" value={registration?.business.business_name ?? form.business_name} /><Summary label="Owner" value={user.email} /><Summary label="Plan" value={selected ? selected.name + " · " + (registration?.plan?.currency ?? "USD") + " " + (registration?.plan?.price ?? selected.price ?? "") : "Not selected"} /><Summary label="Email" value={user.email_verified ? "Verified" : "Verification required"} /></div><Actions onBack={() => setStep(3)} onNext={submit} loading={saving} nextLabel="Submit registration" disabled={!registration?.plan || !user.email_verified} /></>}
        {step === 5 && <div className="py-10 text-center"><CheckCircle2 className="mx-auto text-emerald-600" size={52} /><h2 className="mt-5 text-2xl font-extrabold">Registration submitted</h2><p className="mx-auto mt-3 max-w-lg text-sm leading-6 text-slate-500">Your registration is recorded as {registration?.status}. Workspace provisioning starts only after the platform review and required subscription conditions are complete.</p><div className="mt-7 flex flex-wrap justify-center gap-3"><Link href="/onboarding" className={button}>View onboarding status <ArrowRight size={16} /></Link><Link href="/dashboard" className="inline-flex h-11 items-center rounded-lg border border-slate-200 px-5 text-sm font-bold text-slate-700">Return to dashboard</Link></div></div>}
      </section>
    </div>
  </main>;
}

export function OnboardingPage() {
  const [data, setData] = useState<{ status: string; message: string } | null>(null);
  const [loading, setLoading] = useState(true);
  useEffect(() => { fetch((process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000/api").replace(/\/$/, "") + "/onboarding", { credentials: "include", headers: { Accept: "application/json" } }).then((response) => response.json()).then((payload) => setData(payload.data?.provisioning ?? null)).catch(() => setData(null)).finally(() => setLoading(false)); }, []);
  if (loading) return <div className="flex min-h-screen items-center justify-center bg-slate-50 text-sm text-slate-500">Loading onboarding status…</div>;
  return <main className="min-h-screen bg-slate-50 px-5 py-12"><div className="mx-auto max-w-3xl"><Link href="/dashboard" className="text-sm font-bold text-emerald-700">← Dashboard</Link><h1 className="mt-8 text-3xl font-extrabold">Onboarding status</h1><div className="mt-7 rounded-3xl border border-slate-200 bg-white p-6"><p className="text-xs font-extrabold uppercase tracking-[0.16em] text-emerald-700">Provisioning</p><p className="mt-3 text-xl font-extrabold">{data?.status ?? "Unavailable"}</p><p className="mt-2 text-sm leading-6 text-slate-500">{data?.message ?? "Sign in to view your registration status."}</p><Link href="/register/business" className={button + " mt-6"}>Continue registration <ArrowRight size={16} /></Link></div></div></main>;
}

function SectionTitle({ title, description }: { title: string; description: string }) { return <div><h2 className="text-2xl font-extrabold">{title}</h2><p className="mt-2 max-w-2xl text-sm leading-6 text-slate-500">{description}</p></div>; }
function Summary({ label, value }: { label: string; value: string }) { return <div className="rounded-2xl bg-slate-50 p-4"><p className="text-xs font-extrabold uppercase tracking-[0.14em] text-slate-400">{label}</p><p className="mt-2 font-bold text-slate-800">{value}</p></div>; }
function planFinancePrice(plan: RegistrationPlan) { return plan.finance_prices?.[0]; }
function planDisplayPrice(plan: RegistrationPlan) { const price = planFinancePrice(plan); return price ? price.currency + " " + price.price : plan.price ? (plan.currency ?? "USD") + " " + plan.price : "Contact us"; }
function Field({ label, value, onChange, required = false, type = "text", select = false, options = [] }: { label: string; value: string; onChange: (value: string) => void; required?: boolean; type?: string; select?: boolean; options?: string[] }) { return <label className="grid gap-2 text-sm font-bold text-slate-700">{label}{select ? <select className={input} value={value} onChange={(event) => onChange(event.target.value)} required={required}>{options.map((option) => <option key={option} value={option}>{option.replace("_", " ")}</option>)}</select> : <input className={input} type={type} value={value} onChange={(event) => onChange(event.target.value)} required={required} />}</label>; }
function Actions({ onBack, onNext, loading, nextLabel = "Continue", disabled = false }: { onBack?: () => void; onNext: () => void; loading: boolean; nextLabel?: string; disabled?: boolean }) { return <div className="mt-8 flex flex-wrap justify-between gap-3"><button type="button" className="inline-flex h-11 items-center gap-2 rounded-lg border border-slate-200 px-5 text-sm font-bold text-slate-700 disabled:opacity-40" onClick={onBack} disabled={!onBack || loading}><ArrowLeft size={16} /> Back</button><button type="button" className={button} onClick={onNext} disabled={disabled || loading}>{loading && <LoaderCircle size={16} className="animate-spin" />}{nextLabel} {!loading && <ArrowRight size={16} />}</button></div>; }

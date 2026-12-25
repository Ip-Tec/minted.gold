import { useState } from "react";
import { router } from "@inertiajs/react";
import { PageProps } from "@/types";
import { NIGERIAN_STATES } from "@/lib/nigeria";

type SavedUser = PageProps["auth"]["user"] & {
    city?: string | null;
    postal_code?: string | null;
};

const inputClass =
    "mt-1 block w-full border border-gray-300 dark:border-gray-700 rounded-md shadow-sm p-2 text-black";
const labelClass = "block text-sm font-medium text-gray-700 dark:text-gray-300";

/**
 * Delivery address saved on the account. Checkout fills its address from here.
 */
const ShippingAddress = ({ auth }: PageProps) => {
    const user = auth.user as SavedUser;
    const [form, setForm] = useState({
        address: user.address ?? "",
        city: user.city ?? "",
        state: user.state ?? "",
        postal_code: user.postal_code ?? "",
        phone_number: user.phone_number ? String(user.phone_number) : "",
        country: "Nigeria",
    });
    const [saving, setSaving] = useState(false);
    const [saved, setSaved] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    const handleChange = (e: React.ChangeEvent<HTMLInputElement | HTMLSelectElement>) => {
        setSaved(false);
        setForm({ ...form, [e.target.name]: e.target.value });
    };

    const handleSubmit = (e: React.FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        setSaving(true);
        router.post(route("user.settings.update"), form, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                setSaved(true);
                setErrors({});
            },
            onError: (errs) => setErrors(errs),
            onFinish: () => setSaving(false),
        });
    };

    return (
        <div className="w-auto mx-auto p-6 bg-white dark:bg-gray-800">
            <h2 className="text-2xl font-bold text-gray-800 dark:text-gray-200 mb-4">
                Delivery Address
            </h2>
            <p className="text-sm text-gray-500 mb-4">
                We deliver within Nigeria. This address is filled in for you at checkout.
            </p>
            <form onSubmit={handleSubmit}>
                <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div className="md:col-span-2">
                        <label className={labelClass}>Street address *</label>
                        <input type="text" name="address" value={form.address} onChange={handleChange} className={inputClass} required maxLength={255} />
                        {errors.address && <p className="text-red-600 text-sm">{errors.address}</p>}
                    </div>
                    <div>
                        <label className={labelClass}>City / Town *</label>
                        <input type="text" name="city" value={form.city} onChange={handleChange} className={inputClass} required maxLength={100} />
                        {errors.city && <p className="text-red-600 text-sm">{errors.city}</p>}
                    </div>
                    <div>
                        <label className={labelClass}>State *</label>
                        <select name="state" value={form.state} onChange={handleChange} className={inputClass} required>
                            <option value="">Select state</option>
                            {NIGERIAN_STATES.map((s) => (
                                <option key={s} value={s}>{s}</option>
                            ))}
                        </select>
                        {errors.state && <p className="text-red-600 text-sm">{errors.state}</p>}
                    </div>
                    <div>
                        <label className={labelClass}>Phone number *</label>
                        <input type="tel" name="phone_number" value={form.phone_number} onChange={handleChange} className={inputClass} required maxLength={15} placeholder="080..." />
                        {errors.phone_number && <p className="text-red-600 text-sm">{errors.phone_number}</p>}
                    </div>
                    <div>
                        <label className={labelClass}>Postal code (optional)</label>
                        <input type="text" name="postal_code" value={form.postal_code} onChange={handleChange} className={inputClass} maxLength={20} />
                    </div>
                </div>
                <div className="mt-6 flex items-center gap-4">
                    <button
                        type="submit"
                        disabled={saving}
                        className="bg-yellow-600 hover:bg-yellow-700 text-white font-semibold py-2 px-6 rounded-md disabled:opacity-50"
                    >
                        {saving ? "Saving..." : "Save address"}
                    </button>
                    {saved && <span className="text-green-600">Saved.</span>}
                </div>
            </form>
        </div>
    );
};

export default ShippingAddress;
